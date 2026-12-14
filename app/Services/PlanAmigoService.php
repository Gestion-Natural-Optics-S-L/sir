<?php

namespace App\Services;

use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Plan Amigo de red. Los datos los genera tienda.naturaloptics.com (Redvisual/web/conplanamigo.php)
 * como HTML. El SIR antiguo lo insertaba tal cual en la página (con su propio jQuery y estilos);
 * aquí se lee en el servidor y se devuelven solo los datos, para pintarlos con el diseño del SIR.
 */
class PlanAmigoService
{
    /** Opciones de "producto y servicios": id de la casilla en el HTML => clave de traducción. */
    public const OPCIONES_PRODUCTO = [
        'pp'        => 'client.friend_plan_pp_frames',
        'lc'        => 'client.friend_plan_pp_contact',
        'gestion'   => 'client.friend_plan_advanced_pack',
        'community' => 'client.friend_plan_community_pack',
    ];

    /**
     * Tipo de rappel que espera sp_PutAmigo según el grupo y la forma elegida.
     * OJO: el SIR antiguo (leía rappel_importe antes de recibirlo) guardaba SIEMPRE el tipo de
     * producto, aunque se eligiera metálico. Se mantiene igual a propósito (ver guardar()); para
     * guardar el tipo real, usar la columna 'metalico' cuando se elija metálico.
     */
    public const TIPOS_RAPPEL = [
        'PLUS'      => ['metalico' => 'Plus',     'producto' => 'PlusProduc'],
        'ESTANDARD' => ['metalico' => 'Estandar', 'producto' => 'EstandarP'],
        'BASIC'     => ['metalico' => 'Basic',    'producto' => 'ProBasic'],
    ];

    /**
     * @return array|null null si la tienda no responde. Si no hay datos, 'grupo_actual' es ''.
     */
    public function red(string $weblogin, int $year): ?array
    {
        $url = config('sir_menu.plan_amigo.red') . '?' . http_build_query([
            'sir' => 1, 'tipo_informe' => 'ni', 'empresa' => 'red', 'idaxapta' => $weblogin, 'year' => $year,
        ]);

        $html = $this->descargar($url, "plan_amigo:red:$weblogin:$year");

        return $html === null ? null : $this->leerPlan($html);
    }

    /**
     * Guarda la elección del año (antes webs/clientes/fidelizacion/actualizar_plan_amigo.php).
     * Usa la conexión sqlsrv_plan_amigo, que es solo para esto. Después se borra la caché de la
     * página para que se vea la elección nueva.
     *
     * @param  array{metalico: bool, opciones: array<int, string>, notas: string}  $eleccion
     * @return string el tipo de rappel guardado
     */
    public function guardar(string $weblogin, int $year, string $grupoRappel, array $eleccion): string
    {
        // Como el SIR antiguo: siempre el tipo de producto (ver TIPOS_RAPPEL)
        $tipo = self::TIPOS_RAPPEL[$grupoRappel]['producto'];
        $producto = fn (string $id) => !$eleccion['metalico'] && in_array($id, $eleccion['opciones'], true) ? 1 : 0;

        DB::connection('sqlsrv_plan_amigo')->statement('EXEC sp_PutAmigo ?, ?, ?, ?, ?, ?, ?, ?, ?, ?', [
            'red',
            $weblogin,
            "01.01.$year",
            $eleccion['notas'],
            $grupoRappel,
            $tipo,
            $producto('pp'),
            $producto('lc'),
            $producto('gestion'),
            $producto('community'),
        ]);

        Cache::forget("plan_amigo:red:$weblogin:$year");

        return $tipo;
    }

    /**
     * Natural Invierte de nsl (ShopNatural/web/coninvierte.php): documentación, enlace para
     * consultar el saldo actual y liquidaciones mensuales del año (PDF).
     *
     * @return array{documentos: array<int, array{nombre: string, url: string}>, saldo_url: ?string,
     *               liquidaciones: array<int, array{nombre: string, mes: ?int, url: ?string}>}|null
     */
    public function naturalInvierte(string $weblogin, string $axapta, int $year): ?array
    {
        $url = config('sir_menu.plan_amigo.natural_invierte') . '?' . http_build_query([
            'sir' => 1, 'tipo_informe' => 'ni', 'empresa' => 'nsl',
            'id_axapta' => $axapta, 'weblogin' => $weblogin, 'year' => $year,
        ]);

        $html = $this->descargar($url, "plan_amigo:ni:$weblogin:$year");
        if ($html === null) {
            return null;
        }

        $xp = $this->xpath($html);
        $https = fn (?string $u) => $u ? $this->rutaDocs(preg_replace('#^http://#', 'https://', trim($u))) : null;

        // Tabla "Nombre del documento": nombre en la primera celda y el PDF en el enlace
        $documentos = [];
        foreach ($xp->query("//table[.//th[contains(., 'Nombre del documento')]]//tr[td]") as $tr) {
            $enlace = $xp->query('.//a/@href', $tr)->item(0);
            $celdas = $this->textos($tr, 'td');
            if ($enlace && ($celdas[0] ?? '') !== '') {
                $documentos[] = ['nombre' => $celdas[0], 'url' => $https($enlace->nodeValue)];
            }
        }

        // Tabla "Liquidación Natural Invierte": nombre, mes y PDF
        $liquidaciones = [];
        foreach ($xp->query("//table[.//th[contains(., 'Natural Invierte')]]//tr[td]") as $tr) {
            $celdas = $this->textos($tr, 'td');
            $enlace = $xp->query('.//a/@href', $tr)->item(0);
            if (count($celdas) >= 2 && $celdas[0] !== '') {
                $liquidaciones[] = [
                    'nombre' => $celdas[0],
                    'mes'    => is_numeric($celdas[1]) ? (int) $celdas[1] : null,
                    'url'    => $https($enlace?->nodeValue),
                ];
            }
        }
        usort($liquidaciones, fn ($a, $b) => ($b['mes'] ?? 0) <=> ($a['mes'] ?? 0));

        return [
            'documentos'    => $documentos,
            // Formulario "Consultar Saldo Actual": POST con el weblogin a consultaSaldoActual.php
            'saldo_url'     => $https($xp->query("//form[.//button[@name='weblogin']]/@action")->item(0)?->nodeValue),
            'liquidaciones' => $liquidaciones,
        ];
    }

    /**
     * Detalle de una factura liquidada (Redvisual/web/detalle_compensacion.php): facturas con
     * las que se ha compensado.
     *
     * @return array<int, array{importe: float, factura: string, fecha: ?string}>|null
     */
    public function compensacion(string $factura): ?array
    {
        $url = preg_replace('#conplanamigo\.php$#', 'detalle_compensacion.php', config('sir_menu.plan_amigo.red'))
            . '?' . http_build_query(['idbono' => $factura]);

        $html = $this->descargar($url, "plan_amigo:compensacion:$factura");
        if ($html === null) {
            return null;
        }

        $filas = [];
        foreach ($this->xpath($html)->query('//table//tr[td]') as $tr) {
            $celdas = $this->textos($tr, 'td');
            if (count($celdas) >= 3) {
                $filas[] = [
                    'importe' => $this->importe($celdas[0]),
                    'factura' => $celdas[1],
                    'fecha'   => $this->fecha($celdas[2]),
                ];
            }
        }

        return $filas;
    }

    private function leerPlan(string $html): array
    {
        $xp = $this->xpath($html);

        // Tabla de tramos: filas "Intervalo", "Metálico" y "Producto"; los grupos en la cabecera
        $tabla = $xp->query('//table')->item(0);
        $grupos = [];
        $fila = fn (string $titulo) => $tabla
            ? $xp->query(".//tr[th[contains(normalize-space(.), '$titulo')]]", $tabla)->item(0)
            : null;

        if ($tabla) {
            foreach ($xp->query('.//thead/tr/th', $tabla) as $th) {
                $texto = trim($th->textContent);
                if ($texto !== '' && stripos($texto, 'Plan Amigo') === false) {
                    $grupos[] = $texto;
                }
            }
        }

        $valores = fn ($tr) => $tr ? array_map(fn ($t) => $this->importe($t), $this->textos($tr, 'td')) : [];
        $intervalos = $valores($fila('Intervalo'));
        $metalico = $valores($fila('Met'));
        $producto = $valores($fila('Producto'));

        $tramos = [];
        foreach ($grupos as $i => $grupo) {
            $tramos[] = [
                'grupo'     => $grupo,
                'desde'     => $intervalos[$i] ?? null,
                'metalico'  => $metalico[$i] ?? null,
                'producto'  => $producto[$i] ?? null,
            ];
        }

        $marcada = fn (string $id) => (bool) $xp->query("//input[@id='$id' and @checked]")->length;

        $notas = $xp->query("//textarea[@id='notas']")->item(0);
        $nota = $xp->query('//p/i/b')->item(0);
        $detalles = $xp->query("//input[@name='newThread']/@onclick")->item(0);

        // Liquidaciones: la última tabla (Factura liquidada, fecha, importes)
        $liquidaciones = [];
        foreach ($xp->query("//table[contains(@class, 'table-hover')]/tbody/tr") as $tr) {
            $celdas = $this->textos($tr, 'td');
            if (count($celdas) >= 5) {
                $liquidaciones[] = [
                    'factura'    => $celdas[0],
                    'fecha'      => $this->fecha($celdas[1]),
                    'liquidado'  => $this->importe($celdas[2]),
                    'compensado' => $this->importe($celdas[3]),
                    'saldo'      => $this->importe($celdas[4]),
                ];
            }
        }

        return [
            'tramos'       => $tramos,
            'grupo_actual' => trim((string) $xp->query('//strong')->item(0)?->textContent),
            'nota'         => $nota ? trim(preg_replace('/\s+/', ' ', $nota->textContent)) : null,
            'url_detalles' => $detalles && preg_match("#window\.open\('([^']+)'#", $detalles->nodeValue, $m)
                ? preg_replace('#^http://#', 'https://', $m[1]) : null,
            // PLUS / ESTANDARD / BASIC: lo necesita sp_PutAmigo al guardar
            'grupo_rappel' => strtoupper(trim((string) $xp->query("//input[@id='rappel_group']/@value")->item(0)?->nodeValue)),
            'eleccion'     => [
                'metalico'  => $marcada('rappel_importe'),
                'producto'  => $marcada('rappel_producto'),
                'abono'     => $marcada('abono'),
                'opciones'  => array_keys(array_filter(
                    array_combine(array_keys(self::OPCIONES_PRODUCTO), array_map($marcada, array_keys(self::OPCIONES_PRODUCTO)))
                )),
                'notas'     => $notas ? trim($notas->textContent) : '',
                // La tienda marca el año como cerrado poniendo "disabled" en este campo oculto
                'cerrado'   => trim((string) $xp->query("//input[@id='finalizado']/@value")->item(0)?->nodeValue) === 'disabled',
            ],
            'liquidaciones' => $liquidaciones,
        ];
    }

    /** Descarga con caché de 5 minutos; null si la tienda no responde. */
    private function descargar(string $url, string $claveCache): ?string
    {
        return Cache::remember($claveCache, now()->addMinutes(5), function () use ($url) {
            try {
                $respuesta = Http::timeout(15)->get($url);
            } catch (\Throwable $e) {
                report($e);
                return null;
            }

            return $respuesta->successful() ? $respuesta->body() : null;
        }) ?: null;
    }

    /**
     * La tienda sigue enlazando los PDFs a su propia carpeta sir_docs
     * (https://tienda.naturaloptics.com/sir_docs/...): se cambian por la del servidor nuevo
     * (sir_menu.informes.docs_url).
     */
    private function rutaDocs(string $url): string
    {
        $base = rtrim(config('sir_menu.informes.docs_url'), '/');

        return preg_replace('#^https?://[^/]+/sir_docs(?=/|$)#i', $base, $url);
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        // La tienda no siempre declara la codificación; se fuerza UTF-8
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($dom);
    }

    /** Textos (sin espacios sobrantes) de las celdas hijas de una fila. */
    private function textos(\DOMNode $tr, string $etiqueta): array
    {
        $textos = [];
        foreach ($tr->childNodes as $nodo) {
            if ($nodo->nodeName === $etiqueta) {
                $textos[] = trim(preg_replace('/\s+/u', ' ', $nodo->textContent));
            }
        }

        return $textos;
    }

    /** "2139.69€" / "5106.68 €" => 2139.69 */
    private function importe(string $texto): ?float
    {
        $limpio = preg_replace('/[^0-9.,-]/', '', $texto);

        return $limpio === '' ? null : (float) str_replace(',', '.', $limpio);
    }

    /** "Apr  1 2025 12:00:00:000AM" => "01/04/2025" */
    private function fecha(string $texto): ?string
    {
        if (!preg_match('/^([A-Za-z]{3})\s+(\d{1,2})\s+(\d{4})/', trim($texto), $m)) {
            return $texto !== '' ? $texto : null;
        }

        try {
            return Carbon::createFromFormat('M j Y', "$m[1] $m[2] $m[3]")->format('d/m/Y');
        } catch (\Throwable $e) {
            return $texto;
        }
    }
}
