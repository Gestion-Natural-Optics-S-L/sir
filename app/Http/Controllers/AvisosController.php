<?php

namespace App\Http\Controllers;

use App\Services\AvisosService;
use Illuminate\Http\Request;

/**
 * Avisos y Alertas del cliente (antes webs/clientes/avisos/).
 *  - actuales(): actuales.php (avisos2), avisos no leídos por tipo. Sin el botón "Leído".
 *  - historico(): Histórico Avisos (avisos1). El antiguo historico_avisos.php mostraba los
 *    albaranes; aquí salen todos los avisos del cliente (ver AvisosService::historico).
 */
class AvisosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function actuales(Request $request, AvisosService $service)
    {
        $weblogin = (string) $request->query('weblogin');
        $tipos = $service->tipos();

        // Tipo elegido; si no hay o no es válido, el de orden 1 (Sell-Out), como el antiguo
        $tipo = collect($tipos)->firstWhere('tipo', (string) $request->query('tipo'))
            ?? collect($tipos)->firstWhere('orden', 1)
            ?? ($tipos[0] ?? null);

        return view('avisos.actuales', [
            'weblogin' => $weblogin,
            'tipos'    => $tipos,
            'tipo'     => $tipo,
            'params'   => $request->only(['nombre', 'empresa', 'axapta', 'weblogin']),
            'avisos'   => $tipo ? $service->actuales($weblogin, $tipo->tipo) : [],
        ]);
    }

    public function historico(Request $request, AvisosService $service)
    {
        $empresa = (string) $request->query('empresa');
        $weblogin = (string) $request->query('weblogin');

        return view('avisos.historico', [
            'weblogin' => $weblogin,
            'avisos'   => $service->historico($empresa, $weblogin),
        ]);
    }
}
