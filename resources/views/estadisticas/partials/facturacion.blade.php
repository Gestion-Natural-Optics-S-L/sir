{{-- Facturación por año (gráfica + tabla). $id: sufijo del canvas; $facturacion: año => importe;
    $cuenta (opcional): código de la cuenta, para el título --}}
<div class="card shadow mb-4 w-100">
    <div class="card-header">
        <h5 class="m-0">{{ __('client.stats_billing_by_year') }} @isset($cuenta)<small class="text-muted">({{ $cuenta }})</small>@endisset</h5>
        <small>{{ ucfirst(__('client.stats_taxes_included')) }}</small>
    </div>
    @if (empty($facturacion))
        <div class="card-body">{{ __('client.no_information') }}</div>
    @else
        <div class="card-body">
            <div class="grafica-anual">
                <canvas id="grafica-facturacion-{{ $id }}" role="img" aria-label="{{ __('client.stats_billing_by_year') }}"></canvas>
            </div>
        </div>
        <table class="table table-sm table-striped tabla-consumos m-0">
            <tbody>
                @foreach ($facturacion as $anio => $importe)
                    <tr>
                        <td>{{ $anio }} @if ($anio === now()->year)<span class="text-muted">({{ __('client.stats_to_date') }})</span>@endif</td>
                        <td class="text-end fw-bold">{{ number_format($importe, 0, ',', '.') }} €</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @php
            $graficaAnual = ['etiquetas' => array_map('strval', array_keys($facturacion)), 'valores' => array_map(fn ($v) => round($v), array_values($facturacion))];
        @endphp
        <script>SirGraficas.barras('grafica-facturacion-{{ $id }}', @json($graficaAnual), true);</script>
    @endif
</div>
