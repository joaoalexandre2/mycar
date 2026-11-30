<?php

namespace App\Console\Commands;

use App\Exceptions\FilaParadaException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Avisa quando a fila para. Os e-mails (alertas, convites, senha) saem pela fila
 * em banco; sem worker rodando eles ficam na tabela jobs e ninguém percebe.
 * Um job disponível há mais de --minutos sem ser pego é o sinal: o comando
 * reporta uma FilaParadaException, que vai para o log e para o Sentry.
 */
class VerificarFila extends Command
{
    protected $signature = 'fila:verificar {--minutos=15 : Há quanto tempo um job pode esperar antes de alertar}';

    protected $description = 'Alerta (log e Sentry) quando há jobs esperando na fila além do prazo';

    public function handle(): int
    {
        if (config('queue.default') !== 'database') {
            $this->info('Fila não é em banco; nada a verificar.');

            return self::SUCCESS;
        }

        $minutos = max(1, (int) $this->option('minutos'));
        $tabela = config('queue.connections.database.table', 'jobs');
        $limite = now()->subMinutes($minutos)->getTimestamp();

        $parados = DB::table($tabela)
            ->whereNull('reserved_at')
            ->where('available_at', '<=', $limite)
            ->count();

        if ($parados === 0) {
            $this->info('Fila em dia.');

            return self::SUCCESS;
        }

        $mensagem = "{$parados} job(s) esperando na fila há mais de {$minutos} minutos. Confira se o worker está rodando.";

        report(new FilaParadaException($mensagem));
        $this->error($mensagem);

        return self::FAILURE;
    }
}
