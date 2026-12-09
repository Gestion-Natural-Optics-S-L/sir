<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

/* Route::get('/', function () {
    return view('welcome');
}); */

Route::get('lang/{locale}', function ($locale) {
    if (in_array($locale, ['ca', 'es', 'en'])) {
        session(['locale' => $locale]);
    }
    return redirect()->back();
})->name('setLocale');


Route::get('/', function () {
    return redirect()->route('login');
});

Auth::routes();

Route::get('/home', 'HomeController@index')->name('home');
Route::get('/presentacion/{clave}', [HomeController::class, 'presentacion'])
    ->whereIn('clave', array_keys(config('sir_menu.inicio.presentaciones')))
    ->name('presentacion');
Route::get('/datatableBuscadorCliente', [HomeController::class, 'datatableBuscadorCliente'])->name('datatableBuscadorCliente');

Route::get('/profile', 'ProfileController@index')->name('profile');
Route::put('/profile', 'ProfileController@update')->name('profile.update');
Route::get('/about', 'AboutController@index')->name('about');
// Llamada AJAX para cargar shops dinámicamente
Route::get('/about/shops', 'AboutController@getShops')->name('about.getShops');

// Informes Fideliza (antes webs/clientes/docs/)
Route::get('/informes/presencia-online', 'InformesController@presenciaOnline')->name('informes.presencia');
Route::get('/informes/{tipo}', 'InformesController@show')->name('informes.show');

// Cierre Comercial (antes webs/clientes/consumos/)
Route::get('/cierre-comercial/proveedores/{origen}', 'ConsumosController@proveedores')
    ->whereIn('origen', App\Services\ConsumosProveedorService::ORIGENES)
    ->name('consumos.proveedores');
Route::get('/cierre-comercial/monturas-por-coleccion', 'ConsumosController@monturasPorColeccion')
    ->name('consumos.monturas_coleccion');
Route::get('/cierre-comercial/gafas/agrupaciones', 'ConsumosController@gafasAgrupaciones')
    ->name('consumos.gafas_agrupaciones');
Route::get('/cierre-comercial/{familia}/resumen', 'ConsumosController@familiaResumen')
    ->whereIn('familia', array_keys(App\Services\ConsumosFamiliaService::FAMILIAS))
    ->name('consumos.familia_resumen');
Route::get('/cierre-comercial/{familia}/proveedor/{proveedor}', 'ConsumosController@familiaProveedor')
    ->whereIn('familia', array_keys(App\Services\ConsumosFamiliaService::FAMILIAS))
    ->where('proveedor', '[A-Za-z0-9+]{1,20}')
    ->name('consumos.familia_proveedor');
Route::get('/cierre-comercial/vision-general-facturado', 'ConsumosController@visionGeneralFacturado')
    ->name('consumos.vision_facturado');
Route::get('/cierre-comercial/vision-general-consumido', 'ConsumosController@visionGeneralConsumido')
    ->name('consumos.vision_consumido');

// Fidelización (antes webs/clientes/fidelizacion/)
Route::get('/fidelizacion/contratos', 'FidelizacionController@contratos')->name('fidelizacion.contratos');
Route::get('/fidelizacion/compromisos', 'FidelizacionController@compromisos')->name('fidelizacion.compromisos');
Route::get('/fidelizacion/plan-amigo', 'FidelizacionController@planAmigo')->name('fidelizacion.plan_amigo');
Route::post('/fidelizacion/plan-amigo', 'FidelizacionController@planAmigoGuardar')->name('fidelizacion.plan_amigo_guardar');
Route::get('/fidelizacion/plan-amigo/compensacion/{factura}', 'FidelizacionController@planAmigoCompensacion')
    ->where('factura', '[A-Za-z0-9-]{1,30}')
    ->name('fidelizacion.plan_amigo_compensacion');

// Administración (antes webs/clientes/administracion/)
Route::prefix('administracion')->name('administracion.')->controller(App\Http\Controllers\AdministracionController::class)->group(function () {
    Route::get('/pedidos', 'pedidos')->name('pedidos');
    Route::get('/pedidos/lineas', 'pedidoLineas')->name('pedido_lineas');
    Route::get('/albaranes', 'albaranes')->name('albaranes');
    Route::get('/albaranes/lineas', 'albaranLineas')->name('albaran_lineas');
    Route::get('/envios', 'envios')->name('envios');
    Route::get('/facturas', 'facturas')->name('facturas');
    Route::get('/facturas/lineas', 'facturaLineas')->name('factura_lineas');
    Route::get('/vencimientos', 'vencimientos')->name('vencimientos');
    Route::get('/vencimientos-ii', 'vencimientos2')->name('vencimientos2');
    Route::get('/pendientes', 'pendientes')->name('pendientes');
    Route::get('/reclamaciones', 'reclamaciones')->name('reclamaciones');
    Route::get('/reclamaciones/detalle', 'reclamacionDetalle')->name('reclamacion_detalle');
});

// Gestores (antes webs/clientes/gestores/ y webs/gestores/visitas.php)
Route::get('/gestores/visitas', 'GestoresController@visitas')->name('gestores.visitas');
Route::get('/gestores/{vista}', 'GestoresController@show')
    ->whereIn('vista', App\Http\Controllers\GestoresController::VISTAS)
    ->name('gestores.show');

// Avisos y Alertas (antes webs/clientes/avisos/)
Route::get('/avisos/actuales', 'AvisosController@actuales')->name('avisos.actuales');
Route::get('/avisos/historico', 'AvisosController@historico')->name('avisos.historico');

// Negocio
Route::get('/negocio/grado-fidelizacion', 'NegocioController@gradoFidelizacion')->name('negocio.fidelizacion');
Route::get('/negocio/linea-negocio', 'NegocioController@lineaNegocio')->name('negocio.linea_negocio');

// Estadísticas (antes webs/clientes/estadisticas/)
Route::get('/estadisticas/cliente', 'EstadisticasController@cliente')->name('estadisticas.cliente');
Route::get('/estadisticas/weblogin', 'EstadisticasController@weblogin')->name('estadisticas.weblogin');


