<?php

namespace App\Http\Controllers;

use App\Models\RefrigeracaoModelo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RefrigeracaoModeloController extends Controller
{
    public function index(): JsonResponse
    {
        $modelos = RefrigeracaoModelo::with('fabricante:id,nome')
            ->orderBy('nome')
            ->get()
            ->map(fn (RefrigeracaoModelo $m) => [
                'id' => $m->id,
                'nome' => $m->nome,
                'fabricante_id' => $m->fabricante_id,
                'fabricante' => $m->fabricante?->nome,
            ]);

        return response()->json($modelos);
    }

    public function store(Request $request): JsonResponse
    {
        $modelo = RefrigeracaoModelo::create($this->validar($request));

        return response()->json($this->formatar($modelo->load('fabricante')), 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $modelo = RefrigeracaoModelo::find($id);

        if (!$modelo) {
            return response()->json(['message' => 'Modelo não encontrado.'], 404);
        }

        $modelo->update($this->validar($request, $modelo->id));

        return response()->json($this->formatar($modelo->fresh()->load('fabricante')));
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?int $ignorarId = null): array
    {
        $conta = app('conta.atual');

        $dados = $request->validate([
            'fabricante_id' => ['required', 'integer', Rule::exists('refrigeracao_fabricantes', 'id')->where('conta_id', $conta)],
            'nome' => ['required', 'string', 'max:80'],
        ], [
            'fabricante_id.exists' => 'Fabricante não encontrado.',
        ]);

        $request->validate([
            'nome' => [
                Rule::unique('refrigeracao_modelos', 'nome')
                    ->where('conta_id', $conta)
                    ->where('fabricante_id', $dados['fabricante_id'])
                    ->ignore($ignorarId),
            ],
        ], ['nome.unique' => 'Esse modelo já existe para este fabricante.']);

        return $dados;
    }

    /** @return array<string, mixed> */
    private function formatar(RefrigeracaoModelo $modelo): array
    {
        return [
            'id' => $modelo->id,
            'nome' => $modelo->nome,
            'fabricante_id' => $modelo->fabricante_id,
            'fabricante' => $modelo->fabricante?->nome,
        ];
    }
}
