<?php

namespace App\Http\Controllers;

use App\Models\RefrigeracaoEquipamento;
use App\Models\RefrigeracaoEstoqueItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Inventário do equipamento: o que acompanha a máquina (jogo de correias, óleo em litros, fluido) e a quantidade. */
class RefrigeracaoEstoqueController extends Controller
{
    public function store(Request $request, $id): JsonResponse
    {
        $equipamento = RefrigeracaoEquipamento::find($id);

        if (!$equipamento) {
            return response()->json(['message' => 'Equipamento não encontrado.'], 404);
        }

        $dados = $this->validar($request, $equipamento->id, null, false);

        $item = RefrigeracaoEstoqueItem::create($dados + ['equipamento_id' => $equipamento->id, 'quantidade' => 0]);

        return response()->json(self::formatar($item->fresh()), 201);
    }

    public function update(Request $request, $id, $itemId): JsonResponse
    {
        $item = RefrigeracaoEstoqueItem::where('equipamento_id', $id)->find($itemId);

        if (!$item) {
            return response()->json(['message' => 'Item não encontrado.'], 404);
        }

        $item->update($this->validar($request, (int) $id, $item->id, true));

        return response()->json(self::formatar($item->fresh()));
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, int $equipamentoId, ?int $ignorarId, bool $edicao): array
    {
        $obrigatorio = $edicao ? 'sometimes' : 'required';

        return $request->validate([
            'nome' => [
                $obrigatorio, 'string', 'max:80',
                Rule::unique('refrigeracao_estoque_itens', 'nome')->where('equipamento_id', $equipamentoId)->ignore($ignorarId),
            ],
            'unidade' => ['nullable', 'string', 'max:10'],
            'quantidade' => ['sometimes', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'nome.unique' => 'Este item já está na lista do equipamento.',
        ]);
    }

    /** @return array<string, mixed> */
    public static function formatar(RefrigeracaoEstoqueItem $i): array
    {
        return [
            'id' => $i->id,
            'equipamento_id' => $i->equipamento_id,
            'nome' => $i->nome,
            'unidade' => $i->unidade,
            'quantidade' => (float) $i->quantidade,
        ];
    }
}
