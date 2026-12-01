<?php

namespace App\Services;

use App\Models\NAT_BUDGETCLOSED;
use Illuminate\Support\Facades\DB;

/**
 * Cierre Comercial > Lentes Oftálmicas (antes webs/clientes/consumos/lentes/).
 *
 * El SIR antiguo leía func_budger (BudgetLevel 6, familia CRISTALES), sin datos desde 2018.
 * Ahora el consumo sale de func_SIR_CRISTALES, la misma función que la tabla de cristales de
 * Facturado > Proveedores, así que los importes cuadran con esa página.
 *
 * No se ha migrado la tabla "Productos excluidos" de proveedor.php: salía de los niveles
 * EXCLUIDO / EXCLUI_801 de func_budger, que no tienen equivalente en las fuentes actuales.
 */
class ConsumosLentesService
{
    /** Tipos de cierre de Nat_BudgetClosed (NATBUDGETTYPE) y su etiqueta en la página. */
    private const TIPOS_CIERRE = [1 => 'FC', 2 => 'CON', 3 => 'DD'];

    /**
     * resumen.php: consumo del año por proveedor y mes hasta el que está actualizado.
     *
     * @return array<int, array{cuenta: string, nombre: string, consumo: float, mes: ?int}>
     */
    public function resumen(string $weblogin, int $year, string $empresa): array
    {
        $rows = DB::connection('sqlsrv_AXDB30')->select("
            SELECT LTRIM(RTRIM(VendAccount)) AS Cuenta, MAX(LTRIM(RTRIM(Name))) AS Nombre,
                   SUM(RealizadoActual) AS Consumo
            FROM dbo.func_SIR_CRISTALES(?, ?)
            GROUP BY LTRIM(RTRIM(VendAccount))
        ", [$weblogin, $year]);

        $meses = $this->mesesCierre($empresa, $year);

        return collect($rows)
            ->filter(fn ($r) => round((float) $r->Consumo, 2) != 0)
            ->map(fn ($r) => [
                'cuenta'  => $r->Cuenta,
                'nombre'  => $r->Nombre,
                'consumo' => (float) $r->Consumo,
                'mes'     => $meses[mb_strtolower($r->Cuenta)] ?? null,
            ])
            ->sortByDesc('consumo')
            ->values()
            ->all();
    }

    /**
     * proveedor.php: consumo mes a mes de un proveedor frente al año anterior.
     */
    public function proveedor(string $weblogin, int $year, string $empresa, string $cuenta): array
    {
        $actual = $this->consumoPorMes($weblogin, $year, $cuenta);
        $anterior = $this->consumoPorMes($weblogin, $year - 1, $cuenta);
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

    /** Importe por mes (1..12) de un proveedor en func_SIR_CRISTALES. */
    private function consumoPorMes(string $weblogin, int $year, string $cuenta): array
    {
        $meses = array_fill(1, 12, 0.0);

        $rows = DB::connection('sqlsrv_AXDB30')->select("
            SELECT Mes, SUM(RealizadoActual) AS Consumo
            FROM dbo.func_SIR_CRISTALES(?, ?)
            WHERE LTRIM(RTRIM(VendAccount)) = ?
            GROUP BY Mes
        ", [$weblogin, $year, $cuenta]);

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
