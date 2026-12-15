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

    @php
        // Los dos años se comparan hasta el mismo mes: con el año en curso, hasta el último mes completo
        $anterior = $year - 1;
        $hastaMes = $year === now()->year ? max(1, now()->month - 1) : 12;
        $aFecha = fn ($anio, $clave) => round(array_sum(array_slice($tablas[$anio][$clave]['meses'] ?? [], 0, $hastaMes)));
        $claves = array_keys($tablas[$year] + $tablas[$anterior]);
        $grafica = [
            'etiquetas' => array_map(fn ($c) => __("client.business_line_$c"), $claves),
            'actual'    => array_map(fn ($c) => $aFecha($year, $c), $claves),
            'anterior'  => array_map(fn ($c) => $aFecha($anterior, $c), $claves),
            'nombreActual'   => (string) $year,
            'nombreAnterior' => (string) $anterior,
        ];
        $nombreHastaMes = \Carbon\Carbon::create(2000, $hastaMes, 1)->locale(app()->getLocale())->translatedFormat('F');
    @endphp
    @if (!empty($claves))
        <div class="card shadow mb-4">
            <div class="card-header">
                <h5 class="m-0">{{ __('client.business_line_chart') }} {{ $year }} / {{ $anterior }}</h5>
                <small>{{ __('client.months_compared', ['mes' => $nombreHastaMes]) }}</small>
            </div>
            <div class="card-body grafica-fija">
                <canvas id="grafica-linea-negocio"></canvas>
            </div>
        </div>
        <script>SirGraficas.comparar('grafica-linea-negocio', @json($grafica));</script>
    @endif
@endsection
