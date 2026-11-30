<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_health_responde_ok_com_banco_acessivel(): void
    {
        $this->getJson('/api/health')
            ->assertStatus(200)
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_health_responde_503_quando_o_banco_falha(): void
    {
        DB::shouldReceive('select')
            ->once()
            ->with('select 1')
            ->andThrow(new \RuntimeException('banco fora do ar'));

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJsonPath('motivo', 'banco');
    }
}
