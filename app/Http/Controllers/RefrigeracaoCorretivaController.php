<?php

namespace App\Http\Controllers;

use App\Models\RefrigeracaoCorretiva;
use App\Models\RefrigeracaoEquipamento;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Manutenção corretiva do equipamento: o conserto fora do plano, feito ou ainda pendente. */
class RefrigeracaoCorretivaController extends Controller
{
    public function store(Request $request, $id): JsonResponse
    {
        $equipamento = RefrigeracaoEquipamento::find($id);

        if (!$equipamento) {
            return response()->json(['message' => 'Equipamento não encontrado.'], 404);
        }

        $dados = $this->validar($request, false);

        // O padrão vem do banco, mas o Eloquent não o conhece na resposta: definimos aqui.
        $corretiva = RefrigeracaoCorretiva::create($dados + [
            'equipamento_id' => $equipamento->id,
            'situacao' => 'feito',
            'user_id' => $request->user()->id,
        ]);

        return response()->json(self::formatar($corretiva), 201);
    }

    public function update(Request $request, $id, $corretivaId): JsonResponse
    {
        $corretiva = RefrigeracaoCorretiva::where('equipamento_id', $id)->find($corretivaId);

        if (!$corretiva) {
            return response()->json(['message' => 'Corretiva não encontrada.'], 404);
        }

        $corretiva->update($this->validar($request, true));

        return response()->json(self::formatar($corretiva->fresh()));
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, bool $edicao): array
    {
        $obrigatorio = $edicao ? 'sometimes' : 'required';

        return $request->validate([
            'descricao' => [$obrigatorio, 'string', 'max:2000'],
            'situacao' => ['sometimes', Rule::in(RefrigeracaoCorretiva::SITUACOES)],
            'realizado_em' => ['nullable', 'date'],
            'horimetro' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'oficina' => ['nullable', 'string', 'max:120'],
            'custo' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
        ]);
    }

    /** @return array<string, mixed> */
    public static function formatar(RefrigeracaoCorretiva $c): array
    {
        return [
            'id' => $c->id,
            'equipamento_id' => $c->equipamento_id,
            'descricao' => $c->descricao,
            'situacao' => $c->situacao,
            'realizado_em' => Carbon::make($c->realizado_em)?->toDateString(),
            'horimetro' => $c->horimetro,
            'oficina' => $c->oficina,
            'custo' => $c->custo !== null ? (float) $c->custo : null,
        ];
    }
}
