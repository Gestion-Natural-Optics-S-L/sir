<?php

/*
|--------------------------------------------------------------------------
| Menú del cliente (sidebar)
|--------------------------------------------------------------------------
| Las opciones salen de la tabla NAT_SIR_MENU y los permisos de vw_sir_permisos
| (ver App\Services\MenuClienteService). Aquí solo se configura lo que en el
| SIR antiguo estaba fijo en el código (menu_cliente.php y js/menu.js).
*/

return [

    /*
    | IDAJAX => ruta de Laravel. Puede ser:
    |   - el nombre de la ruta: 'about'
    |   - un array: ['ruta' => 'informes.show', 'params' => ['tipo' => 'IC'], 'nueva_pestana' => true]
    | Las opciones que no aparezcan aquí todavía no están migradas: se muestran
    | en el menú pero deshabilitadas. Al migrar una página, añádela aquí.
    | En js/menu.js del SIR antiguo está qué página cargaba cada IDAJAX.
    */
    'rutas' => [
        'status1' => 'about', // Servicios -> pestaña "Servicios" de la vista about

        // Negocio > Informes (antes webs/clientes/docs/*.php, el tipo es el ?tipo_informe= de menu.js)
        'fidelizainforme1'     => ['ruta' => 'informes.show', 'params' => ['tipo' => 'IC']],
        'CuadroMandoTrim'      => ['ruta' => 'informes.show', 'params' => ['tipo' => 'IC']],
        'fidelizainforme2'     => ['ruta' => 'informes.show', 'params' => ['tipo' => 'CM']],
        'ugocmmensual'         => ['ruta' => 'informes.show', 'params' => ['tipo' => 'CM']],
        'infotest'             => ['ruta' => 'informes.show', 'params' => ['tipo' => 'CM']],
        'fidelizainforme3'     => ['ruta' => 'informes.show', 'params' => ['tipo' => 'CCF']],
        'fidelizainforme4'     => ['ruta' => 'informes.show', 'params' => ['tipo' => 'RCCRM']],
        'fidelizainforme5'     => ['ruta' => 'informes.show', 'params' => ['tipo' => 'CNV']],
        'fidelizainforme6'     => ['ruta' => 'informes.show', 'params' => ['tipo' => 'BD']],
        'fidelizainforme7'     => ['ruta' => 'informes.show', 'params' => ['tipo' => 'RS']],
        'fidelizainformeanual' => ['ruta' => 'informes.show', 'params' => ['tipo' => 'RCCRMA']],
        'cuadrodemandoanual'   => ['ruta' => 'informes.show', 'params' => ['tipo' => 'CMA']],
        'CuadroMandoAnual'     => ['ruta' => 'informes.show', 'params' => ['tipo' => 'CMA']],
        'presenciaonline'      => ['ruta' => 'informes.presencia', 'nueva_pestana' => true],
    ],

    'informes' => [
        // Dónde están los PDFs (carpeta sir_docs del servidor nuevo)
        'docs_url' => env('SIR_DOCS_URL', 'http://192.168.1.18/sir_docs'),

        // Tipos que enlazan al PDF original (DOCNAME) en vez del codificado
        // (en el antiguo los servía informesfidelizajoan.php)
        'sin_codificar' => ['RCCRMA'],

        // Weblogins cuyos informes están guardados con otro weblogin
        'weblogin_alias' => [
            'rbagescastellet' => 'rcentreopticdelbages',
        ],
    ],

    /*
    | Opciones de nivel 3 que solo se muestran si el cliente tiene consumos con
    | ese proveedor en el año (IDAJAX => cuenta de proveedor). Copiado tal cual
    | de menu_cliente.php.
    */
    'proveedores_consumo' => [
        'clentesessilor' => '103',
        'clenteshoya'    => '359',
        'clentesseiko'   => '1651',
        'clentesnsl'     => 'nsl',
        'clentesindo'    => '1878',
        'clentesprats'   => '1012',
    ],

    // Color de cada sección (columna VALUE de NATSIRCOLORS). Resto: 'default'.
    'colores' => [
        'tile-nephritis'   => '#28a745',
        'tile-orange'      => '#f39c12',
        'tile-yellow'      => '#e0a800',
        'clouds'           => '#009e9a',
        'tile-wet-asphalt' => '#6c757d',
        'pomegranat'       => '#c0392b',
        'tile-emerald'     => '#2ecc71',
        'default'          => '#6f42c1',
    ],

    // Icono glyphicon del SIR antiguo (columna FILE_ de NATSIRLOGOS) => Font Awesome 6.
    'iconos' => [
        'stats'         => 'fa-chart-column',
        'shopping-cart' => 'fa-cart-shopping',
        'credit-card'   => 'fa-credit-card',
        'briefcase'     => 'fa-briefcase',
        'certificate'   => 'fa-certificate',
        'eye-open'      => 'fa-eye',
        'info-sign'     => 'fa-circle-info',
        'adjust'        => 'fa-circle-half-stroke',
        'list-alt'      => 'fa-rectangle-list',
        'play'          => 'fa-play',
        'tint'          => 'fa-droplet',
        'png'           => 'fa-industry', // logos de proveedor (.png)
        'default'       => 'fa-circle',
    ],
];
