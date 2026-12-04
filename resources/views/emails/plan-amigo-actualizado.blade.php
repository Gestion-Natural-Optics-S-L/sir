@php $siNo = fn (string $id) => in_array($id, $opciones, true) ? 'Sí' : 'No'; @endphp
<h2>Se ha actualizado el Plan Amigo desde el SIR</h2>
<p>
    <b>Cliente:</b> {{ $weblogin }}<br>
    <b>ID Axapta:</b> {{ $axapta }}<br>
    <b>Año:</b> {{ $year }}<br>
    <b>Grupo de Rappel:</b> {{ $grupoRappel }}<br>
    <b>Tipo de Rappel:</b> {{ $tipoRappel }}<br>
    @if ($metalico)
        <b>Acción:</b> Transferir abono en cuenta<br>
    @else
        <b>Quiere Rappel Producto Propio:</b> {{ $siNo('pp') }}<br>
        <b>Quiere Rappel Contactología:</b> {{ $siNo('lc') }}<br>
        <b>Quiere Rappel Gestión Avanzada:</b> {{ $siNo('gestion') }}<br>
        <b>Quiere Rappel Community:</b> {{ $siNo('community') }}<br>
    @endif
    <b>Observaciones:</b> {{ $notas }}
</p>
