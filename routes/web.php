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
Route::get('/cierre-comercial/lentes/resumen', 'ConsumosController@lentesResumen')
    ->name('consumos.lentes_resumen');
Route::get('/cierre-comercial/lentes/proveedor/{proveedor}', 'ConsumosController@lentesProveedor')
    ->where('proveedor', '[A-Za-z0-9+]{1,20}')
    ->name('consumos.lentes_proveedor');
Route::get('/cierre-comercial/vision-general-facturado', 'ConsumosController@visionGeneralFacturado')
    ->name('consumos.vision_facturado');
Route::get('/cierre-comercial/vision-general-consumido', 'ConsumosController@visionGeneralConsumido')
    ->name('consumos.vision_consumido');

// Negocio
Route::get('/negocio/grado-fidelizacion', 'NegocioController@gradoFidelizacion')->name('negocio.fidelizacion');


