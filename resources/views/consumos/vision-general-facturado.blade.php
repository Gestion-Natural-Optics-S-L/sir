@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';
    $color = fn ($v) => $v === null ? 'text-muted' : ($v >= 0 ? 'fidelidad-ok' : 'fidelidad-ko');
    $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.') . ' %';

    $tablas = [['datos' => $general, 'titulo' => null]];
    if ($maquinaria['filas']->isNotEmpty()) {
        $tablas[] = ['datos' => $maquinaria, 'titulo' => __('client.machinery')];
    }
@endphp

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">{{ __('client.global_invoiced_view') }} <small class="text-muted">({{ $weblogin }})</small></h1>

    <div class="card shadow mb-4">
        <div class="card-header">
            <h5 class="m-0">{{ __('client.data_until', ['periodo' => $periodo]) }}</h5>
        </div>
        <div class="card-body p-0">
            @if ($general['filas']->isEmpty())
                <p class="m-3">{{ __('client.no_information') }}</p>
            @else
                @foreach ($tablas as $tabla)
                    @if ($tabla['titulo'])
                        <h6 class="mx-3 mt-4 mb-2 fw-bold">{{ $tabla['titulo'] }}</h6>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-sm table-striped tabla-consumos m-0">
                            <thead>
                                <tr>
                                    <th>{{ __('client.family') }}</th>
                                    <th class="text-end">{{ __('client.net') }} {{ $year - 2 }}</th>
                                    <th class="text-end">{{ __('client.net') }} {{ $year - 1 }}</th>
                                    <th class="text-end">{{ __('client.net') }} {{ $year }}</th>
                                    <th class="text-end">{{ __('client.capacity') }} {{ $year }}</th>
                                    <th class="text-end">{{ $year }} vs {{ $year - 2 }}</th>
                                    <th class="text-end">%</th>
                                    <th class="text-end">{{ $year }} vs {{ $year - 1 }}</th>
                                    <th class="text-end">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tabla['datos']['filas'] as $f)
                                    <tr>
                                        <td>{{ $f['familia'] }}</td>
                                        <td class="text-end">{{ $eur($f['neto_ant_ant']) }}</td>
                                        <td class="text-end">{{ $eur($f['neto_ant']) }}</td>
                                        <td class="text-end">{{ $eur($f['neto']) }}</td>
                                        <td class="text-end">{{ $eur($f['capacidad']) }}</td>
                                        <td class="text-end"><span class="{{ $color($f['dif_ant_ant']) }}">{{ $eur($f['dif_ant_ant']) }}</span></td>
                                        <td class="text-end"><span class="{{ $color($f['pct_ant_ant']) }}">{{ $pct($f['pct_ant_ant']) }}</span></td>
                                        <td class="text-end"><span class="{{ $color($f['dif_ant']) }}">{{ $eur($f['dif_ant']) }}</span></td>
                                        <td class="text-end"><span class="{{ $color($f['pct_ant']) }}">{{ $pct($f['pct_ant']) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            @php $t = $tabla['datos']['total']; @endphp
                            <tfoot>
                                <tr class="fila-total">
                                    <td>{{ __('client.totals') }}</td>
                                    <td class="text-end">{{ $eur($t['neto_ant_ant']) }}</td>
                                    <td class="text-end">{{ $eur($t['neto_ant']) }}</td>
                                    <td class="text-end">{{ $eur($t['neto']) }}</td>
                                    <td class="text-end">{{ $eur($t['capacidad']) }}</td>
                                    <td class="text-end"><span class="{{ $color($t['dif_ant_ant']) }}">{{ $eur($t['dif_ant_ant']) }}</span></td>
                                    <td class="text-end"><span class="{{ $color($t['pct_ant_ant']) }}">{{ $pct($t['pct_ant_ant']) }}</span></td>
                                    <td class="text-end"><span class="{{ $color($t['dif_ant']) }}">{{ $eur($t['dif_ant']) }}</span></td>
                                    <td class="text-end"><span class="{{ $color($t['pct_ant']) }}">{{ $pct($t['pct_ant']) }}</span></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endsection
