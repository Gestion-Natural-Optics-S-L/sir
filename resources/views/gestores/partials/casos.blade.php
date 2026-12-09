{{-- Casos del CRM (gestiones). $casos = null si no se ha podido conectar con el CRM. --}}
@if ($casos === null)
    <div class="alert alert-warning py-2 small" role="alert">
        <i class="fa-solid fa-triangle-exclamation"></i> {{ __('client.crm_unavailable') }}
    </div>
@elseif (empty($casos))
    <p class="text-muted small">{{ __('client.no_information') }}</p>
@else
    <div class="table-responsive gestores-scroll">
        <table class="table table-sm table-striped m-0">
            <tbody>
                @foreach ($casos as $caso)
                    <tr>
                        <td class="text-nowrap">{{ $caso->tipo }}</td>
                        <td class="text-nowrap">{{ $caso->categoria }}</td>
                        <td>
                            <a href="{{ str_replace('{id}', urlencode($caso->id), config('sir_menu.gestores.crm_caso')) }}"
                                target="_blank" rel="noopener">{{ $caso->nombre }}</a>
                            <span class="text-muted small">({{ $caso->tareas }} {{ __('client.tasks') }})</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
