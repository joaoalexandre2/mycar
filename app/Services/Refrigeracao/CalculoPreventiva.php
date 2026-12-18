<?php

namespace App\Services\Refrigeracao;

use App\Models\RefrigeracaoPlanoPreventivo;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Calcula o vencimento de uma preventiva para um equipamento. Não grava nada: o status é
 * sempre recalculado na leitura, então não há alerta duplicado nem agendamento para limpar.
 */
final class CalculoPreventiva
{
    /** Horímetro sem atualização há mais que isso aparece como suspeito. */
    public const DIAS_HORIMETRO_DESATUALIZADO = 30;

    /**
     * @return array{status: string, proximo_data: ?string, proximas_horas: ?int, dias_restantes: ?int, horas_restantes: ?int, horimetro_desatualizado: bool}
     */
    public static function avaliar(
        RefrigeracaoPlanoPreventivo $plano,
        ?CarbonInterface $baseData,
        ?int $baseHoras,
        ?int $horimetroAtual,
        ?CarbonInterface $horimetroAtualizadoEm,
        CarbonInterface $hoje,
    ): array {
        $hojeDia = CarbonImmutable::instance($hoje)->startOfDay();

        $porData = $plano->intervalo_dias !== null && $baseData !== null;
        $porHoras = $plano->intervalo_horas !== null && $baseHoras !== null && $horimetroAtual !== null;

        $proximoData = null;
        $diasRestantes = null;
        $estados = [];

        if ($porData) {
            $proximo = CarbonImmutable::instance($baseData)->startOfDay()->addDays($plano->intervalo_dias);
            $proximoData = $proximo->format('Y-m-d');
            $diasRestantes = (int) $hojeDia->diffInDays($proximo, false);

            $estados[] = self::estadoPor($diasRestantes, $plano->antecedencia_dias);
        }

        $proximasHoras = null;
        $horasRestantes = null;

        if ($porHoras) {
            $proximasHoras = $baseHoras + $plano->intervalo_horas;
            $horasRestantes = $proximasHoras - $horimetroAtual;

            $estados[] = self::estadoPor($horasRestantes, $plano->antecedencia_horas);
        }

        $status = match (true) {
            $estados === [] => 'sem_base',
            in_array('vencida', $estados, true) => 'vencida',
            in_array('vence_em_breve', $estados, true) => 'vence_em_breve',
            default => 'em_dia',
        };

        return [
            'status' => $status,
            'proximo_data' => $proximoData,
            'proximas_horas' => $proximasHoras,
            'dias_restantes' => $diasRestantes,
            'horas_restantes' => $horasRestantes,
            'horimetro_desatualizado' => self::horimetroDesatualizado($plano, $horimetroAtualizadoEm, $hojeDia),
        ];
    }

    /** Restante igual a zero ou menos já é vencido: vence hoje conta como vencido. */
    private static function estadoPor(int $restante, int $antecedencia): string
    {
        return match (true) {
            $restante <= 0 => 'vencida',
            $restante <= $antecedencia => 'vence_em_breve',
            default => 'em_dia',
        };
    }

    private static function horimetroDesatualizado(RefrigeracaoPlanoPreventivo $plano, ?CarbonInterface $atualizadoEm, CarbonImmutable $hojeDia): bool
    {
        if ($plano->intervalo_horas === null) {
            return false;
        }

        if ($atualizadoEm === null) {
            return true;
        }

        $diasDesde = (int) CarbonImmutable::instance($atualizadoEm)->startOfDay()->diffInDays($hojeDia, false);

        return $diasDesde > self::DIAS_HORIMETRO_DESATUALIZADO;
    }
}
