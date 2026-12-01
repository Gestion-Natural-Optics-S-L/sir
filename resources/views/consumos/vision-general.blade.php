@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';
    $signo = fn ($v) => $v >= 0 ? 'fidelidad-ok' : 'fidelidad-ko';
    $pct = fn ($v) => $v === null
        ? '<span class="text-muted">—</span>'
        : '<span class="' . $signo($v) . '">' . number_format($v, 1, ',', '.') . ' %</span>';
@endphp

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">{{ __('client.global_consumption_view') }} <small class="text-muted">({{ $weblogin }})</small></h1>

    <div class="card shadow mb-4">
        <div class="card-header">
            <h5 class="m-0">{{ __('client.data_until', ['periodo' => $mes . ' ' . $year]) }}</h5>
        </div>
        <div class="card-body p-0">
            @if ($filas->isEmpty())
                <p class="m-3">{{ __('client.no_information') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-striped tabla-consumos m-0">
                        <thead>
                            <tr>
                                <th>{{ __('client.family') }}</th>
                                <th class="text-end">{{ __('client.budget') }} {{ $year }}</th>
                                <th class="text-end">{{ __('client.net') }} {{ $year - 2 }}</th>
                                <th class="text-end">{{ __('client.net') }} {{ $year - 1 }}</th>
                                <th class="text-end">{{ __('client.net') }} {{ $year }}</th>
                                <th class="text-end">{{ __('client.capacity') }} {{ $year }}</th>
                                <th class="text-end">{{ $year }} vs {{ __('client.budget') }}</th>
                                <th class="text-end">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($filas as $f)
                                <tr>
                                    <td>{{ $f['familia'] }}</td>
                                    <td class="text-end">{{ $eur($f['ppto']) }}</td>
                                    <td class="text-end">{{ $eur($f['neto_ant_ant']) }}</td>
                                    <td class="text-end">{{ $eur($f['neto_ant']) }}</td>
                                    <td class="text-end">{{ $eur($f['neto']) }}</td>
                                    <td class="text-end">{{ $eur($f['capacidad']) }}</td>
                                    <td class="text-end"><span class="{{ $signo($f['diferencia']) }}">{{ $eur($f['diferencia']) }}</span></td>
                                    <td class="text-end">{!! $pct($f['porcentaje']) !!}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fila-total">
                                <td>{{ __('client.totals') }}</td>
                                <td class="text-end">{{ $eur($total['ppto']) }}</td>
                                <td class="text-end">{{ $eur($total['neto_ant_ant']) }}</td>
                                <td class="text-end">{{ $eur($total['neto_ant']) }}</td>
                                <td class="text-end">{{ $eur($total['neto']) }}</td>
                                <td class="text-end">{{ $eur($total['capacidad']) }}</td>
                                <td class="text-end"><span class="{{ $signo($total['diferencia']) }}">{{ $eur($total['diferencia']) }}</span></td>
                                <td class="text-end">{!! $pct($total['porcentaje']) !!}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
