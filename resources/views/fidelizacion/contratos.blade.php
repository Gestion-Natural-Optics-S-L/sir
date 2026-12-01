@extends('layouts.admin')

@php
    $titulos = [
        'facturacion' => __('client.billing'),
        'grupo'       => __('client.from_group'),
        'terceros'    => __('client.third_parties'),
    ];
@endphp

@section('main-content')
    <h1 class="h3 mb-4 text-gray-800">{{ __('client.customer_contracts') }} <small class="text-muted">({{ $weblogin }})</small></h1>

    <div class="row">
        @foreach ($bloques as $clave => $contratos)
            <div class="col-lg-4">
                <div class="card shadow mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="m-0">{{ $titulos[$clave] }}</h5>
                        <span class="badge bg-success">{{ collect($contratos)->where('activo', true)->count() }} / {{ count($contratos) }}</span>
                    </div>
                    <div class="card-body p-0">
                        @if (empty($contratos))
                            <p class="m-3">{{ __('client.no_information') }}</p>
                        @else
                            <table class="table table-sm table-striped tabla-consumos m-0">
                                <thead>
                                    <tr>
                                        <th class="text-center">{{ __('client.active') }}</th>
                                        <th>{{ __('client.contract') }}</th>
                                        <th>{{ __('client.since') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($contratos as $c)
                                        <tr class="{{ $c['activo'] ? '' : 'text-muted' }}">
                                            <td class="text-center">
                                                @if ($c['activo'])
                                                    <i class="fa-solid fa-check text-success" title="{{ __('client.active') }}"></i>
                                                @else
                                                    <i class="fa-solid fa-xmark text-danger" title="{{ __('client.not_active') }}"></i>
                                                @endif
                                            </td>
                                            <td class="text-wrap">{{ $c['nombre'] }}</td>
                                            <td>{{ $c['desde'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
