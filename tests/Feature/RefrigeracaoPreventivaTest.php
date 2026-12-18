<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\RefrigeracaoEquipamento;
use App\Models\RefrigeracaoExecucaoPreventiva;
use App\Models\RefrigeracaoFabricante;
use App\Models\RefrigeracaoModelo;
use App\Models\RefrigeracaoPlanoPreventivo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

class RefrigeracaoPreventivaTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    private array $headers;

    private Conta $conta;

    private RefrigeracaoModelo $modelo;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-17 10:00:00');

        [, $this->headers] = $this->autenticarConta('frota');
        $this->conta = Conta::find(app('conta.atual'));
        app()->instance('conta.atual', $this->conta->id);

        $fabricante = RefrigeracaoFabricante::create(['nome' => 'Carrier']);
        $this->modelo = RefrigeracaoModelo::create(['fabricante_id' => $fabricante->id, 'nome' => '1.800']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function equipamento(array $extra = []): RefrigeracaoEquipamento
    {
        return RefrigeracaoEquipamento::create($extra + [
            'modelo_id' => $this->modelo->id,
            'identificacao' => 'FRIO-01',
            'situacao' => 'disponivel',
        ]);
    }

    private function plano(array $extra = []): RefrigeracaoPlanoPreventivo
    {
        return RefrigeracaoPlanoPreventivo::create($extra + [
            'nome' => 'Revisão',
            'intervalo_dias' => 90,
            'antecedencia_dias' => 15,
            'antecedencia_horas' => 100,
            'ativo' => true,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function preventivas(string $query = ''): array
    {
        return $this->getJson('/api/conta/refrigeracao/preventivas' . $query, $this->headers)
            ->assertOk()
            ->json();
    }

    public function test_equipamento_sem_base_aparece_como_sem_base(): void
    {
        $this->equipamento();
        $this->plano();

        $linhas = $this->preventivas();

        $this->assertCount(1, $linhas);
        $this->assertSame('sem_base', $linhas[0]['status']);
        $this->assertNull($linhas[0]['proximo_data']);
    }

    public function test_instalacao_ha_90_dias_com_plano_de_90_dias_esta_vencida_hoje(): void
    {
        // Instalado em 18/09 + 90 dias = 17/12, que é hoje: vence hoje conta como vencido.
        $this->equipamento(['data_instalacao' => '2026-09-18']);
        $this->plano();

        $linha = $this->preventivas()[0];

        $this->assertSame('vencida', $linha['status']);
        $this->assertSame(0, $linha['dias_restantes']);
    }

    public function test_registrar_execucao_recalcula_o_vencimento(): void
    {
        $equipamento = $this->equipamento(['data_instalacao' => '2026-09-18']);
        $plano = $this->plano();

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento->id}/execucoes", [
            'plano_id' => $plano->id,
        ], $this->headers)
            ->assertStatus(201)
            ->assertJsonPath('status', 'em_dia')
            ->assertJsonPath('proximo_data', '2027-03-17');

        $this->assertSame(1, RefrigeracaoExecucaoPreventiva::count());
    }

    public function test_execucao_com_horimetro_menor_que_o_registrado_e_recusada(): void
    {
        $equipamento = $this->equipamento(['horimetro' => 500]);
        $plano = $this->plano();

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento->id}/execucoes", [
            'plano_id' => $plano->id,
            'horimetro' => 400,
        ], $this->headers)->assertStatus(422);

        $this->assertSame(0, RefrigeracaoExecucaoPreventiva::count());
    }

    public function test_execucao_com_horimetro_atualiza_o_equipamento_e_a_data_do_horimetro(): void
    {
        $equipamento = $this->equipamento(['horimetro' => 500]);
        $plano = $this->plano();

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento->id}/execucoes", [
            'plano_id' => $plano->id,
            'horimetro' => 650,
        ], $this->headers)->assertStatus(201);

        $equipamento->refresh();
        $this->assertSame(650, $equipamento->horimetro);
        $this->assertTrue($equipamento->horimetro_atualizado_em->equalTo(now()));
    }

    public function test_plano_de_outro_modelo_nao_aparece_nem_aceita_execucao(): void
    {
        $outroFabricante = RefrigeracaoFabricante::create(['nome' => 'Thermo King']);
        $outroModelo = RefrigeracaoModelo::create(['fabricante_id' => $outroFabricante->id, 'nome' => 'SB 210']);
        $equipamento = $this->equipamento(['data_instalacao' => '2026-09-18']);
        $planoDoOutro = $this->plano(['nome' => 'Só SB 210', 'modelo_id' => $outroModelo->id]);

        $this->assertCount(0, $this->preventivas());

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento->id}/execucoes", [
            'plano_id' => $planoDoOutro->id,
        ], $this->headers)->assertStatus(422);
    }

    public function test_plano_aplicado_ao_mesmo_equipamento_aparece_uma_unica_vez(): void
    {
        $this->equipamento(['data_instalacao' => '2026-09-18']);
        $this->plano();

        $this->assertCount(1, $this->preventivas());
    }

    public function test_filtro_por_situacao_devolve_so_as_vencidas(): void
    {
        $this->equipamento(['identificacao' => 'VENCIDO', 'data_instalacao' => '2026-09-18']);
        $this->equipamento(['identificacao' => 'EM-DIA', 'data_instalacao' => '2026-10-28']);
        $this->plano();

        $linhas = $this->preventivas('?situacao=vencida');

        $this->assertCount(1, $linhas);
        $this->assertSame('VENCIDO', $linhas[0]['identificacao']);
    }

    public function test_horimetro_desatualizado_aparece_no_status_do_plano_por_horas(): void
    {
        $this->equipamento([
            'horimetro' => 1000,
            'horimetro_atualizado_em' => now()->subDays(31),
            'data_instalacao' => '2026-10-28',
        ]);
        $this->plano(['intervalo_horas' => 500]);

        $this->assertTrue($this->preventivas()[0]['horimetro_desatualizado']);
    }

    public function test_motorista_nao_registra_execucao(): void
    {
        $equipamento = $this->equipamento(['data_instalacao' => '2026-09-18']);
        $plano = $this->plano();

        [$usuario, $headersMotorista] = $this->autenticarConta('frota', $this->conta);
        $usuario->forceFill(['papel_frota' => 'motorista'])->save();
        app()->instance('conta.atual', $this->conta->id);

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento->id}/execucoes", [
            'plano_id' => $plano->id,
        ], $headersMotorista)->assertStatus(403);
    }

    public function test_outra_conta_nao_ve_nem_registra_preventiva_desta(): void
    {
        $equipamento = $this->equipamento(['data_instalacao' => '2026-09-18']);
        $plano = $this->plano();

        [, $headersOutra] = $this->autenticarConta('frota');

        $this->getJson('/api/conta/refrigeracao/preventivas', $headersOutra)
            ->assertOk()
            ->assertJsonCount(0);

        // O plano da outra conta não existe para ela: a validação recusa (422), e nada é gravado.
        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento->id}/execucoes", [
            'plano_id' => $plano->id,
        ], $headersOutra)->assertStatus(422);

        $this->assertSame(0, RefrigeracaoExecucaoPreventiva::count());
    }
}
