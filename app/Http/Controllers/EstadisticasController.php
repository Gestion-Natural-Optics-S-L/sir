<?php

namespace App\Http\Controllers;

use App\Services\EstadisticasClienteService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Estadísticas del cliente (antes webs/clientes/estadisticas/):
 *  - cliente():  estadisticas.php (IDAJAX estadisticas): ficha de la cuenta, facturación por año
 *                y evolución mensual de la cuenta.
 *  - weblogin(): estadisticas_weblogin.php (IDAJAX estadisticaweblogin): la misma ficha y, en vez
 *                de la evolución de la cuenta, los totales de todas las tiendas del weblogin.
 */
class EstadisticasController extends Controller
{
    public function __construct(private EstadisticasClienteService $service)
    {
        $this->middleware('auth');
    }

    public function cliente(Request $request)
    {
        [$empresa, $cuenta, $weblogin] = $this->parametros($request);

        return $this->vista($request, $empresa, $cuenta, $weblogin, [
            'evolucion' => $this->etiquetarMeses($this->service->evolucionMensual($empresa, 'cuenta', $cuenta)),
        ]);
    }

    public function weblogin(Request $request)
    {
        [$empresa, $cuenta, $weblogin] = $this->parametros($request);

        return $this->vista($request, $empresa, $cuenta, $weblogin, [
            'agrupacion' => [
                'tiendas'     => $this->service->tiendas($empresa, $weblogin),
                'facturacion' => $this->service->facturacionPorAnio($empresa, 'weblogin', $weblogin),
                'evolucion'   => $this->etiquetarMeses($this->service->evolucionMensual($empresa, 'weblogin', $weblogin)),
            ],
        ]);
    }

    private function vista(Request $request, string $empresa, string $cuenta, string $weblogin, array $datos)
    {
        return view('estadisticas.cliente', $datos + [
            'weblogin'    => $weblogin,
            'cliente'     => $cuenta !== '' ? $this->service->cliente($empresa, $cuenta) : null,
            'facturacion' => $cuenta !== '' ? $this->service->facturacionPorAnio($empresa, 'cuenta', $cuenta) : [],
            'evolucion'   => $datos['evolucion'] ?? null,
            'agrupacion'  => $datos['agrupacion'] ?? null,
        ]);
    }

    /** @return array{0: string, 1: string, 2: string} empresa, cuenta de AX y weblogin */
    private function parametros(Request $request): array
    {
        return [
            trim((string) $request->query('empresa')),
            trim((string) $request->query('axapta')),
            trim((string) $request->query('weblogin')),
        ];
    }

    /** Añade la etiqueta "ENE 2026" a cada mes de la evolución. */
    private function etiquetarMeses(array $meses): array
    {
        $locale = app()->getLocale();

        return array_map(fn ($m) => $m + [
            'etiqueta' => mb_strtoupper(rtrim(Carbon::create($m['anio'], $m['mes'], 1)->locale($locale)->translatedFormat('M'), '.')) . ' ' . $m['anio'],
        ], $meses);
    }
}
