<?php

namespace Tests\Unit;

use App\Services\LineaNegocioService;
use PHPUnit\Framework\TestCase;

class LineaNegocioServiceTest extends TestCase
{
    /** Línea con los importes de los primeros meses; el resto, a 0. */
    private function linea(float ...$importes): array
    {
        $meses = array_replace(array_fill(1, 12, 0.0), array_combine(range(1, count($importes)), $importes));

        return ['meses' => $meses, 'total' => array_sum($meses)];
    }

    private function comparar(array $actual, array $anterior, int $hastaMes): array
    {
        return (new LineaNegocioService)->comparar($actual, $anterior, $hastaMes);
    }

    public function test_compara_solo_hasta_el_mes_indicado(): void
    {
        $r = $this->comparar(
            ['lentes' => $this->linea(100, 200, 999)],
            ['lentes' => $this->linea(100, 100, 5000)],
            2
        );

        $esperado = ['actual' => 300, 'anterior' => 200, 'diferencia' => 100, 'porcentaje' => 50.0];
        $this->assertSame($esperado, $r['filas']['lentes']);
        $this->assertSame($esperado, $r['total']);
    }

    public function test_senala_la_linea_que_mas_sube_y_la_que_mas_baja_en_euros(): void
    {
        $r = $this->comparar(
            ['lentes' => $this->linea(150), 'monturas' => $this->linea(1200), 'audiologia' => $this->linea(10), 'complementos' => $this->linea(90)],
            ['lentes' => $this->linea(50), 'monturas' => $this->linea(1000), 'audiologia' => $this->linea(60), 'complementos' => $this->linea(100)],
            1
        );

        $this->assertSame('monturas', $r['mas_sube']);
        $this->assertSame('audiologia', $r['mas_baja']);
    }

    public function test_si_nada_baja_no_senala_ninguna_bajada(): void
    {
        $r = $this->comparar(['lentes' => $this->linea(20), 'monturas' => $this->linea(5)], ['lentes' => $this->linea(10), 'monturas' => $this->linea(5)], 1);

        $this->assertSame('lentes', $r['mas_sube']);
        $this->assertNull($r['mas_baja']);
    }

    public function test_linea_que_solo_existe_en_un_anio(): void
    {
        $r = $this->comparar(['lentes' => $this->linea(20)], ['audiologia' => $this->linea(30)], 1);

        // Sin importe anterior no hay porcentaje
        $this->assertSame(['actual' => 20, 'anterior' => 0, 'diferencia' => 20, 'porcentaje' => null], $r['filas']['lentes']);
        $this->assertSame(['actual' => 0, 'anterior' => 30, 'diferencia' => -30, 'porcentaje' => -100.0], $r['filas']['audiologia']);
    }

    public function test_sin_datos(): void
    {
        $r = $this->comparar([], [], 12);

        $this->assertSame([], $r['filas']);
        $this->assertSame(0, $r['total']['diferencia']);
        $this->assertNull($r['mas_sube']);
        $this->assertNull($r['mas_baja']);
    }
}
