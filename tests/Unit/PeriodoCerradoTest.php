<?php

namespace Tests\Unit;

use App\Services\PeriodoCerrado;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PeriodoCerradoTest extends TestCase
{
    private function periodo(?string $cierre, string $hoy): PeriodoCerrado
    {
        return new PeriodoCerrado($cierre ? Carbon::parse($cierre) : null, Carbon::parse($hoy));
    }

    public static function aniosPorDefecto(): array
    {
        return [
            'durante el año'                      => ['2026-11-30', '2026-12-16', 2026],
            'enero, diciembre sin cerrar'         => ['2026-11-30', '2027-01-10', 2026],
            'febrero, enero sin cerrar'           => ['2026-12-31', '2027-02-05', 2026],
            'enero ya cerrado'                    => ['2027-01-31', '2027-02-15', 2027],
            'cierre abandonado, ya avanzado el año' => ['2026-04-30', '2027-06-10', 2027],
            'sin cierre, en enero'                => [null, '2027-01-10', 2026],
            'sin cierre, en marzo'                => [null, '2027-03-31', 2027],
        ];
    }

    #[DataProvider('aniosPorDefecto')]
    public function test_anio_por_defecto(?string $cierre, string $hoy, int $esperado): void
    {
        $this->assertSame($esperado, $this->periodo($cierre, $hoy)->anioPorDefecto());
    }

    public static function meses(): array
    {
        return [
            'año en curso: hasta el cierre'               => ['2026-11-30', '2026-12-16', 2026, 11, 11],
            'un cliente que dejó de comprar no lo acorta' => ['2026-11-30', '2026-12-16', 2026, 3, 11],
            'cierre atrasado, pero con consumo posterior' => ['2026-04-30', '2026-12-16', 2026, 11, 11],
            'año anterior con diciembre sin cerrar'       => ['2026-11-30', '2027-01-10', 2026, 11, 11],
            'año anterior ya cerrado'                     => ['2026-12-31', '2027-02-05', 2026, 12, 12],
            'año anterior, con cierres del nuevo'         => ['2027-01-31', '2027-02-15', 2026, 5, 12],
            'año nuevo sin ningún mes cerrado'            => ['2026-12-31', '2027-02-05', 2027, 0, 0],
            'cierre abandonado: último mes completo'      => ['2026-04-30', '2027-06-10', 2027, 0, 5],
            'cierre de hace años, en un año pasado'       => ['2023-05-31', '2026-12-16', 2025, 0, 12],
        ];
    }

    #[DataProvider('meses')]
    public function test_ultimo_mes(string $cierre, string $hoy, int $year, int $ultimoConConsumo, int $esperado): void
    {
        $this->assertSame($esperado, $this->periodo($cierre, $hoy)->ultimoMes($year, $ultimoConConsumo));
    }
}
