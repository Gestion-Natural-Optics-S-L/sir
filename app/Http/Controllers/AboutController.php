<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EMPLTABLE;
use App\Models\CUSTTABLE;
use App\Models\PROCEDURES;
use App\Models\NAT_BUDGETCLOSED;
use App\Models\SIR_WEBLOGIN;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\DataTables;
use Carbon\Carbon;

class AboutController extends Controller
{
    /**
     * Empleados que pueden ver la información interna del cliente (path, CTI y PD).
     * Misma lista que en el SIR antiguo (info_cliente.php).
     */
    const EMPLEADOS_INFO_INTERNA = ['02', '595', '550', '590'];

    protected $data = [];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $mesesName = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre'
        ];

        $nombre = $request->query('nombre');
        $this->data['empresa'] = $empresa = $request->query('empresa');
        $axapta = $request->query('axapta');
        $weblogin = $request->query('weblogin');
        $year = Carbon::now()->year;
        //dd($nombre, $empresa, $axapta, $weblogin);

        $this->data['clienteInfo'] = CUSTTABLE::getInfoCliente($empresa, $axapta);
        if (!$this->data['clienteInfo']) {
            // Empresa o código de cliente que no existe (URL editada a mano o enlace antiguo)
            return redirect()->route('home')->with('error', __('client.client_not_found'));
        }
        if (empty($this->data['clienteInfo']->NOMBRECOMERCIAL)) {
            $this->data['clienteInfo']->NOMBRECOMERCIAL = $this->data['clienteInfo']->name;
        }
        /* $this->data['menuCliente'] = CUSTTABLE::infoAdicionalCliente($empresa, $axapta);
        if (empty($this->data['menuCliente']->NOMBRECOMERCIAL)) {
            $this->data['menuCliente']->NOMBRECOMERCIAL = $this->data['clienteInfo']->name;
        } */

        $this->data['devolucion'] = CUSTTABLE::getCheckDevoluciones($weblogin, $empresa, $year);
        $this->data['potencialAnual'] = NAT_BUDGETCLOSED::getPotencialAnual($weblogin);
        $mescalculo = NAT_BUDGETCLOSED::getMesCalculo($empresa);
        $this->data['mes_cierre'] = $mesesName[$mescalculo];
        $this->data['capacidades'] = PROCEDURES::getInfoClient($weblogin);
        $this->data['gestores'] = SIR_WEBLOGIN::getInfoEmplWeblogin($empresa, $weblogin);
        $this->data['shopsInfo'] = CUSTTABLE::getClientesStatus($weblogin, $empresa);
        $this->data['avisos'] = CUSTTABLE::getAvisos($weblogin, $empresa);

        // Bloque restringido: solo para los empleados de EMPLEADOS_INFO_INTERNA
        $empleado = trim((string) (Auth::user()->EMPLID ?? ''));
        $this->data['verInfoInterna'] = in_array($empleado, self::EMPLEADOS_INFO_INTERNA, true);
        if ($this->data['verInfoInterna']) {
            $this->data['infoPath'] = CUSTTABLE::getInfoPath($empresa, $weblogin);
            $this->data['pdTiendas'] = CUSTTABLE::getPDweblogin($empresa, $weblogin);
        }

        //dd($this->data);

        return view('about', $this->data);
    }

}
