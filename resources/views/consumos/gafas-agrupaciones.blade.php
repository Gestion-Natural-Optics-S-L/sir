@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format(round($v) + 0, 0, ',', '.') . ' €';
    $eurSigno = fn ($v) => (round($v) > 0 ? '+' : '') . $eur($v);
    $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.') . ' %';
    $color = fn ($v) => $v === null ? 'text-muted' : ($v >= 0 ? 'fidelidad-ok' : 'fidelidad-ko');
    $mesCalculo = $datos['mes_calculo'];
    $nombreMesCalculo = ucfirst(\Carbon\Carbon::create(2000, $mesCalculo, 1)->locale(app()->getLocale())->translatedFormat('F'));
    $anterior = $year - 1;
    $filas = $datos['filas'];
    $total = $datos['total'];
@endphp

@section('main-content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 m-0 text-gray-800">{{ __('client.frames_by_type') }} <small class="text-muted">({{ $weblogin }})</small></h1>

        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route('consumos.gafas_agrupaciones', $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>

    @if (empty($filas))
        <div class="card shadow mb-4">
            <div class="card-body">{{ __('client.no_information') }}</div>
        </div>
    @else
        {{-- Importe por agrupación y mes del año elegido --}}
        <div class="card shadow mb-4">
            <div class="card-header">
                <h5 class="m-0">{{ __('client.frames_invoiced_by_type') }} - {{ $year }}</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped tabla-consumos m-0">
                        <thead>
                            <tr>
                                <th>{{ __('client.grouping') }}</th>
                                <th class="text-end">{{ __('client.total') }}</th>
                                @foreach ($meses as $mes)
                                    <th class="text-end">{{ $mes }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($filas as $f)
                                <tr>
                                    <td>{{ $f['nombre'] }}</td>
                                    <td class="text-end fw-bold">{{ $eur($f['total']) }}</td>
                                    @foreach ($f['meses'] as $importe)
                                        <td class="text-end">{{ $eur($importe) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fila-total">
                                <td>{{ __('client.totals') }}</td>
                                <td class="text-end">{{ $eur($total['total']) }}</td>
                                @foreach ($total['meses'] as $importe)
                                    <td class="text-end">{{ $eur($importe) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- Comparación con el año anterior hasta el mismo mes --}}
        <div class="row">
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.valuation_to_date') }} ({{ $nombreMesCalculo }})</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped tabla-consumos m-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('client.grouping') }}</th>
                                        <th class="text-end">{{ $year }}</th>
                                        <th class="text-end">{{ $anterior }}</th>
                                        <th class="text-end">{{ __('client.difference_euros') }}</th>
                                        <th class="text-end">%</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($filas as $f)
                                        <tr>
                                            <td>{{ $f['nombre'] }}</td>
                                            <td class="text-end">{{ $eur($f['a_fecha']) }}</td>
                                            <td class="text-end">{{ $eur($f['anterior_a_fecha']) }}</td>
                                            <td class="text-end {{ $color($f['diferencia']) }}">{{ $eurSigno($f['diferencia']) }}</td>
                                            <td class="text-end {{ $color($f['porcentaje']) }}">{{ $pct($f['porcentaje']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fila-total">
                                        <td>{{ __('client.totals') }}</td>
                                        <td class="text-end">{{ $eur($total['a_fecha']) }}</td>
                                        <td class="text-end">{{ $eur($total['anterior_a_fecha']) }}</td>
                                        <td class="text-end {{ $color($total['diferencia']) }}">{{ $eurSigno($total['diferencia']) }}</td>
                                        <td class="text-end {{ $color($total['porcentaje']) }}">{{ $pct($total['porcentaje']) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <p class="small text-muted m-2">{{ __('client.months_compared', ['mes' => $nombreMesCalculo]) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.evolution_chart') }}</h5>
                        <small>{{ __('client.months_compared', ['mes' => $nombreMesCalculo]) }}</small>
                    </div>
                    <div class="card-body">
                        <canvas id="grafica-gafas-agrupaciones" height="260"></canvas>
                    </div>
                </div>
            </div>
        </div>

        @php
            $grafica = [
                'labels'   => array_column($filas, 'nombre'),
                'actual'   => array_map(fn ($f) => round($f['a_fecha']), $filas),
                'anterior' => array_map(fn ($f) => round($f['anterior_a_fecha']), $filas),
                'etiquetaActual'   => (string) $year,
                'etiquetaAnterior' => (string) $anterior,
            ];
        @endphp
        <script>
            (function () {
                var g = {!! json_encode($grafica, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!};

                new Chart(document.getElementById('grafica-gafas-agrupaciones'), {
                    type: 'bar',
                    data: {
                        labels: g.labels,
                        datasets: [
                            { label: g.etiquetaActual, backgroundColor: '#00a091', data: g.actual },
                            { label: g.etiquetaAnterior, backgroundColor: '#b7b9cc', data: g.anterior }
                        ]
                    },
                    options: {
                        scales: {
                            yAxes: [{ ticks: { beginAtZero: true, callback: function (v) { return v.toLocaleString('es-ES') + ' €'; } } }]
                        },
                        tooltips: {
                            callbacks: {
                                label: function (item, data) {
                                    return data.datasets[item.datasetIndex].label + ': ' + item.yLabel.toLocaleString('es-ES') + ' €';
                                }
                            }
                        }
                    }
                });
            })();
        </script>
    @endif
@endsection
