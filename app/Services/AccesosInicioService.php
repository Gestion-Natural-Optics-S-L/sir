<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Botones de acceso de la página de inicio (antes index.php del SIR antiguo, User::menuInicio).
 * Qué botones hay y a dónde llevan: config sir_menu.inicio.accesos.
 */
class AccesosInicioService
{
    /**
     * Botones del empleado, en el orden de la config: los MENUID que tiene en SIRMENUSEMPLEADO
     * y que están activos como botón de inicio (SIRMENUS.MENUTYPE = 0) en esa empresa.
     *
     * @return array<int, array{nombre: string, icono: string, url: string, externo: bool}>
     */
    public function botones(string $emplid): array
    {
        $configurados = config('sir_menu.inicio.accesos', []);

        $menus = Cache::remember('accesos_inicio:' . md5(trim($emplid)), now()->addMinutes(10), fn () =>
            DB::connection('sqlsrv_AXDB30')->table('SIRMENUSEMPLEADO as e')
                ->join('SIRMENUS as m', function ($j) {
                    $j->on('m.SIRMENUID', '=', 'e.MENUID')->on('m.DATAAREAID', '=', 'e.DATAAREAID');
                })
                ->whereRaw('LTRIM(RTRIM(e.EMPLID)) = ?', [trim($emplid)])
                ->where('m.ACTIVO', 1)
                ->where('m.MENUTYPE', 0)
                ->distinct()
                ->pluck('e.MENUID')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        $botones = [];
        foreach ($configurados as $menuId => $lista) {
            if (!in_array($menuId, $menus, true)) {
                continue;
            }
            foreach ($lista as $b) {
                $presentacion = $b['presentacion'] ?? null;
                $botones[] = [
                    'nombre'  => $b['nombre'],
                    'icono'   => str_starts_with($b['icono'], 'fa-brands') ? $b['icono'] : 'fa-solid ' . $b['icono'],
                    'url'     => $presentacion ? route('presentacion', $presentacion) : $b['url'],
                    'externo' => $presentacion === null,
                ];
            }
        }

        return $botones;
    }
}
