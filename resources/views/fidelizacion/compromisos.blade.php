@extends('layouts.admin')

@php
    $tipos = [0 => __('client.net'), 1 => __('client.gross')];
    $periodos = [
        0 => __('client.period_monthly'),
        1 => __('client.period_quarterly'),
        2 => __('client.period_half_yearly'),
        3 => __('client.period_yearly'),
    ];
@endphp

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">{{ __('client.commitments_with', ['weblogin' => $weblogin]) }}</h1>

    <div class="card shadow mb-4">
        <div class="card-body p-0">
            @if (empty($compromisos))
                <p class="m-3">{{ __('client.no_information') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm tabla-consumos m-0">
                        <thead>
                            <tr>
                                <th>{{ __('client.supplier') }}</th>
                                <th>{{ __('client.supplier_name') }}</th>
                                <th>{{ __('client.contract_description') }}</th>
                                <th class="text-end">{{ __('client.amount') }}</th>
                                <th class="text-end">{{ __('client.quantity') }}</th>
                                <th>{{ __('client.value_type') }}</th>
                                <th>{{ __('client.value_period') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($compromisos as $c)
                                <tr class="{{ trim((string) $c->Observacion) === '' ? 'fila-compromiso-fin' : '' }}">
                                    <td>{{ $c->Proveedor }}</td>
                                    <td class="text-wrap">{{ trim((string) $c->NombreProveedor) }}</td>
                                    <td class="text-wrap">{{ trim((string) $c->Descripcion) }}</td>
                                    <td class="text-end">{{ number_format((float) $c->Importe, 0, ',', '.') }} €</td>
                                    <td class="text-end">{{ number_format((float) $c->Cantidad, 0, ',', '.') }}</td>
                                    <td>{{ $tipos[(int) $c->Tipo] ?? '' }}</td>
                                    <td>{{ $periodos[(int) $c->Periodo] ?? '' }}</td>
                                </tr>
                                {{-- Observaciones debajo de su compromiso, como en el antiguo (solo si hay) --}}
                                @if (trim((string) $c->Observacion) !== '')
                                    <tr class="fila-compromiso-fin">
                                        <td colspan="7" class="text-wrap small">
                                            <b>{{ __('client.observations') }}:</b> {{ trim($c->Observacion) }}
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
