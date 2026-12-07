{{-- Detalle de una reclamación del CRM (se carga dentro de la tarjeta de detalle) --}}
@if (!$r)
    <p class="m-0">{{ __('client.no_information') }}</p>
@else
    @php
        $fecha = fn ($f) => $f && !str_starts_with((string) $f, '0000') ? \Carbon\Carbon::parse($f)->format('d/m/Y') : '';
        $campos = [
            'client.admin_client'        => $r->Cliente,
            'client.admin_priority'      => $r->Prioridad,
            'client.admin_department'    => $r->Departamento,
            'client.admin_type'          => $r->Tipo,
            'client.admin_document'      => $r->Documento,
            'client.admin_status'        => $r->Estado,
            'client.admin_created_by'    => $r->CreadoPor,
            'client.admin_assigned_to'   => $r->AsignadoA,
            'client.supplier'            => $r->Proveedor,
            'client.admin_origin'        => $r->Origen,
            'client.admin_claim_date'    => $fecha($r->FechaReclamacion),
            'client.admin_closing_date'  => $fecha($r->FechaCierre),
        ];
    @endphp
    <h5 class="mb-1">{{ __('client.admin_claim') }} {{ $r->Numero }}</h5>
    <p class="text-muted mb-3">{{ $r->Asunto }}</p>

    <dl class="row mb-0 adm-ficha">
        @foreach ($campos as $clave => $valor)
            <dt class="col-sm-4 col-lg-2">{{ __($clave) }}</dt>
            <dd class="col-sm-8 col-lg-4">{{ trim((string) $valor) !== '' ? $valor : '—' }}</dd>
        @endforeach
    </dl>

    @if (trim((string) $r->Descripcion) !== '')
        <div class="mt-3">
            <div class="small text-muted mb-1">{{ __('client.admin_description') }}</div>
            <div class="pa-observaciones">{{ $r->Descripcion }}</div>
        </div>
    @endif
@endif
