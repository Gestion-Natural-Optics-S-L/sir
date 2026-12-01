<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Importes por proveedor y mes de un cliente, por familia de producto.
 * Port de Consumos::getProveidor / getProveidorConsumido del SIR antiguo (clases/consumos.php),
 * que usaba webs/clientes/consumos/vision_global.php.
 *
 * Origen:
 *  - 'facturado': funciones func_SIR_CRISTALES, func_SIR_MONTURAS...
 *  - 'consumido': las mismas con sufijo _EstaBono
 *
 * Diferencias con el antiguo:
 *  - Si un proveedor tiene varias filas en el mismo mes, se suman (el antiguo se quedaba con la
 *    última en la celda del mes, aunque el total sí las sumaba).
 *  - No se muestran proveedores con total 0 (el antiguo solo ocultaba "PROVEEDOR NOG").
 *  - En lentes de contacto hay subtotal para cada proveedor con varias subfamilias
 *    (el antiguo solo lo hacía para COOPERVISION SPAIN SL).
 */
class ConsumosProveedorService
{
    public const ORIGENES = ['facturado', 'consumido'];

    /** Familias en el orden del SIR antiguo: clave => [función, columna de agrupación] */
    private const FAMILIAS = [
        'cristales'    => ['func_SIR_CRISTALES', null],
        'monturas'     => ['func_SIR_MONTURAS', 'AGRUPFAM'],
        'lcontacto'    => ['func_SIR_LCONTACTO', 'NATIDSUBFAMILIA'],
        'liquidos'     => ['func_SIR_LIQUIDOS', null],
        'audiologia'   => ['func_SIR_AUDIOLOGIA', null],
        'complementos' => ['func_SIR_COMPLEMENTOS', null],
    ];

    /**
     * @return array{secciones: array, total: array<int, float>}
     *   Cada sección: clave, agrupacion (columna extra o null), filas, total.
     *   Cada fila: tipo ('proveedor' | 'subtotal'), grupo, proveedor, centralizado, meses[1..12], total.
     */
    public function vision(string $weblogin, int $year, string $origen): array
    {
        $sufijo = $origen === 'consumido' ? '_EstaBono' : '';
        $totalGeneral = $this->mesesVacios();
        $secciones = [];

        foreach (self::FAMILIAS as $clave => [$funcion, $agrupacion]) {
            $filas = $this->consultar($funcion . $sufijo, $agrupacion, $weblogin, $year);

            $filas = $agrupacion === 'AGRUPFAM'
                ? $this->conSubtotalesPorGrupo($filas)
                : ($agrupacion ? $this->conSubtotalesPorProveedor($filas) : $filas);

            $total = $this->mesesVacios();
            foreach ($filas as $fila) {
                if ($fila['tipo'] === 'proveedor') {
                    $total = $this->sumar($total, $fila['meses']);
                }
            }
            $totalGeneral = $this->sumar($totalGeneral, $total);

            $secciones[] = [
                'clave'      => $clave,
                'agrupacion' => $agrupacion,
                'filas'      => $filas,
                'total'      => $total,
            ];
        }

        return ['secciones' => $secciones, 'total' => $totalGeneral];
    }

    /**
     * Monturas facturadas por agrupación, proveedor y colección.
     * Port de Proveedors::getMonturesXColeccio (webs/clientes/consumos/monturasxcoleccion.php).
     * Misma estructura que vision(), con una sola sección y la colección en 'detalle'.
     */
    public function monturasPorColeccion(string $weblogin, int $year): array
    {
        $filas = $this->conSubtotalesPorGrupo(
            $this->consultar('func_SIR_MONTURAS', 'AGRUPFAM', $weblogin, $year, 'NATIDCOLECCION')
        );

        $total = $this->mesesVacios();
        foreach ($filas as $fila) {
            if ($fila['tipo'] === 'proveedor') {
                $total = $this->sumar($total, $fila['meses']);
            }
        }

        return [
            'secciones' => [[
                'clave'      => 'monturas',
                'agrupacion' => 'AGRUPFAM',
                'detalle'    => true,
                'filas'      => $filas,
                'total'      => $total,
            ]],
            'total' => $total,
        ];
    }

    /**
     * Filas de proveedor (grupo + proveedor [+ detalle] + tipo de facturación) con importe por mes.
     * $detalle: columna extra por la que también se separan las filas (p. ej. la colección).
     */
    private function consultar(string $funcion, ?string $agrupacion, string $weblogin, int $year, ?string $detalle = null): array
    {
        $grupo = $agrupacion ? "LTRIM(RTRIM($agrupacion))" : "''";
        $columnaDetalle = $detalle ? "ISNULL(LTRIM(RTRIM($detalle)), '')" : "''";

        // $funcion, $agrupacion y $detalle salen de esta clase, nunca de la petición
        $rows = DB::connection('sqlsrv_AXDB30')->select("
            SELECT Grupo, Detalle, Mes, Tipus, Name, SUM(RealizadoActual) AS Importe
            FROM (
                SELECT $grupo AS Grupo, $columnaDetalle AS Detalle, Mes, LTRIM(RTRIM(Tipus)) AS Tipus,
                       LTRIM(RTRIM(Name)) AS Name, RealizadoActual
                FROM dbo.$funcion(?, ?)
            ) f
            GROUP BY Grupo, Detalle, Mes, Tipus, Name
        ", [$weblogin, $year]);

        $filas = [];
        foreach ($rows as $r) {
            $clave = $r->Grupo . '|' . $r->Name . '|' . $r->Detalle . '|' . $r->Tipus;
            $filas[$clave] ??= [
                'tipo'         => 'proveedor',
                'grupo'        => $r->Grupo,
                'proveedor'    => $r->Name,
                'detalle'      => $r->Detalle,
                'centralizado' => in_array($r->Tipus, ['F.C.', 'D.D.'], true),
                'meses'        => $this->mesesVacios(),
            ];
            $mes = (int) $r->Mes;
            if ($mes >= 1 && $mes <= 12) {
                $filas[$clave]['meses'][$mes] += (float) $r->Importe;
            }
        }

        $filas = array_values(array_filter(
            array_map(fn ($f) => $f + ['total' => array_sum($f['meses'])], $filas),
            fn ($f) => round($f['total'], 2) != 0
        ));

        return $filas;
    }

    /** Monturas: ordenado por agrupación, con una fila de total al final de cada una. */
    private function conSubtotalesPorGrupo(array $filas): array
    {
        usort($filas, fn ($a, $b) => [$a['grupo'], $a['proveedor'], $a['detalle']] <=> [$b['grupo'], $b['proveedor'], $b['detalle']]);

        $resultado = [];
        foreach (collect($filas)->groupBy('grupo') as $grupo => $deGrupo) {
            array_push($resultado, ...$deGrupo->all());
            $resultado[] = $this->subtotal($deGrupo->all(), (string) $grupo, '');
        }

        return $resultado;
    }

    /** Lentes de contacto: ordenado por proveedor, con total si el proveedor tiene varias subfamilias. */
    private function conSubtotalesPorProveedor(array $filas): array
    {
        usort($filas, fn ($a, $b) => [$a['proveedor'], $a['grupo']] <=> [$b['proveedor'], $b['grupo']]);

        $resultado = [];
        foreach (collect($filas)->groupBy('proveedor') as $proveedor => $deProveedor) {
            array_push($resultado, ...$deProveedor->all());
            if ($deProveedor->count() > 1) {
                $resultado[] = $this->subtotal($deProveedor->all(), '', (string) $proveedor);
            }
        }

        return $resultado;
    }

    private function subtotal(array $filas, string $grupo, string $proveedor): array
    {
        $meses = $this->mesesVacios();
        foreach ($filas as $f) {
            $meses = $this->sumar($meses, $f['meses']);
        }

        return [
            'tipo'         => 'subtotal',
            'grupo'        => $grupo,
            'proveedor'    => $proveedor,
            'centralizado' => null,
            'meses'        => $meses,
            'total'        => array_sum($meses),
        ];
    }

    private function mesesVacios(): array
    {
        return array_fill(1, 12, 0.0);
    }

    private function sumar(array $a, array $b): array
    {
        foreach ($b as $mes => $importe) {
            $a[$mes] += $importe;
        }

        return $a;
    }
}
