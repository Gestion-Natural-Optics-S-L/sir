<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Avisos y Alertas > Actuales (antes webs/clientes/avisos/actuales.php y descripcion_aviso_actual.php,
 * consultas de clases/avisos.php).
 *
 * Un aviso es una fila de Nat_NoteTable (interfaz 3 = SIR) y su estado está en Nat_NoteLine:
 * 1 = no leído, 2 = leído. Como en el antiguo, solo se listan los que tienen una línea con estado 1.
 * Nat_NoteLine está vacía desde hace años, así que hoy la lista sale vacía para todos los clientes.
 *
 * No se migra el botón "Leído" (avisos_leidos.php / Avisos::updateAvisosSellOut): insertaba en
 * NAT_NOTELINE, una tabla de Axapta, calculando el RECID con MAX(RECID) + 1.
 */
class AvisosService
{
    /** Pestañas: tipos de aviso visibles en el SIR, en el orden del antiguo (getTiposAvisos). */
    public function tipos(): array
    {
        return DB::connection('sqlsrv_AXDB30')->select("
            SELECT LTRIM(RTRIM(NAT_NOTETYPEORIG)) AS tipo, LTRIM(RTRIM(NAME)) AS nombre, ORDERINSIR AS orden
            FROM Nat_NoteTypeTable
            WHERE VISIBLE = 1
            ORDER BY ORDERINSIR DESC
        ");
    }

    /**
     * Avisos no leídos del cliente de un tipo (getAvisosActuales), con su descripción
     * (lo que mostraba descripcion_aviso_actual.php al pulsar uno).
     */
    public function actuales(string $weblogin, string $tipo): array
    {
        return DB::connection('sqlsrv_AXDB30')->select("
            SELECT t.IDNOTIFICATION AS id, t.SUBJECT AS titulo, t.DESCRIPTION AS descripcion,
                   LTRIM(RTRIM(e.NAME)) AS emisor, t.CREATEDDATE AS fecha
            FROM Nat_NoteTable AS t WITH (NOLOCK)
            INNER JOIN Nat_NoteLine AS l WITH (NOLOCK) ON t.IDNOTIFICATION = l.IDNOTIFICATION
            INNER JOIN EMPLTABLE AS e WITH (NOLOCK) ON t.FROMEMPL = e.EMPLID AND e.DATAAREAID = 'vir'
            WHERE l.STATUSNOTIFICATION = 1
              AND t.WEBLOGIN = ?
              AND t.NAT_NOTETYPEORIG = ?
              AND t.INTERFACETYPE = 3
            ORDER BY t.IDNOTIFICATION DESC
        ", [$weblogin, $tipo]);
    }

    /**
     * Histórico Avisos (avisos1): todos los avisos del cliente, de cualquier tipo y estado.
     * El antiguo (historico_avisos.php) estaba a medio hacer y mostraba los albaranes, y
     * clases/avisos.php no tenía consulta de histórico. Se usa el mismo filtro que el contador
     * de avisos de la ficha del cliente (CUSTTABLE::getAvisos: weblogin, empresa y no ocultos),
     * para que las dos cifras cuadren. Estado: el último de Nat_NoteLine (1 = no leído,
     * 2 = leído) o null si el aviso no tiene línea.
     */
    public function historico(string $empresa, string $weblogin): array
    {
        return DB::connection('sqlsrv_AXDB30')->select("
            SELECT t.IDNOTIFICATION AS id, t.SUBJECT AS titulo, t.DESCRIPTION AS descripcion,
                   COALESCE(NULLIF(LTRIM(RTRIM(tt.NAME)), ''), NULLIF(LTRIM(RTRIM(t.NAT_NOTETYPEORIG)), '')) AS tipo,
                   COALESCE(LTRIM(RTRIM(e.NAME)), LTRIM(RTRIM(t.FROMEMPL))) AS emisor,
                   COALESCE(t.CREATEDDATE, t.TRANSDATE) AS fecha,
                   (SELECT TOP 1 l.STATUSNOTIFICATION FROM Nat_NoteLine AS l WITH (NOLOCK)
                     WHERE l.IDNOTIFICATION = t.IDNOTIFICATION
                     ORDER BY l.CREATEDDATE DESC, l.CREATEDTIME DESC, l.RECID DESC) AS estado
            FROM Nat_NoteTable AS t WITH (NOLOCK)
            LEFT JOIN Nat_NoteTypeTable AS tt WITH (NOLOCK) ON tt.NAT_NOTETYPEORIG = t.NAT_NOTETYPEORIG
            LEFT JOIN EMPLTABLE AS e WITH (NOLOCK) ON t.FROMEMPL = e.EMPLID AND e.DATAAREAID = 'vir'
            WHERE t.WEBLOGIN = ?
              AND t.EMPRESA = ?
              AND t.HIDEN <> 1
            ORDER BY COALESCE(t.CREATEDDATE, t.TRANSDATE) DESC, t.IDNOTIFICATION DESC
        ", [$weblogin, $empresa]);
    }
}
