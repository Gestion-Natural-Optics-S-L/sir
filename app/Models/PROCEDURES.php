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
     * Port de Consumos::checkConsumos del SIR antiguo.
     * Devuelve true si el cliente tiene consumo (> 0) con el proveedor en el año indicado.
     */
    public static function checkConsumos($weblogin, $proveedor, $year, array $budgetLevels = ['6'])
    {
        $placeholders = implode(',', array_fill(0, count($budgetLevels), '?'));

        $rows = DB::connection('sqlsrv_AXDB30')->select("
            SELECT b.DateAny AS year,
                   SUM(b.EurosAct) AS Presupuesto,
                   SUM(b.EurosRealAct) AS Consumo
            FROM func_budger(?) b
            WHERE b.BudgetLevel IN ($placeholders)
              AND LTRIM(VendAccount) = ?
              AND b.DateAny = ?
              AND b.WEBLOGIN = ?
            GROUP BY b.DateAny
        ", array_merge([(int) $year], $budgetLevels, [$proveedor, (int) $year, $weblogin]));

        foreach ($rows as $row) {
            if ($row->Consumo > 0) {
                return true;
            }
        }

        return false;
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
