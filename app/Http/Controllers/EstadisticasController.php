<?php

namespace App\Http\Controllers;

use App\Services\EstadisticasClienteService;
use Illuminate\Http\Request;

/**
 * Estadísticas del cliente (antes webs/clientes/estadisticas/):
 *  - cliente():  estadisticas.php (IDAJAX estadisticas): ficha de la cuenta, facturación por año
 *                y evolución mensual de la cuenta.
 *  - weblogin(): estadisticas_weblogin.php (IDAJAX estadisticaweblogin): la misma ficha, con la
 *                evolución y la facturación de todas las tiendas del weblogin.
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
            'comparativa' => $this->evolucion($empresa, 'cuenta', $cuenta),
        ]);
    }

    public function weblogin(Request $request)
    {
        [$empresa, $cuenta, $weblogin] = $this->parametros($request);

        return $this->vista($request, $empresa, $cuenta, $weblogin, [
            'comparativa' => $this->evolucion($empresa, 'weblogin', $weblogin),
            'agrupacion' => [
                'tiendas'     => $this->service->tiendas($empresa, $weblogin),
                'facturacion' => $this->service->facturacionPorAnio($empresa, 'weblogin', $weblogin),
            ],
        ]);
    }

    private function vista(Request $request, string $empresa, string $cuenta, string $weblogin, array $datos)
    {
        return view('estadisticas.cliente', $datos + [
            'weblogin'    => $weblogin,
            'cliente'     => $cuenta !== '' ? $this->service->cliente($empresa, $cuenta) : null,
            'facturacion' => $cuenta !== '' ? $this->service->facturacionPorAnio($empresa, 'cuenta', $cuenta) : [],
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

    /** Últimos 12 meses completos frente a los 12 anteriores. */
    private function evolucion(string $empresa, string $campo, string $valor): array
    {
        return $this->service->compararUltimos12($this->service->evolucionMensual($empresa, $campo, $valor), now());
    }
}
