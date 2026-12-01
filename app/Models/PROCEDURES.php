<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PROCEDURES extends Model
{
    public static function getInfoClient($cliente)
    {
        $totalConsumido = 0;
        $totalFacturado = 0;
        $totalCapacidad = 0;

        // Ejecutar el primer stored procedure: sp_Budger_SIR_EstaBono
        $resultadoBono = DB::connection('sqlsrv_AXDB30')
            ->select("EXEC sp_Budger_SIR_EstaBono ?", [$cliente]);

        foreach ($resultadoBono as $row) {
            $totalConsumido += $row->RealizadoActual ?? 0;
            $totalCapacidad += $row->Potencial ?? 0;
        }

        // Ejecutar el segundo stored procedure: sp_Budger_SIR
        $resultadoSIR = DB::connection('sqlsrv_AXDB30')
            ->select("EXEC sp_Budger_SIR ?", [$cliente]);

        foreach ($resultadoSIR as $row) {
            $totalFacturado += $row->RealizadoActual ?? 0;
        }

        // Devolver los totales
        return [
            'totalCapacidad' => $totalCapacidad,
            'totalFacturado' => $totalFacturado,
            'totalConsumido' => $totalConsumido,
        ];
    }

    /**
     * Capacidad, facturado y consumido del cliente por familia (AGRUPFAM), acumulados del año
     * hasta el mes de cierre. Mismas fuentes que getInfoClient():
     *  - sp_Budger_SIR_EstaBono: Potencial (capacidad a fecha) y RealizadoActual (consumido)
     *  - sp_Budger_SIR:          RealizadoActual (facturado)
     *
     * @return array{ano: ?int, mes: ?int, familias: array<string, array{capacidad: float, facturado: float, consumido: float}>}
     */
    public static function getBudgetPorFamilia($weblogin)
    {
        $db = DB::connection('sqlsrv_AXDB30');
        $ano = null;
        $mes = null;
        $familias = [];

        $fila = fn () => ['capacidad' => 0.0, 'facturado' => 0.0, 'consumido' => 0.0];

        foreach ($db->select('EXEC sp_Budger_SIR_EstaBono ?', [$weblogin]) as $row) {
            $familia = trim($row->AGRUPFAM);
            $familias[$familia] ??= $fila();
            $familias[$familia]['capacidad'] += (float) $row->Potencial;
            $familias[$familia]['consumido'] += (float) $row->RealizadoActual;
            $ano ??= (int) $row->Ano;
            $mes ??= (int) $row->Mes;
        }

        foreach ($db->select('EXEC sp_Budger_SIR ?', [$weblogin]) as $row) {
            $familia = trim($row->AGRUPFAM);
            $familias[$familia] ??= $fila();
            $familias[$familia]['facturado'] += (float) $row->RealizadoActual;
        }

        return ['ano' => $ano, 'mes' => $mes, 'familias' => $familias];
    }

    /**
     * Filas de sp_Budger_SIR_EstaBono por familia (AGRUPFAM): Ano, Mes, Presupost,
     * RealizadoAnteriorAnterior, RealizadoAnterior, RealizadoActual (consumido) y Potencial,
     * acumulados hasta el mes de cierre.
     */
    public static function getBudgetSirEstaBono($weblogin): array
    {
        return DB::connection('sqlsrv_AXDB30')->select('EXEC sp_Budger_SIR_EstaBono ?', [$weblogin]);
    }

    /**
     * Igual que getBudgetSirEstaBono pero con el facturado (sp_Budger_SIR) o, con $maquinaria,
     * el facturado de maquinaria (sp_Budger_SIR_MAQUINARIA). Estos dos no devuelven el año
     * (la primera columna, sin nombre, es el mes de cierre).
     */
    public static function getBudgetSir($weblogin, bool $maquinaria = false): array
    {
        $sp = $maquinaria ? 'sp_Budger_SIR_MAQUINARIA' : 'sp_Budger_SIR';

        return DB::connection('sqlsrv_AXDB30')->select("EXEC $sp ?", [$weblogin]);
    }

    /**
     * Porcentaje mínimo de fidelización de la empresa (Nat_Sir_Config, clave "{empresa}_fideliza").
     * Port de Potenciales::getGradoFidelizacion del SIR antiguo.
     */
    public static function getUmbralFidelizacion($empresa)
    {
        $valor = DB::connection('sqlsrv_AXDB30')
            ->table('Nat_Sir_Config')
            ->where('DATAAREAID', 'nsl')
            ->where('par_key', $empresa . '_fideliza')
            ->value('par_valor');

        return $valor !== null ? (float) $valor : null;
    }

    public static function getPotencialMesCierre($empresa, $year, $weblogin, $mes)
    {
        $results = DB::connection('sqlsrv_AXDB30')->select("
        SELECT 
            YEAR(fromdate) AS Amo,
            UPPER(Dataareaid) AS Empresa,
            LOWER(Weblogin) AS Weblogin,
            SUM(EurosPotencial2) AS Potencial2
        FROM func_budger(?) AS b
        WHERE 
            Dataareaid = ?
            AND Budget_SalesPurch = 0
            AND EurosPotencial2 <> 0
            AND BudgetLevel = 'POT-IN'
            AND Weblogin = ?
            AND YEAR(fromdate) = ?
            AND MONTH(fromdate) <= ?
        GROUP BY Weblogin, Dataareaid, YEAR(fromdate)
    ", [
            $year,        // parámetro para func_budger()
            $empresa,
            $weblogin,
            $year,
            $mes
        ]);

        // Retornar el resultado si existe
        return !empty($results) ? $results[0]->Potencial2 : 0;
    }

    /**
     * Cuentas de proveedor de cristales (lentes oftálmicas) a las que el cliente ha facturado
     * algo (> 0) en el año. Sustituye a Consumos::checkConsumos del SIR antiguo, que miraba
     * func_budger (BudgetLevel 6), sin datos desde 2018.
     *
     * @return string[] VendAccount sin espacios, p. ej. ['1878', '103', 'nsl']
     */
    public static function getProveedoresCristalesConConsumo($weblogin, $year): array
    {
        return collect(DB::connection('sqlsrv_AXDB30')->select("
            SELECT LTRIM(RTRIM(VendAccount)) AS VendAccount
            FROM dbo.func_SIR_CRISTALES(?, ?)
            GROUP BY LTRIM(RTRIM(VendAccount))
            HAVING SUM(RealizadoActual) > 0
        ", [$weblogin, (int) $year]))->pluck('VendAccount')->all();
    }

    public static function getRealizadoAFecha($weblogin)
    {
        $result = DB::connection('sqlsrv_AXDB30')->select(
            "EXEC dbo.sp_Budger_Total_SIR ?",
            [$weblogin]
        );

        if (empty($result)) {
            return 0;
        }

        $row = $result[0];

        if (isset($row->computed)) {
            return $row->computed;
        }

        $rowArray = (array) $row;  // primero lo guardamos en variable
        $firstValue = reset($rowArray);

        return $firstValue !== null ? $firstValue : 0;
    }
}
