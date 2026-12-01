<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use App\Services\MenuClienteService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrap();

        // Menú del cliente en el sidebar: solo cuando hay un cliente seleccionado (?nombre=...)
        View::composer('layouts.admin', function ($view) {
            $request = request();
            $usuario = session('usuario');
            $menuCliente = [];

            if ($request->filled('nombre') && $request->filled('empresa') && $request->filled('weblogin') && !empty($usuario['EMPLID'])) {
                $empresa = $request->query('empresa');
                $emplid = trim($usuario['EMPLID']);
                $weblogin = $request->query('weblogin');
                $year = (int) $request->query('year', now()->year);
                $params = $request->only(['nombre', 'empresa', 'axapta', 'weblogin']);

                // Las consultas de permisos y consumos son lentas: 10 minutos de caché por empleado y cliente
                $menuCliente = Cache::remember(
                    'menu_cliente:' . md5(json_encode([$empresa, $emplid, $weblogin, $year, $params])),
                    now()->addMinutes(10),
                    fn () => app(MenuClienteService::class)->arbol($empresa, $emplid, $weblogin, $year, $params)
                );
            }

            $view->with('menuCliente', $menuCliente);
        });
    }
}
