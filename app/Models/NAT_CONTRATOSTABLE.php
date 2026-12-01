<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Contratos del cliente. Port de las clases Contratos (clases/contratos.php) y
 * DetalleContrato (clases/detalle_contrato.php) del SIR antiguo.
 */
class NAT_CONTRATOSTABLE extends Model
{
    protected $table = 'NAT_CONTRATOSTABLE';
    protected $connection = 'sqlsrv_AXDB30';
    public $timestamps = false;

    /** Origen del servicio (NAT_CONTRATOSTYPE.SERVICESORIGIN) => bloque de la página. */
    public const ORIGENES = [0 => 'facturacion', 1 => 'grupo', 2 => 'terceros'];

    /**
     * Todos los tipos de contrato de la empresa, indicando si el cliente tiene uno vigente
     * (TODATE = 1900-01-01) y desde cuándo, agrupados por origen.
     * Igual que getContratosFacturacion / DelGrupo / Terceros, en una sola consulta.
     *
     * @return array<string, array<int, array{nombre: string, activo: bool, desde: ?string}>>
     */
    public static function getContratosPorOrigen(string $cuenta, string $empresa): array
    {
        $rows = DB::connection('sqlsrv_AXDB30')->select("
            SELECT t.SERVICESORIGIN AS Origen, e.NAT_CONTRATOSTYPEID AS Tipo, t.NAT_CONTRATOSNAME AS Nombre,
                   CONVERT(varchar(10), c.FROMDATE, 103) AS Desde,
                   CASE WHEN c.TODATE IS NULL THEN 0 ELSE 1 END AS Activo
            FROM Nat_ContratosEmpresa e (nolock)
            INNER JOIN Nat_ContratosType t (nolock) ON e.NAT_CONTRATOSTYPEID = t.NAT_CONTRATOSTYPEID
            LEFT JOIN Nat_ContratosTable c (nolock) ON e.DATAAREAID = c.DATAAREAID
                AND e.NAT_CONTRATOSTYPEID = c.NAT_CONTRATOSTYPEID
                AND LTRIM(c.CUSTACCOUNT) = ? AND c.TODATE = '1900-01-01'
            WHERE e.DATAAREAID = ? AND t.DATAAREAID = 'vi3'
            ORDER BY Activo DESC, e.NAT_CONTRATOSTYPEID
        ", [trim($cuenta), $empresa]);

        $resultado = array_fill_keys(self::ORIGENES, []);
        foreach ($rows as $r) {
            $origen = self::ORIGENES[(int) $r->Origen] ?? null;
            if ($origen === null) {
                continue;
            }
            $resultado[$origen][] = [
                'nombre' => trim($r->Nombre),
                'activo' => (bool) $r->Activo,
                'desde'  => $r->Activo ? $r->Desde : null,
            ];
        }

        return $resultado;
    }

    /**
     * Compromisos (detalle de los contratos) visibles en el SIR. DetalleContrato::getCompromisos.
     * Tipo (typevalue): 0 neto, 1 bruto. Periodo (periodevalue): 0 mensual, 1 trimestral,
     * 2 semestral, 3 anual.
     */
    public static function getCompromisos(string $weblogin, string $empresa): array
    {
        return DB::connection('sqlsrv_AXDB30')->select("
            SELECT LTRIM(d.VENDACCOUNT) AS Proveedor, p.NAME AS NombreProveedor, d.NAME AS Descripcion,
                   d.VALUE AS Importe, d.QTY AS Cantidad, d.TYPEVALUE AS Tipo, d.PERIODEVALUE AS Periodo,
                   d.OBSERVATION AS Observacion
            FROM CUSTTABLE cl (nolock)
            INNER JOIN NAT_CONTRATOSTABLE co (nolock) ON cl.DATAAREAID = co.DATAAREAID AND cl.ACCOUNTNUM = co.CUSTACCOUNT
            INNER JOIN NAT_CONTRATOSTABLEDETAILS d (nolock) ON d.DATAAREAID = co.DATAAREAID AND d.NAT_CONTRATOSID = co.NAT_CONTRATOSID
            LEFT JOIN VENDTABLE p (nolock) ON p.ACCOUNTNUM = d.VENDACCOUNT AND p.DATAAREAID = 'vir'
            WHERE cl.DATAAREAID = ? AND cl.WEBLOGIN = ? AND d.SIRVISIBLE = 1
        ", [$empresa, $weblogin]);
    }
}
