<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Port de clases/docs/informes.php (clase Informes) del SIR antiguo.
 */
class NATSIRDOCS extends Model
{
    protected $connection = 'sqlsrv_AXDB30';
    protected $table = 'natsirdocs';
    public $timestamps = false;

    /** Informes::getTitle — descripción del tipo de informe para la empresa. */
    public static function getTitle(string $empresa, string $tipo): ?string
    {
        $titulo = DB::connection('sqlsrv_AXDB30')
            ->table('natsirdocstype')
            ->where('empresa', $empresa)
            ->where('hidden', 0)
            ->where('DOCTYPE', strtoupper($tipo))
            ->value('description');

        return $titulo !== null ? trim($titulo) : null;
    }

    /**
     * Informes::getInformes — PDFs del cliente para un tipo y año, del mes más reciente al más antiguo.
     * Igual que el antiguo, no filtra por empresa (solo weblogin).
     */
    public static function getInformes(string $weblogin, int $year, string $tipo): Collection
    {
        return DB::connection('sqlsrv_AXDB30')
            ->table('natsirdocs')
            ->selectRaw('WEBLOGIN, DOCTYPE, DOCNAMECODED, DESCRIPTION, DOCNAME, MONTH(FROMDATE) AS MES')
            ->where('WEBLOGIN', $weblogin)
            ->where('HIDDEN', '0')
            ->where('DOCTYPE', strtoupper($tipo))
            ->whereRaw('YEAR(FROMDATE) = ?', [$year])
            ->orderByRaw('MONTH(FROMDATE) DESC')
            ->get();
    }

    /**
     * Informes::getUrlPresenciaOnline — URL del informe de presencia online.
     * Misma condición que el antiguo: (empresa Y código de cliente) O weblogin.
     */
    public static function getUrlPresenciaOnline(string $empresa, string $weblogin, string $cliente): ?string
    {
        $url = DB::connection('sqlsrv_AXDB30')
            ->table('vw_SIR_InformeEnLinea')
            ->where(function ($q) use ($empresa, $cliente) {
                $q->where('dataareaid', $empresa)
                    ->whereRaw('LTRIM(accountnum) = ?', [trim($cliente)]);
            })
            ->orWhere('weblogin', $weblogin)
            ->value('NATCUSTCARACVALOR');

        return $url ? trim($url) : null;
    }
}
