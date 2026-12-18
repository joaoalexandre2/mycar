<?php

namespace App\Http\Controllers;

use App\Models\Pneu;
use App\Models\PneuMedicao;
use App\Models\PneuMovimentacao;
use App\Models\VeiculoConta;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Controle de pneus: cadastro, montagem em veículo/posição, rodízio, desmontagem
 * (estoque, recapagem ou sucata), volta da recapagem e medições de sulco e pressão.
 * Cada mudança de vínculo grava um registro no histórico, na mesma transação, com o pneu travado.
 */
class PneuController extends Controller
{
    /** Tentativas da transação quando o banco derruba uma por deadlock (ver emTransacao). */
    private const TENTATIVAS_NA_TRANSACAO = 3;

    private const DESTINOS = ['estoque' => 'estoque', 'recapagem' => 'recapagem', 'sucata' => 'sucateado'];

    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'situacao' => ['nullable', Rule::in(Pneu::SITUACOES)],
            'veiculo_id' => ['nullable', 'integer'],
        ]);

        $pneus = Pneu::with('veiculo')
            ->when($filtros['situacao'] ?? null, fn ($q, $s) => $q->where('situacao', $s))
            ->when($filtros['veiculo_id'] ?? null, fn ($q, $v) => $q->where('veiculo_conta_id', $v))
            ->orderBy('identificacao')
            ->get()
            ->map(fn (Pneu $p) => $this->resumo($p));

        return response()->json($pneus);
    }

    public function show($id): JsonResponse
    {
        $pneu = Pneu::with('veiculo')->find($id);

        if (!$pneu) {
            return $this->naoEncontrado();
        }

        return response()->json($this->detalhe($pneu));
    }

    public function store(Request $request): JsonResponse
    {
        $dados = $this->validar($request);

        $pneu = Pneu::create($dados + [
            'situacao' => 'estoque',
            'recapagens' => 0,
            'km_rodados' => 0,
            // Pneu novo: o sulco inicial é a primeira leitura.
            'sulco_mm' => $dados['sulco_inicial_mm'] ?? null,
        ]);

        return response()->json($this->detalhe($pneu->load('veiculo')), 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $pneu = Pneu::find($id);

        if (!$pneu) {
            return $this->naoEncontrado();
        }

        $pneu->update($this->validar($request, $pneu->id));

        return response()->json($this->detalhe($pneu->fresh('veiculo')));
    }

    /** Monta um pneu do estoque numa posição de um veículo. */
    public function montar(Request $request, $id): JsonResponse
    {
        $dados = $request->validate([
            'veiculo_conta_id' => ['required', 'integer', Rule::exists('veiculos_conta', 'id')->where('conta_id', app('conta.atual'))],
            'posicao' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-]+$/'],
            'km_veiculo' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ], [
            'veiculo_conta_id.exists' => 'Veículo não encontrado.',
            'posicao.regex' => 'Use só letras, números e hífen na posição (ex.: DE, T1E).',
        ]);

        $posicao = mb_strtoupper($dados['posicao']);

        return $this->emTransacao($id, function (Pneu $pneu) use ($request, $dados, $posicao) {
            if ($pneu->situacao !== 'estoque') {
                return $this->recusar('Só um pneu do estoque pode ser montado.');
            }

            if ($this->posicaoOcupada($dados['veiculo_conta_id'], $posicao)) {
                return $this->recusar("A posição {$posicao} desse veículo já tem um pneu. Faça o rodízio ou desmonte o pneu atual.", 'posicao');
            }

            $this->registrar($request, $pneu, 'montagem', [
                'veiculo_conta_id' => $dados['veiculo_conta_id'],
                'posicao' => $posicao,
                'km_veiculo' => $dados['km_veiculo'] ?? null,
                'observacoes' => $dados['observacoes'] ?? null,
            ]);

            $pneu->update([
                'situacao' => 'em_uso',
                'veiculo_conta_id' => $dados['veiculo_conta_id'],
                'posicao' => $posicao,
                'km_instalacao' => $dados['km_veiculo'] ?? null,
            ]);

            return null;
        });
    }

    /** Troca a posição do pneu no mesmo veículo; se a posição está ocupada, os dois trocam de lugar. */
    public function rodizio(Request $request, $id): JsonResponse
    {
        $dados = $request->validate([
            'posicao' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-]+$/'],
            'km_veiculo' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ], [
            'posicao.regex' => 'Use só letras, números e hífen na posição (ex.: DE, T1E).',
        ]);

        $nova = mb_strtoupper($dados['posicao']);

        return $this->emTransacao($id, function (Pneu $pneu) use ($request, $dados, $nova) {
            if ($pneu->situacao !== 'em_uso') {
                return $this->recusar('Só um pneu montado pode entrar em rodízio.');
            }

            $antiga = $pneu->posicao;

            if ($nova === $antiga) {
                return $this->recusar('O pneu já está nessa posição.', 'posicao');
            }

            $outro = Pneu::where('veiculo_conta_id', $pneu->veiculo_conta_id)
                ->where('situacao', 'em_uso')
                ->where('posicao', $nova)
                ->lockForUpdate()
                ->first();

            $comum = ['veiculo_conta_id' => $pneu->veiculo_conta_id, 'km_veiculo' => $dados['km_veiculo'] ?? null];

            if ($outro) {
                $this->registrar($request, $outro, 'rodizio', $comum + ['posicao' => $antiga, 'posicao_anterior' => $nova, 'observacoes' => $dados['observacoes'] ?? null]);
                // Posição única por veículo: o outro pneu sai da frente antes do primeiro entrar.
                $outro->update(['posicao' => null]);
            }

            $this->registrar($request, $pneu, 'rodizio', $comum + ['posicao' => $nova, 'posicao_anterior' => $antiga, 'observacoes' => $dados['observacoes'] ?? null]);
            $pneu->update(['posicao' => $nova]);
            $outro?->update(['posicao' => $antiga]);

            return null;
        });
    }

    /** Tira o pneu do veículo e o manda para o estoque, a recapagem ou a sucata. */
    public function desmontar(Request $request, $id): JsonResponse
    {
        $dados = $request->validate([
            'destino' => ['required', Rule::in(array_keys(self::DESTINOS))],
            'km_veiculo' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'sulco_mm' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->emTransacao($id, function (Pneu $pneu) use ($request, $dados) {
            if ($pneu->situacao !== 'em_uso') {
                return $this->recusar('Só um pneu montado pode ser desmontado.');
            }

            $km = $dados['km_veiculo'] ?? null;

            if ($km !== null && $pneu->km_instalacao !== null && $km < $pneu->km_instalacao) {
                return $this->recusar("O km do veículo não pode ser menor que o da montagem ({$pneu->km_instalacao} km).", 'km_veiculo');
            }

            $this->registrar($request, $pneu, 'desmontagem', [
                'veiculo_conta_id' => $pneu->veiculo_conta_id,
                'posicao' => $pneu->posicao,
                'destino' => $dados['destino'],
                'km_veiculo' => $km,
                'observacoes' => $dados['observacoes'] ?? null,
            ]);

            if (isset($dados['sulco_mm'])) {
                $this->gravarMedicao($request, $pneu, ['sulco_mm' => $dados['sulco_mm'], 'km_veiculo' => $km]);
            }

            $pneu->update([
                'situacao' => self::DESTINOS[$dados['destino']],
                'veiculo_conta_id' => null,
                'posicao' => null,
                'km_instalacao' => null,
                // O que rodou nesta montagem soma ao total do pneu.
                'km_rodados' => $pneu->km_rodados + ($km !== null && $pneu->km_instalacao !== null ? $km - $pneu->km_instalacao : 0),
            ]);

            return null;
        });
    }

    /** O pneu volta da recapagem para o estoque, com mais uma vida. */
    public function retornoDaRecapagem(Request $request, $id): JsonResponse
    {
        $dados = $request->validate([
            'sulco_mm' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->emTransacao($id, function (Pneu $pneu) use ($request, $dados) {
            if ($pneu->situacao !== 'recapagem') {
                return $this->recusar('Só um pneu que está na recapagem pode voltar dela.');
            }

            $this->registrar($request, $pneu, 'recapagem_retorno', ['observacoes' => $dados['observacoes'] ?? null]);

            if (isset($dados['sulco_mm'])) {
                $this->gravarMedicao($request, $pneu, ['sulco_mm' => $dados['sulco_mm']]);
                $pneu->sulco_inicial_mm = $dados['sulco_mm'];
            }

            $pneu->update([
                'situacao' => 'estoque',
                'recapagens' => $pneu->recapagens + 1,
                'sulco_inicial_mm' => $pneu->sulco_inicial_mm,
            ]);

            return null;
        });
    }

    /** Registra uma leitura de sulco e/ou pressão. */
    public function medir(Request $request, $id): JsonResponse
    {
        $dados = $request->validate([
            'sulco_mm' => ['nullable', 'numeric', 'min:0', 'max:30', 'required_without:pressao_psi'],
            'pressao_psi' => ['nullable', 'integer', 'min:0', 'max:300', 'required_without:sulco_mm'],
            'km_veiculo' => ['nullable', 'integer', 'min:0', 'max:99999999'],
            'medido_em' => ['nullable', 'date', 'before_or_equal:now'],
        ], [
            'sulco_mm.required_without' => 'Informe o sulco ou a pressão.',
            'pressao_psi.required_without' => 'Informe o sulco ou a pressão.',
        ]);

        return $this->emTransacao($id, function (Pneu $pneu) use ($request, $dados) {
            if ($pneu->situacao === 'sucateado') {
                return $this->recusar('Pneu sucateado não recebe medição.');
            }

            $this->gravarMedicao($request, $pneu, $dados);

            return null;
        });
    }

    /**
     * Roda a mudança numa transação, com o pneu travado. A ação devolve nulo quando deu certo
     * (e a resposta é o pneu atualizado) ou a resposta de erro que deve sair.
     *
     * Duas montagens de pneus diferentes na mesma posição do mesmo veículo travam o pneu de cada
     * uma e conferem a posição ao mesmo tempo: o MySQL resolve derrubando uma delas (deadlock).
     * Por isso a transação é repetida: na segunda vez ela enxerga o pneu da outra e é recusada
     * com a mensagem normal, em vez de virar erro 500 (ver ConcorrenciaPneuTest).
     *
     * @param  callable(Pneu): ?JsonResponse  $acao
     */
    private function emTransacao($id, callable $acao): JsonResponse
    {
        return DB::transaction(function () use ($id, $acao) {
            $pneu = Pneu::whereKey($id)->lockForUpdate()->first();

            if (!$pneu) {
                return $this->naoEncontrado();
            }

            $erro = $acao($pneu);

            if ($erro) {
                return $erro;
            }

            return response()->json($this->detalhe($pneu->fresh('veiculo')));
        }, self::TENTATIVAS_NA_TRANSACAO);
    }

    /** @param  array<string, mixed>  $campos */
    private function registrar(Request $request, Pneu $pneu, string $tipo, array $campos): void
    {
        PneuMovimentacao::create($campos + [
            'pneu_id' => $pneu->id,
            'tipo' => $tipo,
            'user_id' => $request->user()->id,
            'realizado_em' => now(),
        ]);
    }

    /** @param  array<string, mixed>  $dados */
    private function gravarMedicao(Request $request, Pneu $pneu, array $dados): void
    {
        $quando = isset($dados['medido_em']) ? Carbon::parse($dados['medido_em']) : now();

        PneuMedicao::create([
            'pneu_id' => $pneu->id,
            'sulco_mm' => $dados['sulco_mm'] ?? null,
            'pressao_psi' => $dados['pressao_psi'] ?? null,
            'km_veiculo' => $dados['km_veiculo'] ?? null,
            'user_id' => $request->user()->id,
            'medido_em' => $quando,
        ]);

        // Uma leitura antiga, lançada depois, não pode passar por cima da mais recente.
        if ($pneu->medido_em === null || $quando->greaterThanOrEqualTo($pneu->medido_em)) {
            $pneu->update([
                'sulco_mm' => $dados['sulco_mm'] ?? $pneu->sulco_mm,
                'pressao_psi' => $dados['pressao_psi'] ?? $pneu->pressao_psi,
                'medido_em' => $quando,
            ]);
        }
    }

    private function posicaoOcupada(int $veiculoId, string $posicao): bool
    {
        return Pneu::where('veiculo_conta_id', $veiculoId)
            ->where('situacao', 'em_uso')
            ->where('posicao', $posicao)
            ->lockForUpdate()
            ->exists();
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?int $ignorarId = null): array
    {
        return $request->validate([
            'identificacao' => [
                'required', 'string', 'max:40',
                Rule::unique('pneus', 'identificacao')->where('conta_id', app('conta.atual'))->ignore($ignorarId),
            ],
            'marca' => ['nullable', 'string', 'max:60'],
            'modelo' => ['nullable', 'string', 'max:60'],
            'medida' => ['nullable', 'string', 'max:30'],
            'dot' => ['nullable', 'string', 'max:8'],
            'data_aquisicao' => ['nullable', 'date'],
            'valor_aquisicao' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'sulco_inicial_mm' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ], [
            'identificacao.unique' => 'Já existe um pneu com esta identificação (número de fogo).',
        ]);
    }

    private function naoEncontrado(): JsonResponse
    {
        return response()->json(['message' => 'Pneu não encontrado.'], 404);
    }

    private function recusar(string $mensagem, ?string $campo = null): JsonResponse
    {
        return response()->json(
            ['message' => $mensagem] + ($campo ? ['errors' => [$campo => [$mensagem]]] : []),
            422,
        );
    }

    /** @return array<string, mixed> */
    private function resumo(Pneu $p): array
    {
        return [
            'id' => $p->id,
            'identificacao' => $p->identificacao,
            'marca' => $p->marca,
            'modelo' => $p->modelo,
            'medida' => $p->medida,
            'situacao' => $p->situacao,
            'posicao' => $p->posicao,
            'recapagens' => $p->recapagens,
            'sulco_mm' => $p->sulco_mm !== null ? (float) $p->sulco_mm : null,
            'status_sulco' => $p->statusDoSulco(),
            'pressao_psi' => $p->pressao_psi,
            'km_rodados' => $p->km_rodados,
            'veiculo' => $p->veiculo ? [
                'id' => $p->veiculo->id,
                'placa' => $p->veiculo->placa,
                'nome' => $this->nomeVeiculo($p->veiculo),
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    private function detalhe(Pneu $p): array
    {
        $movimentacoes = $p->movimentacoes()
            ->with(['veiculo', 'usuario:id,name'])
            ->orderByDesc('realizado_em')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (PneuMovimentacao $m) => [
                'id' => $m->id,
                'tipo' => $m->tipo,
                'realizado_em' => Carbon::make($m->realizado_em)?->format('Y-m-d H:i'),
                'veiculo' => $m->veiculo ? $this->nomeVeiculo($m->veiculo) : null,
                'posicao' => $m->posicao,
                'posicao_anterior' => $m->posicao_anterior,
                'destino' => $m->destino,
                'km_veiculo' => $m->km_veiculo,
                'observacoes' => $m->observacoes,
                'por' => $m->usuario?->name,
            ]);

        $medicoes = $p->medicoes()
            ->with('usuario:id,name')
            ->orderByDesc('medido_em')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (PneuMedicao $m) => [
                'id' => $m->id,
                'medido_em' => Carbon::make($m->medido_em)?->format('Y-m-d H:i'),
                'sulco_mm' => $m->sulco_mm !== null ? (float) $m->sulco_mm : null,
                'pressao_psi' => $m->pressao_psi,
                'km_veiculo' => $m->km_veiculo,
                'por' => $m->usuario?->name,
            ]);

        return $this->resumo($p) + [
            'dot' => $p->dot,
            'data_aquisicao' => $p->data_aquisicao,
            'valor_aquisicao' => $p->valor_aquisicao !== null ? (float) $p->valor_aquisicao : null,
            'sulco_inicial_mm' => $p->sulco_inicial_mm !== null ? (float) $p->sulco_inicial_mm : null,
            'medido_em' => Carbon::make($p->medido_em)?->format('Y-m-d H:i'),
            'km_instalacao' => $p->km_instalacao,
            'observacoes' => $p->observacoes,
            'movimentacoes' => $movimentacoes,
            'medicoes' => $medicoes,
        ];
    }

    private function nomeVeiculo(VeiculoConta $v): string
    {
        return trim(($v->apelido ?: "{$v->marca} {$v->modelo}") . " ({$v->placa})");
    }
}
