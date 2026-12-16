<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Administración del cliente (antes clases/areaeconomica.php del SIR antiguo, clase AreaEconomica).
 * Las consultas son las mismas, pero con parámetros en vez de concatenar el texto, y las de
 * detalle (líneas de pedido, albarán y factura) filtran además por el cliente: en el antiguo
 * bastaba con el número de documento para ver las líneas de cualquier cliente.
 */
class AdministracionService
{
    /** % de descuento de una línea: 1 - importe / (cantidad * precio), redondeado como el antiguo. */
    private const DTO = "case %1\$s when 0 then 0 else CAST(ROUND(1 - (CAST(ROUND(%2\$s / (case %3\$s * %1\$s when 0 then 1 else %3\$s * %1\$s end), 2) AS REAL)), 2) AS REAL) * 100 end";

    private function db()
    {
        return DB::connection('sqlsrv_AXDB30');
    }

    private static function dto(string $precio, string $importe, string $cantidad): string
    {
        return sprintf(self::DTO, $precio, $importe, $cantidad);
    }

    /** Pedidos con líneas pendientes de servir (antes getPedidos). */
    public function pedidos(string $weblogin, string $empresa): array
    {
        return $this->db()->select("
            SELECT LTRIM(MAX(cl.ACCOUNTNUM)) AS Cliente,
                   t.CREATEDDATE AS Fecha,
                   LTRIM(t.SALESID) AS Pedido,
                   MAX(t.SALESORIGINID) AS OrigenVenta,
                   SUM(i.QTY * -1) AS Qty,
                   CAST(SUM((l.LINEAMOUNT / CASE WHEN l.QTYORDERED = 0 THEN 1 ELSE l.QTYORDERED END) * i.QTY * -1) AS REAL) AS ImporteNeto
            FROM SALESTABLE t (NOLOCK)
            INNER JOIN SALESLINE l (NOLOCK) ON t.DATAAREAID = l.DATAAREAID AND t.SALESID = l.SALESID
            INNER JOIN INVENTTRANS i (NOLOCK) ON l.DATAAREAID = i.DATAAREAID AND l.INVENTTRANSID = i.INVENTTRANSID
            INNER JOIN CUSTTABLE cl (NOLOCK) ON t.DATAAREAID = cl.DATAAREAID AND t.CUSTACCOUNT = cl.ACCOUNTNUM
            WHERE l.DATAAREAID = ?
              AND t.EXCLUDEPREINVOICE = 0 AND t.BLOCKED = 0
              AND i.DATEFINANCIAL = '19000101' AND i.DATEPHYSICAL = '19000101'
              AND t.CENTRALIZEDID = 0
              AND LTRIM(cl.WEBLOGIN) = ?
            GROUP BY t.CREATEDDATE, t.SALESID
            ORDER BY t.CREATEDDATE DESC", [$empresa, $weblogin]);
    }

    /** Líneas de un pedido del cliente (antes getLineasPedidos). */
    public function lineasPedido(string $weblogin, string $empresa, string $pedido): array
    {
        $dto = self::dto('l.SALESPRICE', 'l.LINEAMOUNT', 'l.QTYORDERED');

        return $this->db()->select("
            SELECT l.ITEMID AS Articulo,
                   l.NAME AS Descripcion,
                   l.QTYORDERED AS QtyPedida,
                   l.SALESPRICE AS PrecioUnitario,
                   $dto AS PorcentajeDto,
                   CAST((l.LINEAMOUNT / CASE WHEN l.QTYORDERED = 0 THEN 1 ELSE l.QTYORDERED END) * i.QTY * -1 AS REAL) AS ImporteNeto,
                   l.REMAINSALESPHYSICAL AS QtyPendiente
            FROM SALESTABLE t (NOLOCK)
            INNER JOIN SALESLINE l (NOLOCK) ON t.DATAAREAID = l.DATAAREAID AND t.SALESID = l.SALESID
            INNER JOIN INVENTTRANS i (NOLOCK) ON l.DATAAREAID = i.DATAAREAID AND l.INVENTTRANSID = i.INVENTTRANSID
            INNER JOIN CUSTTABLE cl (NOLOCK) ON t.DATAAREAID = cl.DATAAREAID AND t.CUSTACCOUNT = cl.ACCOUNTNUM
            WHERE l.DATAAREAID = ?
              AND i.DATEFINANCIAL = '19000101' AND i.DATEPHYSICAL = '19000101'
              AND LTRIM(t.SALESID) = ?
              AND LTRIM(cl.WEBLOGIN) = ?", [$empresa, $pedido, $weblogin]);
    }

    /**
     * Albaranes del mes (antes getAlbaranes). El mes va como rango de fechas: con YEAR() y MONTH()
     * SQL Server no usa el índice por DELIVERYDATE y recorre la tabla entera (más de 30 s).
     */
    public function albaranes(string $weblogin, string $empresa, int $mes, int $year): array
    {
        $desde = sprintf('%04d%02d01', $year, $mes);
        $hasta = $mes === 12 ? sprintf('%04d0101', $year + 1) : sprintf('%04d%02d01', $year, $mes + 1);

        return $this->db()->select("
            SELECT LTRIM(CF.PACKINGSLIPID) AS Albaran,
                   CAST(CF.DELIVERYDATE AS DATE) AS Fecha,
                   LTRIM(CF.SALESID) AS Pedido,
                   ISNULL(CF.DLVMODE, '') AS Agencia,
                   CAST(ROUND(SUM(CT.QTY), 2) AS REAL) AS Cantidad
            FROM CUSTPACKINGSLIPJOUR CF (NOLOCK)
            LEFT OUTER JOIN CUSTTABLE C (NOLOCK) ON CF.INVOICEACCOUNT = C.ACCOUNTNUM AND CF.DATAAREAID = C.DATAAREAID
            INNER JOIN CUSTPACKINGSLIPTRANS CT (NOLOCK)
                ON CT.PACKINGSLIPID = CF.PACKINGSLIPID AND CT.DELIVERYDATE = CF.DELIVERYDATE
               AND CT.SALESID = CF.SALESID AND CT.DATAAREAID = CF.DATAAREAID
            WHERE C.WEBLOGIN = ?
              AND CF.DATAAREAID = ?
              AND CF.DELIVERYDATE >= ? AND CF.DELIVERYDATE < ?
            GROUP BY CF.DATAAREAID, CF.PACKINGSLIPID, CAST(CF.DELIVERYDATE AS DATE), CF.SALESID, CF.NUMBERSEQUENCEGROUP, CF.DLVMODE
            ORDER BY CAST(CF.DELIVERYDATE AS DATE) DESC, LTRIM(CF.PACKINGSLIPID) DESC", [$weblogin, $empresa, $desde, $hasta]);
    }

    /**
     * Líneas de un albarán (antes getLineasAlbaran). El antiguo usaba una tabla temporal y dos
     * UPDATE: precio e importe de la línea de venta y, si la línea se borró del pedido, de la
     * línea facturada (esta manda). Aquí es una sola consulta con el mismo resultado.
     */
    public function lineasAlbaran(string $weblogin, string $empresa, string $pedido, string $albaran, string $fecha): array
    {
        $dtoVenta = self::dto('l.SALESPRICE', 'l.LINEAMOUNT', 'l.QTYORDERED');
        $dtoFactura = self::dto('it.SALESPRICE', 'it.LINEAMOUNT', 'it.QTY');

        return $this->db()->select("
            SELECT t.ITEMID AS Articulo,
                   t.NAME AS Descripcion,
                   q.Qty,
                   CAST(COALESCE(f.Precio, v.Precio, 0) AS DECIMAL(12, 2)) AS PrecioUnitario,
                   CAST(COALESCE(f.Dto, v.Dto, 0) AS DECIMAL(12, 2)) AS LinePercent,
                   CAST(COALESCE(f.Importe, v.Importe, 0) * q.Qty AS DECIMAL(12, 2)) AS LineAmount,
                   CASE WHEN EXISTS (
                        SELECT 1 FROM INVENTTRANS i2 (NOLOCK)
                        WHERE i2.INVENTTRANSID = t.INVENTTRANSID AND i2.PACKINGSLIPID = t.PACKINGSLIPID
                          AND i2.INVOICEID <> '' AND i2.DATAAREAID = t.DATAAREAID
                   ) THEN 1 ELSE 0 END AS Facturado
            FROM CUSTPACKINGSLIPJOUR j (NOLOCK)
            INNER JOIN CUSTPACKINGSLIPTRANS t (NOLOCK)
                ON t.PACKINGSLIPID = j.PACKINGSLIPID AND t.DELIVERYDATE = j.DELIVERYDATE
               AND t.SALESID = j.SALESID AND t.DATAAREAID = j.DATAAREAID
            INNER JOIN CUSTTABLE c (NOLOCK) ON j.INVOICEACCOUNT = c.ACCOUNTNUM AND j.DATAAREAID = c.DATAAREAID
            OUTER APPLY (
                SELECT SUM(it.QTY) * -1 AS Qty FROM INVENTTRANS it (NOLOCK)
                WHERE it.DATAAREAID = t.DATAAREAID AND it.INVENTTRANSID = t.INVENTTRANSID AND it.PACKINGSLIPID = t.PACKINGSLIPID
            ) q
            OUTER APPLY (
                SELECT TOP 1 l.SALESPRICE AS Precio,
                       l.LINEAMOUNT / CASE l.SALESQTY WHEN 0 THEN 1 ELSE l.SALESQTY END AS Importe,
                       $dtoVenta AS Dto
                FROM SALESLINE l (NOLOCK)
                WHERE l.INVENTTRANSID = t.INVENTTRANSID AND l.DATAAREAID = t.DATAAREAID
            ) v
            OUTER APPLY (
                SELECT TOP 1 it.SALESPRICE AS Precio,
                       it.LINEAMOUNT / CASE it.QTY WHEN 0 THEN 1 ELSE it.QTY END AS Importe,
                       $dtoFactura AS Dto
                FROM SALESLINEDELETE l (NOLOCK)
                INNER JOIN CUSTINVOICETRANS it (NOLOCK) ON it.INVENTTRANSID = l.INVENTTRANSID AND it.DATAAREAID = l.DATAAREAID
                WHERE l.INVENTTRANSID = t.INVENTTRANSID AND l.DATAAREAID = t.DATAAREAID
            ) f
            WHERE j.DATAAREAID = ?
              AND c.WEBLOGIN = ?
              AND LTRIM(j.SALESID) = ?
              AND LTRIM(j.PACKINGSLIPID) = ?
              AND CAST(j.DELIVERYDATE AS DATE) = ?", [$empresa, $weblogin, $pedido, $albaran, $fecha]);
    }

    /** Facturas del mes (antes getFacturas). */
    public function facturas(string $weblogin, string $empresa, int $mes, int $year): array
    {
        return $this->db()->select("
            SELECT LTRIM(CF.INVOICEID) AS Factura,
                   CAST(CF.INVOICEDATE AS DATE) AS Fecha,
                   CAST(ROUND(CF.QTY, 2) AS REAL) AS Cantidad,
                   CAST(ROUND(CF.INVOICEAMOUNT, 2) AS REAL) AS Importe,
                   LTRIM(CF.SALESID) AS Pedido,
                   CF.NUMBERSEQUENCEGROUP AS Secuencia
            FROM CUSTINVOICEJOUR CF (NOLOCK)
            INNER JOIN CUSTTABLE C (NOLOCK) ON CF.INVOICEACCOUNT = C.ACCOUNTNUM AND CF.DATAAREAID = C.DATAAREAID
            WHERE C.WEBLOGIN = ?
              AND CF.DATAAREAID = ?
              AND MONTH(CF.INVOICEDATE) = ? AND YEAR(CF.INVOICEDATE) = ?
            ORDER BY CF.INVOICEDATE DESC, LTRIM(CF.INVOICEID) DESC", [$weblogin, $empresa, $mes, $year]);
    }

    /** Líneas de una factura del cliente (antes getLineasFacturas). */
    public function lineasFactura(string $weblogin, string $empresa, string $pedido, string $factura, string $fecha, string $secuencia): array
    {
        $dto = self::dto('CT.SALESPRICE', 'CT.LINEAMOUNT', 'CT.QTY');

        return $this->db()->select("
            SELECT CT.ITEMID AS Articulo,
                   CT.NAME AS Descripcion,
                   CT.QTY AS Cantidad,
                   CT.SALESPRICE AS PrecioUnitario,
                   $dto AS Dto,
                   CT.LINEAMOUNT AS Importe
            FROM CUSTINVOICETRANS CT (NOLOCK)
            INNER JOIN CUSTINVOICEJOUR CF (NOLOCK)
                ON CF.INVOICEID = CT.INVOICEID AND CF.INVOICEDATE = CT.INVOICEDATE AND CF.SALESID = CT.SALESID
               AND CF.NUMBERSEQUENCEGROUP = CT.NUMBERSEQUENCEGROUP AND CF.DATAAREAID = CT.DATAAREAID
            INNER JOIN CUSTTABLE C (NOLOCK) ON CF.INVOICEACCOUNT = C.ACCOUNTNUM AND CF.DATAAREAID = C.DATAAREAID
            WHERE CT.DATAAREAID = ?
              AND C.WEBLOGIN = ?
              AND LTRIM(CT.SALESID) = ?
              AND LTRIM(CT.INVOICEID) = ?
              AND CAST(CT.INVOICEDATE AS DATE) = ?
              AND CT.NUMBERSEQUENCEGROUP = ?", [$empresa, $weblogin, $pedido, $factura, $fecha, $secuencia]);
    }

    /**
     * Albaranes de los últimos 15 días con su envío (antes getEnvioPedidos). CREATEDDATE no tiene
     * índice: se acota también por DELIVERYDATE, que sí lo tiene, con 90 días de margen porque la
     * entrega puede ser anterior a la creación (y 1900 = sin fecha de entrega).
     */
    public function envios(string $weblogin, string $empresa): array
    {
        return $this->db()->select("
            SELECT LTRIM(CUSTTABLE.ZIPCODE) AS CodigoPostal,
                   LTRIM(CUSTPACKINGSLIPJOUR.ORDERACCOUNT) AS Cliente,
                   LTRIM(CUSTPACKINGSLIPJOUR.PACKINGSLIPID) AS Albaran,
                   ISNULL(SALESSHIPPINGSTAT.DLVMODE, '') AS Agencia,
                   SALESSHIPPINGSTAT.EXITDATE AS Salida,
                   CUSTPACKINGSLIPJOUR.CREATEDDATE AS FechaAlbaran,
                   ISNULL(SALESSHIPPINGSTAT.EXPEDITION, '') AS Expedicion,
                   ISNULL(SALESSHIPPINGSTAT.ABBREVIATION, '') AS Tipo
            FROM CUSTTABLE
            INNER JOIN (CUSTPACKINGSLIPJOUR
                LEFT OUTER JOIN SALESSHIPPINGSTAT
                    ON CUSTPACKINGSLIPJOUR.PACKINGSLIPID = SALESSHIPPINGSTAT.PACKINGSLIPID
                   AND CUSTPACKINGSLIPJOUR.DATAAREAID = SALESSHIPPINGSTAT.DATAAREAID
                LEFT OUTER JOIN SEDECUSTTABLE
                    ON SALESSHIPPINGSTAT.DATAAREAID = SEDECUSTTABLE.DATAAREAID AND SALESSHIPPINGSTAT.DLVMODE = SEDECUSTTABLE.DLVMODE
                   AND SALESSHIPPINGSTAT.CUSTCENTRE = SEDECUSTTABLE.CUSTCENTRE)
                ON CUSTTABLE.ACCOUNTNUM = CUSTPACKINGSLIPJOUR.INVOICEACCOUNT AND CUSTTABLE.DATAAREAID = CUSTPACKINGSLIPJOUR.DATAAREAID
            WHERE CUSTPACKINGSLIPJOUR.DATAAREAID = ?
              AND CUSTTABLE.WEBLOGIN = ?
              AND CUSTPACKINGSLIPJOUR.CREATEDDATE > DATEADD(dd, -15, CAST(GETDATE() AS DATE))
              AND (CUSTPACKINGSLIPJOUR.DELIVERYDATE >= DATEADD(dd, -105, CAST(GETDATE() AS DATE))
                   OR CUSTPACKINGSLIPJOUR.DELIVERYDATE < '19010101')
            ORDER BY CUSTPACKINGSLIPJOUR.CREATEDDATE DESC", [$empresa, $weblogin]);
    }

    /**
     * Vencimientos (antes getVencimientos / getVencimientos2): func_Venciments o, para
     * "Vencimientos II", func_SIR_Venciments.
     */
    public function vencimientos(string $weblogin, string $empresa, bool $segunda = false): array
    {
        $funcion = $segunda ? 'func_SIR_Venciments' : 'func_Venciments';

        return $this->db()->select("
            SELECT importefac, Name, cliente, factura, ffactura, fvencimiento, importevencimiento, remesado
            FROM dbo.$funcion(?, ?)", [$weblogin, $empresa]);
    }

    /** Tablas de las reclamaciones en el CRM (SugarCRM), las mismas que en el antiguo. */
    private const RECLAMACIONES_FROM = "
        FROM aaa_reclamaciones a
        INNER JOIN users b ON a.assigned_user_id = b.id
        LEFT JOIN users f ON a.created_by = f.id
        LEFT JOIN aaa_reclamaciones_accounts_c c ON a.id = c.aaa_reclamaciones_accountsaaa_reclamaciones_ida
        LEFT JOIN aaa_reclamaciones_accounts_c e ON a.id = e.aaa_reclamaciones_accountsaaa_reclamaciones_idb
        LEFT JOIN aaa_reclamaciones_cstm d ON a.id = d.id_c
        LEFT JOIN accounts_cstm ac ON ac.id_c = e.aaa_reclamaciones_accountsaccounts_ida
        LEFT JOIN accounts_cstm ac2 ON ac2.id_c = d.account_id1_c";

    /** Reclamaciones no cerradas del cliente, en el CRM (antes getReclamaciones; solo prt). */
    public function reclamaciones(string $weblogin, string $empresa): array
    {
        return DB::connection('mysql_sugar')->select("
            SELECT a.aaa_reclamaciones_number AS Numero,
                   a.date_entered AS Fecha,
                   a.tiporeclamacion AS Tipo,
                   a.departamento AS Departamento,
                   a.name AS Asunto,
                   a.status AS Estado,
                   CONCAT(b.first_name, ' ', b.last_name) AS AsignadoA,
                   d.numdocumento_c AS Documento
            " . self::RECLAMACIONES_FROM . "
            WHERE a.deleted = 0 AND ac.codigo_axapta_c <> ''
              AND (a.status <> 'Closed' OR a.status IS NULL)
              AND ac.empresaaxapta_c = ?
              AND ac.inicio_sesion_c = ?
            ORDER BY a.date_entered DESC", [$empresa, $weblogin]);
    }

    /**
     * Detalle de una reclamación (antes getVerReclamaciones). En el antiguo bastaba el número
     * para ver la de cualquier cliente; aquí tiene que ser del cliente que se está viendo.
     */
    public function reclamacion(string $weblogin, string $empresa, string $numero): ?object
    {
        return DB::connection('mysql_sugar')->selectOne("
            SELECT a.aaa_reclamaciones_number AS Numero,
                   CONCAT_WS(' ', ac.nombre_busqueda_c, ac.codigo_axapta_c, ac.inicio_sesion_c, ac.empresaaxapta_c) AS Cliente,
                   CASE a.priority WHEN 'P1' THEN 'Alta' WHEN 'P2' THEN 'Media' WHEN 'P3' THEN 'Baja' END AS Prioridad,
                   a.departamento AS Departamento,
                   a.tiporeclamacion AS Tipo,
                   d.numdocumento_c AS Documento,
                   a.name AS Asunto,
                   a.status AS Estado,
                   a.description AS Descripcion,
                   -- El antiguo mostraba b.user_name (el usuario asignado) como Creado por
                   NULLIF(TRIM(CONCAT_WS(' ', f.first_name, f.last_name)), '') AS CreadoPor,
                   CONCAT(b.first_name, ' ', b.last_name) AS AsignadoA,
                   ac2.nombre_comercial_c AS Proveedor,
                   d.origen_c AS Origen,
                   d.fechareclamacion_c AS FechaReclamacion,
                   d.fechacierre_c AS FechaCierre
            " . self::RECLAMACIONES_FROM . "
            WHERE a.aaa_reclamaciones_number = ?
              AND ac.empresaaxapta_c = ?
              AND ac.inicio_sesion_c = ?
            LIMIT 1", [$numero, $empresa, $weblogin]);
    }

    /** Líneas de pedido pendientes de servir (antes getPendientes). */
    public function pendientes(string $weblogin, string $empresa): array
    {
        $demora = "CASE WHEN ISNULL(c.CONFIRMDATE, '') = '' THEN DATEDIFF(dd, GETDATE(), SALESLINE.CREATEDDATE)
                        ELSE DATEDIFF(dd, GETDATE(), c.CONFIRMDATE) END";

        return $this->db()->select("
            SELECT SALESLINE.CREATEDDATE AS FechaPedido,
                   $demora AS Demora,
                   SALESLINE.ITEMID AS CodigoArt,
                   SALESLINE.NAME AS NombreArt,
                   ABS(SALESLINE.QTYORDERED) AS Qty,
                   SALESLINE.NAT_CUSTOMERREF AS Referencia,
                   SALESLINE.NATSALESSTATUSID AS EstadoCompra,
                   SALESLINE.NATANULACIOID AS AnuladoCliente
            FROM dbo.SALESTABLE (NOLOCK)
            INNER JOIN dbo.SALESLINE (NOLOCK) ON SALESLINE.DATAAREAID = SALESTABLE.DATAAREAID AND SALESLINE.SALESID = SALESTABLE.SALESID
            INNER JOIN dbo.CUSTTABLE (NOLOCK) ON CUSTTABLE.ACCOUNTNUM = SALESTABLE.INVOICEACCOUNT
            LEFT JOIN dbo.CUSTCONFIRMTRANS c (NOLOCK) ON SALESLINE.DATAAREAID = c.DATAAREAID AND SALESLINE.INVENTTRANSID = c.INVENTTRANSID
            INNER JOIN dbo.INVENTTABLE (NOLOCK) ON INVENTTABLE.ITEMID = SALESLINE.ITEMID
            WHERE INVENTTABLE.DATAAREAID = 'vi2'
              AND SALESTABLE.DATAAREAID = ? AND CUSTTABLE.DATAAREAID = ?
              AND SALESTABLE.SALESSTATUS = '1'
              AND SALESTABLE.CENTRALIZEDID = '0'
              AND SALESTABLE.INTERCOMPANYORDER = '0'
              AND SALESTABLE.EXCLUDEPREINVOICE = '0'
              AND SALESTABLE.SALESTYPE IN ('2', '3', '4') AND SALESLINE.SALESSTATUS = '1'
              AND SALESLINE.BLOCKED = '0'
              AND SALESLINE.CREATEDDATE >= '20100101'
              AND LTRIM(CUSTTABLE.WEBLOGIN) = ?
            ORDER BY $demora", [$empresa, $empresa, $weblogin]);
    }
}
