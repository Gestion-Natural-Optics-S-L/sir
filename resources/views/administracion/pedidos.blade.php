@extends('administracion.base')

@use('App\Http\Controllers\AdministracionController', 'A')

@section('titulo', __('client.admin_orders_title'))
@section('subtitulo', __('client.admin_orders_subtitle'))

@section('tabla')
    <table class="table table-sm table-hover tabla-admin w-100">
        <thead>
            <tr>
                <th>{{ __('client.client_code') }}</th>
                <th>{{ __('client.date') }}</th>
                <th>{{ __('client.admin_order') }}</th>
                <th>{{ __('client.admin_origin') }}</th>
                <th class="text-end">{{ __('client.quantity') }}</th>
                <th class="text-end">{{ __('client.admin_net_amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $p)
                @php $fecha = \Carbon\Carbon::parse($p->Fecha); @endphp
                <tr role="button" tabindex="0"
                    data-detalle="{{ route('administracion.pedido_lineas', ['empresa' => $empresa, 'weblogin' => $weblogin, 'pedido' => $p->Pedido]) }}">
                    <td>{{ $p->Cliente }}</td>
                    <td data-order="{{ $fecha->format('Y-m-d') }}">{{ $fecha->format('d/m/Y') }}</td>
                    <td class="adm-documento"><i class="fa-solid fa-chevron-right"></i> {{ $p->Pedido }}</td>
                    <td>{{ $p->OrigenVenta }}</td>
                    <td class="text-end" data-order="{{ (float) $p->Qty }}">{{ A::cantidad($p->Qty) }}</td>
                    <td class="text-end text-nowrap" data-order="{{ (float) $p->ImporteNeto }}">{{ A::euros($p->ImporteNeto) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
