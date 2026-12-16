@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';
@endphp

@section('cabecera')
    {{ __(['lentes' => 'client.lens_consumption_summary', 'gafas' => 'client.frames_consumption_summary', 'contactologia' => 'client.contact_consumption_summary', 'audio' => 'client.audio_consumption_summary'][$familia]) }} <small class="text-muted">({{ $weblogin }})</small>
@endsection

@section('filtros')
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mb-3">
        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route('consumos.familia_resumen', ['familia' => $familia] + $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection

@section('main-content')
    @if (empty($comparativa['filas']))
        <div class="card shadow mb-4">
            <div class="card-body">{{ $mes_sin_cierre === 0 ? __('client.no_closed_months', ['year' => $year, 'anterior' => $year - 1]) : __('client.no_information') }}</div>
        </div>
    @else
        @php
            $anterior = $year - 1;
            $total = $comparativa['total'];
            $filas = $comparativa['filas'];
            $mes = fn ($m, $formato = 'F') => \Carbon\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->translatedFormat($formato);

            // Si todos los proveedores llegan al mismo mes, el periodo se puede decir con una sola frase
            $hasta = array_unique($comparativa['hasta']);
            $mesComun = count($hasta) === 1 ? reset($hasta) : null;
            $periodo = $mesComun === null || $mesComun === 12 ? '' : ' (' . ($mesComun === 1 ? $mes(1, 'M') : $mes(1, 'M') . '–' . $mes($mesComun, 'M')) . ')';
            $nota = $mesComun
                ? __('client.months_compared', ['mes' => $mes($mesComun)])
                : __('client.months_compared_supplier', ['mes' => $mes($mes_sin_cierre)]);
            $hayCierres = collect($filas)->keys()->contains(fn ($cuenta) => $proveedores[$cuenta]['cierre']);

            // La barra más larga es el mayor importe de los dos años
            $maximo = max(1, ...array_column($filas, 'actual'), ...array_column($filas, 'anterior'));
            // Hay cuentas distintas con el mismo nombre ("PROVEEDOR NOG"): en las tarjetas se añade la cuenta
            $nombres = array_count_values(array_column(array_intersect_key($proveedores, $filas), 'nombre'));
            $nombreTarjeta = fn ($cuenta) => $proveedores[$cuenta]['nombre'] . ($nombres[$proveedores[$cuenta]['nombre']] > 1 ? ' (' . $proveedores[$cuenta]['cuenta'] . ')' : '');
            $ancho = fn ($v) => round(max(0, $v) / $maximo * 100, 2);
        @endphp

        @include('partials.resumen-comparativa', [
            'tituloActual'   => $year . $periodo,
            'tituloAnterior' => __('client.same_period', ['year' => $anterior]),
            'nombre'         => $nombreTarjeta,
        ])

        <div class="card shadow mb-4">
            <div class="card-header">
                <h5 class="m-0">{{ __('client.consumption_by_supplier') }}</h5>
                <small>{{ $nota }}</small>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-striped tabla-consumos tabla-comparativa m-0">
                    <thead>
                        <tr>
                            <th>{{ __('client.supplier') }}</th>
                            <th class="text-end"><span class="barra-fila barra-leyenda" aria-hidden="true"></span>{{ $year }}</th>
                            <th class="text-end"><span class="barra-fila barra-anterior barra-leyenda" aria-hidden="true"></span>{{ $anterior }}</th>
                            <th class="text-end">{{ __('client.difference') }}</th>
                            <th class="text-end">%</th>
                            <th class="text-end d-none d-md-table-cell">{{ __('client.share_of_total') }} {{ $year }}</th>
                            @if ($hayCierres)
                                <th class="text-end d-none d-md-table-cell">{{ __('client.updated_to') }}</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($filas as $cuenta => $f)
                            @php $p = $proveedores[$cuenta]; @endphp
                            <tr>
                                <td class="celda-barras">
                                    <span class="fw-bold">{{ $p['nombre'] }}</span> <small class="text-muted">{{ $p['cuenta'] }}</small>
                                    @if ($p['cierre'] && ! $mesComun)
                                        <small class="text-muted d-md-none">· {{ __('client.updated_to') }} {{ $mes($p['cierre']) }}</small>
                                    @endif
                                    <div class="barra-fila" style="width: {{ $ancho($f['actual']) }}%"></div>
                                    <div class="barra-fila barra-anterior" style="width: {{ $ancho($f['anterior']) }}%"></div>
                                </td>
                                <td class="text-end fw-bold">{{ $eur($f['actual']) }}</td>
                                <td class="text-end">{{ $eur($f['anterior']) }}</td>
                                <td class="text-end">@include('partials.variacion', ['valor' => $f['diferencia'], 'unidad' => '€'])</td>
                                <td class="text-end">@include('partials.variacion', ['valor' => $f['porcentaje'], 'unidad' => '%', 'flecha' => false])</td>
                                <td class="text-end d-none d-md-table-cell">{{ $total['actual'] > 0 ? number_format($f['actual'] / $total['actual'] * 100, 1, ',', '.') . ' %' : '—' }}</td>
                                @if ($hayCierres)
                                    <td class="text-end d-none d-md-table-cell">{{ $p['cierre'] ? ucfirst($mes($p['cierre'])) : '—' }}</td>
                                @endif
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
                            <td class="text-end d-none d-md-table-cell">{{ $total['actual'] > 0 ? '100,0 %' : '—' }}</td>
                            @if ($hayCierres)
                                <td class="d-none d-md-table-cell"></td>
                            @endif
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
@endsection
