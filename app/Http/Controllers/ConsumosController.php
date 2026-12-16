<?php

namespace App\Http\Controllers;

use App\Models\NAT_BUDGETCLOSED;
use App\Models\PROCEDURES;
use App\Services\ConsumosFamiliaService;
use App\Services\ConsumosProveedorService;
use App\Services\PeriodoCerrado;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Cierre Comercial del cliente (antes webs/clientes/consumos/).
 *  - proveedores('facturado'): vision_global.php (menú Facturado > Proveedores, IDAJAX cglobal)
 *  - proveedores('consumido'): proveedor_consumido.php, misma vista con las funciones _EstaBono
 *    (menú Consumido > Proveedor, IDAJAX proveedor_consumido)
 *  - monturasPorColeccion(): monturasxcoleccion.php
 *  - familiaResumen() / familiaProveedor(): resumen.php y proveedor.php de lentes/, gafas/,
 *    contactologia/ y audio/
 *  - gafasAgrupaciones(): gafas/resumen_tipo.php y gafas/typoframes.php
 *  - visionGeneralFacturado(): vision_proveedor.php
 *  - visionGeneralConsumido(): vision_global_consumido.php
 */
class ConsumosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function proveedores(Request $request, string $origen, ConsumosProveedorService $service)
    {
        [$weblogin, $year, $comun] = $this->tablaPorMeses($request);

        return view('consumos.proveedores', $service->vision($weblogin, $year, $origen) + $comun + [
            'origen'       => $origen,
            'titulo'       => __('client.supplier_view'),
            'ruta'         => ['consumos.proveedores', ['origen' => $origen]],
            'totalGeneral' => true,
        ]);
    }

    /**
     * Monturas facturadas por proveedor y colección. Antes monturasxcoleccion.php
     * (menú Cierre Comercial > Monturas x Coleccion, IDAJAX monturasxcoleccion).
     */
    public function monturasPorColeccion(Request $request, ConsumosProveedorService $service)
    {
        [$weblogin, $year, $comun] = $this->tablaPorMeses($request);

        return view('consumos.proveedores', $service->monturasPorColeccion($weblogin, $year) + $comun + [
            'origen'       => 'facturado',
            'titulo'       => __('client.frames_by_collection'),
            'ruta'         => ['consumos.monturas_coleccion', []],
            'totalGeneral' => false,
        ]);
    }

    /**
     * Lentes Oftálmicas / Gafas > Resumen: consumo del año por proveedor, con gráfica.
     * Antes consumos/lentes/resumen.php (cresumenlentes) y consumos/gafas/resumen.php (cresumgafas).
     */
    public function familiaResumen(Request $request, string $familia, ConsumosFamiliaService $service)
    {
        $empresa = (string) $request->query('empresa');
        $periodo = PeriodoCerrado::deEmpresa($empresa);
        [$weblogin, $year, $comun] = $this->tablaPorMeses($request, 3, $periodo->anioPorDefecto());

        return view('consumos.familia-resumen', $comun + $service->resumen($familia, $weblogin, $year, $empresa, $periodo) + [
            'familia' => $familia,
        ]);
    }

    /**
     * Lentes Oftálmicas / Gafas > una marca: consumo mes a mes frente al año anterior.
     * Antes consumos/lentes/proveedor.php y consumos/gafas/proveedor.php (?proveedor=...).
     */
    public function familiaProveedor(Request $request, string $familia, string $proveedor, ConsumosFamiliaService $service)
    {
        [$weblogin, $year, $comun] = $this->tablaPorMeses($request, 3);
        $empresa = (string) $request->query('empresa');

        return view('consumos.familia-proveedor', $comun + [
            'familia' => $familia,
            'datos'   => $service->proveedor($familia, $weblogin, $year, $empresa, $proveedor),
        ]);
    }

    /**
     * Gafas > PP / MDE / MARCAS: importe por agrupación de monturas y mes frente al año anterior.
     * Sustituye a consumos/gafas/resumen_tipo.php (cresumtipo, red) y gafas/typoframes.php
     * (cresumentypoframes, nsl), que leían BUDGET o estaban a medio hacer.
     */
    public function gafasAgrupaciones(Request $request, ConsumosFamiliaService $service)
    {
        [$weblogin, $year, $comun] = $this->tablaPorMeses($request, 3);
        $empresa = (string) $request->query('empresa');

        return view('consumos.gafas-agrupaciones', $comun + [
            'datos' => $service->agrupacionesGafas($weblogin, $year, $empresa),
        ]);
    }

    /**
     * Datos comunes de las tablas de importes por mes: año pedido (uno de los $numAnios
     * últimos, como en el SIR antiguo; si no se pide, $anioPorDefecto o el actual), nombres cortos de los meses y parámetros del cliente.
     */
    private function tablaPorMeses(Request $request, int $numAnios = 4, ?int $anioPorDefecto = null): array
    {
        $weblogin = (string) $request->query('weblogin');
        $anioActual = (int) now()->year;
        $anioPorDefecto ??= $anioActual;
        $year = (int) $request->query('year', $anioPorDefecto);
        $years = range($anioActual - $numAnios + 1, $anioActual);
        if (!in_array($year, $years, true)) {
            $year = $anioPorDefecto;
        }

        $locale = app()->getLocale();
        $meses = collect(range(1, 12))
            ->mapWithKeys(fn ($m) => [$m => mb_strtoupper(rtrim(Carbon::create(2000, $m, 1)->locale($locale)->translatedFormat('M'), '.'))])
            ->all();

        return [$weblogin, $year, [
            'weblogin' => $weblogin,
            'year'     => $year,
            'years'    => $years,
            'meses'    => $meses,
            'params'   => $request->only(['nombre', 'empresa', 'axapta', 'weblogin']),
        ]];
    }

    /**
     * Visión global de facturado por familia: neto de los 3 últimos años, capacidad y
     * variación respecto a los dos años anteriores, más una tabla aparte de maquinaria.
     * Antes vision_proveedor.php (menú Facturado > Vision Global, IDAJAX consumoscpt).
     */
    public function visionGeneralFacturado(Request $request)
    {
        $empresa = (string) $request->query('empresa');
        $weblogin = (string) $request->query('weblogin');

        // Sobre el valor absoluto de la base, para que con netos negativos (abonos) el signo del %
        // sea el de la diferencia
        $variacion = fn (float $actual, float $base) => $base != 0 ? ($actual - $base) / abs($base) * 100 : null;

        $preparar = function (array $rows) use ($variacion) {
            $filas = collect($rows)->map(fn ($r) => [
                'familia'      => trim($r->AGRUPFAM),
                'neto_ant_ant' => (float) $r->RealizadoAnteriorAnterior,
                'neto_ant'     => (float) $r->RealizadoAnterior,
                'neto'         => (float) $r->RealizadoActual,
                'capacidad'    => (float) $r->Potencial,
            ]);

            $total = [];
            foreach (['neto_ant_ant', 'neto_ant', 'neto', 'capacidad'] as $campo) {
                $total[$campo] = $filas->sum($campo);
            }

            $conVariacion = fn ($f) => $f + [
                'dif_ant_ant' => $f['neto'] - $f['neto_ant_ant'],
                'pct_ant_ant' => $variacion($f['neto'], $f['neto_ant_ant']),
                'dif_ant'     => $f['neto'] - $f['neto_ant'],
                'pct_ant'     => $variacion($f['neto'], $f['neto_ant']),
            ];

            return ['filas' => $filas->map($conVariacion), 'total' => $conVariacion($total)];
        };

        $cierre = NAT_BUDGETCLOSED::getFechaCierre($empresa) ?? now()->subMonth();

        return view('consumos.vision-general-facturado', [
            'weblogin'   => $weblogin,
            'general'    => $preparar(PROCEDURES::getBudgetSir($weblogin)),
            'maquinaria' => $preparar(PROCEDURES::getBudgetSir($weblogin, true)),
            'year'       => $cierre->year,
            'periodo'    => $cierre->locale(app()->getLocale())->translatedFormat('F Y'),
        ]);
    }

    /**
     * Visión global de consumido por familia: presupuesto, neto de los 3 últimos años y capacidad,
     * acumulados hasta el mes de cierre. Antes vision_global_consumido.php
     * (menú Consumido > Vision General, IDAJAX vision_general_consumido).
     */
    public function visionGeneralConsumido(Request $request)
    {
        $empresa = (string) $request->query('empresa');
        $weblogin = (string) $request->query('weblogin');

        // Desviación respecto al presupuesto en %; sin presupuesto no se puede calcular
        $vsPpto = fn (float $real, float $ppto) => $ppto != 0 ? ($real - $ppto) / $ppto * 100 : null;

        $filas = collect(PROCEDURES::getBudgetSirEstaBono($weblogin))->map(fn ($r) => [
            'familia'      => trim($r->AGRUPFAM),
            'ppto'         => (float) $r->Presupost,
            'neto_ant_ant' => (float) $r->RealizadoAnteriorAnterior,
            'neto_ant'     => (float) $r->RealizadoAnterior,
            'neto'         => (float) $r->RealizadoActual,
            'capacidad'    => (float) $r->Potencial,
            'ano'          => (int) $r->Ano,
        ])->map(fn ($f) => $f + [
            'diferencia' => $f['neto'] - $f['ppto'],
            'porcentaje' => $vsPpto($f['neto'], $f['ppto']),
        ]);

        $total = [];
        foreach (['ppto', 'neto_ant_ant', 'neto_ant', 'neto', 'capacidad', 'diferencia'] as $campo) {
            $total[$campo] = $filas->sum($campo);
        }
        $total['porcentaje'] = $vsPpto($total['neto'], $total['ppto']);

        $mes = NAT_BUDGETCLOSED::getMesCalculo($empresa);

        return view('consumos.vision-general', [
            'weblogin' => $weblogin,
            'filas'    => $filas,
            'total'    => $total,
            'year'     => $filas->first()['ano'] ?? (int) now()->year,
            'mes'      => Carbon::create(2000, $mes, 1)->locale(app()->getLocale())->translatedFormat('F'),
        ]);
    }
}
