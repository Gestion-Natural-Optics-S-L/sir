{{-- Agencia de transporte (el antiguo mostraba images/<agencia>.gif) --}}
@if (trim((string) $agencia) === '')
    <span class="text-muted">—</span>
@else
    <span class="adm-agencia"><i class="fa-solid fa-truck-fast"></i> {{ trim($agencia) }}</span>
@endif
