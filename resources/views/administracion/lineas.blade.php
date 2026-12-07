{{-- Líneas de un pedido, albarán o factura (se cargan dentro de la tarjeta de detalle) --}}
<h5 class="mb-3">{{ $titulo }}</h5>
@if (empty($filas))
    <p class="m-0">{{ __('client.no_information') }}</p>
@else
    <div class="table-responsive">
        <table class="table table-sm table-hover tabla-admin-lineas w-100">
            <thead>
                <tr>
                    @foreach ($columnas as $c)
                        <th class="{{ is_array($c) && !empty($c['n']) ? 'text-end' : '' }}">{{ is_array($c) ? $c['t'] : $c }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($filas as $fila)
                    <tr>
                        @foreach ($fila as $i => $valor)
                            <td class="{{ is_array($columnas[$i]) && !empty($columnas[$i]['n']) ? 'text-end text-nowrap' : '' }}">{{ $valor }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
