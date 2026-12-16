{{--
    Cifras de arriba en las pantallas con gráficas: periodo elegido, anterior, diferencia y lo que
    más sube y más baja.
    $comparativa: de App\Services\Comparativa · $tituloActual, $tituloAnterior: nombre de cada periodo
    $nombre: función que da el nombre visible de una clave (línea, mes...)
--}}
@php
    $total = $comparativa['total'];
    $eurResumen = fn ($v) => number_format($v, 0, ',', '.') . ' €';
@endphp
<div class="resumen-cifras mb-4">
    <div class="card shadow resumen-cifra">
        <div class="resumen-titulo">{{ $tituloActual }}</div>
        <div class="resumen-valor">{{ $eurResumen($total['actual']) }}</div>
    </div>
    <div class="card shadow resumen-cifra">
        <div class="resumen-titulo">{{ $tituloAnterior }}</div>
        <div class="resumen-valor">{{ $eurResumen($total['anterior']) }}</div>
    </div>
    <div class="card shadow resumen-cifra">
        <div class="resumen-titulo">{{ __('client.difference') }}</div>
        <div class="resumen-valor">@include('partials.variacion', ['valor' => $total['diferencia'], 'unidad' => '€'])</div>
        <div>@include('partials.variacion', ['valor' => $total['porcentaje'], 'unidad' => '%', 'flecha' => false])</div>
    </div>
    @foreach (['mas_sube' => 'client.biggest_rise', 'mas_baja' => 'client.biggest_drop'] as $cual => $titulo)
        @if ($comparativa[$cual])
            <div class="card shadow resumen-cifra">
                <div class="resumen-titulo">{{ __($titulo) }}</div>
                <div class="resumen-valor {{ mb_strlen($nombre($comparativa[$cual])) > 16 ? 'resumen-valor-largo' : '' }}">{{ $nombre($comparativa[$cual]) }}</div>
                <div>@include('partials.variacion', ['valor' => $comparativa['filas'][$comparativa[$cual]]['diferencia'], 'unidad' => '€'])</div>
            </div>
        @endif
    @endforeach
</div>
