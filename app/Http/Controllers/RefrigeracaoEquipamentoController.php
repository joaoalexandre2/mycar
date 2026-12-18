<?php

namespace App\Http\Controllers;

use App\Models\RefrigeracaoCorretiva;
use App\Models\RefrigeracaoEquipamento;
use App\Models\RefrigeracaoEstoqueItem;
use App\Models\RefrigeracaoExecucaoPreventiva;
use App\Models\RefrigeracaoTransferencia;
use App\Models\VeiculoConta;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RefrigeracaoEquipamentoController extends Controller
{
    private const RELACOES = ['modelo.fabricante', 'veiculo'];

    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'situacao' => ['nullable', Rule::in(RefrigeracaoEquipamento::SITUACOES)],
            'veiculo_id' => ['nullable', 'integer'],
        ]);

        $equipamentos = RefrigeracaoEquipamento::with(self::RELACOES)
            ->when($filtros['situacao'] ?? null, fn ($q, $s) => $q->where('situacao', $s))
            ->when($filtros['veiculo_id'] ?? null, fn ($q, $v) => $q->where('veiculo_conta_id', $v))
            ->orderBy('identificacao')
            ->orderBy('id')
            ->get()
            ->map(fn (RefrigeracaoEquipamento $e) => $this->resumo($e));

        return response()->json($equipamentos);
    }

    public function store(Request $request): JsonResponse
    {
        // O padrão vem do banco, mas o Eloquent não o conhece na resposta: definimos aqui.
        $dados = $this->validar($request) + ['situacao' => 'disponivel'];

        if (isset($dados['horimetro'])) {
            $dados['horimetro_atualizado_em'] = now();
        }

        $equipamento = RefrigeracaoEquipamento::create($dados);

        return response()->json($this->detalhe($equipamento->load(self::RELACOES)), 201);
    }

    public function show($id): JsonResponse
    {
        $equipamento = RefrigeracaoEquipamento::with(self::RELACOES)->find($id);

        if (!$equipamento) {
            return response()->json(['message' => 'Equipamento não encontrado.'], 404);
        }

        return response()->json($this->detalhe($equipamento));
    }

    public function update(Request $request, $id): JsonResponse
    {
        $equipamento = RefrigeracaoEquipamento::find($id);

        if (!$equipamento) {
            return response()->json(['message' => 'Equipamento não encontrado.'], 404);
        }

        $dados = $this->validar($request, $equipamento->id);

        // Troca de motor ou do próprio horímetro: a contagem recomeça e o valor menor é aceito, só quando pedido.
        $zerado = $request->boolean('horimetro_zerado');

        // O vínculo com o veículo só muda por transferência, que fica registrada no histórico.
        unset($dados['veiculo_conta_id']);

        if (!$zerado && isset($dados['horimetro']) && $equipamento->horimetro !== null && $dados['horimetro'] < $equipamento->horimetro) {
            return $this->horimetroRecuou($equipamento->horimetro, true);
        }

        if (isset($dados['horimetro'])) {
            $dados['horimetro_atualizado_em'] = now();
        }

        $equipamento->update($dados);

        return response()->json($this->detalhe($equipamento->fresh(self::RELACOES)));
    }

    /**
     * Transfere o equipamento para outro veículo (ou para o estoque, sem veículo).
     * Grava o registro no histórico e troca o vínculo na mesma transação, com o equipamento travado.
     */
    public function transferir(Request $request, $id): JsonResponse
    {
        $dados = $request->validate([
            'veiculo_destino_id' => ['nullable', 'integer', Rule::exists('veiculos_conta', 'id')->where('conta_id', app('conta.atual'))],
            'horimetro' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'motivo' => ['nullable', 'string', 'max:120'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ], [
            'veiculo_destino_id.exists' => 'Veículo não encontrado.',
        ]);

        return DB::transaction(function () use ($request, $id, $dados) {
            $equipamento = RefrigeracaoEquipamento::whereKey($id)->lockForUpdate()->first();

            if (!$equipamento) {
                return response()->json(['message' => 'Equipamento não encontrado.'], 404);
            }

            if ($equipamento->situacao === RefrigeracaoEquipamento::SITUACAO_DESATIVADO) {
                return response()->json(['message' => 'Equipamento desativado não pode ser transferido.'], 422);
            }

            $destino = $dados['veiculo_destino_id'] ?? null;
            $origem = $equipamento->veiculo_conta_id;

            if ($destino === $origem) {
                return response()->json(['message' => 'O equipamento já está nesse veículo.'], 422);
            }

            $horimetro = $dados['horimetro'] ?? null;

            if ($horimetro !== null && $equipamento->horimetro !== null && $horimetro < $equipamento->horimetro) {
                return $this->horimetroRecuou($equipamento->horimetro);
            }

            $agora = now();

            RefrigeracaoTransferencia::create([
                'equipamento_id' => $equipamento->id,
                'veiculo_origem_id' => $origem,
                'veiculo_destino_id' => $destino,
                'horimetro' => $horimetro,
                'motivo' => $dados['motivo'] ?? null,
                'observacoes' => $dados['observacoes'] ?? null,
                'user_id' => $request->user()->id,
                'realizado_em' => $agora,
            ]);

            $equipamento->update([
                'veiculo_conta_id' => $destino,
                'data_instalacao' => $destino ? $agora->toDateString() : $equipamento->data_instalacao,
                'horimetro' => $horimetro ?? $equipamento->horimetro,
                'horimetro_atualizado_em' => $horimetro !== null ? $agora : $equipamento->horimetro_atualizado_em,
                // Sem veículo, o equipamento volta ao estoque; ao receber um veículo, sai do estoque.
                'situacao' => match (true) {
                    $destino === null => 'em_estoque',
                    $equipamento->situacao === 'em_estoque' => 'disponivel',
                    default => $equipamento->situacao,
                },
            ]);

            return response()->json($this->detalhe($equipamento->fresh(self::RELACOES)));
        });
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?int $ignorarId = null): array
    {
        $conta = app('conta.atual');

        return $request->validate([
            'modelo_id' => ['nullable', 'integer', Rule::exists('refrigeracao_modelos', 'id')->where('conta_id', $conta)],
            'veiculo_conta_id' => ['nullable', 'integer', Rule::exists('veiculos_conta', 'id')->where('conta_id', $conta)],
            'identificacao' => ['nullable', 'string', 'max:40'],
            'motorista' => ['nullable', 'string', 'max:80'],
            'numero_serie' => [
                'nullable', 'string', 'max:60',
                Rule::unique('refrigeracao_equipamentos', 'numero_serie')->where('conta_id', $conta)->ignore($ignorarId),
            ],
            'ano_fabricacao' => ['nullable', 'integer', 'between:1950,2100'],
            'data_aquisicao' => ['nullable', 'date'],
            'data_instalacao' => ['nullable', 'date'],
            'fornecedor' => ['nullable', 'string', 'max:120'],
            'garantia_ate' => ['nullable', 'date'],
            'situacao' => ['sometimes', Rule::in(RefrigeracaoEquipamento::SITUACOES)],
            'horimetro' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'refrigerante' => ['nullable', 'string', 'max:40'],
            'capacidade_btu' => ['nullable', 'integer', 'min:0'],
            'tensao_v' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ], [
            'modelo_id.exists' => 'Modelo não encontrado.',
            'veiculo_conta_id.exists' => 'Veículo não encontrado.',
            'numero_serie.unique' => 'Já existe um equipamento com este número de série.',
        ]);
    }

    private function horimetroRecuou(int $atual, bool $podeZerar = false): JsonResponse
    {
        $mensagem = "O horímetro não pode ser menor que o registrado ({$atual}h)."
            . ($podeZerar ? ' Se o motor ou o horímetro foi trocado, marque "Horímetro zerado".' : '');

        return response()->json(['message' => $mensagem, 'errors' => ['horimetro' => [$mensagem]]], 422);
    }

    /** @return array<string, mixed> */
    private function resumo(RefrigeracaoEquipamento $e): array
    {
        return [
            'id' => $e->id,
            'identificacao' => $e->identificacao,
            'motorista' => $e->motorista,
            'numero_serie' => $e->numero_serie,
            'fabricante' => $e->modelo?->fabricante?->nome,
            'modelo' => $e->modelo?->nome,
            'situacao' => $e->situacao,
            'horimetro' => $e->horimetro,
            'veiculo' => $this->veiculo($e),
        ];
    }

    /** @return array<string, mixed> */
    private function detalhe(RefrigeracaoEquipamento $e): array
    {
        $transferencias = $e->transferencias()
            ->with(['veiculoOrigem', 'veiculoDestino', 'usuario:id,name'])
            ->orderByDesc('realizado_em')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (RefrigeracaoTransferencia $t) => [
                'id' => $t->id,
                'realizado_em' => Carbon::make($t->realizado_em)?->format('Y-m-d H:i'),
                'de' => $t->veiculoOrigem ? $this->nomeVeiculo($t->veiculoOrigem) : 'Estoque',
                'para' => $t->veiculoDestino ? $this->nomeVeiculo($t->veiculoDestino) : 'Estoque',
                'horimetro' => $t->horimetro,
                'motivo' => $t->motivo,
                'observacoes' => $t->observacoes,
                'por' => $t->usuario?->name,
            ]);

        return $this->resumo($e) + [
            'modelo_id' => $e->modelo_id,
            'veiculo_conta_id' => $e->veiculo_conta_id,
            'ano_fabricacao' => $e->ano_fabricacao,
            'data_aquisicao' => $e->data_aquisicao,
            'data_instalacao' => $e->data_instalacao,
            'fornecedor' => $e->fornecedor,
            'garantia_ate' => $e->garantia_ate,
            'refrigerante' => $e->refrigerante,
            'capacidade_btu' => $e->capacidade_btu,
            'tensao_v' => $e->tensao_v,
            'observacoes' => $e->observacoes,
            'transferencias' => $transferencias,
            'revisoes' => $this->revisoes($e),
            'corretivas' => $this->corretivas($e),
            'estoque' => $this->estoque($e),
        ];
    }

    /** Revisões (preventivas) já feitas, da mais recente para a mais antiga. @return list<array<string, mixed>> */
    private function revisoes(RefrigeracaoEquipamento $e): array
    {
        return $e->execucoes()
            ->with('plano:id,nome')
            ->orderByDesc('realizado_em')
            ->orderByDesc('id')
            ->get()
            ->map(fn (RefrigeracaoExecucaoPreventiva $x) => [
                'id' => $x->id,
                'plano_id' => $x->plano_id,
                'plano' => $x->plano?->nome,
                'realizado_em' => Carbon::make($x->realizado_em)?->toDateString(),
                'horimetro' => $x->horimetro,
                'oficina' => $x->oficina,
                'custo' => $x->custo !== null ? (float) $x->custo : null,
                'observacoes' => $x->observacoes,
            ])
            ->all();
    }

    /** Consertos fora do plano; os pendentes primeiro, depois do mais novo para o mais antigo. @return list<array<string, mixed>> */
    private function corretivas(RefrigeracaoEquipamento $e): array
    {
        return $e->corretivas()
            ->orderByRaw("situacao = 'pendente' desc")
            ->orderByDesc('realizado_em')
            ->orderByDesc('id')
            ->get()
            ->map(fn (RefrigeracaoCorretiva $c) => RefrigeracaoCorretivaController::formatar($c))
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function estoque(RefrigeracaoEquipamento $e): array
    {
        return $e->estoque()
            ->orderBy('id')
            ->get()
            ->map(fn (RefrigeracaoEstoqueItem $i) => RefrigeracaoEstoqueController::formatar($i))
            ->all();
    }

    private function nomeVeiculo(VeiculoConta $v): string
    {
        return trim(($v->apelido ?: "{$v->marca} {$v->modelo}") . " ({$v->placa})");
    }

    /** @return array<string, mixed>|null */
    private function veiculo(RefrigeracaoEquipamento $e): ?array
    {
        if (!$e->veiculo) {
            return null;
        }

        return [
            'id' => $e->veiculo->id,
            'placa' => $e->veiculo->placa,
            'nome' => $this->nomeVeiculo($e->veiculo),
        ];
    }
}
