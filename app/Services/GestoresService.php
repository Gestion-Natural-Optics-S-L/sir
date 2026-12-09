<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Menú Gestores del cliente (antes webs/clientes/gestores/, consultas de clases/clientes.php).
 *
 * Qué página cargaba cada opción (js/menu.js del antiguo):
 *  - gestores1 (Info Tiendas): resumengestores0.php = rutas + Synergy/Power BI + gestiones CRM.
 *  - gestores2 (Acciones Mkt), gestores3 (DWH_Local) y gestores (red, sin hijas):
 *    resumengestores.php = rutas + gestiones CRM + campañas y cuotas facturadas.
 *  - gestores4 (Visitas Comercial): webs/gestores/visitas.php (ver visitas()).
 *
 * Las gestiones salen del CRM (SugarCRM, conexión mysql_sugar); el resto de AXDB30.
 */
class GestoresService
{
    /**
     * Carpetas y documentos del cliente en la red interna (getInfoPathLocal, getInfoPathMkt,
     * getInfoDocfotos, getInfoDocComentarios). null = el cliente no tiene esa ruta.
     * Como en el antiguo, SIR_URL se busca solo por weblogin.
     *
     * @return array<string, ?string>
     */
    public function rutas(string $empresa, string $weblogin): array
    {
        $ax = DB::connection('sqlsrv_AXDB30');

        $base = trim((string) $ax->table('Nat_Sir_Config')
            ->where('par_key', 'sir_jrampath')
            ->where('dataareaid', $empresa)
            ->value('par_valor'));

        $url = $ax->table('SIR_URL')->where('WEBLOGIN', $weblogin)->first(['SIR_PATH', 'MKT_PATH']);
        $sirPath = trim((string) ($url->SIR_PATH ?? ''));
        $mktPath = trim((string) ($url->MKT_PATH ?? ''));

        $docs = $ax->table('SIR_Doctypes')
            ->where('DATAAREAID', $empresa)
            ->whereIn('DOCTYPEID', ['fotos', 'comentarios'])
            ->pluck('Docname', 'DOCTYPEID')
            ->map(fn ($d) => trim((string) $d));

        // Sin carpeta del cliente, el antiguo enlazaba a la raíz del DWH: aquí no se muestra nada
        $carpeta = $sirPath !== '' ? $base . $sirPath : null;
        $comentarios = $carpeta ? $carpeta . ($docs['comentarios'] ?? 'comentarios') . '_' . $weblogin . '.docx' : null;

        return [
            'gestiones'     => $carpeta,
            'marketing'     => $mktPath !== '' ? $mktPath : null,
            'mail'          => null, // en el antiguo la fila estaba vacía
            'fotos'         => $carpeta ? $carpeta . ($docs['fotos'] ?? '') : null,
            'comentarios'   => $comentarios,
            // El antiguo enlazaba "Planificación de campañas" al mismo documento que "Comentarios"
            'planificacion' => $comentarios,
        ];
    }

    /**
     * Ficha de Synergy y de Power BI de la tienda (getInfosynergyCard, getInfoPowerBI): se guardan
     * en NatShopCaracItem con NATSHOPUNICID = "weblogin_n". Si hay varias tiendas, la primera.
     *
     * @return array{synergy: ?string, powerbi: ?string}
     */
    public function fichas(string $weblogin): array
    {
        $valores = DB::connection('sqlsrv_AXDB30')->select("
            SELECT LTRIM(RTRIM(NATSHOPCARAC)) AS Tipo, LTRIM(RTRIM(NATSHOPCARACVALOR)) AS Valor
            FROM NatShopCaracItem
            WHERE NATSHOPCARAC IN ('Synergy', 'PowerBI')
              AND CHARINDEX('_', NATSHOPUNICID) > 0
              AND LTRIM(RTRIM(SUBSTRING(NATSHOPUNICID, 1, CHARINDEX('_', NATSHOPUNICID) - 1))) = ?
            ORDER BY NATSHOPUNICID
        ", [$weblogin]);

        $primero = fn (string $tipo) => collect($valores)->first(fn ($v) => strcasecmp($v->Tipo, $tipo) === 0 && $v->Valor !== '')?->Valor;

        $synergy = $primero('Synergy');
        $powerbi = $primero('PowerBI');

        return [
            'synergy' => $synergy ? str_replace('{id}', $synergy, config('sir_menu.gestores.synergy')) : null,
            'powerbi' => $powerbi ? (preg_match('#^https?://#i', $powerbi) ? $powerbi : 'http://' . $powerbi) : null,
        ];
    }

    /**
     * Gestiones abiertas del CRM con tareas (getGestionesTask): casos abiertos que no son de
     * seguimiento, agrupados por categoría y nombre, con el número de tareas.
     * El filtro de categoría del antiguo ("<> Att_cliente OR <> Natural_View") era siempre
     * cierto, así que no filtraba: aquí tampoco se filtra.
     */
    public function gestionesAbiertas(string $weblogin): array
    {
        return DB::connection('mysql_sugar')->select("
            SELECT MAX(c.id) AS id, MAX(c.type) AS tipo, cd.categoria_c AS categoria, c.name AS nombre,
                   COUNT(*) AS tareas
            FROM tasks t
            INNER JOIN cases c ON t.parent_id = c.id
            INNER JOIN accounts_cstm ac ON c.account_id = ac.id_c
            INNER JOIN users_cstm u ON t.assigned_user_id = u.id_c
            INNER JOIN cases_cstm cd ON cd.id_c = c.id
            WHERE t.parent_type = 'Cases' AND t.parent_id <> '' AND t.status <> '' AND t.deleted = 0
              AND ac.inicio_sesion_c = ?
              AND c.state = 'Open'
              AND c.type <> 'Seguimiento'
            GROUP BY cd.categoria_c, c.name
            ORDER BY cd.categoria_c, c.name
        ", [$weblogin]);
    }

    /**
     * Gestiones de seguimiento del CRM (getGestionesSeguimiento): casos abiertos de tipo
     * Seguimiento de Atención al cliente o Natural View, con el número de tareas del caso.
     * (El antiguo mostraba las tareas de toda la categoría, la misma cifra en cada fila.)
     */
    public function gestionesSeguimiento(string $weblogin): array
    {
        return DB::connection('mysql_sugar')->select("
            SELECT MAX(c.id) AS id, MAX(c.type) AS tipo, cd.categoria_c AS categoria, c.name AS nombre,
                   COUNT(DISTINCT t.id) AS tareas
            FROM cases c
            INNER JOIN accounts a ON a.id = c.account_id
            INNER JOIN accounts_cstm ac ON c.account_id = ac.id_c
            INNER JOIN cases_cstm cd ON cd.id_c = c.id
            LEFT JOIN tasks t ON t.parent_type = 'Cases' AND t.parent_id = c.id AND t.status <> '' AND t.deleted = 0
            WHERE c.deleted = 0
              AND ac.inicio_sesion_c = ?
              AND c.state = 'Open'
              AND c.type = 'Seguimiento'
              AND cd.categoria_c IN ('Att_cliente', 'Natural_View')
            GROUP BY cd.categoria_c, c.name
            ORDER BY cd.categoria_c, c.name
        ", [$weblogin]);
    }

    /**
     * Visitas comerciales del cliente en el año: reuniones (meetings) del CRM.
     * En el antiguo (webs/gestores/visitas.php + Gestores::getVisitasComerciales) nunca funcionó:
     * la consulta tenía fijos el cliente 'reina' y la empresa 'nsl' y leía el resultado de MySQL
     * con mssql_fetch_assoc. Se migra lo que pretendía: las reuniones del cliente (cuenta del CRM
     * con su weblogin y empresa), con fecha, estado, tema, quién la creó y duración.
     * Quitados los joins que no aportaban columnas (gestor de la cuenta, users_cstm) y que
     * dejaban fuera las cuentas sin gestor asignado.
     */
    public function visitas(string $empresa, string $weblogin, int $year): array
    {
        return DB::connection('mysql_sugar')->select("
            SELECT m.id, DATE(m.date_start) AS fecha, m.status AS estado, m.custom_subject AS tema, m.name AS nombre,
                   NULLIF(TRIM(CONCAT_WS(' ', u.first_name, u.last_name)), '') AS creado_por,
                   m.duration_hours AS horas, m.duration_minutes AS minutos
            FROM accounts a
            INNER JOIN meetings m ON a.id = m.parent_id
            INNER JOIN accounts_cstm c ON a.id = c.id_c
            LEFT JOIN users u ON m.created_by = u.id
            WHERE m.deleted = 0
              AND c.tipo_relacion_empresarial_c = 'Cliente'
              AND c.empresaaxapta_c = ?
              AND c.inicio_sesion_c = ?
              AND m.date_start >= ? AND m.date_start < ?
            ORDER BY m.date_start DESC
        ", [$empresa, $weblogin, "$year-01-01", ($year + 1) . '-01-01']);
    }

    /** Campañas de publicidad facturadas al cliente desde 2016 (getCampanasEnviadas). */
    public function campanas(string $empresa, string $weblogin): array
    {
        return DB::connection('sqlsrv_AXDB30')->select("
            SELECT UPPER(LTRIM(RTRIM(C.CAMPAIGNNAME))) AS nombre, LTRIM(RTRIM(C.CAMPAIGNTYPEID)) AS tipo,
                   C.CAMPAIGNDATE AS fecha, SUM(L.LINEAMOUNT) AS importe
            " . self::FROM_CAMPANAS . "
              AND C.CAMPAIGNTYPEID = 'PUBLICIDAD'
            GROUP BY C.CAMPAIGNNAME, C.CAMPAIGNTYPEID, C.CAMPAIGNDATE
            ORDER BY C.CAMPAIGNDATE DESC
        ", [$empresa, $weblogin]);
    }

    /** Cuotas facturadas al cliente desde 2016, por factura (getCuotasEnviadas). */
    public function cuotas(string $empresa, string $weblogin): array
    {
        return DB::connection('sqlsrv_AXDB30')->select("
            SELECT UPPER(LTRIM(RTRIM(C.CAMPAIGNNAME))) AS nombre, LTRIM(RTRIM(C.CAMPAIGNTYPEID)) AS tipo,
                   J.INVOICEDATE AS fecha, MAX(J.INVOICEID) AS factura, SUM(L.LINEAMOUNT) AS importe
            " . self::FROM_CAMPANAS . "
              AND C.CAMPAIGNTYPEID = 'CUOTAS'
              AND C.CAMPAIGNGROUPID = 'CUOTAS'
            GROUP BY C.CAMPAIGNNAME, C.CAMPAIGNTYPEID, C.CAMPAIGNDATE, J.INVOICEDATE
            ORDER BY J.INVOICEDATE DESC
        ", [$empresa, $weblogin]);
    }

    /** Líneas de factura con campaña del cliente desde 2016. Parámetros: empresa, weblogin. */
    private const FROM_CAMPANAS = "
        FROM CUSTINVOICEJOUR J (NOLOCK)
        INNER JOIN CUSTINVOICETRANS L (NOLOCK)
            ON J.DATAAREAID = L.DATAAREAID AND J.INVOICEID = L.INVOICEID AND J.INVOICEDATE = L.INVOICEDATE
           AND J.SALESID = L.SALESID AND J.NUMBERSEQUENCEGROUP = L.NUMBERSEQUENCEGROUP
        INNER JOIN SMMCAMPAIGNTABLE C (NOLOCK) ON C.DATAAREAID = L.DATAAREAID AND C.CAMPAIGNID = L.CAMPAIGNID
        INNER JOIN CUSTTABLE CU (NOLOCK) ON J.DATAAREAID = CU.DATAAREAID AND J.INVOICEACCOUNT = CU.ACCOUNTNUM
        WHERE C.DATAAREAID = ?
          AND L.CAMPAIGNID <> ''
          AND J.INVOICEDATE >= '2016-01-01'
          AND CU.WEBLOGIN = ?";
}
