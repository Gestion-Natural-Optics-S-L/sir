@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';
    $nombreMes = fn ($m) => $m ? ucfirst(\Carbon\Carbon::create(2000, $m, 1)->locale(app()->getLocale())->translatedFormat('F')) : '—';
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
    @if (empty($proveedores))
        <div class="card shadow mb-4">
            <div class="card-body">{{ __('client.no_information') }}</div>
        </div>
    @else
        @php
            $total = array_sum(array_column($proveedores, 'consumo'));
            $pct = fn ($v) => $total > 0 ? number_format($v / $total * 100, 1, ',', '.') . ' %' : '—';

            // Gráfica: los 10 mayores (ya vienen ordenados) y el resto sumado en "Otros"
            $conConsumo = collect($proveedores)->where('consumo', '>', 0)->values();
            $hayOtros = $conConsumo->count() > 11;
            $barras = $hayOtros ? $conConsumo->take(10) : $conConsumo;
            if ($hayOtros) {
                $resto = $conConsumo->slice(10);
                $barras->push(['nombre' => __('client.others') . ' (' . $resto->count() . ')', 'consumo' => $resto->sum('consumo')]);
            }
            $grafica = [
                'etiquetas' => $barras->pluck('nombre')->all(),
                'valores'   => $barras->map(fn ($p) => round($p['consumo']))->all(),
                'total'     => $total,
                'otros'     => $hayOtros,
            ];
        @endphp
        <div class="row">
            <div class="col-lg-7">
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
                                        <th class="text-end">%</th>
                                        <th class="text-end">{{ __('client.updated_to') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($proveedores as $p)
                                        <tr>
                                            <td>{{ $p['cuenta'] }}</td>
                                            <td>{{ $p['nombre'] }}</td>
                                            <td class="text-end">{{ $eur($p['consumo']) }}</td>
                                            <td class="text-end">{{ $pct($p['consumo']) }}</td>
                                            <td class="text-end">{{ $nombreMes($p['mes']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fila-total">
                                        <td colspan="2">{{ __('client.totals') }}</td>
                                        <td class="text-end">{{ $eur($total) }}</td>
                                        <td class="text-end">{{ $pct($total) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card shadow mb-4">
                    <div class="card-header">
                        <h5 class="m-0">{{ __('client.consumption_chart_by_supplier') }}</h5>
                    </div>
                    <div class="card-body grafica-fija" style="height: {{ count($grafica['valores']) * 32 + 70 }}px;">
                        <canvas id="grafica-lentes-resumen"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <script>SirGraficas.ranking('grafica-lentes-resumen', @json($grafica));</script>
    @endif
@endsection
