{{--
    Subida o bajada respecto al año anterior, con signo, flecha y color.
    $valor: número o null (sin dato con que comparar) · $unidad: '€' o '%' · $flecha: false para no ponerla
--}}
@if ($valor === null)
    <span class="text-muted">—</span>
@else
    <span class="text-nowrap {{ $valor > 0 ? 'fidelidad-ok' : ($valor < 0 ? 'fidelidad-ko' : 'text-muted') }}">@if (($flecha ?? true) && $valor != 0)<i class="fa-solid {{ $valor > 0 ? 'fa-caret-up' : 'fa-caret-down' }}" aria-hidden="true"></i> @endif{{ $valor > 0 ? '+' : '' }}{{ number_format($valor, $unidad === '%' ? 1 : 0, ',', '.') }} {{ $unidad }}</span>
@endif
