{{-- Facturación por año (tabla + gráfica). $id: sufijo del canvas; $facturacion: año => importe --}}
<h6 class="mt-4">{{ __('client.billing') }} <small class="text-muted fst-italic">({{ __('client.stats_taxes_included') }})</small></h6>
@if (empty($facturacion))
    <p>{{ __('client.no_information') }}</p>
@else
    <div class="row align-items-center">
        <div class="col-md-5">
            <table class="table table-sm table-striped m-0">
                <tbody>
                    @foreach ($facturacion as $anio => $importe)
                        <tr>
                            <td>{{ $anio }}</td>
                            <td class="text-end">{{ number_format($importe, 0, ',', '.') }} €</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="col-md-7">
            <canvas id="grafica-facturacion-{{ $id }}" height="200"></canvas>
        </div>
    </div>
@endif
