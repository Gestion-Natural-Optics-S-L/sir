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

        // Cierre Comercial (antes webs/clientes/consumos/)
        'cglobal' => ['ruta' => 'consumos.proveedores', 'params' => ['origen' => 'facturado']], // vision_global.php
        'consumoscpt' => 'consumos.vision_facturado', // vision_proveedor.php
        'monturasxcoleccion' => 'consumos.monturas_coleccion', // monturasxcoleccion.php

        // Lentes Oftálmicas (antes consumos/lentes/; el proveedor es el ?proveedor= de menu.js)
        'cresumenlentes' => ['ruta' => 'consumos.familia_resumen', 'params' => ['familia' => 'lentes']],
        'clentesessilor' => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'lentes', 'proveedor' => '103']],
        'clentesindo'    => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'lentes', 'proveedor' => '1878']],
        'clentesprats'   => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'lentes', 'proveedor' => '1012']],
        'clenteshoya'    => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'lentes', 'proveedor' => '359']],
        'clentesseiko'   => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'lentes', 'proveedor' => '1651']],
        'clentesnsl'     => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'lentes', 'proveedor' => 'nsl']],
        // Shamir (red) no estaba en menu.js (no abría nada); 814 = SHAMIR OPTICAL ESPAÑA SL en VENDTABLE.
        // clentesbbgr sigue sin ruta: no hay ninguna cuenta de proveedor BBGR.
        'clentesshamir'  => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'lentes', 'proveedor' => '814']],

        // Gafas (antes consumos/gafas/)
        'cresumgafas'        => ['ruta' => 'consumos.familia_resumen', 'params' => ['familia' => 'gafas']],
        'cresumtipo'         => 'consumos.gafas_agrupaciones', // resumen_tipo.php (red)
        'cresumentypoframes' => 'consumos.gafas_agrupaciones', // typoframes.php (nsl)
        'cluxottica'    => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '78']],
        'csafilo'       => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '133']],
        'cmarcolin'     => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '38']],
        'csilhouette'   => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '375']],
        'coptim'        => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '216']],
        'optiwell'      => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '901']],
        'coxibis'       => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '379']],
        'callison'      => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '772']],
        'cvisualglobal' => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '923']],
        'cquiksilerv'   => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '326']],
        'cmaujim'       => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '1549']],
        'clotus'        => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '1551']],
        'citaliaind'    => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '1862']],
        'caria'         => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '15502']],
        'cvelada'       => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '1864']],
        'cderigo'       => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '79']],
        'ceschembach'   => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'gafas', 'proveedor' => '909']],

        // Contactología: lentes de contacto + líquidos (antes consumos/contactologia/)
        'cresumencontac'  => ['ruta' => 'consumos.familia_resumen', 'params' => ['familia' => 'contactologia']],
        'clccoopervision' => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '53']],
        'clcbauch'        => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '10']],
        'clcalcon'        => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '242']],
        'cavizor'         => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '456']],
        'clcJohnson'      => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '781']],
        'clcmark'         => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '808']],
        'cconoptica'      => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '15']],
        'cmenicon'        => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '804']],
        'clenticon'       => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => '898']],
        'ccontacnsl'      => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'contactologia', 'proveedor' => 'nsl']],
        'vision_general_consumido' => 'consumos.vision_consumido', // vision_global_consumido.php
        // Audio (antes consumos/audio/, solo nsl). Beltone es de GN: cuenta 35 = GN HEARING CARE.
        'caudioresum' => ['ruta' => 'consumos.familia_resumen', 'params' => ['familia' => 'audio']],
        'claem'       => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'audio', 'proveedor' => '360']], // Phonak (SONOVA)
        'coticon'     => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'audio', 'proveedor' => '586']],
        'cbeltono'    => ['ruta' => 'consumos.familia_proveedor', 'params' => ['familia' => 'audio', 'proveedor' => '35']],
        'proveedor_consumido' => ['ruta' => 'consumos.proveedores', 'params' => ['origen' => 'consumido']], // proveedor_consumido.php

        // Fidelización
        'contratos'       => 'fidelizacion.contratos',   // fidelizacion/contratos.php
        'contratodetalle' => 'fidelizacion.compromisos', // fidelizacion/detalle_contrato.php
        'planamigo'       => 'fidelizacion.plan_amigo',  // fidelizacion/planamigo.php

        // Administración (antes webs/clientes/administracion/)
        'pedidos'       => 'administracion.pedidos',       // pedidos.php
        'albaranes'     => 'administracion.albaranes',     // albaranes.php
        'envios'        => 'administracion.envios',        // envios.php
        'facturas'      => 'administracion.facturas',      // facturas.php
        'vencimientos'  => 'administracion.vencimientos',  // vencimientos.php
        'vencimientos2' => 'administracion.vencimientos2', // vencimientos2.php
        'oplinline'     => 'administracion.pendientes',    // pendientes.php
        'reclamacli'    => 'administracion.reclamaciones', // reclamaciones.php (prt, datos del CRM)
        // Sin ruta a propósito (en el antiguo no abrían nada):
        //  - facturasext (prt, Facturas Vctos.): menu.js carga facturasext.php, que no existe en el servidor.
        //  - rma, rmacrear (prt) y devoluciones (nsl): menu.js no tiene nada para ellas.

        // Gestores (antes webs/clientes/gestores/, ver GestoresService)
        'gestores1' => ['ruta' => 'gestores.show', 'params' => ['vista' => 'info-tiendas']], // resumengestores0.php
        'gestores2' => ['ruta' => 'gestores.show', 'params' => ['vista' => 'resumen']],      // resumengestores.php
        'gestores3' => ['ruta' => 'gestores.show', 'params' => ['vista' => 'resumen']],      // resumengestores.php
        'gestores'  => ['ruta' => 'gestores.show', 'params' => ['vista' => 'resumen']],      // red: sección sin hijas
        'gestores4' => 'gestores.visitas', // Visitas Comercial (webs/gestores/visitas.php)

        // Avisos y Alertas (antes webs/clientes/avisos/, ver AvisosService)
        'avisos2' => 'avisos.actuales',  // Actuales (actuales.php), sin el botón "Leído"
        'avisos1' => 'avisos.historico', // Histórico (historico_avisos.php mostraba albaranes; ahora todos los avisos)
        // Sin ruta a propósito: avisos (red), la sección no tiene opciones y en el antiguo no abría nada.

        // Negocio
        'potencial3' => 'negocio.fidelizacion', // Grado Fidelizacion (antes webs/clientes/potencial/fidelizacion.php)
        'estadisventas1' => 'negocio.linea_negocio', // Linea Negocio (antes webs/clientes/estadisticas/estadisticas_ventas.php)

        // Estadísticas (antes webs/clientes/estadisticas/)
        'estadisticas'        => 'estadisticas.cliente',  // estadisticas.php (nsl, far)
        'estadisticaweblogin' => 'estadisticas.weblogin', // estadisticas_weblogin.php (nsl)
    ],

    /*
    | Opciones que no se muestran aunque estén activas en NAT_SIR_MENU y haya permiso.
    |  - potencial2 (Capacidad Ventas): leía y guardaba en Budget_EndSales / BUDGET_ENDSALESPENDING,
    |    que no tienen datos validados desde 2016.
    |  - Presupuestos (antes webs/clientes/presupuestos/, red y nsl): el último presupuesto cargado en
    |    BUDGET es de 2018 y func_Budger() no devuelve filas desde 2019, así que en el antiguo salía
    |    "No hay Presupuestos" (o tablas a cero en Gafas). No se migran; si se vuelven a cargar
    |    presupuestos, las páginas y sus consultas están en clases/presupuestos_*.php del antiguo.
    */
    'ocultos' => [
        'potencial2',
        // Presupuestos: la sección entera (si solo se ocultan las páginas, sus grupos Lentes,
        // Gafas, etc. se quedan sin hijas y salen como opciones sueltas deshabilitadas)
        'presupuestos',  // sección (nsl y red)
        'pltotales',     // lentes/vision_global.php
        'plc',           // contactologia/lc.php
        'pliquidos',     // contactologia/liquidos.php
        'pgafastipo1',   // gafas/proveedor.php
        'pgafastipo2',   // gafas/mdc.php
        'pgafastipo3',   // gafas/me.php
        'pgafastipo4',   // gafas/pp.php
        'paudioglobal',  // audio/vision_global.php
        'pcompleglobal', // complementos/vision_global.php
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
    | Plan Fidelización (fidelizacion/planamigo.php). No tiene datos propios: muestra páginas de
    | tienda.naturaloptics.com según la empresa y el grupo estadístico del cliente
    | (CUSTTABLE.STATISTICSGROUP).
    */
    'plan_amigo' => [
        // nsl: Natural Invierte (en un iframe)
        'natural_invierte' => 'https://tienda.naturaloptics.com/ShopNatural/web/coninvierte.php',
        // Grupo estadístico de las ópticas VIA y su página "Cuenta back" (en un iframe)
        'grupo_via' => '33',
        'via'       => 'https://tienda.naturaloptics.com/viaOptica/web/cuentaback.php',
        // Resto (red): detalle Plan Amigo, se carga dentro de la página
        'red'       => 'https://tienda.naturaloptics.com/Redvisual/web/conplanamigo.php',
        // Aviso por correo cada vez que un cliente guarda su elección
        'avisos'    => ['facturacioteam@naturalopticsgroup.com', 'd.hernandez@naturalopticsgroup.com'],
        'pdfs'      => [
            'Plan Amigo'          => 'https://asociados.naturalopticsgroup.com/media/documentos/intranet/AreaEconomica/PlanAmigo/Cuadro_Devengo_Plan_Amigo_2024.pdf',
            'Protocolo Plan Amigo' => 'https://asociados.naturalopticsgroup.com/media/documentos/intranet/AreaEconomica/PlanAmigo/PROTOCOLO_PLAN_AMIGO_2024.pdf',
        ],
    ],

    /*
    | Administración: enlaces a otras webs, como en el SIR antiguo.
    */
    'administracion' => [
        // PDF del albarán y de la factura (?file=...&empresa=...&weblogin=...)
        'pdf_albaran' => 'https://tienda.naturaloptics.com/economica/verAlbaran.php',
        'pdf_factura' => 'https://tienda.naturaloptics.com/economica/verFactura.php',
        // Formulario del CRM para reclamar un albarán. El antiguo enviaba siempre usuario=jram.
        'reclamacion' => 'http://crm.naturaloptics.com/formulari/reclamacion.php',
        'reclamacion_usuario' => 'jram',
        // Seguimiento del envío según la agencia (columna DLVMODE)
        'seguimiento' => [
            'Chrono'  => 'https://www.correosexpress.com/chronoExtraNET/env/verEnvio.seam?s={expedicion}&cp={cp}',
            'SENDING' => 'https://info.sending.es/fgts/pub/locserv.seam?expedicion={expedicion}',
        ],
    ],

    /*
    | Gestores: enlaces a otras aplicaciones, como en el SIR antiguo.
    */
    'gestores' => [
        // Caso del CRM ({id} = cases.id)
        'crm_caso' => 'http://crm.naturaloptics.com/index.php?action=DetailView&module=Cases&record={id}&offset=1',
        // Reunión (visita) del CRM ({id} = meetings.id)
        'crm_reunion' => 'http://crm.naturaloptics.com/index.php?action=DetailView&module=Meetings&record={id}',
        // Ficha de la cuenta en Synergy ({id} = GUID de NatShopCaracItem, va entre llaves)
        'synergy'  => 'http://159.122.23.155/Synergy/docs/CRMAccountCard.aspx?ID={{id}}',
    ],

    /*
    | Opciones de nivel 3 que solo se muestran si el cliente tiene consumos con
    | ese proveedor en el año (IDAJAX => cuenta de proveedor). Copiado tal cual
    | de menu_cliente.php. El consumo sale de func_SIR_CRISTALES (ver
    | PROCEDURES::getProveedoresCristalesConConsumo).
    */
    'proveedores_consumo' => [
        'clentesessilor' => '103',
        'clenteshoya'    => '359',
        'clentesseiko'   => '1651',
        'clentesnsl'     => 'nsl',
        'clentesindo'    => '1878',
        'clentesprats'   => '1012',
    ],

    /*
    |--------------------------------------------------------------------------
    | Accesos de la página de inicio (botones del index.php del SIR antiguo)
    |--------------------------------------------------------------------------
    | Cada empleado ve los botones que tiene en SIRMENUSEMPLEADO (MENUID) y que están activos
    | en SIRMENUS con MENUTYPE 0. Aquí solo los que siguen funcionando (comprobado el 09/12/2026):
    |  - Rotos, no se añaden: 18 Ratios, 34 Control Compras y 46 Teléfonos (404 en
    |    tienda.naturaloptics.com/axapta), 38 DbXtra (404), 47 Luxottica (página no encontrada),
    |    48 Safilo (el dominio ya no responde), 51 Intranet (403), 52 Tienda Ugo (web
    |    deshabilitada), 41 DWH-Mega y 42 Expansión (enlaces file:// que el navegador bloquea).
    |  - Páginas del SIR antiguo sin migrar (las tiene un solo empleado): 17 Mis Datos,
    |    29 Calculadora, 30 Control de Tiempos, 25 Sir-Portal. 19 FAQ y 49 Diago no los tiene nadie.
    |  - 16 Información Clientes es el buscador de clientes de esta misma página.
    | MENUID => lista de botones: 'nombre', 'icono' (Font Awesome) y 'url' o 'presentacion'.
    */
    'inicio' => [
        'accesos' => [
            54 => [['nombre' => 'Servicios NOG', 'icono' => 'fa-display', 'presentacion' => 'servicios']],
            55 => [
                ['nombre' => 'Natural Audio para Ópticas', 'icono' => 'fa-ear-listen', 'presentacion' => 'audio-opticas'],
                ['nombre' => 'Natural Audio para Centros Auditivos', 'icono' => 'fa-ear-listen', 'presentacion' => 'audio-centros'],
            ],
            45 => [['nombre' => 'SuiteCRM', 'icono' => 'fa-address-card', 'url' => 'https://suitecrm.naturalopticsgroup.com/']],
            // Antes shop.naturaloptics.com, que ahora redirige aquí
            50 => [['nombre' => 'Shop Natural', 'icono' => 'fa-cart-shopping', 'url' => 'https://asociados.naturalopticsgroup.com/']],
            53 => [['nombre' => 'Campañas Clientes', 'icono' => 'fa-bullhorn', 'url' => 'http://php.naturaloptics.com/sugarcrmPlugins/Campanas/']],
            43 => [['nombre' => 'E-Mail', 'icono' => 'fa-envelope', 'url' => 'https://outlook.office365.com/mail/inbox']],
            44 => [['nombre' => 'Trello', 'icono' => 'fa-brands fa-trello', 'url' => 'https://trello.com/']],
        ],

        // Presentaciones (antes presentacion*.php del SIR antiguo, que solo incrustaban un Prezi)
        'presentaciones' => [
            'servicios'     => ['titulo' => 'Servicios NOG', 'prezi' => 'https://prezi.com/view/7b0ZVThnFdd6TeZrKVCP/embed'],
            'audio-opticas' => ['titulo' => 'Natural Audio para Ópticas', 'prezi' => 'https://prezi.com/view/vxmq6N4csMQiXB19t75P/embed'],
            'audio-centros' => ['titulo' => 'Natural Audio para Centros Auditivos', 'prezi' => 'https://prezi.com/view/fLLWPWXHnbh1aJjg8ZFl/embed'],
        ],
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
