<?php

namespace Tests\Unit;

use App\Models\RefrigeracaoPlanoPreventivo;
use App\Services\Refrigeracao\CalculoPreventiva;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class CalculoPreventivaTest extends TestCase
{
    private CarbonImmutable $hoje;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hoje = CarbonImmutable::parse('2026-12-17 10:00:00');
    }

    private function plano(array $attrs = []): RefrigeracaoPlanoPreventivo
    {
        return new RefrigeracaoPlanoPreventivo($attrs + [
            'nome' => 'Revisão',
            'intervalo_dias' => 90,
            'intervalo_horas' => null,
            'antecedencia_dias' => 15,
            'antecedencia_horas' => 100,
        ]);
    }

    public function test_por_data_em_dia_quando_falta_mais_que_a_antecedencia(): void
    {
        // Base 28/10 + 90 dias = 26/01: faltam 40 dias.
        $r = CalculoPreventiva::avaliar($this->plano(), CarbonImmutable::parse('2026-10-28'), null, null, null, $this->hoje);

        $this->assertSame('em_dia', $r['status']);
        $this->assertSame('2027-01-26', $r['proximo_data']);
        $this->assertSame(40, $r['dias_restantes']);
    }

    public function test_por_data_vence_em_breve_dentro_da_antecedencia(): void
    {
        // Base 28/09 + 90 dias = 27/12: faltam 10 dias.
        $r = CalculoPreventiva::avaliar($this->plano(), CarbonImmutable::parse('2026-09-28'), null, null, null, $this->hoje);

        $this->assertSame('vence_em_breve', $r['status']);
        $this->assertSame(10, $r['dias_restantes']);
    }

    public function test_vencimento_no_proprio_dia_conta_como_vencido(): void
    {
        // Base 18/09 + 90 dias = 17/12, que é hoje.
        $r = CalculoPreventiva::avaliar($this->plano(), CarbonImmutable::parse('2026-09-18'), null, null, null, $this->hoje);

        $this->assertSame('vencida', $r['status']);
        $this->assertSame(0, $r['dias_restantes']);
    }

    public function test_por_horas_vence_em_breve_quando_faltam_menos_que_a_antecedencia(): void
    {
        $plano = $this->plano(['intervalo_dias' => null, 'intervalo_horas' => 500]);

        $r = CalculoPreventiva::avaliar($plano, null, 1000, 1450, $this->hoje, $this->hoje);

        $this->assertSame('vence_em_breve', $r['status']);
        $this->assertSame(50, $r['horas_restantes']);
        $this->assertSame(1500, $r['proximas_horas']);
    }

    public function test_por_horas_vencida_quando_o_horimetro_alcanca_o_limite(): void
    {
        $plano = $this->plano(['intervalo_dias' => null, 'intervalo_horas' => 500]);

        $r = CalculoPreventiva::avaliar($plano, null, 1000, 1500, $this->hoje, $this->hoje);

        $this->assertSame('vencida', $r['status']);
        $this->assertSame(0, $r['horas_restantes']);
    }

    public function test_o_primeiro_limite_atingido_decide_mesmo_se_a_data_estiver_em_dia(): void
    {
        $plano = $this->plano(['intervalo_horas' => 500]);

        // Data em dia (40 dias), horas já passaram do limite.
        $r = CalculoPreventiva::avaliar($plano, CarbonImmutable::parse('2026-10-28'), 1000, 1600, $this->hoje, $this->hoje);

        $this->assertSame('vencida', $r['status']);
    }

    public function test_sem_base_quando_nao_ha_data_nem_instalacao(): void
    {
        $r = CalculoPreventiva::avaliar($this->plano(), null, null, null, null, $this->hoje);

        $this->assertSame('sem_base', $r['status']);
        $this->assertNull($r['proximo_data']);
    }

    public function test_plano_so_de_horas_sem_horimetro_fica_sem_base(): void
    {
        $plano = $this->plano(['intervalo_dias' => null, 'intervalo_horas' => 500]);

        $r = CalculoPreventiva::avaliar($plano, null, 1000, null, null, $this->hoje);

        $this->assertSame('sem_base', $r['status']);
    }

    public function test_horimetro_desatualizado_depois_de_30_dias(): void
    {
        $plano = $this->plano(['intervalo_horas' => 500]);

        $antigo = CalculoPreventiva::avaliar($plano, CarbonImmutable::parse('2026-10-28'), 1000, 1100, $this->hoje->subDays(31), $this->hoje);
        $recente = CalculoPreventiva::avaliar($plano, CarbonImmutable::parse('2026-10-28'), 1000, 1100, $this->hoje->subDays(29), $this->hoje);

        $this->assertTrue($antigo['horimetro_desatualizado']);
        $this->assertFalse($recente['horimetro_desatualizado']);
    }

    public function test_sinal_de_horimetro_nao_se_aplica_a_plano_so_de_data(): void
    {
        $r = CalculoPreventiva::avaliar($this->plano(), CarbonImmutable::parse('2026-10-28'), null, null, null, $this->hoje);

        $this->assertFalse($r['horimetro_desatualizado']);
    }
}
