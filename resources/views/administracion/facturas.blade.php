@extends('administracion.base')

@use('App\Http\Controllers\AdministracionController', 'A')

@php
    $pdf = config('sir_menu.administracion.pdf_factura');
@endphp

@section('titulo', __('client.admin_invoices_title'))

@section('tabla')
    <table class="table table-sm table-hover tabla-admin w-100">
        <thead>
            <tr>
                <th>{{ __('client.admin_invoice') }}</th>
                <th>{{ __('client.date') }}</th>
                <th class="text-end">{{ __('client.admin_items') }}</th>
                <th class="text-end">{{ __('client.total') }}</th>
                <th class="text-center">PDF</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $f)
                @php $fecha = \Carbon\Carbon::parse($f->Fecha); @endphp
                <tr role="button" tabindex="0"
                    data-detalle="{{ route('administracion.factura_lineas', [
                        'empresa' => $empresa, 'weblogin' => $weblogin, 'factura' => $f->Factura,
                        'pedido' => $f->Pedido, 'fecha' => $fecha->format('Y-m-d'), 'secuencia' => $f->Secuencia,
                    ]) }}">
                    <td class="adm-documento"><i class="fa-solid fa-chevron-right"></i> {{ $f->Factura }}</td>
                    <td data-order="{{ $fecha->format('Y-m-d') }}">{{ $fecha->format('d/m/Y') }}</td>
                    <td class="text-end" data-order="{{ (float) $f->Cantidad }}">{{ A::cantidad($f->Cantidad) }}</td>
                    <td class="text-end text-nowrap" data-order="{{ (float) $f->Importe }}">{{ A::euros($f->Importe) }}</td>
                    <td class="text-center">
                        <a href="{{ $pdf . '?' . http_build_query(['file' => $f->Factura, 'empresa' => $empresa, 'weblogin' => $weblogin]) }}"
                            target="_blank" rel="noopener" title="PDF" aria-label="PDF {{ $f->Factura }}">
                            <i class="fa-solid fa-file-pdf fa-lg text-danger"></i>
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
