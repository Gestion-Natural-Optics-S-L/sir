@extends('layouts.admin')

{{--
    Estadísticas (de la cuenta) y Estadística WebLogin ($agrupacion: totales de todas las tiendas del
    weblogin). Arriba, resumen y evolución; debajo, los datos de la cuenta. Ver EstadisticasController.
--}}

@php
    $eur = fn ($v) => number_format((float) $v, 0, ',', '.') . ' €';
    $texto = fn ($v) => trim((string) $v) !== '' ? trim((string) $v) : '—';
    $locale = app()->getLocale();
    // "2026-11" => "NOV 2026"
    $nombreMes = fn ($clave) => mb_strtoupper(rtrim(\Carbon\Carbon::parse("$clave-01")->locale($locale)->translatedFormat('M'), '.')) . ' ' . substr($clave, 0, 4);
    $hayComparativa = !empty($comparativa['filas']);
@endphp

@section('cabecera')
    {{ $agrupacion ? __('client.stats_weblogin_title') : __('client.stats_title') }}
    <small class="text-muted">({{ $weblogin }})</small>
@endsection

@section('main-content')
    @if ($agrupacion)
        <h5 class="mb-3">{{ __('client.stats_group_totals', ['weblogin' => $weblogin]) }}</h5>
    @endif

    @if ($hayComparativa)
        @include('partials.resumen-comparativa', [
            'tituloActual'   => __('client.stats_last12'),
            'tituloAnterior' => __('client.stats_previous12'),
            'nombre'         => $nombreMes,
        ])
    @endif

    <div class="row">
        <div class="col-xl-8 d-flex">
            <div class="card shadow mb-4 w-100">
                <div class="card-header">
                    <h5 class="m-0">{{ $agrupacion ? __('client.stats_group_evolution') : __('client.stats_evolution') }}</h5>
                    @if ($hayComparativa)
                        <small>{{ __('client.stats_months_help', ['desde' => $nombreMes(array_key_first($comparativa['filas'])), 'hasta' => $nombreMes(array_key_last($comparativa['filas']))]) }}</small>
                    @endif
                </div>
                <div class="card-body d-flex flex-column">
                    @if (!$hayComparativa)
                        <p class="m-0">{{ __('client.no_information') }}</p>
                    @else
                        {{-- Ocupa el alto que sobra para igualar la tarjeta de al lado --}}
                        <div class="stats-grafica-flexible">
                            <canvas id="grafica-evolucion" role="img" aria-label="{{ $agrupacion ? __('client.stats_group_evolution') : __('client.stats_evolution') }}"></canvas>
                        </div>
                        @php
                            $grafica = [
                                'etiquetas' => array_map($nombreMes, array_keys($comparativa['filas'])),
                                'actual'    => array_column($comparativa['filas'], 'actual'),
                                'anterior'  => array_column($comparativa['filas'], 'anterior'),
                                'nombreActual'   => __('client.stats_last12'),
                                'nombreAnterior' => __('client.stats_previous12'),
                            ];
                        @endphp
                        <script>SirGraficas.comparar('grafica-evolucion', @json($grafica));</script>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-4 d-flex">
            @include('estadisticas.partials.facturacion', ['id' => 'principal', 'facturacion' => $agrupacion ? $agrupacion['facturacion'] : $facturacion])
        </div>
    </div>

    @if ($hayComparativa)
        <details class="card shadow mb-4 detalle-plegable">
            <summary>{{ __('client.monthly_detail') }}</summary>
            <div class="table-responsive border-top">
                <table class="table table-sm table-striped tabla-consumos tabla-comparativa m-0">
                    <thead>
                        <tr>
                            <th>{{ __('client.month') }}</th>
                            <th class="text-end">{{ __('client.stats_last12') }}</th>
                            <th class="text-end">{{ __('client.stats_previous12') }}</th>
                            <th class="text-end">{{ __('client.difference') }}</th>
                            <th class="text-end">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comparativa['filas'] as $clave => $f)
                            <tr>
                                <td class="fw-bold">{{ $nombreMes($clave) }}</td>
                                <td class="text-end">{{ $eur($f['actual']) }}</td>
                                <td class="text-end">{{ $eur($f['anterior']) }}</td>
                                <td class="text-end">@include('partials.variacion', ['valor' => $f['diferencia'], 'unidad' => '€'])</td>
                                <td class="text-end">@include('partials.variacion', ['valor' => $f['porcentaje'], 'unidad' => '%', 'flecha' => false])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif

    @if ($agrupacion)
        <div class="card shadow mb-4">
            <div class="card-header">
                <h5 class="m-0">{{ __('client.stats_group_stores') }} ({{ count($agrupacion['tiendas']) }})</h5>
            </div>
            @if (empty($agrupacion['tiendas']))
                <div class="card-body">{{ __('client.no_information') }}</div>
            @else
                <div class="table-responsive stats-tiendas">
                    <table class="table table-sm table-striped tabla-consumos m-0">
                        <tbody>
                            @foreach ($agrupacion['tiendas'] as $t)
                                <tr>
                                    <td>{{ $t->Cuenta }}</td>
                                    <td>{{ $t->Nombre }}</td>
                                    <td>{{ trim($t->Direccion) }}{{ trim($t->Ciudad) !== '' ? ', ' . trim($t->Ciudad) : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- Datos de la cuenta --}}
    @if (!$cliente)
        <div class="card shadow mb-4">
            <div class="card-header"><h5 class="m-0">{{ __('client.stats_client_data') }}</h5></div>
            <div class="card-body">{{ __('client.no_information') }}</div>
        </div>
    @else
        @php
            $bloques = [
                'client.stats_client_data' => [
                    'client.tax_name'    => $texto($cliente->Nombre),
                    'client.stats_vat'   => $texto($cliente->CIF),
                    'client.address'     => $texto($cliente->Direccion),
                    'client.stats_city'  => $texto($cliente->Ciudad),
                    'client.stats_zip'   => $texto($cliente->CP),
                    'client.stats_phone' => $texto($cliente->Telefono),
                    'client.stats_email' => $texto($cliente->Email),
                    'client.payment'     => $texto($cliente->FormaPago),
                ],
                'client.stats_assigned_staff' => [
                    'client.stats_advisor'         => $texto($cliente->Asesor),
                    'client.stats_telemarketing'   => $texto($cliente->Telemarketing),
                    'client.stats_cs'              => $texto($cliente->Cs),
                    'client.stats_product'         => $texto($cliente->Producto),
                    'client.stats_account_manager' => $texto($cliente->GestorCuenta),
                ],
                'client.stats_credit_limit' => [
                    'client.stats_credit_limit'     => $eur($cliente->CreditoMaximo),
                    'client.stats_credit_mandatory' => (int) $cliente->LimiteObligatorio === 1 ? __('client.yes') : __('client.no'),
                    'client.stats_credit_rating'    => $texto($cliente->CreditoTasacion),
                ],
            ];
        @endphp
        <div class="row">
            @foreach ($bloques as $titulo => $datos)
                <div class="{{ $loop->first ? 'col-xl-6' : 'col-md-6 col-xl-3' }} d-flex">
                    <div class="card shadow mb-4 w-100">
                        <div class="card-header">
                            <h5 class="m-0">
                                {{ __($titulo) }}
                                @if ($loop->first)<small class="text-muted">({{ $cliente->Cuenta }})</small>@endif
                            </h5>
                        </div>
                        <dl class="card-body stats-datos {{ $loop->first ? 'stats-datos-2' : '' }}">
                            @foreach ($datos as $etiqueta => $valor)
                                <div>
                                    <dt>{{ __($etiqueta) }}</dt>
                                    <dd>{{ $valor }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- En Estadística WebLogin la facturación de arriba es la de todas las tiendas: esta es la de la cuenta --}}
        @if ($agrupacion)
            <div class="row">
                <div class="col-xl-6">
                    @include('estadisticas.partials.facturacion', ['id' => 'cuenta', 'facturacion' => $facturacion, 'cuenta' => $cliente->Cuenta])
                </div>
            </div>
        @endif
    @endif
@endsection
