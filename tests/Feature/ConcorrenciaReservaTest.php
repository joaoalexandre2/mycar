<?php

namespace Tests\Feature;

use App\Models\Motorista;
use App\Models\UsoVeiculo;
use App\Models\VeiculoConta;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Concerns\AutenticaUsuario;
use Tests\TestCase;

/**
 * Duas reservas do mesmo veículo (ou do mesmo motorista) chegando juntas.
 *
 * Em MySQL, o banco de produção, a única defesa contra reserva sobreposta é a
 * trava de UsoVeiculoController::travar() (no Postgres ainda há a restrição
 * EXCLUDE). Aqui a "requisição A" roda num processo à parte (tests/Concorrencia/
 * segurar_reserva.php): trava a linha, grava a reserva e segura a trava por
 * alguns segundos antes de confirmar. A "requisição B" vai pela API nesse meio
 * tempo e precisa esperar A terminar, enxergar a reserva dela e recusar (422).
 * Sem a trava, B não espera, não vê A (ainda não confirmada) e grava por cima.
 *
 * Os dados precisam estar gravados de verdade para o outro processo vê-los,
 * por isso este teste trunca o banco em vez de usar transação. Só roda em MySQL.
 */
class ConcorrenciaReservaTest extends TestCase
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

    private function veiculo(string $placa): VeiculoConta
    {
        return VeiculoConta::create(['placa' => $placa, 'marca' => 'Fiat', 'modelo' => 'Strada', 'ano' => 2022]);
    }

    private function motorista(string $nome): Motorista
    {
        return Motorista::create(['nome' => $nome, 'cnh_numero' => '123456', 'cnh_validade' => '2035-01-01']);
    }

    /**
     * Inicia a "requisição A" em outro processo e só volta quando ela já está
     * com a trava e a reserva gravada (ainda sem confirmar).
     *
     * @param  'veiculos_conta'|'motoristas'  $tabela
     */
    private function requisicaoA(string $tabela, int $idTravado, VeiculoConta $veiculo, ?Motorista $motorista): Process
    {
        $banco = config('database.connections.' . config('database.default'));

        $processo = new Process([PHP_BINARY, base_path('tests/Concorrencia/segurar_reserva.php')], base_path(), [
            'CR_DSN' => "mysql:host={$banco['host']};port={$banco['port']};dbname={$banco['database']};charset=utf8mb4",
            'CR_USUARIO' => (string) $banco['username'],
            'CR_SENHA' => (string) $banco['password'],
            'CR_TRAVAR' => $tabela,
            'CR_TRAVAR_ID' => (string) $idTravado,
            'CR_CONTA' => (string) $this->contaId,
            'CR_VEICULO' => (string) $veiculo->id,
            'CR_MOTORISTA' => $motorista ? (string) $motorista->id : '',
            // Janela larga, em UTC como fica gravado: cobre a reserva de B em qualquer fuso.
            'CR_INICIO' => '2027-03-10 00:00:00',
            'CR_FIM' => '2027-03-11 23:00:00',
            'CR_SEGURAR' => (string) self::SEGURAR_SEGUNDOS,
        ]);
        $processo->setTimeout(60);
        $processo->start();

        $processo->waitUntil(fn (string $tipo, string $saida) => str_contains($saida, 'TRAVADO'));

        $this->assertTrue($processo->isRunning(), 'A requisição A terminou antes da hora: ' . $processo->getErrorOutput());

        return $processo;
    }

    private function requisicaoB(VeiculoConta $veiculo, Motorista $motorista): array
    {
        $antes = microtime(true);

        $resposta = $this->postJson('/api/conta/usos', [
            'veiculo_conta_id' => $veiculo->id,
            'motorista_id' => $motorista->id,
            'inicio_previsto' => '2027-03-10 08:00',
            'fim_previsto' => '2027-03-10 12:00',
        ], $this->headers);

        return [$resposta, microtime(true) - $antes];
    }

    private function terminar(Process $processo): void
    {
        $processo->wait();

        $this->assertTrue($processo->isSuccessful(), 'A requisição A falhou: ' . $processo->getErrorOutput());
        $this->assertStringContainsString('CONFIRMADO', $processo->getOutput());
    }

    public function test_segunda_reserva_do_mesmo_veiculo_espera_a_primeira_e_e_recusada(): void
    {
        $veiculo = $this->veiculo('CON1A23');
        $motoristaA = $this->motorista('Motorista A');
        $motoristaB = $this->motorista('Motorista B');

        $a = $this->requisicaoA('veiculos_conta', $veiculo->id, $veiculo, $motoristaA);
        [$resposta, $esperou] = $this->requisicaoB($veiculo, $motoristaB);
        $this->terminar($a);

        $resposta->assertStatus(422);
        // B ficou parada na trava até A confirmar (A segura por SEGURAR_SEGUNDOS).
        $this->assertGreaterThan(self::SEGURAR_SEGUNDOS - 1, $esperou);
        $this->assertSame(1, UsoVeiculo::where('veiculo_conta_id', $veiculo->id)->count());
    }

    public function test_segunda_reserva_do_mesmo_motorista_espera_a_primeira_e_e_recusada(): void
    {
        $veiculoA = $this->veiculo('CON2A23');
        $veiculoB = $this->veiculo('CON3A23');
        $motorista = $this->motorista('Motorista disputado');

        $a = $this->requisicaoA('motoristas', $motorista->id, $veiculoA, $motorista);
        [$resposta, $esperou] = $this->requisicaoB($veiculoB, $motorista);
        $this->terminar($a);

        $resposta->assertStatus(422);
        $this->assertGreaterThan(self::SEGURAR_SEGUNDOS - 1, $esperou);
        $this->assertSame(1, UsoVeiculo::where('motorista_id', $motorista->id)->count());
    }
}
