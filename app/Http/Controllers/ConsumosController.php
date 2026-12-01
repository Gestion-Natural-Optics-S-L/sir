<?php

namespace App\Http\Controllers;

use App\Models\NAT_BUDGETCLOSED;
use App\Models\PROCEDURES;
use App\Services\ConsumosLentesService;
use App\Services\ConsumosProveedorService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Cierre Comercial del cliente (antes webs/clientes/consumos/).
 *  - proveedores('facturado'): vision_global.php (menú Facturado > Proveedores, IDAJAX cglobal)
 *  - proveedores('consumido'): proveedor_consumido.php, misma vista con las funciones _EstaBono
 *    (menú Consumido > Proveedor, IDAJAX proveedor_consumido)
 *  - monturasPorColeccion(): monturasxcoleccion.php
 *  - lentesResumen() / lentesProveedor(): lentes/resumen.php y lentes/proveedor.php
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
     * Lentes Oftálmicas > Resumen: consumo del año por proveedor, con gráfica.
     * Antes consumos/lentes/resumen.php (IDAJAX cresumenlentes).
     */
    public function lentesResumen(Request $request, ConsumosLentesService $service)
    {
        [$weblogin, $year, $comun] = $this->tablaPorMeses($request, 3);
        $empresa = (string) $request->query('empresa');

        return view('consumos.lentes-resumen', $comun + [
            'proveedores' => $service->resumen($weblogin, $year, $empresa),
        ]);
    }

    /**
     * Lentes Oftálmicas > una marca: consumo mes a mes frente al año anterior.
     * Antes consumos/lentes/proveedor.php?proveedor=... (IDAJAX clentesessilor, clentesindo...).
     */
    public function lentesProveedor(Request $request, string $proveedor, ConsumosLentesService $service)
    {
        [$weblogin, $year, $comun] = $this->tablaPorMeses($request, 3);
        $empresa = (string) $request->query('empresa');

        return view('consumos.lentes-proveedor', $comun + [
            'datos' => $service->proveedor($weblogin, $year, $empresa, $proveedor),
        ]);
    }

    /**
     * Datos comunes de las tablas de importes por mes: año pedido (uno de los $numAnios
     * últimos, como en el SIR antiguo), nombres cortos de los meses y parámetros del cliente.
     */
    private function tablaPorMeses(Request $request, int $numAnios = 4): array
    {
        $weblogin = (string) $request->query('weblogin');
        $anioActual = (int) now()->year;
        $year = (int) $request->query('year', $anioActual);
        $years = range($anioActual - $numAnios + 1, $anioActual);
        if (!in_array($year, $years, true)) {
            $year = $anioActual;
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
