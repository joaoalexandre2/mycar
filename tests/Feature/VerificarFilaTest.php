<?php

namespace Tests\Feature;

use App\Exceptions\FilaParadaException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Tests\TestCase;

class VerificarFilaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        Exceptions::fake();
    }

    private function job(int $minutosAtras, ?int $reservadoHa = null): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => $reservadoHa === null ? null : now()->subMinutes($reservadoHa)->getTimestamp(),
            'available_at' => now()->subMinutes($minutosAtras)->getTimestamp(),
            'created_at' => now()->subMinutes($minutosAtras)->getTimestamp(),
        ]);
    }

    public function test_fila_vazia_esta_em_dia(): void
    {
        $this->artisan('fila:verificar')->assertSuccessful();

        Exceptions::assertNothingReported();
    }

    public function test_job_recente_nao_alerta(): void
    {
        $this->job(5);

        $this->artisan('fila:verificar')->assertSuccessful();

        Exceptions::assertNothingReported();
    }

    public function test_job_esperando_alem_do_prazo_reporta_fila_parada(): void
    {
        $this->job(5);
        $this->job(40);

        $this->artisan('fila:verificar')->assertFailed();

        Exceptions::assertReported(fn (FilaParadaException $e) => str_starts_with($e->getMessage(), '1 job(s)'));
    }

    public function test_job_em_execucao_nao_conta_como_parado(): void
    {
        $this->job(40, reservadoHa: 1);

        $this->artisan('fila:verificar')->assertSuccessful();

        Exceptions::assertNothingReported();
    }

    public function test_prazo_configuravel(): void
    {
        $this->job(10);

        $this->artisan('fila:verificar', ['--minutos' => 5])->assertFailed();

        Exceptions::assertReported(FilaParadaException::class);
    }

    public function test_fila_que_nao_e_em_banco_nao_e_verificada(): void
    {
        config(['queue.default' => 'sync']);
        $this->job(40);

        $this->artisan('fila:verificar')->assertSuccessful();

        Exceptions::assertNothingReported();
    }
}
