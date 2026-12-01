@extends('layouts.admin')

@php
    // round + 0 evita que salga "-0,00 €" con restos de céntimos negativos
    $eur = fn ($v) => number_format(round($v, 2) + 0, 2, ',', '.') . ' €';
    $tituloSeccion = $origen === 'consumido' ? 'client.consumed_from_suppliers' : 'client.invoiced_to_suppliers';
@endphp

@section('main-content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 m-0 text-gray-800">{{ $titulo }} <small class="text-muted">({{ $weblogin }})</small></h1>

        {{-- Selector de año: los 4 últimos, como en el SIR antiguo --}}
        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route($ruta[0], $ruta[1] + $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>

    <p class="small mb-3">
        <i class="fa-solid fa-briefcase consumo-centralizado"></i> <b>{{ __('client.centralized_billing') }}</b><br>
        <i class="fa-solid fa-briefcase consumo-no-centralizado"></i> <b>{{ __('client.non_centralized_billing') }}</b>
    </p>

    @foreach ($secciones as $seccion)
        @php
            $conDetalle = !empty($seccion['detalle']); // columna Colección (Monturas x Colección)
            $columnasNombre = 1 + ($seccion['agrupacion'] !== null ? 1 : 0) + ($conDetalle ? 1 : 0);
        @endphp
        <div class="card shadow mb-4">
            <div class="card-header">
                <h5 class="m-0">{{ __($tituloSeccion, ['familia' => __('client.family_' . $seccion['clave'])]) }} - {{ $year }}</h5>
            </div>
            <div class="card-body p-0">
                @if (empty($seccion['filas']))
                    <p class="m-3">{{ __('client.no_information') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-striped tabla-consumos m-0">
                            <thead>
                                <tr>
                                    @if ($seccion['agrupacion'] === 'AGRUPFAM')
                                        <th>{{ __('client.grouping') }}</th>
                                    @endif
                                    <th>{{ __('client.supplier') }}</th>
                                    @if ($seccion['agrupacion'] === 'NATIDSUBFAMILIA')
                                        <th>{{ __('client.subfamily') }}</th>
                                    @endif
                                    @if ($conDetalle)
                                        <th>{{ __('client.collection') }}</th>
                                    @endif
                                    <th class="text-end">{{ __('client.total') }}</th>
                                    @foreach ($meses as $mes)
                                        <th class="text-end">{{ $mes }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($seccion['filas'] as $fila)
                                    @if ($fila['tipo'] === 'subtotal')
                                        <tr class="fila-subtotal">
                                            <td colspan="{{ $columnasNombre }}">{{ __('client.total') }} {{ $fila['grupo'] ?: $fila['proveedor'] }}</td>
                                    @else
                                        <tr>
                                            @if ($seccion['agrupacion'] === 'AGRUPFAM')
                                                <td>{{ $fila['grupo'] }}</td>
                                            @endif
                                            <td>
                                                <i class="fa-solid fa-briefcase {{ $fila['centralizado'] ? 'consumo-centralizado' : 'consumo-no-centralizado' }}"></i>
                                                {{ $fila['proveedor'] }}
                                            </td>
                                            @if ($seccion['agrupacion'] === 'NATIDSUBFAMILIA')
                                                <td>{{ $fila['grupo'] }}</td>
                                            @endif
                                            @if ($conDetalle)
                                                <td>{{ $fila['detalle'] }}</td>
                                            @endif
                                    @endif
                                            <td class="text-end fw-bold">{{ $eur($fila['total']) }}</td>
                                            @foreach ($fila['meses'] as $importe)
                                                <td class="text-end">{{ $eur($importe) }}</td>
                                            @endforeach
                                        </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fila-total">
                                    <td colspan="{{ $columnasNombre }}">{{ __('client.totals') }}</td>
                                    <td class="text-end">{{ $eur(array_sum($seccion['total'])) }}</td>
                                    @foreach ($seccion['total'] as $importe)
                                        <td class="text-end">{{ $eur($importe) }}</td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endforeach

    @if ($totalGeneral)
    <div class="card shadow mb-4">
        <div class="card-header">
            <h5 class="m-0">{{ __('client.total_consumption') }} - {{ $year }}</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm tabla-consumos m-0">
                    <thead>
                        <tr>
                            <th>{{ __('client.supplier') }}</th>
                            <th class="text-end">{{ __('client.total') }}</th>
                            @foreach ($meses as $mes)
                                <th class="text-end">{{ $mes }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="fila-total">
                            <td>{{ __('client.all') }}</td>
                            <td class="text-end">{{ $eur(array_sum($total)) }}</td>
                            @foreach ($total as $importe)
                                <td class="text-end">{{ $eur($importe) }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
@endsection
