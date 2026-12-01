{{-- Opción del menú del cliente. Variables: $item (nodo de MenuClienteService), $color (color de su sección) --}}
@php
    $tieneHijos = !empty($item['hijos']);
    $collapseId = 'menucli-' . $item['id'];
    $nivel1 = $item['nivel'] === 1;
@endphp

<li class="{{ $nivel1 ? 'py-1 nav-item drop' : 'w-100 py-1 nav-item d-flex flex-column align-items-end' }}">
    @if ($tieneHijos)
        <a class="{{ $nivel1 ? 'py-1 nav-link' : 'w_intern nav-link py-1' }} collapsed" href="#{{ $collapseId }}"
            data-toggle="collapse" aria-expanded="false" data-idajax="{{ $item['idajax'] }}">
            <i class="fa-solid {{ $item['icono'] }}" style="color: {{ $color }};"></i>
            <span class="text-dark text-uppercase {{ $nivel1 ? '' : 'span-nav-lvl1' }}">{{ $item['nombre'] }}</span>
        </a>
        <div class="rounded m-0 background-toggled1 collapse" id="{{ $collapseId }}" aria-expanded="false">
            <ul class="flex-column pl-2 nav margin-toggled">
                @foreach ($item['hijos'] as $hijo)
                    @include('layouts.partials.menu-cliente-item', ['item' => $hijo, 'color' => $color])
                @endforeach
            </ul>
        </div>
    @else
        <a class="{{ $nivel1 ? 'py-1 nav-link' : 'w_intern1 nav-link py-1' }} {{ $item['url'] ? '' : 'disabled opacity-50' }}"
            href="{{ $item['url'] ?? '#' }}" data-idajax="{{ $item['idajax'] }}"
            @if ($item['url'] && !empty($item['nueva_pestana'])) target="_blank" rel="noopener" @endif
            @if (!$item['url']) aria-disabled="true" title="Pendiente de migrar" @endif>
            <i class="fa-solid {{ $item['icono'] }}" style="color: {{ $color }};"></i>
            <span class="text-dark {{ $nivel1 ? 'text-uppercase' : 'span-nav-lvl1' }}">{{ $item['nombre'] }}</span>
        </a>
    @endif
</li>
