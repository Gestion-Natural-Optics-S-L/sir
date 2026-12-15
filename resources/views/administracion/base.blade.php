{{--
    Base de las páginas de Administración. Cada página define:
     - $titulo (sección titulo) y, opcional, $periodo = [año, mes] para el selector de Albaranes y Facturas
     - la tabla (sección tabla): <table class="tabla-admin"> ... ; las filas con data-detalle="url"
       cargan sus líneas en la tarjeta de detalle al pulsarlas
--}}
@extends('layouts.admin')

@section('cabecera')
    @yield('titulo') <small class="text-muted">({{ $weblogin }})</small>
@endsection

@section('filtros')
    @isset($periodo)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <ul class="nav nav-pills adm-meses">
                @foreach (range(1, 12) as $m)
                    <li class="nav-item">
                        <a class="nav-link {{ $m === $periodo[1] ? 'active' : '' }}"
                            href="{{ route(Route::currentRouteName(), $params + ['year' => $periodo[0], 'mes' => $m]) }}">
                            {{ ucfirst(\Carbon\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->translatedFormat('M')) }}
                        </a>
                    </li>
                @endforeach
            </ul>
            <ul class="nav nav-pills">
                @foreach (range(now()->year - 5, now()->year) as $y)
                    <li class="nav-item">
                        <a class="nav-link {{ $y === $periodo[0] ? 'active' : '' }}"
                            href="{{ route(Route::currentRouteName(), $params + ['year' => $y, 'mes' => $periodo[1]]) }}">{{ $y }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endisset
@endsection

@section('main-content')
    @yield('aviso')

    <div class="card shadow mb-4">
        @hasSection('subtitulo')
            <div class="card-header">
                <h5 class="m-0">@yield('subtitulo')</h5>
            </div>
        @endif
        <div class="card-body">
            @if (empty($filas))
                <p class="m-0">{{ __('client.no_information') }}</p>
            @else
                <div class="table-responsive">
                    @yield('tabla')
                </div>
            @endif
        </div>
    </div>

    <div class="card shadow mb-4 d-none" id="adm-detalle">
        <div class="card-body"></div>
    </div>

    <script>
        $(function () {
            var idiomas = { es: 'es-ES', ca: 'ca' };
            var idioma = idiomas[@json(app()->getLocale())];

            $('.tabla-admin').DataTable({
                order: [],
                pageLength: 25,
                autoWidth: false,
                language: idioma ? { url: '//cdn.datatables.net/plug-ins/1.12.1/i18n/' + idioma + '.json' } : {}
            });

            // Líneas del documento: se cargan en la tarjeta de detalle (como el antiguo, debajo de la tabla)
            function verDetalle($fila) {
                var $detalle = $('#adm-detalle');
                $('.tabla-admin tr.adm-activa').removeClass('adm-activa');
                $fila.addClass('adm-activa');
                $detalle.removeClass('d-none').find('.card-body')
                    .html('<div class="text-center text-muted py-3"><i class="fa-solid fa-spinner fa-spin"></i></div>')
                    .load($fila.data('detalle'), function () {
                        $detalle.find('.tabla-admin-lineas').DataTable({
                            order: [],
                            pageLength: 25,
                            autoWidth: false,
                            language: idioma ? { url: '//cdn.datatables.net/plug-ins/1.12.1/i18n/' + idioma + '.json' } : {}
                        });
                        $('html, body').animate({ scrollTop: $detalle.offset().top - 70 }, 'slow');
                    });
            }

            // Delegado: DataTables vuelve a pintar las filas al paginar u ordenar
            $(document).on('click', '.tabla-admin tr[data-detalle]', function (e) {
                if (!$(e.target).closest('a').length) {
                    verDetalle($(this));
                }
            }).on('keydown', '.tabla-admin tr[data-detalle]', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    verDetalle($(this));
                }
            });
        });
    </script>
@endsection
