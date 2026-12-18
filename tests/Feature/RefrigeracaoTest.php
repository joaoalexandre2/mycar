<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\RefrigeracaoEquipamento;
use App\Models\RefrigeracaoTransferencia;
use App\Models\VeiculoConta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

class RefrigeracaoTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    private array $headers;

    private Conta $conta;

    private VeiculoConta $caminhao;

    private VeiculoConta $outroCaminhao;

    protected function setUp(): void
    {
        parent::setUp();

        [, $this->headers] = $this->autenticarConta('frota');
        $this->conta = Conta::find(app('conta.atual'));
        app()->instance('conta.atual', $this->conta->id);

        $this->caminhao = VeiculoConta::create(['placa' => 'CAM1A23', 'marca' => 'Volvo', 'modelo' => 'VM', 'ano' => 2020, 'tipo_veiculo' => 'caminhao']);
        $this->outroCaminhao = VeiculoConta::create(['placa' => 'CAM2B34', 'marca' => 'Mercedes', 'modelo' => 'Accelo', 'ano' => 2021, 'tipo_veiculo' => 'caminhao']);
    }

    private function criarEquipamento(array $extra = []): array
    {
        $fabricante = $this->postJson('/api/conta/refrigeracao/fabricantes', ['nome' => 'Carrier'], $this->headers)->assertStatus(201);
        $modelo = $this->postJson('/api/conta/refrigeracao/modelos', [
            'fabricante_id' => $fabricante->json('id'),
            'nome' => '1.800',
        ], $this->headers)->assertStatus(201);

        $resposta = $this->postJson('/api/conta/refrigeracao/equipamentos', $extra + [
            'modelo_id' => $modelo->json('id'),
            'identificacao' => 'FRIO-01',
        ], $this->headers)->assertStatus(201);

        return $resposta->json();
    }

    public function test_cadastra_equipamento_antigo_com_dados_minimos(): void
    {
        $equipamento = $this->criarEquipamento();

        $this->assertSame('disponivel', $equipamento['situacao']);
        $this->assertNull($equipamento['numero_serie']);
        $this->assertNull($equipamento['veiculo']);

        $this->getJson('/api/conta/refrigeracao/equipamentos', $this->headers)
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.fabricante', 'Carrier')
            ->assertJsonPath('0.modelo', '1.800');
    }

    public function test_numero_de_serie_nao_se_repete_na_mesma_conta(): void
    {
        $this->criarEquipamento(['numero_serie' => 'SN-123']);

        $this->postJson('/api/conta/refrigeracao/equipamentos', [
            'numero_serie' => 'SN-123',
        ], $this->headers)->assertStatus(422)->assertJsonValidationErrors(['numero_serie']);
    }

    public function test_transferencia_troca_o_veiculo_e_registra_o_historico(): void
    {
        $equipamento = $this->criarEquipamento(['horimetro' => 100]);

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->caminhao->id,
            'horimetro' => 150,
            'motivo' => 'Troca de baú',
        ], $this->headers)
            ->assertOk()
            ->assertJsonPath('veiculo.id', $this->caminhao->id)
            ->assertJsonPath('horimetro', 150);

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->outroCaminhao->id,
        ], $this->headers)->assertOk()->assertJsonPath('veiculo.id', $this->outroCaminhao->id);

        $detalhe = $this->getJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}", $this->headers)
            ->assertOk()
            ->json();

        // Histórico em ordem decrescente: a transferência mais recente primeiro, com a origem de cada uma.
        $this->assertCount(2, $detalhe['transferencias']);
        $this->assertSame('Volvo VM (CAM1A23)', $detalhe['transferencias'][1]['para']);
        $this->assertSame('Estoque', $detalhe['transferencias'][1]['de']);
        $this->assertSame('Volvo VM (CAM1A23)', $detalhe['transferencias'][0]['de']);
        $this->assertSame(2, RefrigeracaoTransferencia::count());
    }

    public function test_nao_transfere_para_o_mesmo_veiculo(): void
    {
        $equipamento = $this->criarEquipamento();

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->caminhao->id,
        ], $this->headers)->assertOk();

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->caminhao->id,
        ], $this->headers)->assertStatus(422);

        $this->assertSame(1, RefrigeracaoTransferencia::count());
    }

    public function test_remover_para_estoque_e_voltar_a_um_veiculo_muda_a_situacao(): void
    {
        $equipamento = $this->criarEquipamento(['veiculo_conta_id' => $this->caminhao->id]);

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => null,
        ], $this->headers)
            ->assertOk()
            ->assertJsonPath('situacao', 'em_estoque')
            ->assertJsonPath('veiculo', null);

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->outroCaminhao->id,
        ], $this->headers)
            ->assertOk()
            ->assertJsonPath('situacao', 'disponivel');
    }

    public function test_horimetro_nao_pode_voltar_em_transferencia_nem_em_edicao(): void
    {
        $equipamento = $this->criarEquipamento(['horimetro' => 500]);

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->caminhao->id,
            'horimetro' => 400,
        ], $this->headers)->assertStatus(422);

        $this->putJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}", [
            'horimetro' => 300,
        ], $this->headers)->assertStatus(422);

        $this->assertSame(0, RefrigeracaoTransferencia::count());
    }

    public function test_equipamento_desativado_nao_e_transferido(): void
    {
        $equipamento = $this->criarEquipamento(['situacao' => 'desativado']);

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->caminhao->id,
        ], $this->headers)->assertStatus(422);

        $this->assertSame(0, RefrigeracaoTransferencia::count());
    }

    public function test_edicao_nao_altera_o_veiculo_sem_transferencia(): void
    {
        $equipamento = $this->criarEquipamento();

        $this->putJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}", [
            'veiculo_conta_id' => $this->caminhao->id,
            'fornecedor' => 'Frio Sul',
        ], $this->headers)
            ->assertOk()
            ->assertJsonPath('fornecedor', 'Frio Sul')
            ->assertJsonPath('veiculo', null);

        $this->assertSame(0, RefrigeracaoTransferencia::count());
    }

    public function test_motorista_consulta_mas_nao_cadastra(): void
    {
        $equipamento = $this->criarEquipamento();

        [$usuario, $headersMotorista] = $this->autenticarConta('frota', $this->conta);
        $usuario->forceFill(['papel_frota' => 'motorista'])->save();
        app()->instance('conta.atual', $this->conta->id);

        $this->getJson('/api/conta/refrigeracao/equipamentos', $headersMotorista)->assertOk();

        $this->postJson('/api/conta/refrigeracao/equipamentos', [
            'identificacao' => 'FRIO-99',
        ], $headersMotorista)->assertStatus(403);

        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->caminhao->id,
        ], $headersMotorista)->assertStatus(403);
    }

    public function test_outra_conta_nao_enxerga_nem_transfere_equipamentos_desta(): void
    {
        $equipamento = $this->criarEquipamento(['veiculo_conta_id' => $this->caminhao->id]);

        [, $headersOutra] = $this->autenticarConta('frota');
        app()->instance('conta.atual', Conta::query()->where('id', '!=', $this->conta->id)->value('id'));

        $this->getJson('/api/conta/refrigeracao/equipamentos', $headersOutra)
            ->assertOk()
            ->assertJsonCount(0);

        $this->getJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}", $headersOutra)
            ->assertStatus(404);

        // Destino de outra conta é recusado pela validação, e o equipamento daqui continua no caminhão original.
        $this->postJson("/api/conta/refrigeracao/equipamentos/{$equipamento['id']}/transferir", [
            'veiculo_destino_id' => $this->caminhao->id,
        ], $headersOutra)->assertStatus(422);

        $this->assertSame($this->caminhao->id, RefrigeracaoEquipamento::withoutGlobalScopes()->find($equipamento['id'])->veiculo_conta_id);
    }
}
