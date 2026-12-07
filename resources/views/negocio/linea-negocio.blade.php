@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';
    // Texto de Nat_Sir_Faq (lleva <b> e <i>): solo se dejan esas etiquetas
    $html = fn ($t) => strip_tags((string) $t, '<b><i><br>');
@endphp

@section('main-content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 m-0 text-gray-800">{{ __('client.business_line') }} <small class="text-muted">({{ $weblogin }})</small></h1>

        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route('negocio.linea_negocio', $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>

    @foreach ($tablas as $anio => $lineas)
        <div class="card shadow mb-4">
            <div class="card-header">
                <h5 class="m-0">{{ __('client.business_line') }} {{ $anio }}</h5>
            </div>
            <div class="card-body p-0">
                @if (empty($lineas))
                    <p class="m-3">{{ __('client.no_information') }}</p>
                @else
                    @php
                        $totalMeses = array_fill(1, 12, 0.0);
                        foreach ($lineas as $l) {
                            foreach ($l['meses'] as $m => $v) {
                                $totalMeses[$m] += $v;
                            }
                        }
                    @endphp
                    <div class="table-responsive">
                        <table class="table table-sm table-striped tabla-consumos m-0">
                            <thead>
                                <tr>
                                    <th>{{ __('client.business_line_column') }}</th>
                                    <th class="text-end">{{ __('client.total') }} {{ $anio }}</th>
                                    @foreach ($meses as $nombreMes)
                                        <th class="text-end">{{ $nombreMes }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lineas as $clave => $l)
                                    <tr>
                                        <td class="fw-bold">{{ __("client.business_line_$clave") }}</td>
                                        <td class="text-end fw-bold">{{ $eur($l['total']) }}</td>
                                        @foreach ($l['meses'] as $v)
                                            <td class="text-end">{{ round($v) != 0 ? $eur($v) : '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fila-total">
                                    <td>{{ __('client.totals') }}</td>
                                    <td class="text-end">{{ $eur(array_sum($totalMeses)) }}</td>
                                    @foreach ($totalMeses as $v)
                                        <td class="text-end">{{ round($v) != 0 ? $eur($v) : '' }}</td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endforeach

    @if ($nota)
        <div class="card shadow mb-4">
            <div class="card-body small">
                <div class="mb-1">{!! $html($nota['pregunta']) !!}</div>
                <div>{!! $html($nota['respuesta']) !!}</div>
            </div>
        </div>
    @endif

    <div class="row">
        @foreach (array_reverse($tablas, true) as $anio => $lineas)
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.business_line_chart') }} {{ $anio }}</h5>
                    </div>
                    <div class="card-body">
                        @if (empty($lineas))
                            <p class="m-0">{{ __('client.no_information') }}</p>
                        @else
                            <canvas id="grafica-linea-negocio-{{ $anio }}" height="260"></canvas>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @php
        $graficas = collect($tablas)
            ->map(fn ($lineas) => collect($lineas)
                ->filter(fn ($l) => $l['total'] > 0)
                ->map(fn ($l, $clave) => ['nombre' => __("client.business_line_$clave"), 'importe' => round($l['total'])])
                ->values())
            ->filter(fn ($datos) => $datos->isNotEmpty());
    @endphp
    <script>
        (function () {
            var graficas = {!! $graficas->toJson() !!};
            var colores = ['#00a091', '#4e73df', '#f6c23e', '#e74a3b', '#36b9cc'];

            Object.keys(graficas).forEach(function (anio) {
                var datos = graficas[anio];
                var lienzo = document.getElementById('grafica-linea-negocio-' + anio);
                if (!lienzo) {
                    return;
                }
                new Chart(lienzo, {
                    type: 'pie',
                    data: {
                        labels: datos.map(function (d) { return d.nombre; }),
                        datasets: [{
                            data: datos.map(function (d) { return d.importe; }),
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
            });
        })();
    </script>
@endsection
