@extends('layouts.admin')

@php
    $estados = [
        1 => ['client.unread_one', 'bg-warning text-dark'],
        2 => ['client.read_one', 'bg-success'],
    ];
@endphp

@section('main-content')
    <h1 class="h3 mb-3 text-gray-800">{{ __('client.alerts_history') }} <small class="text-muted">({{ $weblogin }})</small></h1>

    <div class="card shadow mb-4">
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
                                <th>{{ __('client.type') }}</th>
                                <th>{{ __('client.from') }}</th>
                                <th class="w-50">{{ __('client.message_title') }}</th>
                                <th>{{ __('client.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($avisos as $a)
                                @php [$textoEstado, $claseEstado] = $estados[(int) $a->estado] ?? ['client.no_status', 'bg-light text-dark border']; @endphp
                                <tr>
                                    <td>{{ $a->id }}</td>
                                    <td class="text-nowrap">{{ $a->fecha ? \Carbon\Carbon::parse($a->fecha)->format('d/m/Y') : '' }}</td>
                                    <td class="text-nowrap">{{ $a->tipo }}</td>
                                    <td>{{ $a->emisor }}</td>
                                    <td>
                                        <details>
                                            <summary class="fw-bold" style="color:#009e9d; cursor:pointer;">{{ trim((string) $a->titulo) !== '' ? $a->titulo : __('client.no_subject') }}</summary>
                                            <div class="border rounded bg-light p-2 mt-2 small">
                                                <div><b>{{ __('client.from') }}:</b> {{ $a->emisor }}</div>
                                                <div class="mb-2"><b>{{ __('client.to') }}:</b> {{ $weblogin }}</div>
                                                <div style="white-space: pre-line;">{{ $a->descripcion }}</div>
                                            </div>
                                        </details>
                                    </td>
                                    <td><span class="badge {{ $claseEstado }}">{{ __($textoEstado) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
