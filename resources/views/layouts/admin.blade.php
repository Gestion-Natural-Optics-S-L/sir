<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Laravel SB Admin 2">
    <meta name="author" content="Alejandro RH">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>SIR Natural Optics Group</title>

    {{-- Modo día / noche: antes que los estilos, para que no haya un destello blanco al abrir en modo noche --}}
    <script src="{{ asset('js/tema.js') }}"></script>

    <!-- Fonts -->
    {{-- <link href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet"> --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">


    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Styles -->
    <link href="{{ asset('css/new.css') }}" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-LN+7fdVzj6u52u30Kp6M/trliBMCMKTyK833zpbD+pXdCLuTusPj697FH4R/5mcr" crossorigin="anonymous">

    <!-- Favicon -->
    <link href="{{ asset('assets/icon/sir_black.png') }}" rel="icon" type="image/png">

    <link href="https://cdn.datatables.net/1.12.1/css/jquery.dataTables.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.datatables.net/datetime/1.1.2/css/dataTables.dateTime.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.8.0/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.17.1/moment-with-locales.min.js"></script>
    <script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/1.12.1/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.print.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/fixedheader/3.2.3/js/dataTables.fixedHeader.min.js"></script>
    <script src="https://cdn.datatables.net/datetime/1.1.2/js/dataTables.dateTime.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/js-cookie/3.0.1/js.cookie.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.js"></script>
    <script>window.SIR_TEXTOS = { diferencia: @json(__('client.difference')) };</script>
    <script src="{{ asset('js/graficas.js') }}"></script>
    <script src="https://cdn.datatables.net/plug-ins/1.12.1/dataRender/datetime.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.7.2/min/dropzone.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.25/webcam.min.js"></script>

    <script src='https://api.mapbox.com/mapbox-gl-js/v2.9.1/mapbox-gl.js'></script>
    <link href='https://api.mapbox.com/mapbox-gl-js/v2.9.1/mapbox-gl.css' rel='stylesheet' />

    {{-- Modo noche: la última, porque redefine colores de todas las anteriores --}}
    <link href="{{ asset('css/oscuro.css') }}" rel="stylesheet">
</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">
        {{-- Sidebar: menú del cliente seleccionado (ver AppServiceProvider) o, en el inicio, los accesos del
             empleado (ver HomeController). Sin ninguno de los dos no se muestra --}}
        @php $hayBarra = !empty($menuCliente) || !empty($accesos); @endphp
        @if ($hayBarra)
        <ul class="navbar-nav sidebar sidebar-light accordion" id="accordionSidebar">

            <!-- Sidebar - Brand -->
            <a class="sidebar-brand d-flex align-items-center justify-content-center"
                href="{{ url('/home') }}">
                <div style="width: 56%;" class="sidebar-brand-icon">
                    <span class="sidebar-logo" role="img" aria-label="SIR"></span>
                </div>
                <div style="font-size: 13px;" class="sidebar-brand-text">Natural Optics Group</div>
            </a>

            <!-- Divider -->
            <hr class="sidebar-divider">

            @foreach ($menuCliente as $seccion)
                @include("layouts.partials.menu-cliente-item", ["item" => $seccion])
            @endforeach

            @if (!empty($accesos))
                <li class="sidebar-heading">{{ __('auth.accesos') }}</li>
                @foreach ($accesos as $acceso)
                    <li class="nav-item">
                        <a class="nav-link" href="{{ $acceso['url'] }}" target="_blank" rel="noopener">
                            <i class="{{ $acceso['icono'] }} fa-fw"></i>
                            <span>{{ $acceso['nombre'] }}@if ($acceso['externo'])<span class="visually-hidden"> {{ __('auth.abre_nueva_pestana') }}</span>@endif</span>
                        </a>
                    </li>
                @endforeach
            @endif

        </ul>
        @endif

        <div id="content-wrapper" class="d-flex flex-column">

            <div id="content">

                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-3">

                    @if ($hayBarra)
                    <button type="button" id="sidebarToggleTop" class="ms-3" aria-controls="accordionSidebar"
                        aria-label="{{ __('auth.toggle_menu') }}" title="{{ __('auth.toggle_menu') }}">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                    @else
                    <a class="topbar-brand ms-3" href="{{ url('/home') }}">
                        <img src="{{ asset('assets/icon/sir_black.png') }}" alt="{{ __('auth.dashboard') }}">
                        <span class="d-none d-md-inline">Natural Optics Group</span>
                    </a>
                    @endif

                    @hasSection('cabecera')
                        <h1 class="topbar-titulo">@yield('cabecera')</h1>
                    @endif

                    <ul class="navbar-nav ms-auto">

                        <li class="nav-item d-flex align-items-center">
                            <button type="button" id="botonTema" data-texto-noche="{{ __('auth.night_mode') }}"
                                data-texto-dia="{{ __('auth.day_mode') }}" aria-label="{{ __('auth.night_mode') }}"
                                title="{{ __('auth.night_mode') }}">
                                <i class="fa-solid fa-moon" aria-hidden="true"></i>
                                <i class="fa-solid fa-sun" aria-hidden="true"></i>
                            </button>
                        </li>

                        <li class="nav-item dropdown no-arrow mx-1">
                            <div class="btn-group nav-link dropdown-toggle" role="group"
                                aria-label="Selector de idioma">
                                <a href="{{ route('setLocale', 'ca') }}"
                                    class="btn btn-outline-primary">{{ __('auth.catalan') }}</a>
                                <a href="{{ route('setLocale', 'es') }}"
                                    class="btn btn-outline-primary">{{ __('auth.spanish') }}</a>
                                <a href="{{ route('setLocale', 'en') }}"
                                    class="btn btn-outline-primary">{{ __('auth.english') }}</a>
                            </div>
                        </li>

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <span
                                    class="me-2 d-none d-lg-inline text-gray-600 small">{{ Auth::user()->NAME }}</span>
                                <figure class="img-profile rounded-circle avatar fw-bold"
                                    data-initial="{{ Auth::user()->NAME[0] }}"></figure>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="{{ route('profile') }}">
                                    <i class="fas fa-user fa-sm fa-fw me-2 text-gray-400"></i>
                                    {{ __('auth.profile') }}
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-bs-toggle="modal"
                                    data-bs-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw me-2 text-gray-400"></i>
                                    {{ __('auth.logout') }}
                                </a>
                            </div>
                        </li>
                    </ul>
                </nav>

                <div class="container-fluid">
                    @yield('filtros')
                    @yield('main-content')
                </div>
            </div>

            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>{{ __('auth.made') }} Jessika Vásquez B. {{ now()->year }}</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">{{ __('auth.Ready_to_Leave?') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">{{ __('auth.logout_text') }}</div>
                <div class="modal-footer">
                    <button class="btn btn-link" type="button"
                        data-bs-dismiss="modal">{{ __('auth.cancel') }}</button>
                    <a class="btn btn-danger" href="{{ route('logout') }}"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">{{ __('auth.logout') }}</a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function detectarOrientacion() {
            const esVertical = window.innerHeight > window.innerWidth;

            document.body.classList.toggle('vertical', esVertical);
            document.body.classList.toggle('horizontal', !esVertical);
            document.cookie = `orientacion=${esVertical ? 'vertical' : 'horizontal'}; path=/;`;

            if (localStorage.getItem('orientacionGuardada') !== (esVertical ? 'vertical' : 'horizontal')) {
                localStorage.setItem('orientacionGuardada', esVertical ? 'vertical' : 'horizontal');
                location.reload();
            }
        }

        window.addEventListener('load', detectarOrientacion);
        window.addEventListener('resize', detectarOrientacion);
    </script>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-ndDqU0Gzau9qJ1lfW4pNLlhNTkCfHzAVBReH9diLvGRem5+R9g2FzA8ZGN954O5Q" crossorigin="anonymous">
    </script>
    <script src="{{ asset('js/sb-admin-2.min.js') }}"></script>
    <script>window.SIR_ABOUT_URL = @json(route('about'));</script>
    <script src="{{ asset('js/jquery/selectClient.js') }}"></script>
</body>

</html>
