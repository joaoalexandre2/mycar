<?php

namespace App\Http\Controllers;

use App\Models\RefrigeracaoPlanoPreventivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RefrigeracaoPlanoPreventivoController extends Controller
{
    public function index(): JsonResponse
    {
        $planos = RefrigeracaoPlanoPreventivo::with('modelo:id,nome')
            ->orderBy('nome')
            ->get()
            ->map(fn (RefrigeracaoPlanoPreventivo $p) => $this->formatar($p));

        return response()->json($planos);
    }

    public function store(Request $request): JsonResponse
    {
        $dados = $this->validar($request, null);

        // Sem intervalo, o plano não calcula nada: a regra "pelo menos um" vale na criação e na edição.
        if ($recusa = $this->semIntervalo($dados)) {
            return $recusa;
        }

        // Os padrões vêm do banco, mas o Eloquent não os conhece na resposta: definimos aqui.
        $plano = RefrigeracaoPlanoPreventivo::create($dados + [
            'ativo' => true,
            'antecedencia_dias' => 15,
            'antecedencia_horas' => 100,
        ]);

        return response()->json($this->formatar($plano->load('modelo:id,nome')), 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $plano = RefrigeracaoPlanoPreventivo::find($id);

        if (!$plano) {
            return response()->json(['message' => 'Plano não encontrado.'], 404);
        }

        $dados = $this->validar($request, $plano->id);

        // Na edição, vale o que ficar depois de aplicar a mudança sobre o plano atual.
        $final = array_merge($plano->only(['intervalo_dias', 'intervalo_horas']), $dados);

        if ($recusa = $this->semIntervalo($final)) {
            return $recusa;
        }

        $plano->update($dados);

        return response()->json($this->formatar($plano->fresh('modelo:id,nome')));
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?int $ignorarId): array
    {
        $conta = app('conta.atual');
        $edicao = $ignorarId !== null;
        $obrigatorio = $edicao ? 'sometimes' : 'required';

        return $request->validate([
            'nome' => [
                $obrigatorio, 'string', 'max:80',
                Rule::unique('refrigeracao_planos_preventivos', 'nome')->where('conta_id', $conta)->ignore($ignorarId),
            ],
            'modelo_id' => ['nullable', 'integer', Rule::exists('refrigeracao_modelos', 'id')->where('conta_id', $conta)],
            'intervalo_dias' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'intervalo_horas' => ['nullable', 'integer', 'min:1', 'max:9999999'],
            'antecedencia_dias' => ['sometimes', 'integer', 'min:0', 'max:365'],
            'antecedencia_horas' => ['sometimes', 'integer', 'min:0', 'max:99999'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'ativo' => ['sometimes', 'boolean'],
        ], [
            'nome.unique' => 'Já existe um plano com este nome.',
            'modelo_id.exists' => 'Modelo não encontrado.',
        ]);
    }

    /** @param  array<string, mixed>  $dados */
    private function semIntervalo(array $dados): ?JsonResponse
    {
        if (($dados['intervalo_dias'] ?? null) !== null || ($dados['intervalo_horas'] ?? null) !== null) {
            return null;
        }

        $mensagem = 'Informe um intervalo em dias, em horas, ou nos dois.';

        return response()->json([
            'message' => $mensagem,
            'errors' => ['intervalo_dias' => [$mensagem]],
        ], 422);
    }

    /** @return array<string, mixed> */
    private function formatar(RefrigeracaoPlanoPreventivo $p): array
    {
        return [
            'id' => $p->id,
            'nome' => $p->nome,
            'descricao' => $p->descricao,
            'modelo_id' => $p->modelo_id,
            'modelo' => $p->modelo?->nome,
            'intervalo_dias' => $p->intervalo_dias,
            'intervalo_horas' => $p->intervalo_horas,
            'antecedencia_dias' => $p->antecedencia_dias,
            'antecedencia_horas' => $p->antecedencia_horas,
            'ativo' => $p->ativo,
        ];
    }
}
