@php
    $tieneHijos = !empty($item['hijos']);
    $collapseId = 'menucli-' . $item['id'];
    $nivel1 = $item['nivel'] === 1;
    $claveNombre = 'menu.' . \Illuminate\Support\Str::slug($item['nombre'], '_');
    $nombre = \Illuminate\Support\Facades\Lang::has($claveNombre) ? __($claveNombre) : $item['nombre'];
    $actual = \App\Services\MenuClienteService::esActual($item);
    $abierto = $tieneHijos && \App\Services\MenuClienteService::contieneActual($item);
@endphp

<li class="{{ $nivel1 ? 'py-1 nav-item drop' : 'w-100 nav-item' }} menu-cli-nivel-{{ $item['nivel'] }}"
    style="--color-seccion: {{ $color }};">
    @if ($tieneHijos)
        <a class="{{ $nivel1 ? 'py-1 nav-link' : 'w_intern nav-link py-1' }} {{ $abierto ? 'menu-cliente-ruta' : 'collapsed' }}"
            href="#{{ $collapseId }}" data-toggle="collapse" aria-expanded="{{ $abierto ? 'true' : 'false' }}"
            data-idajax="{{ $item['idajax'] }}">
            <i class="fa-solid {{ $item['icono'] }}" style="color: {{ $color }};"></i>
            <span class="text-dark text-uppercase {{ $nivel1 ? '' : 'span-nav-lvl1' }}">{{ $nombre }}</span>
        </a>
        <div class="rounded m-0 background-toggled1 collapse {{ $abierto ? 'show' : '' }}" id="{{ $collapseId }}"
            aria-expanded="{{ $abierto ? 'true' : 'false' }}">
            <ul class="flex-column nav menu-cli-hijos">
                @foreach ($item['hijos'] as $hijo)
                    @include('layouts.partials.menu-cliente-item', ['item' => $hijo, 'color' => $color])
                @endforeach
            </ul>
        </div>
    @else
        <a class="{{ $nivel1 ? 'py-1 nav-link' : 'w_intern1 nav-link py-1' }} {{ $item['url'] ? '' : 'disabled opacity-50' }} {{ $actual ? 'menu-cliente-activo' : '' }}"
            href="{{ $item['url'] ?? '#' }}" data-idajax="{{ $item['idajax'] }}"
            @if ($actual) aria-current="page" @endif
            @if ($item['url'] && !empty($item['nueva_pestana'])) target="_blank" rel="noopener" @endif
            @if (!$item['url']) aria-disabled="true" title="Pendiente de migrar" @endif>
            <i class="fa-solid {{ $item['icono'] }}" style="color: {{ $color }};"></i>
            <span class="text-dark {{ $nivel1 ? 'text-uppercase' : 'span-nav-lvl1' }}">{{ $nombre }}</span>
        </a>
    @endif
</li>
