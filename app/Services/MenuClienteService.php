<?php

namespace App\Services;

use App\Models\NAT_SIR_MENU;
use App\Models\PROCEDURES;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Construye el menú del cliente igual que menu_cliente.php del SIR antiguo.
 *
 * Reglas (las mismas que el antiguo):
 *  - Opciones: NAT_SIR_MENU activas de la empresa (con color y logo), ordenadas por ORDERINCAT.
 *  - El nivel sale de PATH: "1/A" = nivel 1, "1/A/B" = nivel 2, "1/A/B/C" = nivel 3,
 *    donde A y B son el IDSIRMENU del padre.
 *  - Nivel 1: visible si el empleado tiene permiso (vw_sir_permisos) sobre alguna opción con ese IDAJAX.
 *  - Nivel 2: visible si el empleado tiene permiso sobre esa opción.
 *  - Nivel 3: visible si el empleado tiene permiso sobre ALGUNA opción de ese grupo (el antiguo no
 *    miraba la opción concreta) y, si es de proveedor (config sir_menu.proveedores_consumo),
 *    solo si el cliente tiene consumos con ese proveedor en el año.
 *
 * Las opciones de config sir_menu.ocultos no se muestran nunca.
 *
 * Diferencia con el antiguo: una sección con hijos pero sin ningún hijo visible no se muestra
 * (en el antiguo salía el recuadro, pero al pulsarlo no aparecía nada).
 */
class MenuClienteService
{
    public function arbol(string $empresa, string $emplid, string $weblogin, int $year, array $params = []): array
    {
        $ocultos = config('sir_menu.ocultos', []);
        $filas = collect((new NAT_SIR_MENU)->getMenuUno($empresa))
            ->reject(fn ($r) => in_array(trim($r->IDAJAX), $ocultos, true))
            ->map(fn ($r) => $this->normalizar($r, $params));

        $permitidos = DB::connection('sqlsrv_AXDB30')
            ->table('vw_sir_permisos')
            ->where('DATAAREAID', $empresa)
            ->where('EMPLID', $emplid)
            ->pluck('IDSIRMENU')
            ->map(fn ($id) => trim((string) $id))
            ->flip();

        $filasPermitidas = $filas->filter(fn ($f) => isset($permitidos[$f['id']]));

        $menu = [];
        foreach ($filas->where('nivel', 1) as $n1) {
            if (!$filasPermitidas->contains('idajax', $n1['idajax'])) {
                continue;
            }

            $hijos2 = $filas->filter(fn ($f) => $f['nivel'] === 2 && $f['partes'][1] === $n1['id']);
            $n1['hijos'] = [];

            foreach ($hijos2 as $n2) {
                if (!isset($permitidos[$n2['id']])) {
                    continue;
                }

                $prefijo = "1/{$n1['id']}/{$n2['id']}/";
                $hijos3 = $filas->filter(fn ($f) => $f['nivel'] === 3 && str_starts_with($f['path'], $prefijo));
                $n2['hijos'] = [];

                if ($hijos3->isNotEmpty()) {
                    $accesoGrupo = $filasPermitidas->contains(fn ($f) => str_starts_with($f['path'], $prefijo));
                    if ($accesoGrupo) {
                        foreach ($hijos3 as $n3) {
                            if ($this->tieneConsumos($n3['idajax'], $weblogin, $year)) {
                                $n2['hijos'][] = $n3;
                            }
                        }
                    }
                    if (empty($n2['hijos'])) {
                        continue;
                    }
                }

                $n1['hijos'][] = $n2;
            }

            if ($hijos2->isNotEmpty() && empty($n1['hijos'])) {
                continue;
            }

            $menu[] = $n1;
        }

        return $menu;
    }

    /**
     * ¿La opción lleva a la página actual? Se compara solo la ruta (sin query), así que
     * cambiar de año o de cliente no cambia la opción marcada.
     * No se guarda en el árbol porque el árbol está en caché y es el mismo para todas las páginas.
     */
    public static function esActual(array $item): bool
    {
        return $item['url'] !== null
            && parse_url($item['url'], PHP_URL_PATH) === parse_url(request()->url(), PHP_URL_PATH);
    }

    /** ¿La opción o alguna de sus descendientes lleva a la página actual? */
    public static function contieneActual(array $item): bool
    {
        if (self::esActual($item)) {
            return true;
        }
        foreach ($item['hijos'] ?? [] as $hijo) {
            if (self::contieneActual($hijo)) {
                return true;
            }
        }

        return false;
    }

    /** Cuentas de proveedor con consumo, por weblogin y año (una sola consulta por menú). */
    private array $proveedoresConConsumo = [];

    private function tieneConsumos(string $idajax, string $weblogin, int $year): bool
    {
        $proveedor = config("sir_menu.proveedores_consumo.$idajax");
        if ($proveedor === null) {
            return true;
        }

        $this->proveedoresConConsumo["$weblogin|$year"] ??= PROCEDURES::getProveedoresCristalesConConsumo($weblogin, $year);

        return in_array($proveedor, $this->proveedoresConConsumo["$weblogin|$year"], true);
    }

    private function normalizar(object $r, array $params): array
    {
        $path = trim($r->PATH);
        $partes = explode('/', $path);
        $idajax = trim($r->IDAJAX);
        $file = trim((string) $r->FILE_);

        // Las opciones con logo .png no tienen nombre en MENU: se usa DESCRIPCION
        $nombre = trim((string) $r->MENU) !== ''
            ? trim($r->MENU)
            : trim(preg_replace('/^Consumos\s+/i', '', (string) $r->DESCRIPCION));

        $icono = str_contains($file, '.png') ? 'png' : $file;

        $destino = config("sir_menu.rutas.$idajax");
        if (is_string($destino)) {
            $destino = ['ruta' => $destino];
        }
        $ruta = $destino['ruta'] ?? null;
        $url = $ruta && Route::has($ruta) ? route($ruta, ($destino['params'] ?? []) + $params) : null;

        return [
            'id'     => trim((string) $r->IDSIRMENU),
            'idajax' => $idajax,
            'nombre' => $nombre,
            'path'   => $path,
            'partes' => $partes,
            'nivel'  => count($partes) - 1, // "1" = raíz (0), "1/A" = 1, ...
            'color'  => config('sir_menu.colores.' . trim((string) $r->VALUE), config('sir_menu.colores.default')),
            'icono'  => config("sir_menu.iconos.$icono", config('sir_menu.iconos.default')),
            'url'    => $url,
            'nueva_pestana' => (bool) ($destino['nueva_pestana'] ?? false),
        ];
    }
}
