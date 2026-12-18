<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class IdDaRequisicaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_toda_resposta_traz_um_id_novo(): void
    {
        $primeira = $this->getJson('/api/health')->assertOk()->headers->get('X-Request-Id');
        $segunda = $this->getJson('/api/health')->headers->get('X-Request-Id');

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $primeira);
        $this->assertNotSame($primeira, $segunda);
    }

    public function test_aproveita_o_id_recebido_quando_tem_formato_seguro(): void
    {
        $this->getJson('/api/health', ['X-Request-Id' => 'front-abc123.def'])
            ->assertHeader('X-Request-Id', 'front-abc123.def');
    }

    public function test_troca_o_id_recebido_com_formato_inseguro(): void
    {
        foreach (["abc\nlinha-falsa-no-log", 'curto', str_repeat('a', 65), 'com espaço aqui'] as $ruim) {
            $id = $this->getJson('/api/health', ['X-Request-Id' => $ruim])->headers->get('X-Request-Id');

            $this->assertNotSame($ruim, $id);
            $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $id);
        }
    }

    public function test_id_entra_no_contexto_dos_logs(): void
    {
        $id = $this->getJson('/api/health')->headers->get('X-Request-Id');

        $this->assertSame($id, Context::get('request_id'));
    }

    public function test_vale_tambem_para_erros_e_rotas_protegidas(): void
    {
        $this->getJson('/api/conta/pessoas')->assertStatus(401)->assertHeader('X-Request-Id');
        $this->getJson('/api/nao-existe')->assertStatus(404)->assertHeader('X-Request-Id');
    }

    public function test_cors_expoe_o_cabecalho_ao_frontend(): void
    {
        $this->assertContains('X-Request-Id', config('cors.exposed_headers'));
    }

    public function test_login_recusado_fica_no_log_sem_o_email(): void
    {
        Log::spy();

        $this->postJson('/api/login', ['email' => 'Alguem@Exemplo.com', 'password' => 'errada'])->assertStatus(422);

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $mensagem, array $contexto) {
            return $mensagem === 'Login recusado'
                && $contexto['motivo'] === 'credenciais'
                && $contexto['email_hash'] === hash('sha256', 'alguem@exemplo.com')
                && !str_contains(json_encode($contexto), 'xemplo');
        });
    }

    public function test_login_com_email_nao_confirmado_fica_no_log(): void
    {
        $usuario = User::factory()->unverified()->create(['password' => Hash::make('senha-certa')]);
        Log::spy();

        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'senha-certa'])->assertStatus(422);

        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $mensagem, array $contexto) => $mensagem === 'Login recusado' && $contexto['motivo'] === 'email_nao_confirmado'
        );
    }

    public function test_login_aceito_fica_no_log(): void
    {
        $usuario = User::factory()->create(['password' => Hash::make('senha-certa')]);
        Log::spy();

        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'senha-certa'])->assertOk();

        Log::shouldHaveReceived('info')->once()->withArgs(
            fn (string $mensagem, array $contexto) => $mensagem === 'Login' && $contexto['user_id'] === $usuario->id
        );
    }
}
