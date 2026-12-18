<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\RefrigeracaoEquipamento;
use App\Models\RefrigeracaoFabricante;
use App\Models\RefrigeracaoModelo;
use App\Models\RefrigeracaoPlanoPreventivo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

/** O que a planilha de controle do equipamento tem: motorista atual, corretivas, inventário, revisões e o manual da revisão. */
class RefrigeracaoPlanilhaTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    private array $headers;

    private Conta $conta;

    private RefrigeracaoEquipamento $equipamento;

    private RefrigeracaoPlanoPreventivo $plano;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-18 10:00:00');

        [, $this->headers] = $this->autenticarConta('frota');
        $this->conta = Conta::find(app('conta.atual'));
        app()->instance('conta.atual', $this->conta->id);

        $modelo = RefrigeracaoModelo::create([
            'fabricante_id' => RefrigeracaoFabricante::create(['nome' => 'Thermoking'])->id,
            'nome' => 'SB190',
        ]);
        $this->equipamento = RefrigeracaoEquipamento::create(['modelo_id' => $modelo->id, 'identificacao' => 'TK SB190', 'situacao' => 'disponivel']);
        $this->plano = RefrigeracaoPlanoPreventivo::create([
            'nome' => 'Revisão completa', 'intervalo_dias' => 180, 'intervalo_horas' => 1000,
            'antecedencia_dias' => 15, 'antecedencia_horas' => 100, 'ativo' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function url(string $final = ''): string
    {
        return "/api/conta/refrigeracao/equipamentos/{$this->equipamento->id}{$final}";
    }

    public function test_motorista_atual_e_gravado_e_volta_no_equipamento(): void
    {
        $this->putJson($this->url(), ['motorista' => 'Alexandre'], $this->headers)
            ->assertOk()
            ->assertJsonPath('motorista', 'Alexandre');

        $this->getJson('/api/conta/refrigeracao/equipamentos', $this->headers)
            ->assertOk()
            ->assertJsonPath('0.motorista', 'Alexandre');
    }

    public function test_plano_guarda_o_que_a_revisao_inclui(): void
    {
        $this->putJson("/api/conta/refrigeracao/planos/{$this->plano->id}", ['descricao' => 'Filtros, correias, óleo do motor, fluido'], $this->headers)
            ->assertOk()
            ->assertJsonPath('descricao', 'Filtros, correias, óleo do motor, fluido');
    }

    public function test_corretiva_feita_e_pendente_aparecem_no_detalhe_com_a_pendente_primeiro(): void
    {
        $this->postJson($this->url('/corretivas'), [
            'descricao' => 'Cano furado, carga de gás', 'realizado_em' => '2025-06-05',
            'oficina' => 'REFRIGOR ANÁPOLIS/GO', 'custo' => 3438,
        ], $this->headers)
            ->assertStatus(201)
            ->assertJsonPath('situacao', 'feito')
            ->assertJsonPath('custo', 3438);

        $this->postJson($this->url('/corretivas'), ['descricao' => 'Trocar radiador', 'situacao' => 'pendente'], $this->headers)
            ->assertStatus(201)
            ->assertJsonPath('situacao', 'pendente');

        $corretivas = $this->getJson($this->url(), $this->headers)->assertOk()->json('corretivas');

        $this->assertSame(['Trocar radiador', 'Cano furado, carga de gás'], array_column($corretivas, 'descricao'));
    }

    public function test_corretiva_pendente_vira_feita_ao_atualizar(): void
    {
        $id = $this->postJson($this->url('/corretivas'), ['descricao' => 'Trocar bateria', 'situacao' => 'pendente'], $this->headers)->json('id');

        $this->putJson($this->url("/corretivas/{$id}"), ['situacao' => 'feito', 'realizado_em' => '2026-04-25', 'custo' => 570], $this->headers)
            ->assertOk()
            ->assertJsonPath('situacao', 'feito')
            ->assertJsonPath('realizado_em', '2026-04-25');
    }

    public function test_corretiva_exige_descricao_e_situacao_valida(): void
    {
        $this->postJson($this->url('/corretivas'), [], $this->headers)->assertStatus(422)->assertJsonValidationErrors('descricao');
        $this->postJson($this->url('/corretivas'), ['descricao' => 'x', 'situacao' => 'talvez'], $this->headers)->assertStatus(422)->assertJsonValidationErrors('situacao');
    }

    public function test_inventario_inclui_itens_e_atualiza_a_quantidade(): void
    {
        $this->postJson($this->url('/estoque'), ['nome' => 'Fluido', 'unidade' => 'L'], $this->headers)
            ->assertStatus(201)
            ->assertJsonPath('quantidade', 0);

        $id = $this->getJson($this->url(), $this->headers)->json('estoque.0.id');

        $this->putJson($this->url("/estoque/{$id}"), ['quantidade' => 1], $this->headers)
            ->assertOk()
            ->assertJsonPath('quantidade', 1);

        $this->postJson($this->url('/estoque'), ['nome' => 'Fluido'], $this->headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors('nome');
    }

    public function test_revisao_antiga_aceita_o_horimetro_do_dia_e_nao_baixa_o_do_equipamento(): void
    {
        $this->equipamento->update(['horimetro' => 2074]);

        $this->postJson($this->url('/execucoes'), [
            'plano_id' => $this->plano->id, 'realizado_em' => '2025-07-30', 'horimetro' => 928, 'oficina' => 'TERMOFRIO XINGUARA/PA',
        ], $this->headers)->assertStatus(201);

        $this->assertSame(2074, $this->equipamento->fresh()->horimetro);
        $this->assertSame(928, $this->getJson($this->url(), $this->headers)->json('revisoes.0.horimetro'));
    }

    public function test_revisao_de_hoje_continua_sem_poder_baixar_o_horimetro(): void
    {
        $this->equipamento->update(['horimetro' => 2074]);

        $this->postJson($this->url('/execucoes'), ['plano_id' => $this->plano->id, 'horimetro' => 900], $this->headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors('horimetro');
    }

    public function test_corrige_uma_revisao_ja_registrada(): void
    {
        $this->postJson($this->url('/execucoes'), [
            'plano_id' => $this->plano->id, 'realizado_em' => '2025-01-31', 'observacoes' => 'Teste',
        ], $this->headers)->assertStatus(201);

        $id = $this->equipamento->execucoes()->value('id');

        $this->putJson($this->url("/execucoes/{$id}"), ['horimetro' => 0, 'oficina' => 'S.O.S', 'observacoes' => null], $this->headers)
            ->assertOk();

        $revisao = $this->getJson($this->url(), $this->headers)->json('revisoes.0');

        $this->assertSame(0, $revisao['horimetro']);
        $this->assertSame('S.O.S', $revisao['oficina']);
        $this->assertNull($revisao['observacoes']);
    }

    public function test_motorista_da_frota_nao_escreve_corretiva_nem_inventario(): void
    {
        [$usuario, $headersMotorista] = $this->autenticarConta('frota', $this->conta);
        $usuario->forceFill(['papel_frota' => 'motorista'])->save();
        app()->instance('conta.atual', $this->conta->id);

        $this->postJson($this->url('/corretivas'), ['descricao' => 'x'], $headersMotorista)->assertStatus(403);
        $this->postJson($this->url('/estoque'), ['nome' => 'Óleo'], $headersMotorista)->assertStatus(403);
        $this->getJson($this->url(), $headersMotorista)->assertOk();
    }

    public function test_outra_conta_nao_ve_nem_mexe_nas_corretivas_e_no_inventario(): void
    {
        $corretiva = $this->postJson($this->url('/corretivas'), ['descricao' => 'Conserto'], $this->headers)->json('id');

        [, $headersOutra] = $this->autenticarConta('frota');

        $this->postJson($this->url('/corretivas'), ['descricao' => 'Invasão'], $headersOutra)->assertStatus(404);
        $this->putJson($this->url("/corretivas/{$corretiva}"), ['descricao' => 'Invasão'], $headersOutra)->assertStatus(404);
        $this->postJson($this->url('/estoque'), ['nome' => 'Óleo'], $headersOutra)->assertStatus(404);
        $this->getJson($this->url(), $headersOutra)->assertStatus(404);
    }

    public function test_horimetro_menor_so_com_a_troca_de_motor_marcada(): void
    {
        $this->equipamento->update(['horimetro' => 2074]);

        $this->putJson($this->url(), ['horimetro' => 0], $this->headers)->assertStatus(422)->assertJsonValidationErrors('horimetro');
        $this->assertSame(2074, $this->equipamento->fresh()->horimetro);

        $this->putJson($this->url(), ['horimetro' => 0, 'horimetro_zerado' => true], $this->headers)
            ->assertOk()
            ->assertJsonPath('horimetro', 0);
        $this->assertNotNull($this->equipamento->fresh()->horimetro_atualizado_em);
    }
}
