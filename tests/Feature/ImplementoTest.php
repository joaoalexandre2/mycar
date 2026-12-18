<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\Implemento;
use App\Models\VeiculoConta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

class ImplementoTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    private array $headers;

    private VeiculoConta $caminhao;

    private VeiculoConta $carro;

    protected function setUp(): void
    {
        parent::setUp();

        [, $this->headers] = $this->autenticarConta('frota');
        $conta = Conta::find(app('conta.atual'));
        app()->instance('conta.atual', $conta->id);

        $this->caminhao = VeiculoConta::create(['placa' => 'CAM1A23', 'marca' => 'Volvo', 'modelo' => 'VM', 'ano' => 2020, 'tipo_veiculo' => 'caminhao']);
        $this->carro = VeiculoConta::create(['placa' => 'AAA1A11', 'marca' => 'Fiat', 'modelo' => 'Strada', 'ano' => 2022, 'tipo_veiculo' => 'carro']);
    }

    public function test_implemento_pode_ser_ligado_a_um_caminhao(): void
    {
        $this->postJson('/api/conta/implementos', [
            'veiculo_conta_id' => $this->caminhao->id,
            'nome' => 'Baú 7m',
            'identificacao' => 'BAU-01',
        ], $this->headers)
            ->assertStatus(201)
            ->assertJsonPath('veiculo_conta_id', $this->caminhao->id)
            ->assertJsonPath('nome', 'Baú 7m');

        $this->getJson('/api/conta/implementos', $this->headers)
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_implemento_nao_pode_ser_ligado_a_carro(): void
    {
        $this->postJson('/api/conta/implementos', [
            'veiculo_conta_id' => $this->carro->id,
            'nome' => 'Guincho',
        ], $this->headers)->assertStatus(422)->assertJsonValidationErrors(['veiculo_conta_id']);

        $this->assertSame(0, Implemento::count());
    }

    public function test_implemento_pode_ficar_sem_caminhao_e_ser_editado(): void
    {
        $implemento = Implemento::create(['nome' => 'Carroceria', 'veiculo_conta_id' => null, 'ativo' => true]);

        $this->putJson("/api/conta/implementos/{$implemento->id}", [
            'veiculo_conta_id' => $this->caminhao->id,
            'nome' => 'Carroceria aberta',
        ], $this->headers)
            ->assertOk()
            ->assertJsonPath('nome', 'Carroceria aberta')
            ->assertJsonPath('veiculo_conta_id', $this->caminhao->id);
    }

    public function test_implemento_pode_ser_removido(): void
    {
        $implemento = Implemento::create(['nome' => 'Guincho', 'veiculo_conta_id' => $this->caminhao->id, 'ativo' => true]);

        $this->deleteJson("/api/conta/implementos/{$implemento->id}", [], $this->headers)->assertNoContent();
        $this->assertSame(0, Implemento::count());
    }
}
