<?php

namespace App\Http\Controllers;

use App\Mail\PlanAmigoActualizado;
use App\Models\NAT_CONTRATOSTABLE;
use App\Services\PlanAmigoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Menú Fidelización del cliente (antes webs/clientes/fidelizacion/).
 *  - contratos():   contratos.php
 *  - compromisos(): detalle_contrato.php
 *  - planAmigo():   planamigo.php
 *  - planAmigoGuardar(): actualizar_plan_amigo.php
 */
class FidelizacionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Contratos del cliente en tres bloques (facturación, del grupo y terceros): todos los
     * tipos de contrato de la empresa, marcando los que el cliente tiene vigentes.
     */
    public function contratos(Request $request)
    {
        return view('fidelizacion.contratos', [
            'weblogin' => (string) $request->query('weblogin'),
            'bloques'  => NAT_CONTRATOSTABLE::getContratosPorOrigen(
                (string) $request->query('axapta'),
                (string) $request->query('empresa')
            ),
        ]);
    }

    /** Compromisos: detalle de los contratos del cliente visible en el SIR. */
    public function compromisos(Request $request)
    {
        $weblogin = (string) $request->query('weblogin');

        return view('fidelizacion.compromisos', [
            'weblogin'    => $weblogin,
            'compromisos' => NAT_CONTRATOSTABLE::getCompromisos($weblogin, (string) $request->query('empresa')),
        ]);
    }

    /**
     * Plan Fidelización. Como el antiguo, según el cliente muestra:
     *  - nsl:                 Natural Invierte (iframe), con selector de año.
     *  - grupo estadístico 33: Cuenta back de VIA (iframe), con selector de año.
     *  - resto (red):          PDFs del Plan Amigo y el detalle del año (tramos, elección y
     *                          liquidaciones), leído de tienda.naturaloptics.com por PlanAmigoService.
     */
    public function planAmigo(Request $request, PlanAmigoService $planAmigo)
    {
        $empresa = (string) $request->query('empresa');
        $weblogin = (string) $request->query('weblogin');
        $axapta = trim((string) $request->query('axapta'));
        $anioActual = (int) now()->year;
        $year = (int) $request->query('year', $anioActual);

        $config = config('sir_menu.plan_amigo');

        if ($empresa === 'nsl') {
            $tipo = 'natural_invierte';
            $years = range($anioActual, $anioActual - 7);
            $url = fn (int $y) => $config['natural_invierte'] . '?' . http_build_query([
                'sir' => 1, 'tipo_informe' => 'ni', 'empresa' => 'nsl',
                'id_axapta' => $axapta, 'weblogin' => $weblogin, 'year' => $y,
            ]);
        } elseif ($this->esVia($empresa, $axapta)) {
            $tipo = 'via';
            $years = range($anioActual, $anioActual - 2);
            $url = fn (int $y) => $config['via'] . '?' . http_build_query([
                'sir' => 1, 'tipo_informe' => 'cb', 'empresa' => 'via', 'weblogin' => $weblogin, 'year' => $y,
            ]);
        } else {
            $tipo = 'red';
            $years = range($anioActual - 2, $anioActual);
            $url = fn (int $y) => $config['red'] . '?' . http_build_query([
                'sir' => 1, 'tipo_informe' => 'ni', 'empresa' => 'red', 'idaxapta' => $weblogin, 'year' => $y,
            ]);
        }

        if (!in_array($year, $years, true)) {
            $year = $anioActual;
        }

        return view('fidelizacion.plan-amigo', [
            'weblogin' => $weblogin,
            'tipo'     => $tipo,
            'year'     => $year,
            'years'    => $tipo === 'red' ? $years : array_reverse($years),
            'url'      => $url($year),
            'pdfs'     => $config['pdfs'],
            'plan'     => match ($tipo) {
                'red'              => $planAmigo->red($weblogin, $year),
                'natural_invierte' => $planAmigo->naturalInvierte($weblogin, $axapta, $year),
                default            => null,
            },
            'params'   => $request->only(['nombre', 'empresa', 'axapta', 'weblogin']),
        ]);
    }

    /**
     * Guarda cómo usará el cliente el Plan Amigo del año (antes actualizar_plan_amigo.php):
     * metálico (transferir abono en cuenta) o producto y servicios (una o varias opciones).
     * Solo para clientes de red y mientras la tienda no marque el año como cerrado.
     */
    public function planAmigoGuardar(Request $request, PlanAmigoService $planAmigo)
    {
        $anioActual = (int) now()->year;
        $datos = $request->validate([
            'empresa'    => ['required', 'string', 'not_in:nsl'],
            'weblogin'   => ['required', 'string', 'max:30'],
            'axapta'     => ['required', 'string', 'max:30'],
            'nombre'     => ['nullable', 'string'],
            'year'       => ['required', 'integer', 'between:' . ($anioActual - 2) . ',' . $anioActual],
            'forma'      => ['required', 'in:metalico,producto'],
            'abono'      => ['exclude_unless:forma,metalico', 'accepted'],
            'opciones'   => ['exclude_unless:forma,producto', 'required', 'array', 'min:1'],
            'opciones.*' => ['in:' . implode(',', array_keys(PlanAmigoService::OPCIONES_PRODUCTO))],
            'notas'      => ['nullable', 'string', 'max:1000'],
        ], [
            'abono.accepted'    => __('client.friend_plan_choose_transfer'),
            'opciones.required' => __('client.friend_plan_choose_product'),
            'opciones.min'      => __('client.friend_plan_choose_product'),
        ]);

        $weblogin = $datos['weblogin'];
        $axapta = trim($datos['axapta']);
        $year = (int) $datos['year'];
        $volver = redirect()->route('fidelizacion.plan_amigo', $request->only(['nombre', 'empresa', 'axapta', 'weblogin', 'year']));

        abort_if($this->esVia($datos['empresa'], $axapta), 404);

        // Grupo de rappel y año cerrado, recién leídos de la tienda (sin la caché de la página)
        Cache::forget("plan_amigo:red:$weblogin:$year");
        $plan = $planAmigo->red($weblogin, $year);

        if ($plan === null) {
            return $volver->withInput()->with('pa_error', __('client.report_not_available'));
        }
        if ($plan['eleccion']['cerrado']) {
            return $volver->with('pa_error', __('client.friend_plan_closed_error'));
        }
        if (!isset(PlanAmigoService::TIPOS_RAPPEL[$plan['grupo_rappel']])) {
            return $volver->withInput()->with('pa_error', __('client.friend_plan_no_rappel_group'));
        }

        $eleccion = [
            'metalico' => $datos['forma'] === 'metalico',
            'opciones' => array_values(array_unique($datos['opciones'] ?? [])),
            'notas'    => trim((string) ($datos['notas'] ?? '')),
        ];

        try {
            $tipo = $planAmigo->guardar($weblogin, $year, $plan['grupo_rappel'], $eleccion);
        } catch (\Throwable $e) {
            report($e);
            return $volver->withInput()->with('pa_error', __('client.friend_plan_save_error'));
        }

        try {
            Mail::to(config('sir_menu.plan_amigo.avisos'))->send(new PlanAmigoActualizado(
                $weblogin, $axapta, $year, $plan['grupo_rappel'], $tipo,
                $eleccion['metalico'], $eleccion['opciones'], $eleccion['notas'],
            ));
        } catch (\Throwable $e) {
            // La elección ya está guardada: se avisa, pero no se da por fallida
            report($e);
            return $volver->with('pa_ok', __('client.friend_plan_saved'))
                ->with('pa_aviso', __('client.friend_plan_mail_failed'));
        }

        return $volver->with('pa_ok', __('client.friend_plan_saved'));
    }

    /** Ópticas VIA (grupo estadístico de CUSTTABLE): tienen su propia "Cuenta back", no Plan Amigo. */
    private function esVia(string $empresa, string $axapta): bool
    {
        // ACCOUNTNUM está alineado a la derecha con espacios ("      VIA032")
        return trim((string) DB::connection('sqlsrv_AXDB30')->table('CUSTTABLE')
            ->where('DATAAREAID', $empresa)
            ->whereRaw('LTRIM(ACCOUNTNUM) = ?', [$axapta])
            ->value('STATISTICSGROUP')) === config('sir_menu.plan_amigo.grupo_via');
    }

    /** Detalle de una factura liquidada del Plan Amigo (se carga al pulsarla en la tabla). */
    public function planAmigoCompensacion(string $factura, PlanAmigoService $planAmigo)
    {
        return view('fidelizacion.partials.plan-amigo-compensacion', [
            'filas' => $planAmigo->compensacion($factura),
        ]);
    }
}
