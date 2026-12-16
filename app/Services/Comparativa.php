<?php

namespace App\Services;

/**
 * Comparación de dos periodos para las pantallas con gráficas (resumen, gráfica y detalle).
 */
class Comparativa
{
    /**
     * Compara importes por clave (línea, mes...) en euros enteros: por fila y en total, y la clave
     * que más sube y la que más baja en euros (null si ninguna sube o baja). El porcentaje es null
     * si el periodo anterior no tiene importe. Las filas salen en el orden de $actual.
     *
     * @param array<string, float> $actual
     * @param array<string, float> $anterior mismas claves que $actual
     * @return array{filas: array<string, array>, total: array, mas_sube: ?string, mas_baja: ?string}
     */
    public static function crear(array $actual, array $anterior): array
    {
        $filas = [];
        foreach ($actual as $clave => $importe) {
            $filas[$clave] = self::fila($importe, $anterior[$clave] ?? 0.0);
        }

        $diferencias = array_map(fn ($f) => $f['diferencia'], $filas);
        $sube = $diferencias ? max($diferencias) : 0;
        $baja = $diferencias ? min($diferencias) : 0;

        return [
            'filas'    => $filas,
            'total'    => self::fila(array_sum($actual), array_sum($anterior)),
            'mas_sube' => $sube > 0 ? array_search($sube, $diferencias, true) : null,
            'mas_baja' => $baja < 0 ? array_search($baja, $diferencias, true) : null,
        ];
    }

    private static function fila(float $actual, float $anterior): array
    {
        // Se resta lo ya redondeado para que la diferencia cuadre con lo que se ve
        $actual = (int) round($actual);
        $anterior = (int) round($anterior);

        return [
            'actual'     => $actual,
            'anterior'   => $anterior,
            'diferencia' => $actual - $anterior,
            'porcentaje' => $anterior > 0 ? round(($actual - $anterior) / $anterior * 100, 1) : null,
        ];
    }
}
