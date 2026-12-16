<?php

namespace App\Http\Controllers;

use App\Models\PROCEDURES;
use App\Services\LineaNegocioService;
use App\Services\PeriodoCerrado;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Menú Negocio del cliente.
 *
 * Grado Fidelización sustituye a webs/clientes/potencial/fidelizacion.php del SIR antiguo.
 * El antiguo leía Budget_EndSales y func_Budger (tabla BUDGET), que no tienen datos desde 2016 y
 * 2018. Ahora sale de los mismos procedimientos que el bloque de fidelidad de la vista about:
 * capacidad y realizado acumulados del año hasta el mes de cierre, por familia.
 *
 * Línea Negocio sustituye a webs/clientes/estadisticas/estadisticas_ventas.php (ver LineaNegocioService).
 */
class NegocioController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function gradoFidelizacion(Request $request)
    {
        $empresa = (string) $request->query('empresa');
        $weblogin = (string) $request->query('weblogin');

        $datos = PROCEDURES::getBudgetPorFamilia($weblogin);

        $porcentaje = fn (float $valor, float $capacidad) => $capacidad > 0 ? round($valor / $capacidad * 100) : null;

        $familias = collect($datos['familias'])
            ->filter(fn ($f) => $f['capacidad'] != 0 || $f['facturado'] != 0 || $f['consumido'] != 0)
            ->map(fn ($f, $nombre) => $f + [
                'nombre'          => $nombre,
                'grado_facturado' => $porcentaje($f['facturado'], $f['capacidad']),
                'grado_consumido' => $porcentaje($f['consumido'], $f['capacidad']),
            ])
            ->sortBy('nombre')
            ->values();

        $total = [
            'capacidad' => $familias->sum('capacidad'),
            'facturado' => $familias->sum('facturado'),
            'consumido' => $familias->sum('consumido'),
        ];
        $total['grado_facturado'] = $porcentaje($total['facturado'], $total['capacidad']);
        $total['grado_consumido'] = $porcentaje($total['consumido'], $total['capacidad']);

        $periodo = $datos['ano'] && $datos['mes']
            ? Carbon::create($datos['ano'], $datos['mes'], 1)->locale(app()->getLocale())->translatedFormat('F Y')
            : null;

        return view('negocio.grado-fidelizacion', [
            'weblogin' => $weblogin,
            'familias' => $familias,
            'total'    => $total,
            'umbral'   => PROCEDURES::getUmbralFidelizacion($empresa),
            'periodo'  => $periodo,
        ]);
    }

    /** Línea Negocio: comparación del año elegido con el anterior, por línea, y detalle por meses. */
    public function lineaNegocio(Request $request, LineaNegocioService $service)
    {
        $weblogin = (string) $request->query('weblogin');
        $anioActual = (int) now()->year;
        $years = range($anioActual - 2, $anioActual);
        $periodo = PeriodoCerrado::deEmpresa((string) $request->query('empresa'));
        $year = (int) $request->query('year', $periodo->anioPorDefecto());
        if (!in_array($year, $years, true)) {
            $year = $periodo->anioPorDefecto();
        }

        $locale = app()->getLocale();
        $meses = collect(range(1, 12))
            ->mapWithKeys(fn ($m) => [$m => mb_strtoupper(rtrim(Carbon::create(2000, $m, 1)->locale($locale)->translatedFormat('M'), '.'))])
            ->all();

        $tablas = [
            $year     => $service->porMeses($weblogin, $year),
            $year - 1 => $service->porMeses($weblogin, $year - 1),
        ];
        // Los dos años se comparan hasta el mismo mes: el último cerrado
        $hastaMes = $periodo->ultimoMes($year, $service->ultimoMesConConsumo($tablas[$year]));

        return view('negocio.linea-negocio', [
            'weblogin' => $weblogin,
            'year'     => $year,
            'years'    => $years,
            'meses'    => $meses,
            'params'   => $request->only(['nombre', 'empresa', 'axapta', 'weblogin']),
            'tablas'   => $tablas,
            'hastaMes' => $hastaMes,
            'comparativa' => $service->comparar($tablas[$year], $tablas[$year - 1], $hastaMes),
            'nota'     => $service->nota(),
        ]);
    }
}
