{{-- Detalle de una factura liquidada del Plan Amigo (se inserta debajo de su fila) --}}
@if ($filas === null)
    <p class="m-2 text-muted">{{ __('client.report_not_available') }}</p>
@elseif (empty($filas))
    <p class="m-2 text-muted">{{ __('client.no_information') }}</p>
@else
    <table class="table table-sm pa-tabla-detalle m-0">
        <thead>
            <tr>
                <th>{{ __('client.friend_plan_offset_invoice') }}</th>
                <th>{{ __('client.date') }}</th>
                <th class="text-end">{{ __('client.amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $f)
                <tr>
                    <td>{{ $f['factura'] }}</td>
                    <td>{{ $f['fecha'] }}</td>
                    <td class="text-end">{{ number_format((float) $f['importe'], 2, ',', '.') }} €</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2"><b>{{ __('client.totals') }}</b></td>
                <td class="text-end"><b>{{ number_format(array_sum(array_column($filas, 'importe')), 2, ',', '.') }} €</b></td>
            </tr>
        </tfoot>
    </table>
@endif
