<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\Motorista;
use App\Models\VeiculoConta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

/** Ficha do veículo da frota, como a planilha: motorista atual, manual de revisões e inventário. */
class VeiculoFichaTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    private array $headers;

    private Conta $conta;

    private VeiculoConta $veiculo;

    protected function setUp(): void
    {
        parent::setUp();

        [, $this->headers] = $this->autenticarConta('frota');
        $this->conta = Conta::find(app('conta.atual'));

        $this->veiculo = VeiculoConta::create([
            'tipo_veiculo' => 'caminhao', 'placa' => 'TAL9D98', 'marca' => 'Scania', 'modelo' => 'R 450', 'ano' => 2025,
        ]);
    }

    private function url(string $final = ''): string
    {
        return "/api/conta/veiculos/{$this->veiculo->id}{$final}";
    }

    public function test_motorista_atual_e_manual_sao_gravados_e_o_nome_vai_na_lista(): void
    {
        $motorista = Motorista::create(['nome' => 'REVERSON', 'ativo' => true]);

        $this->putJson($this->url('/ficha'), [
            'motorista_id' => $motorista->id,
            'manual_revisoes' => 'X: filtros de comb. e lubrificações',
        ], $this->headers)
            ->assertOk()
            ->assertJsonPath('motorista', 'REVERSON')
            ->assertJsonPath('manual_revisoes', 'X: filtros de comb. e lubrificações');

        $this->getJson('/api/conta/veiculos', $this->headers)
            ->assertOk()
            ->assertJsonPath('data.0.motorista.nome', 'REVERSON');

        // Só o manual muda: o motorista fica.
        $this->putJson($this->url('/ficha'), ['manual_revisoes' => null], $this->headers)
            ->assertOk()
            ->assertJsonPath('motorista', 'REVERSON')
            ->assertJsonPath('manual_revisoes', null);
    }

    public function test_motorista_de_outra_conta_e_recusado(): void
    {
        [, $headersOutra] = $this->autenticarConta('frota');
        $deFora = Motorista::create(['nome' => 'Fora', 'ativo' => true]);
        app()->instance('conta.atual', $this->conta->id);

        $this->putJson($this->url('/ficha'), ['motorista_id' => $deFora->id], $this->headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors('motorista_id');
        $this->assertNotNull($headersOutra);
    }

    public function test_inventario_inclui_atualiza_e_remove(): void
    {
        $id = $this->postJson($this->url('/inventario'), ['nome' => 'CARTÃO DE ABASTECIMENTO', 'quantidade' => 1], $this->headers)
            ->assertCreated()
            ->assertJsonPath('quantidade', 1)
            ->json('id');

        $this->postJson($this->url('/inventario'), ['nome' => 'CARTÃO DE ABASTECIMENTO'], $this->headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors('nome');

        $this->putJson($this->url("/inventario/{$id}"), ['quantidade' => 2], $this->headers)
            ->assertOk()
            ->assertJsonPath('quantidade', 2);

        $this->getJson($this->url('/ficha'), $this->headers)
            ->assertOk()
            ->assertJsonPath('inventario.0.nome', 'CARTÃO DE ABASTECIMENTO');

        $this->deleteJson($this->url("/inventario/{$id}"), [], $this->headers)->assertOk();
        $this->assertSame([], $this->getJson($this->url('/ficha'), $this->headers)->json('inventario'));
    }

    public function test_motorista_da_frota_le_mas_nao_muda_a_ficha(): void
    {
        [$usuario, $headersMotorista] = $this->autenticarConta('frota', $this->conta);
        $usuario->forceFill(['papel_frota' => 'motorista'])->save();
        app()->instance('conta.atual', $this->conta->id);

        $this->getJson($this->url('/ficha'), $headersMotorista)->assertOk();
        $this->putJson($this->url('/ficha'), ['manual_revisoes' => 'x'], $headersMotorista)->assertStatus(403);
        $this->postJson($this->url('/inventario'), ['nome' => 'GÁS'], $headersMotorista)->assertStatus(403);
    }

    public function test_outra_conta_nao_ve_nem_mexe_na_ficha(): void
    {
        $item = $this->postJson($this->url('/inventario'), ['nome' => 'CRLVs', 'quantidade' => 1], $this->headers)->json('id');

        [, $headersOutra] = $this->autenticarConta('frota');

        $this->getJson($this->url('/ficha'), $headersOutra)->assertStatus(404);
        $this->putJson($this->url('/ficha'), ['manual_revisoes' => 'x'], $headersOutra)->assertStatus(404);
        $this->postJson($this->url('/inventario'), ['nome' => 'GÁS'], $headersOutra)->assertStatus(404);
        $this->putJson($this->url("/inventario/{$item}"), ['quantidade' => 9], $headersOutra)->assertStatus(404);
        $this->deleteJson($this->url("/inventario/{$item}"), [], $headersOutra)->assertStatus(404);
    }
}
