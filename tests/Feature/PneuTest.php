<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\Pneu;
use App\Models\PneuMedicao;
use App\Models\PneuMovimentacao;
use App\Models\VeiculoConta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

class PneuTest extends TestCase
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

    /** @return array<string, mixed> */
    private function criarPneu(string $fogo = 'F-001', array $extra = []): array
    {
        return $this->postJson('/api/conta/pneus', $extra + [
            'identificacao' => $fogo,
            'marca' => 'Pirelli',
            'medida' => '295/80R22.5',
        ], $this->headers)->assertStatus(201)->json();
    }

    private function montar(int $id, string $posicao = 'DE', ?int $veiculo = null, array $extra = [])
    {
        return $this->postJson("/api/conta/pneus/{$id}/montar", $extra + [
            'veiculo_conta_id' => $veiculo ?? $this->caminhao->id,
            'posicao' => $posicao,
        ], $this->headers);
    }

    public function test_cadastra_pneu_no_estoque_com_o_minimo(): void
    {
        $pneu = $this->criarPneu();

        $this->assertSame('estoque', $pneu['situacao']);
        $this->assertSame(0, $pneu['recapagens']);
        $this->assertSame(0, $pneu['km_rodados']);
        $this->assertNull($pneu['veiculo']);
        $this->assertSame('sem_medicao', $pneu['status_sulco']);

        $this->getJson('/api/conta/pneus', $this->headers)
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.identificacao', 'F-001');
    }

    public function test_pneu_novo_com_sulco_inicial_ja_tem_status(): void
    {
        $pneu = $this->criarPneu('F-002', ['sulco_inicial_mm' => 16.5]);

        $this->assertSame(16.5, $pneu['sulco_mm']);
        $this->assertSame('ok', $pneu['status_sulco']);
    }

    public function test_identificacao_e_obrigatoria_e_unica_na_conta(): void
    {
        $this->postJson('/api/conta/pneus', ['marca' => 'x'], $this->headers)
            ->assertStatus(422)->assertJsonValidationErrors(['identificacao']);

        $this->criarPneu('F-001');

        $this->postJson('/api/conta/pneus', ['identificacao' => 'F-001'], $this->headers)
            ->assertStatus(422)->assertJsonValidationErrors(['identificacao']);
    }

    public function test_edita_dados_sem_mudar_situacao_nem_vinculo(): void
    {
        $pneu = $this->criarPneu();
        $this->montar($pneu['id'])->assertOk();

        $this->putJson("/api/conta/pneus/{$pneu['id']}", [
            'identificacao' => 'F-001',
            'marca' => 'Michelin',
            'situacao' => 'sucateado',
            'veiculo_conta_id' => $this->outroCaminhao->id,
        ], $this->headers)
            ->assertOk()
            ->assertJsonPath('marca', 'Michelin')
            ->assertJsonPath('situacao', 'em_uso')
            ->assertJsonPath('veiculo.id', $this->caminhao->id);
    }

    public function test_monta_pneu_do_estoque_e_grava_o_historico(): void
    {
        $pneu = $this->criarPneu();

        $this->montar($pneu['id'], 'de', null, ['km_veiculo' => 1000])
            ->assertOk()
            ->assertJsonPath('situacao', 'em_uso')
            ->assertJsonPath('posicao', 'DE')
            ->assertJsonPath('veiculo.id', $this->caminhao->id)
            ->assertJsonPath('movimentacoes.0.tipo', 'montagem')
            ->assertJsonPath('movimentacoes.0.km_veiculo', 1000);

        $this->assertSame(1000, Pneu::find($pneu['id'])->km_instalacao);
    }

    public function test_posicao_ocupada_e_pneu_fora_do_estoque_sao_recusados(): void
    {
        $a = $this->criarPneu('F-001');
        $b = $this->criarPneu('F-002');
        $this->montar($a['id'], 'DE')->assertOk();

        $this->montar($b['id'], 'DE')->assertStatus(422)->assertJsonValidationErrors(['posicao']);
        // Em outro veículo a mesma posição é livre.
        $this->montar($b['id'], 'DE', $this->outroCaminhao->id)->assertOk();
        // Já montado: não monta de novo.
        $this->montar($a['id'], 'DD')->assertStatus(422);
    }

    public function test_posicao_aceita_so_letras_numeros_e_hifen(): void
    {
        $pneu = $this->criarPneu();

        $this->montar($pneu['id'], 'D E!')->assertStatus(422)->assertJsonValidationErrors(['posicao']);
        $this->montar($pneu['id'], 'T1-E')->assertOk()->assertJsonPath('posicao', 'T1-E');
    }

    public function test_veiculo_de_outra_conta_e_recusado_na_montagem(): void
    {
        $pneu = $this->criarPneu();
        $this->autenticarConta('frota');
        $veiculoDeles = VeiculoConta::create(['placa' => 'XYZ9A87', 'marca' => 'Fiat', 'modelo' => 'Toro', 'ano' => 2022, 'tipo_veiculo' => 'carro']);
        app()->instance('conta.atual', $this->conta->id);

        $this->postJson("/api/conta/pneus/{$pneu['id']}/montar", [
            'veiculo_conta_id' => $veiculoDeles->id,
            'posicao' => 'DE',
        ], $this->headers)->assertStatus(422)->assertJsonValidationErrors(['veiculo_conta_id']);

        $this->assertSame('estoque', Pneu::find($pneu['id'])->situacao);
    }

    public function test_rodizio_para_posicao_livre_move_o_pneu(): void
    {
        $pneu = $this->criarPneu();
        $this->montar($pneu['id'], 'DE')->assertOk();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/rodizio", ['posicao' => 'TE'], $this->headers)
            ->assertOk()
            ->assertJsonPath('posicao', 'TE')
            ->assertJsonPath('movimentacoes.0.tipo', 'rodizio')
            ->assertJsonPath('movimentacoes.0.posicao_anterior', 'DE');
    }

    public function test_rodizio_para_posicao_ocupada_troca_os_dois_de_lugar(): void
    {
        $a = $this->criarPneu('F-001');
        $b = $this->criarPneu('F-002');
        $this->montar($a['id'], 'DE')->assertOk();
        $this->montar($b['id'], 'TE')->assertOk();

        $this->postJson("/api/conta/pneus/{$a['id']}/rodizio", ['posicao' => 'TE'], $this->headers)->assertOk();

        $this->assertSame('TE', Pneu::find($a['id'])->posicao);
        $this->assertSame('DE', Pneu::find($b['id'])->posicao);
        $this->assertSame(2, PneuMovimentacao::where('tipo', 'rodizio')->count());
    }

    public function test_rodizio_recusa_a_mesma_posicao_e_pneu_fora_do_veiculo(): void
    {
        $pneu = $this->criarPneu();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/rodizio", ['posicao' => 'DE'], $this->headers)->assertStatus(422);

        $this->montar($pneu['id'], 'DE')->assertOk();
        $this->postJson("/api/conta/pneus/{$pneu['id']}/rodizio", ['posicao' => 'de'], $this->headers)
            ->assertStatus(422)->assertJsonValidationErrors(['posicao']);
    }

    public function test_desmonta_para_o_estoque_somando_o_km_rodado(): void
    {
        $pneu = $this->criarPneu();
        $this->montar($pneu['id'], 'DE', null, ['km_veiculo' => 1000])->assertOk();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/desmontar", ['destino' => 'estoque', 'km_veiculo' => 1800], $this->headers)
            ->assertOk()
            ->assertJsonPath('situacao', 'estoque')
            ->assertJsonPath('km_rodados', 800)
            ->assertJsonPath('posicao', null)
            ->assertJsonPath('veiculo', null)
            ->assertJsonPath('movimentacoes.0.tipo', 'desmontagem')
            ->assertJsonPath('movimentacoes.0.destino', 'estoque');

        // Montado de novo, o km novo soma ao que já rodou.
        $this->montar($pneu['id'], 'DD', null, ['km_veiculo' => 5000])->assertOk();
        $this->postJson("/api/conta/pneus/{$pneu['id']}/desmontar", ['destino' => 'estoque', 'km_veiculo' => 5100], $this->headers)
            ->assertOk()->assertJsonPath('km_rodados', 900);
    }

    public function test_desmontagem_nao_aceita_km_menor_que_o_da_montagem(): void
    {
        $pneu = $this->criarPneu();
        $this->montar($pneu['id'], 'DE', null, ['km_veiculo' => 1000])->assertOk();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/desmontar", ['destino' => 'estoque', 'km_veiculo' => 900], $this->headers)
            ->assertStatus(422)->assertJsonValidationErrors(['km_veiculo']);

        $this->assertSame('em_uso', Pneu::find($pneu['id'])->situacao);
    }

    public function test_desmontar_para_a_sucata_encerra_o_pneu(): void
    {
        $pneu = $this->criarPneu();
        $this->montar($pneu['id'])->assertOk();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/desmontar", ['destino' => 'sucata'], $this->headers)
            ->assertOk()
            ->assertJsonPath('situacao', 'sucateado')
            ->assertJsonPath('status_sulco', null);

        $this->montar($pneu['id'])->assertStatus(422);
        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", ['sulco_mm' => 5], $this->headers)->assertStatus(422);
    }

    public function test_recapagem_ida_e_volta_conta_uma_vida_a_mais(): void
    {
        $pneu = $this->criarPneu();
        $this->montar($pneu['id'])->assertOk();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/desmontar", ['destino' => 'recapagem', 'sulco_mm' => 1.2], $this->headers)
            ->assertOk()->assertJsonPath('situacao', 'recapagem')->assertJsonPath('status_sulco', 'critico');

        // Só quem está na recapagem volta dela.
        $outro = $this->criarPneu('F-002');
        $this->postJson("/api/conta/pneus/{$outro['id']}/retorno-recapagem", [], $this->headers)->assertStatus(422);

        $this->postJson("/api/conta/pneus/{$pneu['id']}/retorno-recapagem", ['sulco_mm' => 14], $this->headers)
            ->assertOk()
            ->assertJsonPath('situacao', 'estoque')
            ->assertJsonPath('recapagens', 1)
            ->assertJsonPath('sulco_mm', 14)
            ->assertJsonPath('sulco_inicial_mm', 14)
            ->assertJsonPath('status_sulco', 'ok');
    }

    public function test_medicao_atualiza_sulco_pressao_e_status(): void
    {
        $pneu = $this->criarPneu();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", ['sulco_mm' => 2.5, 'pressao_psi' => 110], $this->headers)
            ->assertOk()
            ->assertJsonPath('sulco_mm', 2.5)
            ->assertJsonPath('pressao_psi', 110)
            ->assertJsonPath('status_sulco', 'atencao')
            ->assertJsonPath('medicoes.0.sulco_mm', 2.5);

        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", ['sulco_mm' => 1.6], $this->headers)
            ->assertOk()->assertJsonPath('status_sulco', 'critico')->assertJsonPath('pressao_psi', 110);
    }

    public function test_medicao_sem_sulco_nem_pressao_e_futura_sao_recusadas(): void
    {
        $pneu = $this->criarPneu();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", [], $this->headers)
            ->assertStatus(422)->assertJsonValidationErrors(['sulco_mm', 'pressao_psi']);

        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", ['sulco_mm' => 5, 'medido_em' => now()->addDay()->toDateTimeString()], $this->headers)
            ->assertStatus(422)->assertJsonValidationErrors(['medido_em']);
    }

    public function test_medicao_antiga_lancada_depois_nao_sobrescreve_a_mais_recente(): void
    {
        $pneu = $this->criarPneu();

        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", ['sulco_mm' => 6, 'medido_em' => now()->subDay()->toDateTimeString()], $this->headers)->assertOk();
        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", ['sulco_mm' => 9, 'medido_em' => now()->subDays(10)->toDateTimeString()], $this->headers)
            ->assertOk()->assertJsonPath('sulco_mm', 6);

        $this->assertSame(2, PneuMedicao::count());
    }

    public function test_filtra_por_situacao_e_veiculo(): void
    {
        $a = $this->criarPneu('F-001');
        $this->criarPneu('F-002');
        $this->montar($a['id'])->assertOk();

        $this->getJson('/api/conta/pneus?situacao=em_uso', $this->headers)->assertOk()->assertJsonCount(1)->assertJsonPath('0.identificacao', 'F-001');
        $this->getJson("/api/conta/pneus?veiculo_id={$this->caminhao->id}", $this->headers)->assertOk()->assertJsonCount(1);
        $this->getJson('/api/conta/pneus?situacao=voando', $this->headers)->assertStatus(422);
    }

    public function test_motorista_consulta_mas_nao_altera(): void
    {
        $pneu = $this->criarPneu();

        [$usuario, $headersMotorista] = $this->autenticarConta('frota', $this->conta);
        $usuario->forceFill(['papel_frota' => 'motorista'])->save();
        app()->instance('conta.atual', $this->conta->id);

        $this->getJson('/api/conta/pneus', $headersMotorista)->assertOk();
        $this->getJson("/api/conta/pneus/{$pneu['id']}", $headersMotorista)->assertOk();

        $this->postJson('/api/conta/pneus', ['identificacao' => 'F-9'], $headersMotorista)->assertStatus(403);
        $this->putJson("/api/conta/pneus/{$pneu['id']}", ['identificacao' => 'F-9'], $headersMotorista)->assertStatus(403);
        $this->postJson("/api/conta/pneus/{$pneu['id']}/montar", ['veiculo_conta_id' => $this->caminhao->id, 'posicao' => 'DE'], $headersMotorista)->assertStatus(403);
        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", ['sulco_mm' => 5], $headersMotorista)->assertStatus(403);
    }

    public function test_outra_conta_nao_enxerga_nem_mexe_nos_pneus_desta(): void
    {
        $pneu = $this->criarPneu();

        [, $headersOutra] = $this->autenticarConta('frota');
        app()->instance('conta.atual', Conta::query()->where('id', '!=', $this->conta->id)->value('id'));

        $this->getJson('/api/conta/pneus', $headersOutra)->assertOk()->assertJsonCount(0);
        $this->getJson("/api/conta/pneus/{$pneu['id']}", $headersOutra)->assertStatus(404);
        $this->putJson("/api/conta/pneus/{$pneu['id']}", ['identificacao' => 'X'], $headersOutra)->assertStatus(404);
        $this->postJson("/api/conta/pneus/{$pneu['id']}/medicoes", ['sulco_mm' => 5], $headersOutra)->assertStatus(404);

        // A mesma identificação pode existir na outra conta.
        $this->postJson('/api/conta/pneus', ['identificacao' => 'F-001'], $headersOutra)->assertStatus(201);
    }

    public function test_pessoa_sem_perfil_de_frota_nao_acessa(): void
    {
        [, $headersPessoa] = $this->autenticarConta('pessoa');

        $this->getJson('/api/conta/pneus', $headersPessoa)->assertStatus(403);
    }
}
