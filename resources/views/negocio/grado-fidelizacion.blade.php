@extends('layouts.admin')

@php
    $eur = fn ($v) => number_format($v, 0, ',', '.') . ' €';

    // Flecha y color según el umbral de la empresa (Nat_Sir_Config). Sin capacidad: guion.
    $grado = function ($pct) use ($umbral) {
        if ($pct === null) {
            return '<span class="text-muted">—</span>';
        }
        $ok = $umbral === null || $pct >= $umbral;
        $icono = $ok ? 'fa-circle-arrow-up' : 'fa-circle-arrow-down';
        $clase = $ok ? 'fidelidad-ok' : 'fidelidad-ko';
        return '<span class="' . $clase . '"><i class="fa-solid ' . $icono . '"></i> ' . $pct . '%</span>';
    };
@endphp

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">{{ __('client.loyalty_degree') }} <small class="text-muted">({{ $weblogin }})</small></h1>

    <div class="row justify-content-center">
        <div class="col-lg-10 w-100">
            <div class="card shadow mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="m-0">
                        @if ($periodo)
                            {{ __('client.data_until', ['periodo' => $periodo]) }}
                        @endif
                    </h5>
                    @if ($umbral !== null)
                        <span>{{ __('client.loyalty_threshold') }}: <b>{{ $umbral }}%</b></span>
                    @endif
                </div>

                <div class="card-body">
                    @if ($familias->isEmpty())
                        <p class="m-0">{{ __('client.no_information') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle m-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('client.family') }}</th>
                                        <th class="text-end">{{ __('client.capacity') }}</th>
                                        <th class="text-end">{{ __('client.invoiced') }}</th>
                                        <th class="text-center">% {{ __('client.invoiced') }}</th>
                                        <th class="text-end">{{ __('client.consumed') }}</th>
                                        <th class="text-center">% {{ __('client.consumed') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($familias as $f)
                                        <tr>
                                            <td>{{ $f['nombre'] }}</td>
                                            <td class="text-end">{{ $eur($f['capacidad']) }}</td>
                                            <td class="text-end">{{ $eur($f['facturado']) }}</td>
                                            <td class="text-center">{!! $grado($f['grado_facturado']) !!}</td>
                                            <td class="text-end">{{ $eur($f['consumido']) }}</td>
                                            <td class="text-center">{!! $grado($f['grado_consumido']) !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td>{{ __('client.total') }}</td>
                                        <td class="text-end">{{ $eur($total['capacidad']) }}</td>
                                        <td class="text-end">{{ $eur($total['facturado']) }}</td>
                                        <td class="text-center">{!! $grado($total['grado_facturado']) !!}</td>
                                        <td class="text-end">{{ $eur($total['consumido']) }}</td>
                                        <td class="text-center">{!! $grado($total['grado_consumido']) !!}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
