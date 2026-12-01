@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';
    $nombreMes = fn ($m) => $m ? ucfirst(\Carbon\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->translatedFormat('F')) : '—';
@endphp

@section('main-content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 m-0 text-gray-800">{{ __(['lentes' => 'client.lens_consumption_summary', 'gafas' => 'client.frames_consumption_summary', 'contactologia' => 'client.contact_consumption_summary'][$familia]) }} <small class="text-muted">({{ $weblogin }})</small></h1>

        {{-- Selector de año: los 3 últimos, como en el SIR antiguo --}}
        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route('consumos.familia_resumen', ['familia' => $familia] + $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>

    @if (empty($proveedores))
        <div class="card shadow mb-4">
            <div class="card-body">{{ __('client.no_information') }}</div>
        </div>
    @else
        <div class="row">
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.consumption_chart_by_supplier') }}</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="grafica-lentes-resumen" height="260"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.consumption_by_supplier') }} - {{ $year }}</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped tabla-consumos m-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('client.account') }}</th>
                                        <th>{{ __('client.supplier') }}</th>
                                        <th class="text-end">{{ __('client.consumption') }}</th>
                                        <th class="text-end">{{ __('client.updated_to') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($proveedores as $p)
                                        <tr>
                                            <td>{{ $p['cuenta'] }}</td>
                                            <td>{{ $p['nombre'] }}</td>
                                            <td class="text-end">{{ $eur($p['consumo']) }}</td>
                                            <td class="text-end">{{ $nombreMes($p['mes']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fila-total">
                                        <td colspan="2">{{ __('client.totals') }}</td>
                                        <td class="text-end">{{ $eur(array_sum(array_column($proveedores, 'consumo'))) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @php
            // Solo importes positivos: un abono neto no se puede pintar en un gráfico de tarta
            $grafica = collect($proveedores)
                ->where('consumo', '>', 0)
                ->map(fn ($p) => ['nombre' => $p['nombre'], 'consumo' => round($p['consumo'])])
                ->values();
        @endphp
        <script>
            (function () {
                var datos = {!! $grafica->toJson() !!};
                var colores = ['#00a091', '#4e73df', '#f6c23e', '#e74a3b', '#36b9cc', '#858796', '#1cc88a', '#fd7e14', '#6f42c1', '#20c997'];

                new Chart(document.getElementById('grafica-lentes-resumen'), {
                    type: 'pie',
                    data: {
                        labels: datos.map(function (d) { return d.nombre; }),
                        datasets: [{
                            data: datos.map(function (d) { return d.consumo; }),
                            backgroundColor: datos.map(function (d, i) { return colores[i % colores.length]; })
                        }]
                    },
                    options: {
                        legend: { position: 'bottom' },
                        tooltips: {
                            callbacks: {
                                label: function (item, data) {
                                    return data.labels[item.index] + ': ' +
                                        data.datasets[0].data[item.index].toLocaleString('es-ES') + ' €';
                                }
                            }
                        }
                    }
                });
            })();
        </script>
    @endif
@endsection
