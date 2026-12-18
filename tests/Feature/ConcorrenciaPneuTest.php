<?php

namespace Tests\Feature;

use App\Models\Pneu;
use App\Models\VeiculoConta;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

/**
 * Dois pneus diferentes montados na mesma posição do mesmo veículo ao mesmo tempo.
 *
 * O PneuController trava o pneu que está sendo montado, mas a regra "uma posição, um pneu"
 * envolve dois pneus: quem garante é a conferência com FOR UPDATE em posicaoOcupada(). Aqui a
 * "requisição A" roda num processo à parte (tests/Concorrencia/montar_pneu.php): trava o pneu,
 * confere a posição (livre) e segura a transação antes de gravar. A "requisição B" vai pela
 * API nesse meio tempo. O que não pode acontecer: os dois pneus ficarem na mesma posição.
 *
 * Os dados precisam estar gravados de verdade para o outro processo vê-los, por isso este
 * teste trunca o banco em vez de usar transação. Só roda em MySQL.
 */
class ConcorrenciaPneuTest extends TestCase
{
    use AutenticaUsuario;
    use DatabaseTruncation;

    private const SEGURAR_SEGUNDOS = 2;

    /** @var array<string, string> */
    private array $headers;

    private int $contaId;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Concorrência real só no MySQL (o SQLite não tem trava de linha).');
        }

        [$usuario, $this->headers] = $this->autenticarConta('frota');
        $this->contaId = $usuario->conta_id;
    }

    protected function tearDown(): void
    {
        // Os outros testes usam transação e esperam o banco vazio: não deixa nada gravado.
        if (isset($this->app) && DB::connection()->getDriverName() === 'mysql') {
            $this->truncateTablesForAllConnections();
        }

        parent::tearDown();
    }

    private function pneu(string $fogo): Pneu
    {
        return Pneu::create(['identificacao' => $fogo, 'situacao' => 'estoque']);
    }

    private function requisicaoA(Pneu $pneu, VeiculoConta $veiculo, string $posicao): Process
    {
        $banco = config('database.connections.' . config('database.default'));

        $processo = new Process([PHP_BINARY, base_path('tests/Concorrencia/montar_pneu.php')], base_path(), [
            'CR_DSN' => "mysql:host={$banco['host']};port={$banco['port']};dbname={$banco['database']};charset=utf8mb4",
            'CR_USUARIO' => (string) $banco['username'],
            'CR_SENHA' => (string) $banco['password'],
            'CR_PNEU' => (string) $pneu->id,
            'CR_VEICULO' => (string) $veiculo->id,
            'CR_POSICAO' => $posicao,
            'CR_CONTA' => (string) $this->contaId,
            'CR_SEGURAR' => (string) self::SEGURAR_SEGUNDOS,
        ]);
        $processo->setTimeout(60);
        $processo->start();

        $processo->waitUntil(fn (string $tipo, string $saida) => str_contains($saida, 'TRAVADO'));

        $this->assertTrue($processo->isRunning(), 'A requisição A terminou antes da hora: ' . $processo->getOutput() . $processo->getErrorOutput());

        return $processo;
    }

    public function test_dois_pneus_na_mesma_posicao_ao_mesmo_tempo_nao_ficam_os_dois(): void
    {
        $veiculo = VeiculoConta::create(['placa' => 'CON1A23', 'marca' => 'Volvo', 'modelo' => 'VM', 'ano' => 2020, 'tipo_veiculo' => 'caminhao']);
        $pneuA = $this->pneu('F-A');
        $pneuB = $this->pneu('F-B');

        $a = $this->requisicaoA($pneuA, $veiculo, 'DE');

        $resposta = $this->postJson("/api/conta/pneus/{$pneuB->id}/montar", [
            'veiculo_conta_id' => $veiculo->id,
            'posicao' => 'DE',
        ], $this->headers);

        $a->wait();
        $this->assertTrue($a->isSuccessful(), 'A requisição A falhou: ' . $a->getErrorOutput());

        $naPosicao = Pneu::where('veiculo_conta_id', $veiculo->id)->where('situacao', 'em_uso')->where('posicao', 'DE')->count();

        $this->assertSame(1, $naPosicao, 'A posição ficou com ' . $naPosicao . ' pneus. A: ' . trim($a->getOutput()) . ' | B: ' . $resposta->getStatusCode());
        // B foi derrubada pelo deadlock, repetiu, viu o pneu de A e foi recusada: nunca erro de servidor.
        $resposta->assertStatus(422)->assertJsonValidationErrors(['posicao']);
    }
}
