<?php

namespace Tests\Feature;

use App\Models\Conta;
use App\Models\RefrigeracaoPlanoPreventivo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

class RefrigeracaoPlanoPreventivoTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    private array $headers;

    private Conta $conta;

    protected function setUp(): void
    {
        parent::setUp();

        [, $this->headers] = $this->autenticarConta('frota');
        $this->conta = Conta::find(app('conta.atual'));
        app()->instance('conta.atual', $this->conta->id);
    }

    public function test_cria_plano_por_dias_com_antecedencia_padrao(): void
    {
        $this->postJson('/api/conta/refrigeracao/planos', [
            'nome' => 'Revisão 90 dias',
            'intervalo_dias' => 90,
        ], $this->headers)
            ->assertStatus(201)
            ->assertJsonPath('intervalo_dias', 90)
            ->assertJsonPath('intervalo_horas', null)
            ->assertJsonPath('antecedencia_dias', 15)
            ->assertJsonPath('antecedencia_horas', 100)
            ->assertJsonPath('ativo', true);
    }

    public function test_plano_sem_nenhum_intervalo_e_recusado(): void
    {
        $this->postJson('/api/conta/refrigeracao/planos', [
            'nome' => 'Sem intervalo',
        ], $this->headers)->assertStatus(422)->assertJsonValidationErrors(['intervalo_dias']);

        $this->assertSame(0, RefrigeracaoPlanoPreventivo::count());
    }

    public function test_edicao_nao_pode_deixar_o_plano_sem_intervalo(): void
    {
        $plano = $this->criarPlano(['intervalo_dias' => 90]);

        $this->putJson("/api/conta/refrigeracao/planos/{$plano->id}", [
            'intervalo_dias' => null,
        ], $this->headers)->assertStatus(422);

        $this->assertSame(90, $plano->fresh()->intervalo_dias);
    }

    public function test_modelo_inexistente_e_recusado(): void
    {
        $this->postJson('/api/conta/refrigeracao/planos', [
            'nome' => 'Plano',
            'intervalo_dias' => 90,
            'modelo_id' => 999999,
        ], $this->headers)->assertStatus(422)->assertJsonValidationErrors(['modelo_id']);
    }

    public function test_nome_repetido_na_mesma_conta_e_recusado(): void
    {
        $this->criarPlano(['nome' => 'Revisão']);

        $this->postJson('/api/conta/refrigeracao/planos', [
            'nome' => 'Revisão',
            'intervalo_dias' => 90,
        ], $this->headers)->assertStatus(422)->assertJsonValidationErrors(['nome']);
    }

    public function test_desativar_plano_mantem_o_registro(): void
    {
        $plano = $this->criarPlano();

        $this->putJson("/api/conta/refrigeracao/planos/{$plano->id}", ['ativo' => false], $this->headers)
            ->assertOk()
            ->assertJsonPath('ativo', false);

        $this->assertSame(1, RefrigeracaoPlanoPreventivo::count());
    }

    public function test_motorista_nao_cadastra_plano(): void
    {
        [$usuario, $headersMotorista] = $this->autenticarConta('frota', $this->conta);
        $usuario->forceFill(['papel_frota' => 'motorista'])->save();
        app()->instance('conta.atual', $this->conta->id);

        $this->postJson('/api/conta/refrigeracao/planos', [
            'nome' => 'Plano',
            'intervalo_dias' => 90,
        ], $headersMotorista)->assertStatus(403);
    }

    private function criarPlano(array $extra = []): RefrigeracaoPlanoPreventivo
    {
        return RefrigeracaoPlanoPreventivo::create($extra + [
            'nome' => 'Revisão',
            'intervalo_dias' => 90,
            'antecedencia_dias' => 15,
            'antecedencia_horas' => 100,
            'ativo' => true,
        ]);
    }
}
