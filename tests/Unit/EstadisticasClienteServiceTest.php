<?php

namespace Tests\Unit;

use App\Services\EstadisticasClienteService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class EstadisticasClienteServiceTest extends TestCase
{
    private function comparar(array $meses, string $hoy): array
    {
        $filas = [];
        foreach ($meses as $clave => $importe) {
            [$anio, $mes] = array_map('intval', explode('-', $clave));
            $filas[] = ['anio' => $anio, 'mes' => $mes, 'importe' => (float) $importe];
        }

        return (new EstadisticasClienteService)->compararUltimos12($filas, Carbon::parse($hoy));
    }

    public function test_compara_cada_mes_con_el_mismo_del_anio_anterior(): void
    {
        $r = $this->comparar(['2025-11' => 100, '2026-11' => 150, '2025-12' => 40, '2024-12' => 80], '2026-12-31');

        $this->assertSame(['2025-12', '2026-11'], [array_key_first($r['filas']), array_key_last($r['filas'])]);
        $this->assertCount(12, $r['filas']);
        $this->assertSame(['actual' => 150, 'anterior' => 100, 'diferencia' => 50, 'porcentaje' => 50.0], $r['filas']['2026-11']);
        $this->assertSame(['actual' => 40, 'anterior' => 80, 'diferencia' => -40, 'porcentaje' => -50.0], $r['filas']['2025-12']);
        $this->assertSame(['actual' => 190, 'anterior' => 180, 'diferencia' => 10, 'porcentaje' => 5.6], $r['total']);
        $this->assertSame('2026-11', $r['mas_sube']);
        $this->assertSame('2025-12', $r['mas_baja']);
    }

    public function test_no_cuenta_el_mes_en_curso_ni_lo_anterior_a_24_meses(): void
    {
        $r = $this->comparar(['2026-01' => 999, '2025-12' => 10, '2024-01' => 5, '2023-12' => 999], '2026-01-15');

        $this->assertSame(['2025-01', '2025-12'], [array_key_first($r['filas']), array_key_last($r['filas'])]);
        $this->assertSame(10, $r['total']['actual']);
        $this->assertSame(5, $r['total']['anterior']);
    }

    public function test_sin_facturas_no_hay_filas(): void
    {
        $this->assertSame([], $this->comparar([], '2026-12-16')['filas']);
        $this->assertSame([], $this->comparar(['2026-12' => 50], '2026-12-16')['filas']);
    }
}
