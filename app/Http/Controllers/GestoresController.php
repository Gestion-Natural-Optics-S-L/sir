<?php

namespace App\Http\Controllers;

use App\Services\GestoresService;
use Illuminate\Http\Request;

/**
 * Menú Gestores del cliente: "Información para Gestor Personal" (antes webs/clientes/gestores/).
 *  - info-tiendas: resumengestores0.php (gestores1): rutas, fichas de Synergy y Power BI y gestiones del CRM.
 *  - resumen:      resumengestores.php (gestores2, gestores3 y gestores de red): rutas, gestiones
 *                  del CRM y campañas y cuotas facturadas.
 */
class GestoresController extends Controller
{
    public const VISTAS = ['info-tiendas', 'resumen'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function show(Request $request, string $vista, GestoresService $service)
    {
        $empresa = (string) $request->query('empresa');
        $weblogin = (string) $request->query('weblogin');
        $infoTiendas = $vista === 'info-tiendas';

        return view('gestores.show', [
            'vista'       => $vista,
            'weblogin'    => $weblogin,
            'nombre'      => (string) $request->query('nombre'),
            'rutas'       => $service->rutas($empresa, $weblogin),
            'fichas'      => $infoTiendas ? $service->fichas($weblogin) : null,
            'seguimiento' => $this->crm(fn () => $service->gestionesSeguimiento($weblogin)),
            'abiertas'    => $this->crm(fn () => $service->gestionesAbiertas($weblogin)),
            'campanas'    => $infoTiendas ? null : $service->campanas($empresa, $weblogin),
            'cuotas'      => $infoTiendas ? null : $service->cuotas($empresa, $weblogin),
        ]);
    }

    /**
     * Visitas Comercial (gestores4): reuniones del CRM del cliente en el año elegido
     * (año actual y anterior, como los botones del antiguo webs/gestores/visitas.php).
     */
    public function visitas(Request $request, GestoresService $service)
    {
        $empresa = (string) $request->query('empresa');
        $weblogin = (string) $request->query('weblogin');
        $anioActual = (int) now()->year;
        $years = [$anioActual - 1, $anioActual];
        $year = (int) $request->query('year', $anioActual);
        if (!in_array($year, $years, true)) {
            $year = $anioActual;
        }

        return view('gestores.visitas', [
            'weblogin' => $weblogin,
            'year'     => $year,
            'years'    => $years,
            'params'   => $request->only(['nombre', 'empresa', 'axapta', 'weblogin']),
            'visitas'  => $this->crm(fn () => $service->visitas($empresa, $weblogin, $year)),
        ]);
    }

    /** El CRM ya ha fallado en esta petición: no se vuelve a esperar a la conexión. */
    private bool $crmCaido = false;

    /** Consulta al CRM; null si no se puede conectar, para que el resto de la página se vea. */
    private function crm(callable $consulta): ?array
    {
        if ($this->crmCaido) {
            return null;
        }

        try {
            return $consulta();
        } catch (\Throwable $e) {
            report($e);
            $this->crmCaido = true;
            return null;
        }
    }
}
