<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Línea Negocio (antes webs/clientes/estadisticas/estadisticas_ventas.php, IDAJAX estadisventas1).
 *
 * El SIR antiguo (Estadistica::getEstadisticasClienteLineaNegocio) sumaba EurosRealAct de
 * func_Budger por Nat_Basics_Agrupa.agrup3 (niveles 6 y 801-805), pero func_Budger no tiene
 * consumos desde 2018. Ahora cada línea sale de las funciones func_SIR_* vigentes, las mismas que
 * Facturado > Proveedores, así que los importes cuadran con esa página.
 *
 * Diferencia con el antiguo: solo están las 5 líneas que tienen función (las de los niveles
 * 801-805). BIENES / EQUIPOS, FORMACION, MOBILIARIO, PUBLICIDAD, TRANSPORTES y OTROS no tienen
 * fuente actual.
 */
class LineaNegocioService
{
    /** Línea (clave de traducción client.business_line_*) => funciones que se suman */
    public const LINEAS = [
        'lentes'        => ['func_SIR_CRISTALES'],
        'monturas'      => ['func_SIR_MONTURAS'],
        'contactologia' => ['func_SIR_LCONTACTO', 'func_SIR_LIQUIDOS'],
        'audiologia'    => ['func_SIR_AUDIOLOGIA'],
        'complementos'  => ['func_SIR_COMPLEMENTOS'],
    ];

    /**
     * Importe por línea y mes de un año. Solo las líneas con algún importe.
     *
     * @return array<string, array{meses: array<int, float>, total: float}>
     */
    public function porMeses(string $weblogin, int $year): array
    {
        $partes = [];
        $bindings = [];
        // Las claves y los nombres de función salen de LINEAS, nunca de la petición
        foreach (self::LINEAS as $linea => $funciones) {
            foreach ($funciones as $funcion) {
                $partes[] = "SELECT '$linea' AS Linea, Mes, RealizadoActual FROM dbo.$funcion(?, ?)";
                array_push($bindings, $weblogin, $year);
            }
        }

        $rows = DB::connection('sqlsrv_AXDB30')->select('
            SELECT Linea, Mes, SUM(RealizadoActual) AS Importe
            FROM (' . implode(' UNION ALL ', $partes) . ') f
            GROUP BY Linea, Mes
        ', $bindings);

        $lineas = [];
        foreach (array_keys(self::LINEAS) as $linea) {
            $lineas[$linea] = ['meses' => array_fill(1, 12, 0.0), 'total' => 0.0];
        }
        foreach ($rows as $r) {
            $mes = (int) $r->Mes;
            if ($mes >= 1 && $mes <= 12) {
                $lineas[$r->Linea]['meses'][$mes] += (float) $r->Importe;
                $lineas[$r->Linea]['total'] += (float) $r->Importe;
            }
        }

        return array_filter($lineas, fn ($l) => round($l['total'], 2) != 0);
    }

    /** Último mes con importe en un año de porMeses(); 0 si no hay ninguno. */
    public function ultimoMesConConsumo(array $lineas): int
    {
        $meses = array_map(fn ($l) => array_keys(array_filter($l['meses'], fn ($v) => round($v, 2) != 0)), $lineas);

        return max([0, ...array_merge(...array_values($meses))]);
    }

    /**
     * Compara dos años de porMeses() de enero a $hastaMes, por línea y en total (ver Comparativa).
     */
    public function comparar(array $actual, array $anterior, int $hastaMes): array
    {
        $lineas = array_filter(array_keys(self::LINEAS), fn ($l) => isset($actual[$l]) || isset($anterior[$l]));
        $aFecha = fn (array $anio) => array_combine($lineas, array_map(
            fn ($l) => (float) array_sum(array_slice($anio[$l]['meses'] ?? [], 0, $hastaMes)),
            $lineas
        ));

        return Comparativa::crear($aFecha($actual), $aFecha($anterior));
    }

    /** Nota explicativa de la página (Nat_Sir_Faq 10: diferencia total factura vs consumos). */
    public function nota(): ?array
    {
        $faq = DB::connection('sqlsrv_AXDB30')->table('Nat_Sir_Faq')->where('IDFAQ', 10)->first();

        return $faq ? ['pregunta' => $faq->QUESTION, 'respuesta' => $faq->ANSWER] : null;
    }
}
