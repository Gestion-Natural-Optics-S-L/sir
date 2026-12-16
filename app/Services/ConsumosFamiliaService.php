<?php

namespace App\Services;

use App\Models\NAT_BUDGETCLOSED;
use Illuminate\Support\Facades\DB;

/**
 * Cierre Comercial > Lentes Oftálmicas, Gafas, Contactología y Audio
 * (antes webs/clientes/consumos/lentes/, gafas/, contactologia/ y audio/).
 *
 * El SIR antiguo leía func_budger / BUDGET / func_SIR_budget_Monturas, sin datos desde
 * 2018-2019. Ahora el consumo sale de las funciones func_SIR_* vigentes (ver FAMILIAS), las
 * mismas que Facturado > Proveedores, así que los importes cuadran con esa página.
 *
 * No se ha migrado:
 *  - "Productos excluidos" (lentes/proveedor.php): salía de los niveles EXCLUIDO / EXCLUI_801
 *    de func_budger, sin equivalente en las fuentes actuales.
 *  - Las unidades y la separación graduado / sol de gafas: func_SIR_MONTURAS solo da importes.
 */
class ConsumosFamiliaService
{
    /**
     * Familia (parámetro de la ruta) => funciones con el facturado por proveedor y mes.
     *  - funciones:      si hay varias, se suman (UNION ALL).
     *  - nombre_vendtab: el nombre del proveedor sale de VENDTABLE en vez de la columna Name de la
     *                    función (en func_SIR_MONTURAS y func_SIR_LIQUIDOS, Name es "PROVEEDOR NOG" incluso para
     *                    Avizor o Alcon).
     */
    public const FAMILIAS = [
        'lentes'        => ['funciones' => ['func_SIR_CRISTALES']],
        'gafas'         => ['funciones' => ['func_SIR_MONTURAS'], 'nombre_vendtab' => true],
        // Contactología = niveles 802 y 803 del SIR antiguo: lentes de contacto y líquidos
        'contactologia' => ['funciones' => ['func_SIR_LCONTACTO', 'func_SIR_LIQUIDOS'], 'nombre_vendtab' => true],
        // Audio = audífonos (Phonak, Oticon, Beltone/GN, ...) y el D.D. de Natural (cuenta nsl)
        'audio'         => ['funciones' => ['func_SIR_AUDIOLOGIA']],
    ];

    /** Tipos de cierre de Nat_BudgetClosed (NATBUDGETTYPE) y su etiqueta en la página. */
    private const TIPOS_CIERRE = [1 => 'FC', 2 => 'CON', 3 => 'DD'];

    /**
     * Subconsulta con las columnas VendAccount, Name, Mes y RealizadoActual de las funciones
     * de la familia, y sus parámetros. Los nombres de función salen de FAMILIAS, nunca de la petición.
     *
     * @return array{0: string, 1: array}
     */
    private function fuente(string $familia, string $weblogin, int $year): array
    {
        $partes = [];
        $bindings = [];
        foreach (self::FAMILIAS[$familia]['funciones'] as $funcion) {
            $partes[] = "SELECT VendAccount, Name, Mes, RealizadoActual FROM dbo.$funcion(?, ?)";
            array_push($bindings, $weblogin, $year);
        }

        return ['(' . implode(' UNION ALL ', $partes) . ')', $bindings];
    }

    /**
     * resumen.php de lentes, gafas, contactologia y audio: consumo del año por proveedor frente
     * al anterior. Cada proveedor se compara hasta el mes que tiene actualizado.
     *
     * @return array{comparativa: array, proveedores: array<string, array{cuenta: string, nombre: string, cierre: ?int}>, mes_sin_cierre: int}
     */
    public function resumen(string $familia, string $weblogin, int $year, string $empresa, PeriodoCerrado $periodo): array
    {
        $proveedores = [];
        $importes = [];
        foreach ([$year, $year - 1] as $y) {
            $importes[$y] = [];
            [$fuente, $bindings] = $this->fuente($familia, $weblogin, $y);
            $rows = DB::connection('sqlsrv_AXDB30')->select("
                SELECT LTRIM(RTRIM(VendAccount)) AS Cuenta, MAX(LTRIM(RTRIM(Name))) AS Nombre, Mes,
                       SUM(RealizadoActual) AS Consumo
                FROM $fuente f
                GROUP BY LTRIM(RTRIM(VendAccount)), Mes
            ", $bindings);

            foreach ($rows as $r) {
                $clave = mb_strtolower($r->Cuenta);
                $proveedores[$clave] ??= ['cuenta' => $r->Cuenta, 'nombre' => $r->Nombre];
                $importes[$y][$clave][(int) $r->Mes] = ($importes[$y][$clave][(int) $r->Mes] ?? 0.0) + (float) $r->Consumo;
            }
        }

        $cierres = $this->mesesCierre($empresa, $year);
        $conConsumo = array_map(fn ($meses) => array_keys(array_filter($meses, fn ($v) => round($v, 2) != 0)), array_values($importes[$year]));
        $mesSinCierre = $periodo->ultimoMes($year, max([0, ...array_merge(...$conConsumo)]));
        $nombres = empty(self::FAMILIAS[$familia]['nombre_vendtab'])
            ? []
            : $this->nombresVendtable(array_column($proveedores, 'cuenta'));
        foreach ($proveedores as $clave => $p) {
            $proveedores[$clave]['nombre'] = $nombres[$clave] ?? $p['nombre'];
            $proveedores[$clave]['cierre'] = $cierres[$clave] ?? null;
        }

        return [
            'comparativa'    => $this->compararProveedores($importes[$year], $importes[$year - 1], $cierres, $mesSinCierre, $year < now()->year),
            'proveedores'    => $proveedores,
            'mes_sin_cierre' => $mesSinCierre,
        ];
    }

    /**
     * Compara los dos años proveedor a proveedor, de mayor a menor consumo. Cada uno va hasta su mes
     * de cierre, para que ir con retraso no parezca una bajada; los que no tienen, hasta $mesSinCierre.
     * En un año pasado, si hay consumo después del cierre es que el cierre es antiguo: año completo.
     *
     * @param array<string, array<int, float>> $actual   cuenta => importe por mes
     * @param array<string, array<int, float>> $anterior cuenta => importe por mes
     * @param array<string, int> $cierres cuenta => mes
     * @return array lo de Comparativa::crear() y 'hasta': último mes comparado de cada cuenta
     */
    public function compararProveedores(array $actual, array $anterior, array $cierres, int $mesSinCierre, bool $anioPasado): array
    {
        $sumaHasta = fn (array $meses, int $hasta) => array_sum(array_filter($meses, fn ($m) => $m <= $hasta, ARRAY_FILTER_USE_KEY));

        $filas = [];
        foreach ($actual + $anterior as $cuenta => $_) {
            $meses = $actual[$cuenta] ?? [];
            $hasta = $cierres[$cuenta] ?? $mesSinCierre;
            if ($anioPasado && $meses && max(array_keys($meses)) > $hasta) {
                $hasta = 12;
            }
            $fila = [
                'hasta'    => $hasta,
                'actual'   => $sumaHasta($meses, $hasta),
                'anterior' => $sumaHasta($anterior[$cuenta] ?? [], $hasta),
            ];
            if (round($fila['actual'], 2) != 0 || round($fila['anterior'], 2) != 0) {
                $filas[$cuenta] = $fila;
            }
        }
        uasort($filas, fn ($a, $b) => [$b['actual'], $b['anterior']] <=> [$a['actual'], $a['anterior']]);

        $columna = fn (string $campo) => array_map(fn ($f) => $f[$campo], $filas);

        return Comparativa::crear($columna('actual'), $columna('anterior')) + ['hasta' => $columna('hasta')];
    }

    /**
     * lentes/proveedor.php y gafas/proveedor.php: consumo mes a mes de un proveedor frente
     * al año anterior.
     */
    public function proveedor(string $familia, string $weblogin, int $year, string $empresa, string $cuenta): array
    {
        $actual = $this->consumoPorMes($familia, $weblogin, $year, $cuenta);
        $anterior = $this->consumoPorMes($familia, $weblogin, $year - 1, $cuenta);
        $cierres = $this->cierresProveedor($empresa, $cuenta);
        $mesCalculo = $this->mesCalculo($empresa, $year, $cierres);

        $meses = [];
        foreach (range(1, 12) as $m) {
            $cerrado = $m <= $mesCalculo;
            $meses[$m] = [
                'actual'     => $actual[$m],
                'anterior'   => $anterior[$m],
                // Como en el antiguo, la comparación solo se muestra en los meses ya cerrados
                'diferencia' => $cerrado ? $actual[$m] - $anterior[$m] : null,
                'porcentaje' => $cerrado ? $this->variacion($actual[$m], $anterior[$m]) : null,
            ];
        }

        $totalActual = array_sum($actual);
        $totalAnterior = array_sum($anterior);
        $anteriorAFecha = array_sum(array_slice($anterior, 0, $mesCalculo, true));
        $promedioActual = $mesCalculo > 0 ? $totalActual / $mesCalculo : 0.0;
        $promedioAnterior = $totalAnterior / 12;

        return [
            'cuenta'      => $cuenta,
            'nombre'      => $this->nombreProveedor($cuenta),
            'mes_calculo' => $mesCalculo,
            'cierres'     => $cierres,
            'maleta'      => $this->tieneMaleta($empresa, $weblogin, $cuenta),
            'meses'       => $meses,
            'hay_datos'   => $totalActual != 0 || $totalAnterior != 0,
            'totales'     => [
                'actual'            => $totalActual,
                'anterior'          => $totalAnterior,
                'anterior_a_fecha'  => $anteriorAFecha,
                'diferencia'        => $totalActual - $anteriorAFecha,
                'porcentaje'        => $this->variacion($totalActual, $anteriorAFecha),
                'promedio_actual'   => $promedioActual,
                'promedio_anterior' => $promedioAnterior,
                'promedio_dif'      => $promedioActual - $promedioAnterior,
                'promedio_pct'      => $this->variacion($promedioActual, $promedioAnterior),
            ],
        ];
    }

    /**
     * gafas/resumen_tipo.php y gafas/typoframes.php: importe por agrupación de monturas
     * (MONTURAS PP, MDE, PROVEEDOR, DD) y mes, frente al año anterior hasta el mismo mes.
     */
    public function agrupacionesGafas(string $weblogin, int $year, string $empresa): array
    {
        $mesCalculo = $this->mesCalculo($empresa, $year, []);
        $actual = $this->importePorAgrupacion($weblogin, $year);
        $anterior = $this->importePorAgrupacion($weblogin, $year - 1);

        $filas = [];
        foreach (array_unique(array_merge(array_keys($actual), array_keys($anterior))) as $agrupacion) {
            $mesesActual = $actual[$agrupacion] ?? array_fill(1, 12, 0.0);
            $mesesAnterior = $anterior[$agrupacion] ?? array_fill(1, 12, 0.0);
            $filas[] = $this->comparacion($agrupacion, $mesesActual, $mesesAnterior, $mesCalculo);
        }
        usort($filas, fn ($a, $b) => strcmp($a['nombre'], $b['nombre']));

        $sumaMeses = function (string $campo) use ($filas) {
            $meses = array_fill(1, 12, 0.0);
            foreach ($filas as $f) {
                foreach ($f[$campo] as $m => $v) {
                    $meses[$m] += $v;
                }
            }
            return $meses;
        };

        return [
            'mes_calculo' => $mesCalculo,
            'filas'       => $filas,
            'total'       => $this->comparacion('', $sumaMeses('meses'), $sumaMeses('meses_anterior'), $mesCalculo),
        ];
    }

    /** Una fila de agrupacionesGafas(): meses del año, total y comparación hasta el mes de cálculo. */
    private function comparacion(string $nombre, array $meses, array $mesesAnterior, int $mesCalculo): array
    {
        $aFecha = array_sum(array_slice($meses, 0, $mesCalculo, true));
        $anteriorAFecha = array_sum(array_slice($mesesAnterior, 0, $mesCalculo, true));

        return [
            'nombre'           => $nombre,
            'meses'            => $meses,
            'meses_anterior'   => $mesesAnterior,
            'total'            => array_sum($meses),
            'total_anterior'   => array_sum($mesesAnterior),
            'a_fecha'          => $aFecha,
            'anterior_a_fecha' => $anteriorAFecha,
            'diferencia'       => $aFecha - $anteriorAFecha,
            'porcentaje'       => $this->variacion($aFecha, $anteriorAFecha),
        ];
    }

    /** @return array<string, array<int, float>> agrupación => importe por mes (1..12) */
    private function importePorAgrupacion(string $weblogin, int $year): array
    {
        $rows = DB::connection('sqlsrv_AXDB30')->select("
            SELECT Agrupacion, Mes, SUM(RealizadoActual) AS Importe
            FROM (
                SELECT ISNULL(LTRIM(RTRIM(AGRUPFAM)), '') AS Agrupacion, Mes, RealizadoActual
                FROM dbo.func_SIR_MONTURAS(?, ?)
            ) f
            GROUP BY Agrupacion, Mes
        ", [$weblogin, $year]);

        $resultado = [];
        foreach ($rows as $r) {
            $resultado[$r->Agrupacion] ??= array_fill(1, 12, 0.0);
            $m = (int) $r->Mes;
            if ($m >= 1 && $m <= 12) {
                $resultado[$r->Agrupacion][$m] += (float) $r->Importe;
            }
        }

        return $resultado;
    }

    /** Importe por mes (1..12) de un proveedor en la función de la familia. */
    private function consumoPorMes(string $familia, string $weblogin, int $year, string $cuenta): array
    {
        $meses = array_fill(1, 12, 0.0);
        [$fuente, $bindings] = $this->fuente($familia, $weblogin, $year);

        $rows = DB::connection('sqlsrv_AXDB30')->select("
            SELECT Mes, SUM(RealizadoActual) AS Consumo
            FROM $fuente f
            WHERE LTRIM(RTRIM(VendAccount)) = ?
            GROUP BY Mes
        ", [...$bindings, $cuenta]);

        foreach ($rows as $r) {
            $m = (int) $r->Mes;
            if ($m >= 1 && $m <= 12) {
                $meses[$m] += (float) $r->Consumo;
            }
        }

        return $meses;
    }

    /** Último mes cerrado de cada proveedor en el año (cuenta en minúsculas => mes). */
    private function mesesCierre(string $empresa, int $year): array
    {
        return collect(DB::connection('sqlsrv_AXDB30')->select("
            SELECT LOWER(LTRIM(RTRIM(VENDACCOUNT))) AS Cuenta, MONTH(MAX(FECHA)) AS Mes
            FROM Nat_BudgetClosed
            WHERE DATAAREAID = ? AND YEAR(FECHA) = ?
            GROUP BY LOWER(LTRIM(RTRIM(VENDACCOUNT)))
        ", [$empresa, $year]))->pluck('Mes', 'Cuenta')->map(fn ($m) => (int) $m)->all();
    }

    /**
     * Cierres del proveedor por tipo (FC, CON, DD) para las tiras "Actualizado a".
     *
     * @return array<int, array{tipo: string, fecha: \Carbon\Carbon}>
     */
    private function cierresProveedor(string $empresa, string $cuenta): array
    {
        return collect(DB::connection('sqlsrv_AXDB30')->select("
            SELECT NATBUDGETTYPE AS Tipo, MAX(FECHA) AS Fecha
            FROM Nat_BudgetClosed
            WHERE DATAAREAID = ? AND LTRIM(RTRIM(VENDACCOUNT)) = ?
            GROUP BY NATBUDGETTYPE
        ", [$empresa, $cuenta]))
            ->filter(fn ($r) => isset(self::TIPOS_CIERRE[(int) $r->Tipo]))
            ->sortBy(fn ($r) => (int) $r->Tipo)
            ->map(fn ($r) => [
                'tipo'  => self::TIPOS_CIERRE[(int) $r->Tipo],
                'fecha' => \Carbon\Carbon::parse($r->Fecha),
            ])
            ->values()
            ->all();
    }

    /**
     * Mes hasta el que se comparan los dos años:
     *  - cierre del proveedor en ese año (como getMesCalculoConsumo del antiguo);
     *  - si el proveedor no tiene cierre ese año: el de la empresa si es el año en curso,
     *    o diciembre si es un año pasado.
     */
    private function mesCalculo(string $empresa, int $year, array $cierres): int
    {
        $delAnio = collect($cierres)->filter(fn ($c) => $c['fecha']->year === $year);
        if ($delAnio->isNotEmpty()) {
            return $delAnio->max(fn ($c) => $c['fecha']->month);
        }

        return $year < now()->year ? 12 : NAT_BUDGETCLOSED::getMesCalculo($empresa);
    }

    /** ¿El cliente tiene un contrato "maleta" vigente con el proveedor? (Consumos::getIfMaleta) */
    private function tieneMaleta(string $empresa, string $weblogin, string $cuenta): bool
    {
        return DB::connection('sqlsrv_AXDB30')->table('CUSTTABLE as c')
            ->join('NAT_CONTRATOSTABLE as con', function ($j) {
                $j->on('c.DATAAREAID', '=', 'con.DATAAREAID')->on('c.ACCOUNTNUM', '=', 'con.CUSTACCOUNT');
            })
            ->join('NAT_CONTRATOSTYPE as conty', function ($j) {
                $j->on('con.NAT_CONTRATOSTYPEID', '=', 'conty.NAT_CONTRATOSTYPEID')->where('conty.DATAAREAID', 'vi3');
            })
            ->where('c.DATAAREAID', $empresa)
            ->where('c.WEBLOGIN', $weblogin)
            ->whereRaw('LTRIM(conty.VENDACCOUNT) = ?', [$cuenta])
            ->where('con.TODATE', '')
            ->exists();
    }

    /** @return array<string, string> cuenta en minúsculas => nombre en VENDTABLE (empresa vir) */
    private function nombresVendtable(array $cuentas): array
    {
        if (empty($cuentas)) {
            return [];
        }

        return DB::connection('sqlsrv_AXDB30')->table('VENDTABLE')
            ->where('DATAAREAID', 'vir')
            ->whereIn(DB::raw('LTRIM(RTRIM(ACCOUNTNUM))'), $cuentas)
            ->get(['ACCOUNTNUM', 'NAME'])
            ->mapWithKeys(fn ($v) => [mb_strtolower(trim($v->ACCOUNTNUM)) => trim($v->NAME)])
            ->all();
    }

    private function nombreProveedor(string $cuenta): string
    {
        $nombre = DB::connection('sqlsrv_AXDB30')->table('VENDTABLE')
            ->where('DATAAREAID', 'vir')
            ->whereRaw('LTRIM(ACCOUNTNUM) = ?', [$cuenta])
            ->value('NAME');

        return $nombre ? trim($nombre) : $cuenta;
    }

    /** Variación en % sobre el valor absoluto de la base; null si la base es 0. */
    private function variacion(float $actual, float $base): ?float
    {
        return $base != 0 ? ($actual - $base) / abs($base) * 100 : null;
    }
}
