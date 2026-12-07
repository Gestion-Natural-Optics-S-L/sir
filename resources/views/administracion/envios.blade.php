@extends('administracion.base')

@php $seguimiento = config('sir_menu.administracion.seguimiento'); @endphp

@section('titulo', __('client.admin_shipments_title'))
@section('subtitulo', __('client.admin_shipments_subtitle'))

@section('tabla')
    <table class="table table-sm table-hover tabla-admin w-100">
        <thead>
            <tr>
                <th>{{ __('client.client_code') }}</th>
                <th>{{ __('client.admin_delivery_note') }}</th>
                <th>{{ __('client.admin_agency') }}</th>
                <th>{{ __('client.admin_delivery_note_date') }}</th>
                <th>{{ __('client.admin_exit') }}</th>
                <th>{{ __('client.admin_expedition') }}</th>
                <th>{{ __('client.admin_type') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $e)
                @php
                    $creado = \Carbon\Carbon::parse($e->FechaAlbaran);
                    $salida = $e->Salida ? \Carbon\Carbon::parse($e->Salida) : null;
                    $expedicion = trim($e->Expedicion);
                    $agencia = trim($e->Agencia);
                    // Sending: el antiguo solo usaba los 12 primeros caracteres de la expedición
                    if ($agencia === 'SENDING') {
                        $expedicion = substr($expedicion, 0, 12);
                    }
                    $urlSeguimiento = $expedicion !== '' && isset($seguimiento[$agencia])
                        ? strtr($seguimiento[$agencia], ['{expedicion}' => urlencode($expedicion), '{cp}' => urlencode($e->CodigoPostal)])
                        : null;
                @endphp
                <tr>
                    <td>{{ $e->Cliente }}</td>
                    <td>{{ $e->Albaran }}</td>
                    <td>@include('administracion.partials.agencia', ['agencia' => $agencia])</td>
                    <td data-order="{{ $creado->format('Y-m-d') }}">{{ $creado->format('d/m/Y') }}</td>
                    <td data-order="{{ $salida?->format('Y-m-d') }}">{{ $salida?->format('d/m/Y') }}</td>
                    <td>
                        @if ($urlSeguimiento)
                            <a href="{{ $urlSeguimiento }}" target="_blank" rel="noopener" class="fw-bold">
                                {{ $expedicion }} <i class="fa-solid fa-arrow-up-right-from-square fa-xs"></i>
                            </a>
                        @else
                            {{ $expedicion }}
                        @endif
                    </td>
                    <td>{{ $e->Tipo }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
