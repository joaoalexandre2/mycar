<?php

namespace App\Http\Controllers;

use App\Models\RefrigeracaoFabricante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RefrigeracaoFabricanteController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(RefrigeracaoFabricante::orderBy('nome')->get(['id', 'nome']));
    }

    public function store(Request $request): JsonResponse
    {
        $fabricante = RefrigeracaoFabricante::create($this->validar($request));

        return response()->json(['id' => $fabricante->id, 'nome' => $fabricante->nome], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $fabricante = RefrigeracaoFabricante::find($id);

        if (!$fabricante) {
            return response()->json(['message' => 'Fabricante não encontrado.'], 404);
        }

        $fabricante->update($this->validar($request, $fabricante->id));

        return response()->json(['id' => $fabricante->id, 'nome' => $fabricante->nome]);
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?int $ignorarId = null): array
    {
        return $request->validate([
            'nome' => [
                'required', 'string', 'max:80',
                Rule::unique('refrigeracao_fabricantes', 'nome')->where('conta_id', app('conta.atual'))->ignore($ignorarId),
            ],
        ], [
            'nome.unique' => 'Já existe um fabricante com esse nome.',
        ]);
    }
}
