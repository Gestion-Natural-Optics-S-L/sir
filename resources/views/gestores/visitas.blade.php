@extends('layouts.admin')

@php
    $estados = [
        'Held'     => ['client.meeting_held', 'bg-success'],
        'Planned'  => ['client.meeting_planned', 'bg-primary'],
        'Not Held' => ['client.meeting_not_held', 'bg-secondary'],
    ];
    $duracion = function ($v) {
        $min = (int) $v->horas * 60 + (int) $v->minutos;
        return $min > 0 ? sprintf('%d:%02d h', intdiv($min, 60), $min % 60) : '';
    };
@endphp

@section('cabecera')
    {{ __('client.commercial_visits') }} <small class="text-muted">({{ $weblogin }})</small>
@endsection

@section('filtros')
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mb-3">
        <ul class="nav nav-pills">
            @foreach ($years as $y)
                <li class="nav-item">
                    <a class="nav-link {{ $y === $year ? 'active' : '' }}"
                        href="{{ route('gestores.visitas', $params + ['year' => $y]) }}">{{ $y }}</a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection

@section('main-content')
    <div class="card shadow mb-4">
        <div class="card-body">
            @if ($visitas === null)
                <div class="alert alert-warning m-0" role="alert">
                    <i class="fa-solid fa-triangle-exclamation"></i> {{ __('client.crm_unavailable') }}
                </div>
            @elseif (empty($visitas))
                <p class="m-0">{{ __('client.no_information') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle m-0">
                        <thead>
                            <tr>
                                <th>{{ __('client.date') }}</th>
                                <th>{{ __('client.status') }}</th>
                                <th>{{ __('client.subject') }}</th>
                                <th>{{ __('client.meeting') }}</th>
                                <th>{{ __('client.created_by') }}</th>
                                <th class="text-end">{{ __('client.duration') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($visitas as $v)
                                @php [$textoEstado, $claseEstado] = $estados[$v->estado] ?? [null, 'bg-light text-dark']; @endphp
                                <tr>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($v->fecha)->format('d/m/Y') }}</td>
                                    <td><span class="badge {{ $claseEstado }}">{{ $textoEstado ? __($textoEstado) : $v->estado }}</span></td>
                                    <td>{{ $v->tema }}</td>
                                    <td>
                                        <a href="{{ str_replace('{id}', urlencode($v->id), config('sir_menu.gestores.crm_reunion')) }}"
                                            target="_blank" rel="noopener">{{ $v->nombre }}</a>
                                    </td>
                                    <td>{{ $v->creado_por }}</td>
                                    <td class="text-end text-nowrap">{{ $duracion($v) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
