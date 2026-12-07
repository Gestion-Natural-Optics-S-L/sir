@extends('administracion.base')

@use('App\Http\Controllers\AdministracionController', 'A')

@section('titulo', __('client.admin_pending_title'))

@section('tabla')
    <table class="table table-sm table-hover tabla-admin w-100">
        <thead>
            <tr>
                <th>{{ __('client.admin_order_date') }}</th>
                <th class="text-end">{{ __('client.admin_delay_days') }}</th>
                <th>{{ __('client.admin_item') }}</th>
                <th>{{ __('client.admin_description') }}</th>
                <th class="text-end">{{ __('client.quantity') }}</th>
                <th>{{ __('client.admin_reference') }}</th>
                <th>{{ __('client.admin_purchase_status') }}</th>
                <th>{{ __('client.admin_cancelled_by_client') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $p)
                @php $fecha = \Carbon\Carbon::parse($p->FechaPedido); @endphp
                <tr>
                    <td data-order="{{ $fecha->format('Y-m-d') }}">{{ $fecha->format('d/m/Y') }}</td>
                    {{-- La consulta da los días en negativo (fecha - hoy); se muestran en positivo --}}
                    <td class="text-end" data-order="{{ abs((int) $p->Demora) }}">{{ abs((int) $p->Demora) }}</td>
                    <td>{{ trim($p->CodigoArt) }}</td>
                    <td>{{ trim($p->NombreArt) }}</td>
                    <td class="text-end" data-order="{{ (float) $p->Qty }}">{{ A::cantidad($p->Qty) }}</td>
                    <td>{{ $p->Referencia }}</td>
                    <td>{{ $p->EstadoCompra }}</td>
                    <td>{{ $p->AnuladoCliente }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
