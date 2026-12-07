@extends('administracion.base')

@section('titulo', __('client.admin_claims_title'))
@section('subtitulo', __('client.admin_claims_subtitle'))

@section('aviso')
    @if ($sinConexion)
        <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation"></i> {{ __('client.admin_crm_unavailable') }}</div>
    @endif
@endsection

@section('tabla')
    <table class="table table-sm table-hover tabla-admin w-100">
        <thead>
            <tr>
                <th>{{ __('client.admin_claim_date') }}</th>
                <th>{{ __('client.admin_type') }}</th>
                <th>{{ __('client.admin_department') }}</th>
                <th>{{ __('client.admin_subject') }}</th>
                <th>{{ __('client.admin_status') }}</th>
                <th>{{ __('client.admin_assigned_to') }}</th>
                <th>{{ __('client.admin_document') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $r)
                @php $fecha = $r->Fecha ? \Carbon\Carbon::parse($r->Fecha) : null; @endphp
                <tr role="button" tabindex="0"
                    data-detalle="{{ route('administracion.reclamacion_detalle', ['empresa' => $empresa, 'weblogin' => $weblogin, 'numero' => $r->Numero]) }}">
                    <td class="adm-documento" data-order="{{ $fecha?->format('Y-m-d H:i:s') }}">
                        <i class="fa-solid fa-chevron-right"></i> {{ $fecha?->format('d/m/Y') }}
                    </td>
                    <td>{{ $r->Tipo }}</td>
                    <td>{{ $r->Departamento }}</td>
                    <td>{{ $r->Asunto }}</td>
                    <td>{{ $r->Estado }}</td>
                    <td>{{ $r->AsignadoA }}</td>
                    <td>{{ $r->Documento }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
