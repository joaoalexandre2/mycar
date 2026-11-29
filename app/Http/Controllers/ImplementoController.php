<?php

namespace App\Http\Controllers;

use App\Enums\TipoVeiculo;
use App\Models\Implemento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ImplementoController extends Controller
{
    public function index(): JsonResponse
    {
        $implementos = Implemento::with('veiculo:id,placa,apelido,marca,modelo')
            ->orderBy('nome')
            ->get()
            ->map(fn (Implemento $i) => $this->formatar($i));

        return response()->json($implementos);
    }

    public function store(Request $request): JsonResponse
    {
        $implemento = Implemento::create($this->validar($request));

        return response()->json($this->formatar($implemento->load('veiculo')), 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $implemento = Implemento::find($id);

        if (!$implemento) {
            return response()->json(['message' => 'Implemento não encontrado.'], 404);
        }

        $implemento->update($this->validar($request));

        return response()->json($this->formatar($implemento->fresh()->load('veiculo')));
    }

    public function destroy($id): JsonResponse
    {
        $implemento = Implemento::find($id);

        if (!$implemento) {
            return response()->json(['message' => 'Implemento não encontrado.'], 404);
        }

        $implemento->delete();

        return response()->json(null, 204);
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        $conta = app('conta.atual');

        return $request->validate([
            // Só caminhão recebe implemento; o id precisa ser de um caminhão desta conta.
            'veiculo_conta_id' => [
                'nullable', 'integer',
                Rule::exists('veiculos_conta', 'id')
                    ->where('conta_id', $conta)
                    ->where('tipo_veiculo', TipoVeiculo::Caminhao->value),
            ],
            'nome' => ['required', 'string', 'max:80'],
            'identificacao' => ['nullable', 'string', 'max:40'],
            'ativo' => ['sometimes', 'boolean'],
        ], [
            'veiculo_conta_id.exists' => 'Caminhão não encontrado. Implementos só podem ser ligados a caminhões.',
        ]);
    }

    /** @return array<string, mixed> */
    private function formatar(Implemento $implemento): array
    {
        $veiculo = $implemento->veiculo;

        return [
            'id' => $implemento->id,
            'nome' => $implemento->nome,
            'identificacao' => $implemento->identificacao,
            'ativo' => $implemento->ativo,
            'veiculo_conta_id' => $implemento->veiculo_conta_id,
            'caminhao' => $veiculo ? trim($veiculo->apelido ?: "{$veiculo->marca} {$veiculo->modelo}") . " ({$veiculo->placa})" : null,
        ];
    }
}
