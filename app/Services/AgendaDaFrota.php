<?php

namespace App\Services;

use App\Models\Motorista;
use App\Models\UsoVeiculo;
use App\Models\VeiculoConta;
use App\Support\FusoDaFrota;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Regras da agenda da frota, num lugar só: quem ocupa um horário, quem está
 * impedido de dirigir, quais reservas uma devolução atrasada atinge, e a trava
 * que impede duas requisições de reservarem o mesmo horário ao mesmo tempo.
 *
 * Devolve dados, não respostas HTTP: quem chama decide a mensagem e o status.
 * Usado pelo UsoVeiculoController (reserva, edição, chegada) e pelo
 * ImportadorUsosVeiculo (planilha), para os dois aplicarem a mesma regra.
 */
class AgendaDaFrota
{
    /**
     * Trava o veículo e o motorista até o fim da transação em curso, para duas
     * requisições não se atropelarem. Em MySQL é a única defesa contra reserva
     * sobreposta (ver ConcorrenciaReservaTest); precisa estar dentro de DB::transaction.
     */
    public function travar(int $veiculoId, ?int $motoristaId): void
    {
        VeiculoConta::whereKey($veiculoId)->lockForUpdate()->first();

        if ($motoristaId) {
            Motorista::whereKey($motoristaId)->lockForUpdate()->first();
        }
    }

    /**
     * O primeiro uso (do veículo ou do motorista, conforme a coluna) que ocupa o intervalo.
     * Pega também os usos em andamento que passaram do horário previsto: o carro
     * continua ocupado até voltar.
     *
     * @param  'veiculo_conta_id'|'motorista_id'  $coluna
     */
    public function usoQueOcupa(string $coluna, int $valor, mixed $inicio, mixed $fim, ?int $ignorarId = null): ?UsoVeiculo
    {
        $inicio = FusoDaFrota::entrada($inicio);
        $fim = FusoDaFrota::entrada($fim);

        return UsoVeiculo::with(['motorista', 'veiculo', 'centroCusto'])
            ->whereIn('status', UsoVeiculo::OCUPAM_HORARIO)
            ->where($coluna, $valor)
            ->where(function ($q) use ($inicio, $fim) {
                $q->where(fn ($previsto) => $previsto->where('inicio_previsto', '<', $fim)->where('fim_previsto', '>', $inicio))
                    ->orWhere('status', 'em_uso');
            })
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->orderBy('inicio_previsto')
            ->get()
            ->first(fn (UsoVeiculo $u) => $u->ocupaIntervalo($inicio, $fim));
    }

    /** Por que o motorista não pode dirigir até $fim (CNH vencida ou ausente, desativado); null se pode. */
    public function impedimentoDoMotorista(?int $motoristaId, mixed $fim): ?string
    {
        if (!$motoristaId) {
            return null;
        }

        $motorista = Motorista::find($motoristaId);

        return $motorista?->impedimentoParaDirigir($fim instanceof \DateTimeInterface ? $fim : Carbon::parse($fim));
    }

    /**
     * Reservas agendadas que começam antes da hora em que o veículo voltou (e depois de quando saiu),
     * do mesmo veículo ou do mesmo motorista (que ficou com o carro atrasado e não chega na outra reserva).
     * Não impede a devolução: só identifica quem precisa ser avisado.
     *
     * @return Collection<int, UsoVeiculo>
     */
    public function reservasAtingidasPelaDevolucao(UsoVeiculo $uso): Collection
    {
        if (!$uso->chegada_em) {
            return collect();
        }

        return UsoVeiculo::with(['motorista', 'veiculo'])
            ->where('status', 'agendado')
            ->where('id', '!=', $uso->id)
            ->where('inicio_previsto', '<', $uso->chegada_em)
            ->where('inicio_previsto', '>=', $uso->saida_em ?? $uso->inicio_previsto)
            ->where(function ($consulta) use ($uso) {
                $consulta->where('veiculo_conta_id', $uso->veiculo_conta_id);

                if ($uso->motorista_id) {
                    $consulta->orWhere('motorista_id', $uso->motorista_id);
                }
            })
            ->orderBy('inicio_previsto')
            ->get();
    }

    /** Quem ficou afetado: a mesma placa ("veiculo") ou o mesmo motorista em outro carro ("motorista"). */
    public function motivoDoConflito(UsoVeiculo $uso, UsoVeiculo $afetado): string
    {
        return $afetado->veiculo_conta_id === $uso->veiculo_conta_id ? 'veiculo' : 'motorista';
    }
}
