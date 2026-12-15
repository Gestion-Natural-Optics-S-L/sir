@extends('layouts.admin')

@section('cabecera')
    {{ __('client.alerts') }} <small class="text-muted">({{ $weblogin }})</small>
@endsection

@section('filtros')
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mb-3">
        <ul class="nav nav-pills">
            @foreach ($tipos as $t)
                <li class="nav-item">
                    <a class="nav-link {{ $tipo && $t->tipo === $tipo->tipo ? 'active' : '' }}"
                        href="{{ route('avisos.actuales', $params + ['tipo' => $t->tipo]) }}">{{ $t->nombre }}</a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection

@section('main-content')
    <div class="card shadow mb-4">
        <div class="card-header">
            <h5 class="m-0">{{ __('client.unread') }}@if ($tipo) — {{ $tipo->nombre }}@endif</h5>
        </div>
        <div class="card-body">
            @if (empty($avisos))
                <p class="m-0">{{ __('client.no_information') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle m-0">
                        <thead>
                            <tr>
                                <th>{{ __('client.alert_id') }}</th>
                                <th>{{ __('client.date') }}</th>
                                <th>{{ __('client.from') }}</th>
                                <th class="w-50">{{ __('client.message_title') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($avisos as $a)
                                <tr>
                                    <td>{{ $a->id }}</td>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($a->fecha)->format('d/m/Y') }}</td>
                                    <td>{{ $a->emisor }}</td>
                                    <td>
                                        {{-- Al pulsar el título se ve la descripción (antes descripcion_aviso_actual.php) --}}
                                        <details>
                                            <summary class="fw-bold" style="color:#009e9d; cursor:pointer;">{{ trim((string) $a->titulo) !== '' ? $a->titulo : __('client.no_subject') }}</summary>
                                            <div class="border rounded bg-light p-2 mt-2 small">
                                                <div><b>{{ __('client.from') }}:</b> {{ $a->emisor }}</div>
                                                <div class="mb-2"><b>{{ __('client.to') }}:</b> {{ $weblogin }}</div>
                                                {{-- El antiguo pintaba la descripción como HTML; aquí se muestra como texto --}}
                                                <div style="white-space: pre-line;">{{ $a->descripcion }}</div>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
