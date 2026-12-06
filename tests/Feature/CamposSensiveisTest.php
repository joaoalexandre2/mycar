<?php

namespace Tests\Feature;

use App\Models\Motorista;
use App\Models\UsoVeiculo;
use App\Models\VeiculoConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

/**
 * Colunas internas nunca saem na API: senha e tokens, o hash da sessão, o QR
 * do veículo (entregue só pela rota própria) e os caminhos dos arquivos no
 * disco (os arquivos saem por URL assinada). Todo model cuja tabela tem uma
 * delas precisa listá-la em $hidden, para que nem uma resposta que devolva o
 * model inteiro a exponha.
 */
class CamposSensiveisTest extends TestCase
{
    use AutenticaUsuario;
    use RefreshDatabase;

    private const SENSIVEIS = [
        'password', 'remember_token', 'verification_token', 'api_token',
        'token', 'token_hash', 'qr_token',
        'caminho', 'caminho_miniatura', 'comprovante_caminho', 'hodometro_caminho',
        'foto_saida', 'foto_chegada',
    ];

    public function test_todo_model_esconde_as_colunas_sensiveis_da_sua_tabela(): void
    {
        $expostas = [];

        foreach (glob(app_path('Models/*.php')) as $arquivo) {
            $classe = 'App\\Models\\' . pathinfo($arquivo, PATHINFO_FILENAME);

            if (!is_subclass_of($classe, Model::class)) {
                continue;
            }

            $model = new $classe;
            $tabela = $model->getTable();

            if (!Schema::hasTable($tabela)) {
                continue;
            }

            $colunas = array_intersect(self::SENSIVEIS, Schema::getColumnListing($tabela));

            foreach (array_diff($colunas, $model->getHidden()) as $coluna) {
                $expostas[] = "{$classe}: {$tabela}.{$coluna}";
            }
        }

        $this->assertSame([], $expostas, "Colunas sensíveis fora do \$hidden:\n" . implode("\n", $expostas));
    }

    public function test_lista_de_veiculos_nao_traz_o_qr(): void
    {
        [, $headers] = $this->autenticarConta('frota');
        $veiculo = VeiculoConta::create(['placa' => 'SEN1A23', 'marca' => 'Fiat', 'modelo' => 'Strada', 'ano' => 2022]);
        $veiculo->forceFill(['qr_token' => 'segredo-do-qr-123'])->save();

        $resposta = $this->getJson('/api/conta/veiculos', $headers)->assertOk();

        $this->assertStringNotContainsString('segredo-do-qr-123', $resposta->getContent());
        $this->assertStringNotContainsString('qr_token', $resposta->getContent());
    }

    public function test_lista_de_usos_nao_traz_o_caminho_das_fotos(): void
    {
        [, $headers] = $this->autenticarConta('frota');
        $veiculo = VeiculoConta::create(['placa' => 'SEN2A23', 'marca' => 'Fiat', 'modelo' => 'Strada', 'ano' => 2022]);
        $motorista = Motorista::create(['nome' => 'Motorista', 'cnh_numero' => '123456', 'cnh_validade' => '2035-01-01']);
        $uso = UsoVeiculo::create([
            'veiculo_conta_id' => $veiculo->id,
            'motorista_id' => $motorista->id,
            'inicio_previsto' => '2027-03-10 11:00:00',
            'fim_previsto' => '2027-03-10 15:00:00',
            'status' => 'agendado',
            'origem' => 'agenda',
        ]);
        $uso->forceFill(['foto_saida' => 'hodometros/interno/saida-xyz.jpg'])->save();

        $resposta = $this->getJson('/api/conta/usos', $headers)->assertOk();

        $this->assertStringNotContainsString('hodometros/interno', $resposta->getContent());
    }
}
