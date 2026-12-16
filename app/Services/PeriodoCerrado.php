<?php

namespace App\Services;

use App\Models\NAT_BUDGETCLOSED;
use Carbon\Carbon;

/**
 * Qué meses se pueden comparar de un año. El consumo de un mes no aparece en el ERP hasta que se
 * cierra, así que comparar un mes sin cerrar daría una bajada que no existe.
 */
class PeriodoCerrado
{
    /** Hasta este mes es normal que el año nuevo aún no tenga cierres; después, el cierre está abandonado. */
    private const MES_LIMITE_PRIMER_CIERRE = 3;

    private Carbon $cierre;

    /** @param ?Carbon $cierre último cierre de la empresa; sin él, el mes anterior */
    public function __construct(?Carbon $cierre, private Carbon $hoy)
    {
        $this->cierre = $cierre ?? $hoy->copy()->subMonthNoOverflow();
    }

    public static function deEmpresa(string $empresa): self
    {
        return new self(NAT_BUDGETCLOSED::getFechaCierre($empresa), now());
    }

    /** El año en curso o, a principios de año y mientras no se cierre su primer mes, el anterior. */
    public function anioPorDefecto(): int
    {
        return $this->esperandoPrimerCierre() ? $this->hoy->year - 1 : $this->hoy->year;
    }

    /**
     * Último mes comparable del año; 0 si aún no hay ninguno.
     * $ultimoConConsumo: último mes con consumo del cliente ese año. Si es posterior al cierre, manda
     * él: hay empresas con el cierre parado que siguen recibiendo datos.
     */
    public function ultimoMes(int $year, int $ultimoConConsumo = 0): int
    {
        $mes = match (true) {
            $this->cierre->year === $year => $this->cierre->month,
            $year < $this->hoy->year      => 12,
            $this->esperandoPrimerCierre() => 0,
            default                       => max(1, $this->hoy->month - 1),
        };

        return max($mes, $ultimoConConsumo);
    }

    private function esperandoPrimerCierre(): bool
    {
        return $this->cierre->year < $this->hoy->year && $this->hoy->month <= self::MES_LIMITE_PRIMER_CIERRE;
    }
}
