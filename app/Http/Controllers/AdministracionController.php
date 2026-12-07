<?php

namespace App\Http\Controllers;

use App\Services\AdministracionService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Menú Administración del cliente (antes webs/clientes/administracion/, datos de clases/areaeconomica.php).
 *  - pedidos():      pedidos.php      (+ lineaspedidos.php)
 *  - albaranes():    albaranes.php    (+ lineasalbaranes.php)
 *  - envios():       envios.php
 *  - facturas():     facturas.php     (+ lineasfacturas.php)
 *  - vencimientos(): vencimientos.php y vencimientos2.php
 *  - pendientes():   pendientes.php
 *  - reclamaciones(): reclamaciones.php (+ ver_reclamacion.php), solo prt, datos del CRM
 * Las líneas de pedido, albarán y factura se cargan debajo de la tabla al pulsar el documento.
 */
class AdministracionController extends Controller
{
    public function __construct(private AdministracionService $service)
    {
        $this->middleware('auth');
    }

    public function pedidos(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);

        return $this->pagina($request, 'pedidos', [
            'filas' => $this->service->pedidos($weblogin, $empresa),
        ]);
    }

    public function pedidoLineas(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);
        $pedido = (string) $request->query('pedido');

        return view('administracion.lineas', [
            'titulo'   => __('client.admin_order_lines', ['documento' => $pedido]),
            'columnas' => [
                __('client.admin_item'), __('client.admin_description'), ['t' => __('client.admin_units_ordered'), 'n' => 1],
                ['t' => __('client.admin_unit_price'), 'n' => 1], ['t' => __('client.admin_discount'), 'n' => 1],
                ['t' => __('client.admin_net_amount'), 'n' => 1], ['t' => __('client.admin_units_pending'), 'n' => 1],
            ],
            'filas' => array_map(fn ($l) => [
                trim($l->Articulo), trim($l->Descripcion), self::cantidad($l->QtyPedida), self::euros($l->PrecioUnitario),
                self::porcentaje($l->PorcentajeDto), self::euros($l->ImporteNeto), self::cantidad($l->QtyPendiente),
            ], $this->service->lineasPedido($weblogin, $empresa, $pedido)),
        ]);
    }

    public function albaranes(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);
        [$year, $mes] = $this->periodo($request);

        return $this->pagina($request, 'albaranes', [
            'filas'   => $this->service->albaranes($weblogin, $empresa, $mes, $year),
            'periodo' => [$year, $mes],
        ]);
    }

    public function albaranLineas(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);
        $albaran = (string) $request->query('albaran');
        $fecha = $this->fecha($request);

        return view('administracion.lineas', [
            'titulo'   => __('client.admin_delivery_note_lines', ['documento' => $albaran]),
            'columnas' => [
                __('client.admin_item'), __('client.admin_description'), ['t' => __('client.admin_units'), 'n' => 1],
                ['t' => __('client.admin_unit_price'), 'n' => 1], ['t' => __('client.admin_discount'), 'n' => 1],
                ['t' => __('client.admin_line_total'), 'n' => 1], __('client.admin_invoiced'),
            ],
            'filas' => array_map(fn ($l) => [
                trim($l->Articulo), trim($l->Descripcion), self::cantidad($l->Qty), self::euros($l->PrecioUnitario),
                self::porcentaje($l->LinePercent), self::euros($l->LineAmount),
                $l->Facturado ? __('client.admin_yes') : __('client.admin_no'),
            ], $fecha ? $this->service->lineasAlbaran($weblogin, $empresa, (string) $request->query('pedido'), $albaran, $fecha) : []),
        ]);
    }

    public function envios(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);

        return $this->pagina($request, 'envios', [
            'filas' => $this->service->envios($weblogin, $empresa),
        ]);
    }

    public function facturas(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);
        [$year, $mes] = $this->periodo($request);

        return $this->pagina($request, 'facturas', [
            'filas'   => $this->service->facturas($weblogin, $empresa, $mes, $year),
            'periodo' => [$year, $mes],
        ]);
    }

    public function facturaLineas(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);
        $factura = (string) $request->query('factura');
        $fecha = $this->fecha($request);

        return view('administracion.lineas', [
            'titulo'   => __('client.admin_invoice_lines', ['documento' => $factura]),
            'columnas' => [
                __('client.admin_item'), __('client.admin_description'), ['t' => __('client.admin_units'), 'n' => 1],
                ['t' => __('client.admin_unit_price'), 'n' => 1], ['t' => __('client.admin_discount'), 'n' => 1],
                ['t' => __('client.amount'), 'n' => 1],
            ],
            'filas' => array_map(fn ($l) => [
                trim($l->Articulo), trim($l->Descripcion), self::cantidad($l->Cantidad), self::euros($l->PrecioUnitario),
                self::porcentaje($l->Dto), self::euros($l->Importe),
            ], $fecha ? $this->service->lineasFactura(
                $weblogin, $empresa, (string) $request->query('pedido'), $factura, $fecha, (string) $request->query('secuencia')
            ) : []),
        ]);
    }

    /** Vencimientos (func_Venciments) y Vencimientos II (func_SIR_Venciments): misma página. */
    public function vencimientos(Request $request, bool $segunda = false)
    {
        [$weblogin, $empresa] = $this->cliente($request);

        return $this->pagina($request, 'vencimientos', [
            'filas'   => $this->service->vencimientos($weblogin, $empresa, $segunda),
            'segunda' => $segunda,
        ]);
    }

    public function vencimientos2(Request $request)
    {
        return $this->vencimientos($request, true);
    }

    public function pendientes(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);

        return $this->pagina($request, 'pendientes', [
            'filas' => $this->service->pendientes($weblogin, $empresa),
        ]);
    }

    /** Reclamaciones no cerradas del cliente (solo prt). Salen del CRM, que puede no responder. */
    public function reclamaciones(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);

        try {
            $filas = $this->service->reclamaciones($weblogin, $empresa);
        } catch (\Throwable $e) {
            report($e);
            $filas = null;
        }

        return $this->pagina($request, 'reclamaciones', [
            'filas'      => $filas ?? [],
            'sinConexion' => $filas === null,
        ]);
    }

    public function reclamacionDetalle(Request $request)
    {
        [$weblogin, $empresa] = $this->cliente($request);

        try {
            $reclamacion = $this->service->reclamacion($weblogin, $empresa, (string) $request->query('numero'));
        } catch (\Throwable $e) {
            report($e);
            return '<p class="m-0">' . e(__('client.report_not_available')) . '</p>';
        }

        return view('administracion.reclamacion', ['r' => $reclamacion]);
    }

    /** Importe con 2 decimales (el antiguo los redondeaba a euros: un precio de 2,49 € salía como 2 €). */
    public static function euros($valor): string
    {
        return $valor === null ? '' : number_format((float) $valor, 2, ',', '.') . ' €';
    }

    /** Cantidad sin decimales sobrantes: 2.000000 => "2", 1.5 => "1,5". */
    public static function cantidad($valor): string
    {
        if ($valor === null) {
            return '';
        }
        $n = round((float) $valor, 2);

        return number_format($n, floor($n) == $n ? 0 : 2, ',', '.');
    }

    public static function porcentaje($valor): string
    {
        return $valor === null ? '' : self::cantidad($valor) . ' %';
    }

    private function pagina(Request $request, string $vista, array $datos)
    {
        return view("administracion.$vista", $datos + [
            'weblogin' => (string) $request->query('weblogin'),
            'empresa'  => (string) $request->query('empresa'),
            'params'   => $request->only(['nombre', 'empresa', 'axapta', 'weblogin']),
        ]);
    }

    /** @return array{0: string, 1: string} weblogin y empresa del cliente que se está viendo */
    private function cliente(Request $request): array
    {
        return [trim((string) $request->query('weblogin')), trim((string) $request->query('empresa'))];
    }

    /**
     * Año y mes de Albaranes y Facturas: como el antiguo, los 6 últimos años y por defecto el mes actual.
     *
     * @return array{0: int, 1: int}
     */
    private function periodo(Request $request): array
    {
        $hoy = now();
        $year = (int) $request->query('year', $hoy->year);
        $mes = (int) $request->query('mes', $hoy->month);

        return [
            $year >= $hoy->year - 5 && $year <= $hoy->year ? $year : $hoy->year,
            $mes >= 1 && $mes <= 12 ? $mes : $hoy->month,
        ];
    }

    /** Fecha del documento (Y-m-d) o null si no es válida. */
    private function fecha(Request $request): ?string
    {
        try {
            return Carbon::createFromFormat('!Y-m-d', (string) $request->query('fecha'))->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
