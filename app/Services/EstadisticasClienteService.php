<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Estadísticas (estadisticas/estadisticas.php) y Estadística WebLogin
 * (estadisticas/estadisticas_weblogin.php) del SIR antiguo, con las consultas de clases/clientes.php.
 *
 * Diferencias con el antiguo:
 *  - La forma de pago sale de CUSTTABLE.PAYMTERMID (el antiguo la pedía a getInfoCliente, que no
 *    seleccionaba esa columna, y salía vacía).
 *  - Evolución mensual: el antiguo mostraba los importes desde el mes de hace 13 meses hasta hoy.
 *    Ahora son los últimos 12 meses completos frente a los mismos del año anterior.
 */
class EstadisticasClienteService
{
    private function db()
    {
        return DB::connection('sqlsrv_AXDB30');
    }

    /** Ficha del cliente (cuenta de AX), con personal asignado y límite de crédito. */
    public function cliente(string $empresa, string $cuenta): ?object
    {
        return $this->db()->selectOne("
            SELECT LTRIM(c.ACCOUNTNUM) AS Cuenta, c.NAME AS Nombre, c.ADDRESS AS Direccion, c.CITY AS Ciudad,
                   c.ZIPCODE AS CP, c.PHONE AS Telefono, c.EMAIL AS Email, c.PAYMTERMID AS FormaPago,
                   c.VATNUM AS CIF, c.MANDATORYCREDITLIMIT AS LimiteObligatorio,
                   c.CREDITRATING AS CreditoTasacion, c.CREDITMAX AS CreditoMaximo,
                   p.NAME AS Asesor, p1.NAME AS Telemarketing, p2.NAME AS Cs, p3.NAME AS Producto, p4.NAME AS GestorCuenta
            FROM CUSTTABLE c (nolock)
            LEFT JOIN EMPLTABLE p  (nolock) ON c.EMPLINT = p.EMPLID AND p.DATAAREAID = 'vir'
            LEFT JOIN EMPLTABLE p1 (nolock) ON c.EMPLEXT = p1.EMPLID AND p1.DATAAREAID = 'vir'
            LEFT JOIN EMPLTABLE p2 (nolock) ON c.EMPLPRINCIPAL = p2.EMPLID AND p2.DATAAREAID = 'vir'
            LEFT JOIN EMPLTABLE p3 (nolock) ON c.EMPLPRODUCT = p3.EMPLID AND p3.DATAAREAID = 'vir'
            LEFT JOIN EMPLTABLE p4 (nolock) ON c.EMPLCM = p4.EMPLID AND p4.DATAAREAID = 'vir'
            WHERE c.DATAAREAID = ? AND LTRIM(c.ACCOUNTNUM) = ?
        ", [$empresa, $cuenta]);
    }

    /**
     * Facturación (impuestos incluidos) por año, desde hace 3 años, de una cuenta o de todas las
     * tiendas de un weblogin.
     *
     * @return array<int, float> año => importe
     */
    public function facturacionPorAnio(string $empresa, string $campo, string $valor): array
    {
        $filtro = $campo === 'weblogin' ? 'c.WEBLOGIN = ?' : 'LTRIM(j.INVOICEACCOUNT) = ?';

        return collect($this->db()->select("
            SELECT YEAR(j.INVOICEDATE) AS Anio, SUM(j.INVOICEAMOUNT) AS Importe
            FROM CUSTINVOICEJOUR j (nolock)
            INNER JOIN CUSTTABLE c (nolock) ON j.DATAAREAID = c.DATAAREAID AND j.INVOICEACCOUNT = c.ACCOUNTNUM
            WHERE j.DATAAREAID = ? AND YEAR(j.INVOICEDATE) >= YEAR(GETDATE()) - 3 AND $filtro
            GROUP BY YEAR(j.INVOICEDATE)
            ORDER BY YEAR(j.INVOICEDATE)
        ", [$empresa, $valor]))->mapWithKeys(fn ($r) => [(int) $r->Anio => (float) $r->Importe])->all();
    }

    /**
     * Facturación por mes de los últimos 24 meses completos (sin intercompañía), de una cuenta o
     * de todas las tiendas de un weblogin.
     *
     * @return array<int, array{anio: int, mes: int, importe: float}>
     */
    public function evolucionMensual(string $empresa, string $campo, string $valor): array
    {
        $filtro = $campo === 'weblogin' ? 'ct.WEBLOGIN = ?' : 'LTRIM(ct.ACCOUNTNUM) = ?';

        return array_map(fn ($r) => [
            'anio'    => (int) $r->Anio,
            'mes'     => (int) $r->Mes,
            'importe' => (float) $r->Importe,
        ], $this->db()->select("
            SELECT YEAR(c.INVOICEDATE) AS Anio, MONTH(c.INVOICEDATE) AS Mes, SUM(c.INVOICEAMOUNT) AS Importe
            FROM CUSTINVOICEJOUR c (nolock)
            INNER JOIN CUSTTABLE ct (nolock) ON ct.ACCOUNTNUM = c.INVOICEACCOUNT AND ct.DATAAREAID = c.DATAAREAID
            WHERE c.DATAAREAID = ?
              AND c.INVOICEDATE >= DATEADD(mm, DATEDIFF(mm, 0, GETDATE()) - 24, 0)
              AND c.INVOICEDATE < DATEADD(mm, DATEDIFF(mm, 0, GETDATE()), 0)
              AND c.INTERCOMPANYCOMPANYID = ''
              AND $filtro
            GROUP BY YEAR(c.INVOICEDATE), MONTH(c.INVOICEDATE)
            ORDER BY YEAR(c.INVOICEDATE), MONTH(c.INVOICEDATE)
        ", [$empresa, $valor]));
    }

    /**
     * Compara los últimos 12 meses completos de evolucionMensual() con los mismos meses del año
     * anterior. Las claves de las filas son "2026-11"; sin facturas en los 24 meses no hay filas.
     */
    public function compararUltimos12(array $meses, CarbonInterface $hoy): array
    {
        $importes = [];
        foreach ($meses as $m) {
            $importes[sprintf('%04d-%02d', $m['anio'], $m['mes'])] = $m['importe'];
        }

        $actual = [];
        $anterior = [];
        $hayDatos = false;
        for ($i = 12; $i >= 1; $i--) {
            $mes = $hoy->copy()->startOfMonth()->subMonths($i);
            $clave = $mes->format('Y-m');
            $claveAnterior = $mes->copy()->subYear()->format('Y-m');
            $hayDatos = $hayDatos || isset($importes[$clave]) || isset($importes[$claveAnterior]);
            $actual[$clave] = $importes[$clave] ?? 0.0;
            $anterior[$clave] = $importes[$claveAnterior] ?? 0.0;
        }

        return $hayDatos ? Comparativa::crear($actual, $anterior) : Comparativa::crear([], []);
    }

    /** Tiendas (cuentas) del weblogin. */
    public function tiendas(string $empresa, string $weblogin): array
    {
        return $this->db()->select('
            SELECT LTRIM(ACCOUNTNUM) AS Cuenta, NAME AS Nombre, ADDRESS AS Direccion, CITY AS Ciudad
            FROM CUSTTABLE (nolock)
            WHERE DATAAREAID = ? AND WEBLOGIN = ?
            ORDER BY ACCOUNTNUM
        ', [$empresa, $weblogin]);
    }
}
