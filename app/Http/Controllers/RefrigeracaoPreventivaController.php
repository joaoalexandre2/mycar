<?php

namespace App\Http\Controllers;

use App\Models\RefrigeracaoEquipamento;
use App\Models\RefrigeracaoExecucaoPreventiva;
use App\Models\RefrigeracaoPlanoPreventivo;
use App\Services\Refrigeracao\CalculoPreventiva;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RefrigeracaoPreventivaController extends Controller
{
    private const SITUACOES = ['vencida', 'vence_em_breve', 'em_dia', 'sem_base'];

    /** Uma linha por (equipamento, plano aplicável). Status calculado agora, nada é gravado. */
    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'situacao' => ['nullable', Rule::in(self::SITUACOES)],
        ]);

        $planos = RefrigeracaoPlanoPreventivo::where('ativo', true)->orderBy('nome')->get();
        $ultimas = $this->ultimasExecucoes();

        $linhas = RefrigeracaoEquipamento::with('modelo')
            ->orderBy('identificacao')
            ->orderBy('id')
            ->get()
            ->flatMap(function (RefrigeracaoEquipamento $e) use ($planos, $ultimas) {
                return $planos
                    ->filter(fn (RefrigeracaoPlanoPreventivo $p) => $this->seAplica($p, $e))
                    ->map(fn (RefrigeracaoPlanoPreventivo $p) => $this->linha($e, $p, $ultimas[$e->id][$p->id] ?? null));
            })
            ->when($filtros['situacao'] ?? null, fn ($c, $s) => $c->where('status', $s))
            ->values();

        return response()->json($linhas);
    }

    public function registrarExecucao(Request $request, $id): JsonResponse
    {
        $conta = app('conta.atual');

        $dados = $request->validate([
            'plano_id' => ['required', 'integer', Rule::exists('refrigeracao_planos_preventivos', 'id')->where('conta_id', $conta)->where('ativo', true)],
            'realizado_em' => ['nullable', 'date'],
            'horimetro' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'oficina' => ['nullable', 'string', 'max:120'],
            'custo' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ], [
            'plano_id.exists' => 'Plano não encontrado ou desativado.',
        ]);

        return DB::transaction(function () use ($request, $id, $dados) {
            $equipamento = RefrigeracaoEquipamento::whereKey($id)->lockForUpdate()->first();

            if (!$equipamento) {
                return response()->json(['message' => 'Equipamento não encontrado.'], 404);
            }

            $plano = RefrigeracaoPlanoPreventivo::find($dados['plano_id']);

            if (!$this->seAplica($plano, $equipamento)) {
                return response()->json(['message' => 'Este plano não se aplica ao modelo do equipamento.'], 422);
            }

            $horimetro = $dados['horimetro'] ?? null;

            // Uma revisão antiga, lançada agora, traz o horímetro daquele dia: não pode recusá-la nem
            // baixar o horímetro atual do equipamento (só a leitura de hoje em diante vale como atual).
            $retroativa = isset($dados['realizado_em'])
                && CarbonImmutable::parse($dados['realizado_em'])->startOfDay()->lt(now()->startOfDay());

            if (!$retroativa && $horimetro !== null && $equipamento->horimetro !== null && $horimetro < $equipamento->horimetro) {
                $mensagem = "O horímetro não pode ser menor que o registrado ({$equipamento->horimetro}h).";

                return response()->json(['message' => $mensagem, 'errors' => ['horimetro' => [$mensagem]]], 422);
            }

            $execucao = RefrigeracaoExecucaoPreventiva::create([
                'equipamento_id' => $equipamento->id,
                'plano_id' => $plano->id,
                'realizado_em' => isset($dados['realizado_em'])
                    ? CarbonImmutable::parse($dados['realizado_em'])->startOfDay()
                    : now(),
                'horimetro' => $horimetro,
                'oficina' => $dados['oficina'] ?? null,
                'custo' => $dados['custo'] ?? null,
                'observacoes' => $dados['observacoes'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            if ($horimetro !== null && ($equipamento->horimetro === null || $horimetro >= $equipamento->horimetro)) {
                $equipamento->update(['horimetro' => $horimetro, 'horimetro_atualizado_em' => now()]);
            }

            return response()->json($this->linha($equipamento->fresh('modelo'), $plano, $execucao), 201);
        });
    }

    /**
     * Corrige uma revisão já registrada (data, horímetro, oficina, custo, observações).
     * O horímetro do equipamento só sobe: corrigir uma revisão antiga não o rebaixa.
     */
    public function atualizarExecucao(Request $request, $id, $execucaoId): JsonResponse
    {
        $dados = $request->validate([
            'realizado_em' => ['sometimes', 'date'],
            'horimetro' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'oficina' => ['nullable', 'string', 'max:120'],
            'custo' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($id, $execucaoId, $dados) {
            $equipamento = RefrigeracaoEquipamento::whereKey($id)->lockForUpdate()->first();
            $execucao = $equipamento
                ? RefrigeracaoExecucaoPreventiva::where('equipamento_id', $equipamento->id)->find($execucaoId)
                : null;

            if (!$equipamento || !$execucao) {
                return response()->json(['message' => 'Revisão não encontrada.'], 404);
            }

            if (isset($dados['realizado_em'])) {
                $dados['realizado_em'] = CarbonImmutable::parse($dados['realizado_em'])->startOfDay();
            }

            $execucao->update($dados);

            $horimetro = $execucao->horimetro;

            if ($horimetro !== null && ($equipamento->horimetro === null || $horimetro > $equipamento->horimetro)) {
                $equipamento->update(['horimetro' => $horimetro, 'horimetro_atualizado_em' => now()]);
            }

            return response()->json($this->linha($equipamento->fresh('modelo'), $execucao->plano, $execucao->fresh()));
        });
    }

    /**
     * Última execução por equipamento e plano: [equipamento_id][plano_id] => execução.
     * Ordenada por data e id, para que duas execuções no mesmo dia desempatem pelo id.
     *
     * @return array<int, array<int, RefrigeracaoExecucaoPreventiva>>
     */
    private function ultimasExecucoes(): array
    {
        $ultimas = [];

        RefrigeracaoExecucaoPreventiva::orderByDesc('realizado_em')
            ->orderByDesc('id')
            ->get()
            ->each(function (RefrigeracaoExecucaoPreventiva $x) use (&$ultimas) {
                $ultimas[$x->equipamento_id][$x->plano_id] ??= $x;
            });

        return $ultimas;
    }

    private function seAplica(RefrigeracaoPlanoPreventivo $plano, RefrigeracaoEquipamento $equipamento): bool
    {
        return $plano->modelo_id === null || $plano->modelo_id === $equipamento->modelo_id;
    }

    /** @return array<string, mixed> */
    private function linha(RefrigeracaoEquipamento $e, RefrigeracaoPlanoPreventivo $p, ?RefrigeracaoExecucaoPreventiva $ultima): array
    {
        $base = Carbon::make($ultima->realizado_em ?? null)
            ?? Carbon::make($e->data_instalacao)
            ?? Carbon::make($e->data_aquisicao);

        $r = CalculoPreventiva::avaliar(
            $p,
            $base,
            $ultima?->horimetro,
            $e->horimetro,
            Carbon::make($e->horimetro_atualizado_em),
            now(),
        );

        return [
            'equipamento_id' => $e->id,
            'identificacao' => $e->identificacao,
            'plano_id' => $p->id,
            'plano' => $p->nome,
            'status' => $r['status'],
            'proximo_data' => $r['proximo_data'],
            'proximas_horas' => $r['proximas_horas'],
            'dias_restantes' => $r['dias_restantes'],
            'horas_restantes' => $r['horas_restantes'],
            'horimetro_desatualizado' => $r['horimetro_desatualizado'],
        ];
    }
}
