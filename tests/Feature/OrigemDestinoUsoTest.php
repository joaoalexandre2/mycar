<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\Motorista;
use App\Models\UsoVeiculo;
use App\Models\VeiculoConta;
use App\Support\FusoDaFrota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

class OrigemDestinoUsoTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    private array $headers;

    private VeiculoConta $veiculo;

    private Motorista $motorista;

    protected function setUp(): void
    {
        parent::setUp();

        [, $this->headers] = $this->autenticarConta('frota');
        $conta = Conta::find(app('conta.atual'));
        app()->instance('conta.atual', $conta->id);

        $this->veiculo = VeiculoConta::create(['placa' => 'AAA1A11', 'marca' => 'Fiat', 'modelo' => 'Strada', 'ano' => 2022]);
        $this->motorista = Motorista::create(['nome' => 'Maria', 'cnh_numero' => '123', 'cnh_validade' => now()->addYears(2)->toDateString()]);
    }

    public function test_origem_e_destino_sao_gravados_e_devolvidos(): void
    {
        $inicio = now(FusoDaFrota::NOME)->addDay()->setTime(8, 0);

        $this->postJson('/api/conta/usos', [
            'veiculo_conta_id' => $this->veiculo->id,
            'motorista_id' => $this->motorista->id,
            'inicio_previsto' => $inicio->toDateTimeString(),
            'fim_previsto' => $inicio->copy()->addHours(3)->toDateTimeString(),
            'origem_local' => 'Galpão Norte',
            'destino_local' => 'Cliente Sul, Curitiba',
        ], $this->headers)
            ->assertStatus(201)
            ->assertJsonPath('origem_local', 'Galpão Norte')
            ->assertJsonPath('destino_local', 'Cliente Sul, Curitiba');

        $uso = UsoVeiculo::firstOrFail();
        $this->assertSame('Galpão Norte', $uso->origem_local);
        $this->assertSame('Cliente Sul, Curitiba', $uso->destino_local);
    }

    public function test_origem_e_destino_sao_opcionais_e_limitados(): void
    {
        $inicio = now(FusoDaFrota::NOME)->addDay()->setTime(8, 0);

        $this->postJson('/api/conta/usos', [
            'veiculo_conta_id' => $this->veiculo->id,
            'motorista_id' => $this->motorista->id,
            'inicio_previsto' => $inicio->toDateTimeString(),
            'fim_previsto' => $inicio->copy()->addHours(3)->toDateTimeString(),
            'destino_local' => str_repeat('x', 161),
        ], $this->headers)->assertStatus(422)->assertJsonValidationErrors(['destino_local']);
    }
}
