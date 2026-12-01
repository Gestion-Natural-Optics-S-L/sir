@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';
    $eurSigno = fn ($v) => ($v > 0 ? '+' : '') . number_format($v, 0, ',', '.') . ' €';
    $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.') . ' %';
    $color = fn ($v) => $v === null ? 'text-muted' : ($v >= 0 ? 'fidelidad-ok' : 'fidelidad-ko');
    $locale = app()->getLocale();
    $nombreMes = fn ($m) => ucfirst(\Carbon\Carbon::create(2000, $m, 1)->locale($locale)->translatedFormat('F'));
    $t = $datos['totales'];
    $mesCalculo = $datos['mes_calculo'];
    $anterior = $year - 1;
@endphp

@section('main-content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 m-0 text-gray-800">
            {{ __('client.supplier_consumption') }} {{ mb_strtoupper($datos['nombre']) }}
            <small class="text-muted">({{ $weblogin }})</small>
        </h1>

        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route('consumos.familia_proveedor', ['familia' => $familia, 'proveedor' => $datos['cuenta']] + $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Cabecera: proveedor, mes de cálculo y meses actualizados por tipo de cierre --}}
    <div class="card shadow mb-4">
        <div class="card-header">
            <h5 class="m-0">{{ __(['lentes' => 'client.lens_purchases', 'gafas' => 'client.frames_purchases', 'contactologia' => 'client.contact_purchases'][$familia]) }}</h5>
        </div>
        <div class="card-body d-flex flex-wrap justify-content-between gap-3">
            <div>
                <div class="fs-4 fw-bold">{{ ucwords(mb_strtolower($weblogin)) }}</div>
                <div><i>{{ __('client.supplier') }}: {{ mb_strtoupper($datos['nombre']) }} ({{ $datos['cuenta'] }})</i></div>
                <div><i>{{ __('client.info_updated_to') }}: {{ $nombreMes($mesCalculo) }} ({{ $mesCalculo }})</i></div>
            </div>

            @if (!empty($datos['cierres']))
                <div class="small">
                    <div class="text-end mb-1">{{ __('client.updated_to') }}</div>
                    @foreach ($datos['cierres'] as $cierre)
                        <div class="d-flex align-items-center justify-content-end gap-1 mb-1">
                            @if ($cierre['tipo'] === 'FC' && $datos['maleta'])
                                <i class="fa-solid fa-briefcase text-success" title="{{ __('client.active_case_contract') }}"></i>
                            @endif
                            <b class="me-1">{{ $cierre['tipo'] }}</b>
                            @foreach (range(1, 12) as $m)
                                @php $hecho = $cierre['fecha']->year > $year || ($cierre['fecha']->year === $year && $m <= $cierre['fecha']->month); @endphp
                                <span class="mes-cierre {{ $hecho ? 'mes-cierre-hecho' : '' }}">{{ mb_strtoupper(mb_substr($nombreMes($m), 0, 3)) }}</span>
                            @endforeach
                            @if ($cierre['fecha']->year !== $year)
                                <span class="text-muted ms-1">({{ $cierre['fecha']->year }})</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if (!$datos['hay_datos'])
        <div class="card shadow mb-4">
            <div class="card-body">{{ __('client.no_supplier_consumption', ['year' => $year, 'anterior' => $anterior]) }}</div>
        </div>
    @else
        <div class="row">
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.annual_consumption') }}</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm m-0">
                            <tr>
                                <td>{{ __('client.done_during_year', ['year' => $anterior]) }}<br><i class="small">{{ __('client.in_consumption_euros') }}</i></td>
                                <td class="text-end text-nowrap fw-bold">{{ $eur($t['anterior']) }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.valuation_to_date') }} ({{ $nombreMes($mesCalculo) }})</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm m-0">
                            <tr>
                                <td>{{ __('client.done_to_date', ['mes' => $nombreMes($mesCalculo), 'year' => $anterior]) }}</td>
                                <td class="text-end text-nowrap fw-bold">{{ $eur($t['anterior_a_fecha']) }}</td>
                            </tr>
                            <tr>
                                <td>{{ __('client.done_to_date', ['mes' => $nombreMes($mesCalculo), 'year' => $year]) }}</td>
                                <td class="text-end text-nowrap fw-bold">{{ $eur($t['actual']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-end">{{ __('client.difference_euros') }}</td>
                                <td class="text-end text-nowrap fw-bold {{ $color($t['diferencia']) }}">{{ $eurSigno($t['diferencia']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-end">{{ __('client.difference_percent') }}</td>
                                <td class="text-end text-nowrap fw-bold {{ $color($t['porcentaje']) }}">{{ $pct($t['porcentaje']) }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.evolution_chart') }}</h5>
                        <small>{{ __('client.in_consumption_euros') }}</small>
                    </div>
                    <div class="card-body">
                        <canvas id="grafica-lentes-proveedor" height="260"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.evolution_details') }}</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped tabla-consumos m-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('client.month') }}</th>
                                        <th class="text-end">{{ __('client.done') }} {{ $year }}</th>
                                        <th class="text-end">{{ __('client.done') }} {{ $anterior }}</th>
                                        <th class="text-end" colspan="2">{{ __('client.current_vs_previous') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($datos['meses'] as $m => $fila)
                                        <tr>
                                            <td>{{ $nombreMes($m) }}</td>
                                            <td class="text-end">{{ $eur($fila['actual']) }}</td>
                                            <td class="text-end">{{ $eur($fila['anterior']) }}</td>
                                            @if ($fila['diferencia'] === null)
                                                <td colspan="2"></td>
                                            @else
                                                <td class="text-end {{ $color($fila['diferencia']) }}">{{ $eurSigno($fila['diferencia']) }}</td>
                                                <td class="text-end">{{ $pct($fila['porcentaje']) }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fila-total">
                                        <td>{{ __('client.totals') }}</td>
                                        <td class="text-end">{{ $eur($t['actual']) }}</td>
                                        <td class="text-end">{{ $eur($t['anterior']) }}</td>
                                        <td colspan="2"></td>
                                    </tr>
                                    <tr class="fila-total">
                                        <td>
                                            {{ __('client.averages') }}
                                            <i class="fa-solid fa-circle-info text-muted"
                                                title="{{ __('client.averages_help', ['meses' => $mesCalculo, 'anterior' => $anterior]) }}"></i>
                                        </td>
                                        <td class="text-end">{{ $eur($t['promedio_actual']) }}</td>
                                        <td class="text-end">{{ $eur($t['promedio_anterior']) }}</td>
                                        <td class="text-end {{ $color($t['promedio_dif']) }}">{{ $eurSigno($t['promedio_dif']) }}</td>
                                        <td class="text-end">{{ $pct($t['promedio_pct']) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            (function () {
                var meses = @json(collect(range(1, 12))->map(fn ($m) => $nombreMes($m)));
                var filas = @json(array_values($datos['meses']));

                new Chart(document.getElementById('grafica-lentes-proveedor'), {
                    type: 'bar',
                    data: {
                        labels: meses,
                        datasets: [{
                            label: @json(__('client.consumption') . ' ' . $year),
                            backgroundColor: '#00a091',
                            data: filas.map(function (f) { return Math.round(f.actual); })
                        }, {
                            label: @json(__('client.consumption') . ' ' . $anterior),
                            backgroundColor: '#b7b9cc',
                            data: filas.map(function (f) { return Math.round(f.anterior); })
                        }]
                    },
                    options: {
                        scales: {
                            xAxes: [{ ticks: { autoSkip: false, maxRotation: 45, minRotation: 45 } }],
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
