@extends('administracion.base')

@use('App\Http\Controllers\AdministracionController', 'A')

@php
    // Las funciones de vencimientos devuelven las fechas como texto dd/mm/aaaa
    $orden = fn ($f) => preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', trim((string) $f), $m) ? "$m[3]-$m[2]-$m[1]" : (string) $f;
@endphp

@section('titulo', $segunda ? __('client.admin_due_dates_2_title') : __('client.admin_due_dates_title'))

@section('tabla')
    <table class="table table-sm table-hover tabla-admin w-100">
        <thead>
            <tr>
                <th class="text-end">{{ __('client.admin_invoice_amount') }}</th>
                <th>{{ __('client.admin_name') }}</th>
                <th>{{ __('client.client_code') }}</th>
                <th>{{ __('client.admin_invoice') }}</th>
                <th>{{ __('client.admin_invoice_date') }}</th>
                <th>{{ __('client.admin_due_date') }}</th>
                <th class="text-end">{{ __('client.admin_due_amount') }}</th>
                <th>{{ __('client.admin_remitted') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $v)
                <tr>
                    <td class="text-end text-nowrap" data-order="{{ (float) $v->importefac }}">{{ A::euros($v->importefac) }}</td>
                    <td>{{ $v->Name }}</td>
                    <td>{{ $v->cliente }}</td>
                    <td>{{ $v->factura }}</td>
                    <td data-order="{{ $orden($v->ffactura) }}">{{ $v->ffactura }}</td>
                    <td data-order="{{ $orden($v->fvencimiento) }}">{{ $v->fvencimiento }}</td>
                    <td class="text-end text-nowrap" data-order="{{ (float) $v->importevencimiento }}">{{ A::euros($v->importevencimiento) }}</td>
                    <td>{{ $v->remesado }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
