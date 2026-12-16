<?php

namespace Tests\Unit;

use App\Services\ConsumosFamiliaService;
use PHPUnit\Framework\TestCase;

class ConsumosFamiliaServiceTest extends TestCase
{
    private function comparar(array $actual, array $anterior, array $cierres = [], int $mesSinCierre = 11, bool $anioPasado = false): array
    {
        return (new ConsumosFamiliaService)->compararProveedores($actual, $anterior, $cierres, $mesSinCierre, $anioPasado);
    }

    public function test_cada_proveedor_se_compara_hasta_su_mes_de_cierre(): void
    {
        $r = $this->comparar(
            ['a' => [1 => 100.0, 7 => 50.0], 'b' => [1 => 80.0, 11 => 20.0]],
            ['a' => [1 => 100.0, 7 => 50.0, 8 => 900.0], 'b' => [1 => 40.0, 11 => 10.0, 12 => 900.0]],
            ['a' => 7]
        );

        // "a" va con retraso: sus meses de agosto en adelante no cuentan como bajada
        $this->assertSame(0, $r['filas']['a']['diferencia']);
        $this->assertSame(50, $r['filas']['b']['diferencia']);
        $this->assertSame(['a' => 7, 'b' => 11], $r['hasta']);
        $this->assertSame(['actual' => 250, 'anterior' => 200, 'diferencia' => 50, 'porcentaje' => 25.0], $r['total']);
    }

    public function test_incluye_a_los_que_solo_tienen_consumo_en_un_anio_y_ordena_por_consumo(): void
    {
        $r = $this->comparar(
            ['nuevo' => [2 => 30.0], 'grande' => [2 => 500.0]],
            ['perdido' => [2 => 70.0], 'grande' => [2 => 500.0], 'perdido2' => [2 => 90.0]]
        );

        $this->assertSame(['grande', 'nuevo', 'perdido2', 'perdido'], array_keys($r['filas']));
        $this->assertSame('nuevo', $r['mas_sube']);
        $this->assertSame('perdido2', $r['mas_baja']);
        $this->assertNull($r['filas']['nuevo']['porcentaje']);
    }

    public function test_quita_a_los_que_no_tienen_consumo_en_los_meses_comparados(): void
    {
        $r = $this->comparar(['a' => [1 => 10.0, 2 => -10.0]], ['b' => [12 => 300.0]]);

        $this->assertSame([], $r['filas']);
        $this->assertSame([], $r['hasta']);
        $this->assertSame(0, $r['total']['anterior']);
    }

    public function test_cuentas_numericas(): void
    {
        $r = $this->comparar(['1878' => [1 => 20.0], '202' => [1 => 5.0]], ['1878' => [1 => 10.0, 9 => 100.0], '202' => [1 => 6.0]], ['1878' => 8]);

        $this->assertSame(10, $r['filas']['1878']['diferencia']);
        $this->assertSame(8, $r['hasta']['1878']);
        $this->assertEquals('1878', $r['mas_sube']);
        $this->assertEquals('202', $r['mas_baja']);
    }

    public function test_en_un_anio_pasado_el_consumo_posterior_al_cierre_cuenta(): void
    {
        $r = $this->comparar(
            ['sigue' => [9 => 100.0, 10 => 40.0], 'parado' => [9 => 100.0]],
            ['sigue' => [9 => 100.0, 12 => 60.0], 'parado' => [9 => 100.0, 12 => 60.0]],
            ['sigue' => 9, 'parado' => 9],
            12,
            true
        );

        $this->assertSame(['sigue' => 12, 'parado' => 9], $r['hasta']);
        $this->assertSame(-20, $r['filas']['sigue']['diferencia']);
        $this->assertSame(0, $r['filas']['parado']['diferencia']);
    }
}
