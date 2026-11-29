<?php

namespace Tests\Feature;

use App\Models\AtendimentoEstetica;
use App\Models\Conta;
use App\Models\PacoteEstetica;
use App\Models\ServicoEstetica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

/**
 * Uma estética não lê, altera nem apaga atendimentos, pacotes ou históricos de outra estética,
 * mesmo sabendo o ID ou a placa. Os registros da outra conta permanecem intactos.
 */
class IsolamentoEsteticaTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $headersA;

    /** @var array<string, string> */
    private array $headersB;

    private int $atendimentoB;

    private int $pacoteB;

    protected function setUp(): void
    {
        parent::setUp();

        [, $this->headersA] = $this->autenticarConta('estetica');

        $contaB = Conta::create(['tipo' => 'estetica', 'nome' => 'Estética B']);
        [, $this->headersB] = $this->autenticarConta('estetica', $contaB);

        $servico = ServicoEstetica::create(['nome' => 'Lavagem da B', 'preco' => 80, 'dias_previstos' => 0]);

        $atendimento = $this->postJson('/api/estetica/atendimentos', [
            'placa' => 'BBB1B11',
            'cliente_nome' => 'Cliente B',
            'servicos' => [$servico->id],
        ], $this->headersB)->assertStatus(201)->json();
        $this->atendimentoB = (int) $atendimento['id'];

        $pacote = PacoteEstetica::create(['nome' => 'Pacote da B', 'preco' => 200]);
        $pacote->servicos()->attach($servico->id);
        $this->pacoteB = $pacote->id;
    }

    /**
     * Acesso a registro de outra conta: a resposta tem de ser "não encontrado" ou "proibido".
     * Um 422 seria de validação, não de bloqueio, então não prova isolamento.
     */
    private function naoEhSucesso(TestResponse $resposta): void
    {
        $this->assertTrue(
            in_array($resposta->getStatusCode(), [403, 404], true),
            "Esperado 403 ou 404, veio {$resposta->getStatusCode()}"
        );
    }

    public function test_atendimento_de_outra_estetica_nao_e_lido_nem_alterado(): void
    {
        $this->naoEhSucesso($this->getJson("/api/estetica/atendimentos/{$this->atendimentoB}", $this->headersA));
        $this->naoEhSucesso($this->putJson(
            "/api/estetica/atendimentos/{$this->atendimentoB}",
            ['cliente_nome' => 'Invadido'],
            $this->headersA
        ));
        $this->naoEhSucesso($this->postJson("/api/estetica/atendimentos/{$this->atendimentoB}/avancar", [], $this->headersA));

        $intacto = AtendimentoEstetica::withoutGlobalScopes()->find($this->atendimentoB);
        $this->assertNotNull($intacto);
        $this->assertSame('Cliente B', $intacto->cliente_nome);
        $this->assertSame('entrada', $intacto->etapa);
    }

    public function test_atendimento_de_outra_estetica_nao_e_apagado(): void
    {
        $this->naoEhSucesso($this->deleteJson("/api/estetica/atendimentos/{$this->atendimentoB}", [], $this->headersA));

        $this->assertNotNull(AtendimentoEstetica::withoutGlobalScopes()->find($this->atendimentoB));
    }

    public function test_pacote_de_outra_estetica_nao_e_apagado(): void
    {
        $this->naoEhSucesso($this->deleteJson("/api/estetica/pacotes/{$this->pacoteB}", [], $this->headersA));

        $this->assertNotNull(PacoteEstetica::withoutGlobalScopes()->find($this->pacoteB));
    }

    public function test_listas_nao_mostram_os_atendimentos_da_outra_estetica(): void
    {
        $this->getJson('/api/estetica/atendimentos', $this->headersA)
            ->assertOk()
            ->assertJsonMissing(['placa' => 'BBB1B11'])
            ->assertJsonMissing(['cliente_nome' => 'Cliente B']);

        $this->getJson('/api/estetica/pacotes', $this->headersA)
            ->assertOk()
            ->assertJsonMissing(['nome' => 'Pacote da B']);
    }

    public function test_historico_por_placa_nao_revela_o_cliente_da_outra_estetica(): void
    {
        $this->getJson('/api/estetica/placas/BBB1B11', $this->headersA)
            ->assertJsonMissing(['cliente_nome' => 'Cliente B']);
    }

    public function test_a_propria_estetica_continua_enxergando_o_seu_atendimento(): void
    {
        $this->getJson("/api/estetica/atendimentos/{$this->atendimentoB}", $this->headersB)
            ->assertOk()
            ->assertJsonPath('cliente_nome', 'Cliente B');
    }
}
