<?php

namespace App\Http\Controllers;

use App\Models\VeiculoConta;
use App\Models\VeiculoInventarioItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Ficha do veículo da frota, como a planilha de controle: motorista atual,
 * manual de revisões e inventário. Leitura para todos da frota; mudança só
 * administrador e gestor (nas rotas).
 */
class VeiculoFichaController extends Controller
{
    public function show($id): JsonResponse
    {
        $veiculo = VeiculoConta::with('motorista:id,nome')->find($id);

        if (!$veiculo) {
            return $this->naoEncontrado();
        }

        return response()->json($this->ficha($veiculo));
    }

    public function update(Request $request, $id): JsonResponse
    {
        $veiculo = VeiculoConta::find($id);

        if (!$veiculo) {
            return $this->naoEncontrado();
        }

        $dados = $request->validate([
            'motorista_id' => ['sometimes', 'nullable', 'integer', Rule::exists('motoristas', 'id')->where('conta_id', app('conta.atual'))],
            'manual_revisoes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ], [
            'motorista_id.exists' => 'Motorista não encontrado.',
        ]);

        $veiculo->forceFill($dados)->save();

        return response()->json($this->ficha($veiculo->fresh(['motorista:id,nome'])));
    }

    public function criarItem(Request $request, $id): JsonResponse
    {
        $veiculo = VeiculoConta::find($id);

        if (!$veiculo) {
            return $this->naoEncontrado();
        }

        $dados = $this->validarItem($request, $veiculo->id, null);

        $item = VeiculoInventarioItem::create($dados + ['veiculo_conta_id' => $veiculo->id]);

        return response()->json(self::formatarItem($item->fresh()), 201);
    }

    public function atualizarItem(Request $request, $id, $itemId): JsonResponse
    {
        $item = VeiculoInventarioItem::where('veiculo_conta_id', $id)->find($itemId);

        if (!$item) {
            return response()->json(['message' => 'Item não encontrado.'], 404);
        }

        $item->update($this->validarItem($request, (int) $id, $item->id));

        return response()->json(self::formatarItem($item->fresh()));
    }

    public function removerItem($id, $itemId): JsonResponse
    {
        $item = VeiculoInventarioItem::where('veiculo_conta_id', $id)->find($itemId);

        if (!$item) {
            return response()->json(['message' => 'Item não encontrado.'], 404);
        }

        $item->delete();

        return response()->json(['message' => 'Item removido.']);
    }

    /** @return array<string, mixed> */
    private function validarItem(Request $request, int $veiculoId, ?int $ignorarId): array
    {
        $parcial = $ignorarId !== null;

        return $request->validate([
            'nome' => [
                $parcial ? 'sometimes' : 'required', 'string', 'max:80',
                Rule::unique('veiculo_inventario_itens', 'nome')->where('veiculo_conta_id', $veiculoId)->ignore($ignorarId),
            ],
            'quantidade' => ['sometimes', 'numeric', 'min:0', 'max:99999999'],
            'unidade' => ['sometimes', 'nullable', 'string', 'max:10'],
        ], [
            'nome.unique' => 'Este item já está no inventário do veículo.',
        ]);
    }

    /** @return array<string, mixed> */
    private function ficha(VeiculoConta $veiculo): array
    {
        return [
            'veiculo_id' => $veiculo->id,
            'motorista_id' => $veiculo->motorista_id,
            'motorista' => $veiculo->motorista?->nome,
            'manual_revisoes' => $veiculo->manual_revisoes,
            'inventario' => VeiculoInventarioItem::where('veiculo_conta_id', $veiculo->id)->orderBy('id')->get()
                ->map(fn (VeiculoInventarioItem $i) => self::formatarItem($i))->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function formatarItem(VeiculoInventarioItem $item): array
    {
        return [
            'id' => $item->id,
            'nome' => $item->nome,
            'quantidade' => (float) $item->quantidade,
            'unidade' => $item->unidade,
        ];
    }

    private function naoEncontrado(): JsonResponse
    {
        return response()->json(['message' => 'Veículo não encontrado.'], 404);
    }
}
