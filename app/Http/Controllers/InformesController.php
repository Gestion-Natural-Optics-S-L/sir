<?php

namespace App\Http\Controllers;

use App\Models\NATSIRDOCS;
use Illuminate\Http\Request;

/**
 * Informes Fideliza (antes webs/clientes/docs/ del SIR antiguo):
 *  - show():            informesfideliza.php, ugocmmensual.php e informesfidelizajoan.php
 *  - presenciaOnline(): presenciaonline.php
 */
class InformesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function show(Request $request, string $tipo)
    {
        $tipo = strtoupper($tipo);
        abort_unless(preg_match('/^[A-Z]{1,10}$/', $tipo), 404);

        $empresa = (string) $request->query('empresa');
        $weblogin = (string) $request->query('weblogin');
        $anioActual = (int) now()->year;
        $year = (int) $request->query('year', $anioActual);

        $sinCodificar = in_array($tipo, config('sir_menu.informes.sin_codificar'), true);

        // Regla fija del SIR antiguo (solo en informesfideliza.php, no en la versión "sin codificar")
        $webloginInformes = $sinCodificar
            ? $weblogin
            : (config('sir_menu.informes.weblogin_alias')[$weblogin] ?? $weblogin);

        $baseUrl = rtrim(config('sir_menu.informes.docs_url'), '/');

        $informes = NATSIRDOCS::getInformes($webloginInformes, $year, $tipo)
            ->map(function ($inf) use ($baseUrl, $year, $tipo, $sinCodificar) {
                $carpeta = $year . '/' . $inf->MES . '/' . strtolower($tipo);
                $inf->url = $sinCodificar
                    ? "$baseUrl/Informes_Fideliza/$carpeta/" . rawurlencode(trim($inf->DOCNAME))
                    : "$baseUrl/Informes_Fideliza/codificados/$carpeta/" . rawurlencode(trim($inf->DOCNAMECODED));
                return $inf;
            });

        return view('informes.show', [
            'titulo'   => NATSIRDOCS::getTitle($empresa, $tipo) ?? $tipo,
            'tipo'     => $tipo,
            'year'     => $year,
            'years'    => [$anioActual - 2, $anioActual - 1, $anioActual],
            'weblogin' => $webloginInformes,
            'informes' => $informes,
            'params'   => $request->only(['nombre', 'empresa', 'axapta', 'weblogin']),
        ]);
    }

    public function presenciaOnline(Request $request)
    {
        $url = NATSIRDOCS::getUrlPresenciaOnline(
            (string) $request->query('empresa'),
            (string) $request->query('weblogin'),
            (string) $request->query('axapta')
        );

        if ($url) {
            return redirect()->away($url);
        }

        return view('informes.presencia-online');
    }
}
