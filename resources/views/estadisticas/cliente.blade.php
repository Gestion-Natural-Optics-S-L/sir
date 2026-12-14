@extends('layouts.admin')

{{--
    Estadísticas (evolucion = meses de la cuenta) y Estadística WebLogin (agrupacion = totales de
    todas las tiendas del weblogin). Ver EstadisticasController.
--}}

@php
    $eur = fn ($v) => number_format((float) $v, 0, ',', '.') . ' €';
    $texto = fn ($v) => trim((string) $v) !== '' ? trim((string) $v) : '—';
    $graficas = [];
@endphp

@section('main-content')
    <h1 class="h3 mb-3 text-gray-800">
        {{ $agrupacion ? __('client.stats_weblogin_title') : __('client.stats_title') }}
        <small class="text-muted">({{ $weblogin }})</small>
    </h1>

    <div class="row">
        {{-- Ficha de la cuenta --}}
        <div class="col-lg-6 d-flex flex-column">
            <div class="card shadow mb-4 flex-fill">
                <div class="card-header">
                    <h5 class="m-0">
                        {{ __('client.stats_client_data') }}
                        @if ($cliente)
                            <small class="text-muted">({{ $cliente->Cuenta }}) {{ $cliente->Nombre }}</small>
                        @endif
                    </h5>
                </div>
                <div class="card-body">
                    @if (!$cliente)
                        <p class="m-0">{{ __('client.no_information') }}</p>
                    @else
                        <table class="table table-sm table-striped tabla-estadisticas">
                            <tbody>
                                <tr><th>{{ __('client.trade_name') }}</th><td colspan="3">{{ $cliente->Cuenta }} {{ $cliente->Nombre }}</td></tr>
                                <tr><th>{{ __('client.tax_name') }}</th><td colspan="3">{{ $texto($cliente->Nombre) }}</td></tr>
                                <tr><th>{{ __('client.address') }}</th><td colspan="3" class="text-preline">{{ $texto($cliente->Direccion) }}</td></tr>
                                <tr>
                                    <th>{{ __('client.stats_city') }}</th><td>{{ $texto($cliente->Ciudad) }}</td>
                                    <th>{{ __('client.stats_zip') }}</th><td>{{ $texto($cliente->CP) }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('client.stats_phone') }}</th><td>{{ $texto($cliente->Telefono) }}</td>
                                    <th>{{ __('client.stats_email') }}</th><td>{{ $texto($cliente->Email) }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('client.payment') }}</th><td>{{ $texto($cliente->FormaPago) }}</td>
                                    <th>{{ __('client.stats_vat') }}</th><td>{{ $texto($cliente->CIF) }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <h6 class="mt-4">{{ __('client.stats_assigned_staff') }}</h6>
                        <table class="table table-sm table-striped tabla-estadisticas">
                            <tbody>
                                <tr><th>{{ __('client.stats_advisor') }}</th><td>{{ $texto($cliente->Asesor) }}</td></tr>
                                <tr><th>{{ __('client.stats_telemarketing') }}</th><td>{{ $texto($cliente->Telemarketing) }}</td></tr>
                                <tr><th>{{ __('client.stats_cs') }}</th><td>{{ $texto($cliente->Cs) }}</td></tr>
                                <tr><th>{{ __('client.stats_product') }}</th><td>{{ $texto($cliente->Producto) }}</td></tr>
                                <tr><th>{{ __('client.stats_account_manager') }}</th><td>{{ $texto($cliente->GestorCuenta) }}</td></tr>
                            </tbody>
                        </table>

                        @include('estadisticas.partials.facturacion', ['id' => 'cuenta', 'facturacion' => $facturacion])

                        <h6 class="mt-4">{{ __('client.stats_credit_limit') }}</h6>
                        <table class="table table-sm table-striped tabla-estadisticas m-0">
                            <tbody>
                                <tr>
                                    <th>{{ __('client.stats_credit_mandatory') }}</th>
                                    <td>{{ (int) $cliente->LimiteObligatorio === 1 ? __('client.yes') : __('client.no') }}</td>
                                </tr>
                                <tr><th>{{ __('client.stats_credit_rating') }}</th><td>{{ $texto($cliente->CreditoTasacion) }}</td></tr>
                                <tr><th>{{ __('client.stats_credit_limit') }}</th><td>{{ $eur($cliente->CreditoMaximo) }}</td></tr>
                            </tbody>
                        </table>
                        @php $graficas['facturacion-cuenta'] = $facturacion; @endphp
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6 d-flex flex-column">
            @if ($agrupacion)
                {{-- Totales de todas las tiendas del weblogin --}}
                <div class="card shadow mb-4 flex-fill">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.stats_group_totals', ['weblogin' => $weblogin]) }}</h5>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div>
                        <h6>{{ __('client.stats_group_stores') }}</h6>
                        @if (empty($agrupacion['tiendas']))
                            <p>{{ __('client.no_information') }}</p>
                        @else
                            <div class="table-responsive stats-tiendas">
                                <table class="table table-sm table-striped m-0">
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

                        @include('estadisticas.partials.facturacion', ['id' => 'agrupacion', 'facturacion' => $agrupacion['facturacion']])
                        @php $graficas['facturacion-agrupacion'] = $agrupacion['facturacion']; @endphp

                        <h6 class="mt-4">{{ __('client.stats_group_evolution') }}</h6>
                        </div>
                        @if (empty($agrupacion['evolucion']))
                            <p class="m-0">{{ __('client.no_information') }}</p>
                        @else
                            {{-- La gráfica ocupa el alto que sobra para igualar la tarjeta de la izquierda --}}
                            <div class="stats-grafica-flexible">
                                <canvas id="grafica-evolucion-agrupacion"></canvas>
                            </div>
                            @php $graficas['evolucion-agrupacion'] = collect($agrupacion['evolucion'])->pluck('importe', 'etiqueta')->all(); @endphp
                        @endif
                    </div>
                </div>
            @else
                {{-- Evolución mensual de la cuenta --}}
                <div class="card shadow mb-4 flex-fill">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.stats_evolution') }}</h5>
                    </div>
                    <div class="card-body d-flex flex-column">
                        @if (empty($evolucion))
                            <p class="m-0">{{ __('client.no_information') }}</p>
                        @else
                            <div class="stats-grafica-flexible">
                                <canvas id="grafica-evolucion-cuenta"></canvas>
                            </div>
                            @php $graficas['evolucion-cuenta'] = collect($evolucion)->pluck('importe', 'etiqueta')->all(); @endphp
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    @php
        // Cada gráfica: etiquetas y valores en orden (no como objeto, para no perder el orden de los años)
        $graficas = collect($graficas)
            ->filter(fn ($d) => !empty($d))
            ->map(fn ($d) => ['etiquetas' => array_map('strval', array_keys($d)), 'valores' => array_map(fn ($v) => round($v), array_values($d))]);
    @endphp
    <script>
        (function () {
            var graficas = {!! $graficas->toJson() !!};
            var euros = function (v) { return Number(v).toLocaleString('es-ES') + ' €'; };

            Object.keys(graficas).forEach(function (id) {
                var lienzo = document.getElementById('grafica-' + id);
                if (!lienzo) {
                    return;
                }
                // Las gráficas de evolución se estiran al alto de su contenedor
                var flexible = lienzo.parentNode.classList.contains('stats-grafica-flexible');
                new Chart(lienzo, {
                    type: 'bar',
                    data: {
                        labels: graficas[id].etiquetas,
                        datasets: [{ label: '{{ __('client.stats_amount') }}', data: graficas[id].valores, backgroundColor: '#00a091' }]
                    },
                    options: {
                        maintainAspectRatio: !flexible,
                        legend: { display: false },
                        scales: { yAxes: [{ ticks: { beginAtZero: true, callback: euros } }] },
                        tooltips: { callbacks: { label: function (item) { return euros(item.yLabel); } } }
                    }
                });
            });
        })();
    </script>
@endsection
