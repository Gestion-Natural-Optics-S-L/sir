@extends('administracion.base')

@use('App\Http\Controllers\AdministracionController', 'A')

@php
    $enlaces = config('sir_menu.administracion');
@endphp

@section('titulo', __('client.admin_delivery_notes_title'))

@section('tabla')
    <table class="table table-sm table-hover tabla-admin w-100">
        <thead>
            <tr>
                <th>{{ __('client.admin_delivery_note') }}</th>
                <th>{{ __('client.admin_agency') }}</th>
                <th>{{ __('client.date') }}</th>
                <th>{{ __('client.admin_order') }}</th>
                <th class="text-end">{{ __('client.quantity') }}</th>
                <th class="text-center">PDF</th>
                <th>{{ __('client.admin_claim') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $a)
                @php $fecha = \Carbon\Carbon::parse($a->Fecha); @endphp
                <tr role="button" tabindex="0"
                    data-detalle="{{ route('administracion.albaran_lineas', [
                        'empresa' => $empresa, 'weblogin' => $weblogin,
                        'albaran' => $a->Albaran, 'pedido' => $a->Pedido, 'fecha' => $fecha->format('Y-m-d'),
                    ]) }}">
                    <td class="adm-documento"><i class="fa-solid fa-chevron-right"></i> {{ $a->Albaran }}</td>
                    <td>@include('administracion.partials.agencia', ['agencia' => $a->Agencia])</td>
                    <td data-order="{{ $fecha->format('Y-m-d') }}">{{ $fecha->format('d/m/Y') }}</td>
                    <td>{{ $a->Pedido }}</td>
                    <td class="text-end" data-order="{{ (float) $a->Cantidad }}">{{ A::cantidad($a->Cantidad) }}</td>
                    <td class="text-center">
                        <a href="{{ $enlaces['pdf_albaran'] . '?' . http_build_query(['file' => $a->Albaran, 'empresa' => $empresa, 'weblogin' => $weblogin]) }}"
                            target="_blank" rel="noopener" title="PDF" aria-label="PDF {{ $a->Albaran }}">
                            <i class="fa-solid fa-file-pdf fa-lg text-danger"></i>
                        </a>
                    </td>
                    <td>
                        <a href="{{ $enlaces['reclamacion'] . '?' . http_build_query([
                            'documento' => $a->Albaran, 'cliente' => $weblogin, 'tipo' => 'Erroralbaran', 'empresa' => $empresa,
                            'origen' => 'web', 'fecdoc' => $fecha->format('d-m-Y'), 'usuario' => $enlaces['reclamacion_usuario'],
                        ]) }}" target="_blank" rel="noopener">{{ __('client.admin_create_claim') }}</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
