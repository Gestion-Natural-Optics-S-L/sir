<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class NAT_BUDGETCLOSED extends Model
{
    protected $table = 'NAT_BUDGETCLOSED';

    // Clave primaria
    // las primarys keys son ACCOUNTNUM y DATAAREAID

    // Si no usas timestamps (created_at / updated_at)
    public $timestamps = false;

    // Si necesitas una conexión específica
    protected $connection = 'sqlsrv_AXDB30';

    public static function getPotencialAnual($weblogin)
    {
        // Primero las empresas con su año de cierre y luego sus importes: así SQL Server busca por
        // empresa + weblogin en el índice, en vez de recorrer NAT_BUDGET entera (6 millones de filas)
        $cierres = DB::connection('sqlsrv_AXDB30')
            ->table('Nat_BudgetClosed')
            ->selectRaw('DATAAREAID, YEAR(MAX(FECHA)) AS ANIO')
            ->whereRaw("LTRIM(VendAccount) = 'CIERRE'")
            ->groupBy('DATAAREAID');

        $potencial = DB::connection('sqlsrv_AXDB30')
            ->query()
            ->fromSub($cierres, 'C')
            ->join('NAT_BUDGET as P', 'P.DATAAREAID', '=', 'C.DATAAREAID')
            ->selectRaw('SUM(P.LINEAMOUNT) AS Potencial_Anual')
            ->where('P.WEBLOGIN', $weblogin)
            ->where('P.BUDGETDATA', 4)
            ->whereRaw('YEAR(P.INVOICEDATE) = C.ANIO')
            ->groupBy('P.DATAAREAID', 'P.WEBLOGIN')
            ->havingRaw('SUM(P.LINEAMOUNT) > 0')
            ->value('Potencial_Anual'); // Devuelve directamente el valor

        return (float) $potencial;
    }

    /**
     * Fecha del último cierre comercial de la empresa (la más antigua de las filas CIERRE,
     * mismo criterio que getMesCalculo). Null si no hay.
     */
    public static function getFechaCierre($empresa): ?\Carbon\Carbon
    {
        $fecha = DB::connection('sqlsrv_AXDB30')
            ->table('nat_budgetclosed as p')
            ->where('p.DATAAREAID', $empresa)
            ->whereRaw("LTRIM(p.vendaccount) = 'CIERRE'")
            ->min('p.fecha');

        return $fecha ? \Carbon\Carbon::parse($fecha) : null;
    }

    public static function getMesCalculo($empresa)
    {
        $mescalculo = DB::connection('sqlsrv_AXDB30')
            ->table('nat_budgetclosed as p')
            ->where('p.DATAAREAID', $empresa)
            ->whereRaw("LTRIM(p.vendaccount) = 'CIERRE'")
            ->min(DB::raw('MONTH(p.fecha)'));

        // Si no hay resultado, se usa el mes anterior al actual
        if (!$mescalculo) {
            $mescalculo = now()->subMonth()->month;
        }

        return (int) $mescalculo;
    }

    
}
