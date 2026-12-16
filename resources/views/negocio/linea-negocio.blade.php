@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';
    // Texto de Nat_Sir_Faq (lleva <b> e <i>): solo se dejan esas etiquetas
    $html = fn ($t) => strip_tags((string) $t, '<b><i><br>');
@endphp

@section('cabecera')
    {{ __('client.business_line') }} <small class="text-muted">({{ $weblogin }})</small>
@endsection

@section('filtros')
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mb-3">
        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route('negocio.linea_negocio', $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection

@section('main-content')
    @if ($hastaMes === 0 || empty($comparativa['filas']))
        <div class="card shadow mb-4">
            <div class="card-body">{{ $hastaMes === 0 ? __('client.no_closed_months', ['year' => $year, 'anterior' => $year - 1]) : __('client.no_information') }}</div>
        </div>
    @else
        @php
            $anterior = $year - 1;
            $total = $comparativa['total'];
            $nombreLinea = fn ($clave) => __("client.business_line_$clave");
            $periodo = $hastaMes === 12 ? '' : ' (' . mb_strtolower($hastaMes === 1 ? $meses[1] : $meses[1] . '–' . $meses[$hastaMes]) . ')';
            $nombreHastaMes = \Carbon\Carbon::create(2000, $hastaMes, 1)->locale(app()->getLocale())->translatedFormat('F');
            $grafica = [
                'etiquetas' => array_map($nombreLinea, array_keys($comparativa['filas'])),
                'actual'    => array_column($comparativa['filas'], 'actual'),
                'anterior'  => array_column($comparativa['filas'], 'anterior'),
                'nombreActual'   => (string) $year,
                'nombreAnterior' => (string) $anterior,
            ];
        @endphp

        @include('partials.resumen-comparativa', [
            'tituloActual'   => $year . $periodo,
            'tituloAnterior' => __('client.same_period', ['year' => $anterior]),
            'nombre'         => $nombreLinea,
        ])

        <div class="row">
            <div class="col-xl-6 d-flex">
                <div class="card shadow mb-4 w-100">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.business_line_chart') }} {{ $year }} / {{ $anterior }}</h5>
                        <small>{{ __('client.months_compared', ['mes' => $nombreHastaMes]) }}</small>
                    </div>
                    <div class="card-body">
                        <div class="grafica-fija">
                            <canvas id="grafica-linea-negocio" role="img" aria-label="{{ __('client.business_line_chart') }} {{ $year }} / {{ $anterior }}"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6 d-flex">
                <div class="card shadow mb-4 w-100">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.comparison_by_line') }}</h5>
                        <small>{{ __('client.months_compared', ['mes' => $nombreHastaMes]) }}</small>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-sm table-striped tabla-consumos tabla-comparativa m-0">
                            <thead>
                                <tr>
                                    <th>{{ __('client.business_line_column') }}</th>
                                    <th class="text-end">{{ $year }}</th>
                                    <th class="text-end">{{ $anterior }}</th>
                                    <th class="text-end">{{ __('client.difference') }}</th>
                                    <th class="text-end">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($comparativa['filas'] as $clave => $f)
                                    <tr>
                                        <td class="fw-bold">{{ $nombreLinea($clave) }}</td>
                                        <td class="text-end">{{ $eur($f['actual']) }}</td>
                                        <td class="text-end">{{ $eur($f['anterior']) }}</td>
                                        <td class="text-end">@include('partials.variacion', ['valor' => $f['diferencia'], 'unidad' => '€'])</td>
                                        <td class="text-end">@include('partials.variacion', ['valor' => $f['porcentaje'], 'unidad' => '%', 'flecha' => false])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fila-total">
                                    <td>{{ __('client.totals') }}</td>
                                    <td class="text-end">{{ $eur($total['actual']) }}</td>
                                    <td class="text-end">{{ $eur($total['anterior']) }}</td>
                                    <td class="text-end">@include('partials.variacion', ['valor' => $total['diferencia'], 'unidad' => '€'])</td>
                                    <td class="text-end">@include('partials.variacion', ['valor' => $total['porcentaje'], 'unidad' => '%', 'flecha' => false])</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <script>SirGraficas.comparar('grafica-linea-negocio', @json($grafica));</script>

        <details class="card shadow mb-4 detalle-plegable">
            <summary>{{ __('client.monthly_detail') }}</summary>
            @foreach ($tablas as $anio => $lineas)
                <div class="border-top">
                    <h6 class="px-3 pt-3 fw-bold">{{ __('client.business_line') }} {{ $anio }}</h6>
                    <div>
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
        </details>
    @endif

    @if ($nota)
        <div class="card shadow mb-4">
            <div class="card-body small">
                <div class="mb-1">{!! $html($nota['pregunta']) !!}</div>
                <div>{!! $html($nota['respuesta']) !!}</div>
            </div>
        </div>
    @endif
@endsection
