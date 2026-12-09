@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format((float) $v, 2, ',', '.') . ' €';
    $fecha = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('d/m/Y') : '';

    $filasRutas = [
        'folder_management' => $rutas['gestiones'],
        'folder_marketing'  => $rutas['marketing'],
        'folder_mail'       => $rutas['mail'],
        'folder_photos'     => $rutas['fotos'],
        'comments'          => $rutas['comentarios'],
        'campaign_planning' => $rutas['planificacion'],
    ];
@endphp

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">
        {{ __($vista === 'info-tiendas' ? 'client.store_info' : 'client.manager_info') }}
        <small class="text-muted">({{ $weblogin }})</small>
    </h1>

    <div class="row">
        {{-- Datos de la cuenta: rutas y gestiones de seguimiento --}}
        <div class="col-lg-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header">
                    <h5 class="m-0">{{ __('client.account_data') }} ({{ $weblogin }}) {{ $nombre }}</h5>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold border-bottom pb-1">{{ __('client.info_paths') }}</h6>
                    <table class="table table-sm align-middle mb-1">
                        <tbody>
                            @foreach ($filasRutas as $clave => $ruta)
                                <tr>
                                    <td class="text-nowrap">{{ __('client.' . $clave) }}</td>
                                    <td class="w-100">
                                        @if ($ruta)
                                            <div class="input-group input-group-sm">
                                                <input type="text" class="form-control font-monospace ruta-red" value="{{ $ruta }}"
                                                    readonly aria-label="{{ __('client.' . $clave) }}">
                                                <button type="button" class="btn btn-outline-secondary copiar-ruta"
                                                    title="{{ __('client.copy_path') }}" aria-label="{{ __('client.copy_path') }}"
                                                    data-copiado="{{ __('client.copied') }}">
                                                    <i class="fa-regular fa-copy"></i>
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-muted">{{ __('client.no_path') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach

                            @if ($fichas !== null)
                                @foreach (['synergy' => 'synergy_card', 'powerbi' => 'powerbi_card'] as $clave => $texto)
                                    <tr>
                                        <td class="text-nowrap">{{ __('client.' . $texto) }}</td>
                                        <td>
                                            @if ($fichas[$clave])
                                                <a href="{{ $fichas[$clave] }}" target="_blank" rel="noopener">
                                                    {{ __('client.open_link') }} <i class="fa-solid fa-arrow-up-right-from-square fa-xs"></i>
                                                </a>
                                            @else
                                                <span class="text-muted">{{ __('client.no_path') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                    <p class="small text-muted mb-4">{{ __('client.network_paths_note') }}</p>

                    <h6 class="fw-bold border-bottom pb-1">{{ __('client.follow_up_cases') }}</h6>
                    @include('gestores.partials.casos', ['casos' => $seguimiento])
                </div>
            </div>
        </div>

        {{-- Acciones sobre el cliente: gestiones abiertas, campañas y cuotas --}}
        <div class="col-lg-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header">
                    <h5 class="m-0">{{ __('client.actions_on') }} ({{ $weblogin }})</h5>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold border-bottom pb-1">{{ __('client.open_cases') }}</h6>
                    @include('gestores.partials.casos', ['casos' => $abiertas])

                    @if ($campanas !== null)
                        <h6 class="fw-bold border-bottom pb-1 mt-4">{{ __('client.sent_campaigns') }}</h6>
                        @if (empty($campanas))
                            <p class="text-muted small">{{ __('client.no_information') }}</p>
                        @else
                            <div class="table-responsive gestores-scroll">
                                <table class="table table-sm table-striped m-0">
                                    <thead>
                                        <tr>
                                            <th>{{ __('client.date') }}</th>
                                            <th>{{ __('client.category') }}</th>
                                            <th class="text-end">{{ __('client.amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($campanas as $c)
                                            <tr>
                                                <td class="text-nowrap">{{ $fecha($c->fecha) }}</td>
                                                <td>{{ $c->nombre }}</td>
                                                <td class="text-end text-nowrap">{{ $eur($c->importe) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endif

                    @if ($cuotas !== null)
                        <h6 class="fw-bold border-bottom pb-1 mt-4">{{ __('client.fees') }}</h6>
                        @if (empty($cuotas))
                            <p class="text-muted small">{{ __('client.no_information') }}</p>
                        @else
                            <div class="table-responsive gestores-scroll">
                                <table class="table table-sm table-striped m-0">
                                    <thead>
                                        <tr>
                                            <th>{{ __('client.date') }}</th>
                                            <th>{{ __('client.invoice') }}</th>
                                            <th>{{ __('client.category') }}</th>
                                            <th class="text-end">{{ __('client.amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($cuotas as $c)
                                            <tr>
                                                <td class="text-nowrap">{{ $fecha($c->fecha) }}</td>
                                                <td class="text-nowrap">{{ trim($c->factura) }}</td>
                                                <td>{{ $c->nombre }}</td>
                                                <td class="text-end text-nowrap">{{ $eur($c->importe) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
    <style>
        .gestores-scroll { max-height: 22rem; overflow-y: auto; }
        .gestores-scroll thead th { position: sticky; top: 0; background: var(--bs-body-bg, #fff); }
    </style>

    <script>
        // Copia la ruta de red: el navegador no abre enlaces file:// desde una página web.
        document.addEventListener('click', async (e) => {
            const boton = e.target.closest('.copiar-ruta');
            if (!boton) return;
            const input = boton.parentElement.querySelector('.ruta-red');
            try {
                await navigator.clipboard.writeText(input.value);
            } catch {
                // Sin contexto seguro (http) no hay API del portapapeles: se selecciona para Ctrl+C
                input.focus();
                input.select();
                return;
            }
            const icono = boton.innerHTML;
            boton.innerHTML = '<i class="fa-solid fa-check"></i>';
            boton.title = boton.dataset.copiado;
            setTimeout(() => { boton.innerHTML = icono; }, 1500);
        });
    </script>
@endsection
