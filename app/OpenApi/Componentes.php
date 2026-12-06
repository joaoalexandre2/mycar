<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Peças reaproveitadas pela documentação: o parâmetro {id} e as respostas de
 * erro que quase todo endpoint autenticado devolve. Use com ref, por exemplo
 * new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401).
 */
#[OA\Parameter(parameter: 'Id', name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
#[OA\Response(response: 'NaoAutenticado', description: 'Sem sessão válida (cookie mycar_sessao ou Bearer)', content: new OA\JsonContent(ref: '#/components/schemas/Erro'))]
#[OA\Response(response: 'SemPermissao', description: 'Perfil, papel ou permissão não permite', content: new OA\JsonContent(ref: '#/components/schemas/Erro'))]
#[OA\Response(response: 'NaoEncontrado', description: 'Não existe ou é de outra conta', content: new OA\JsonContent(ref: '#/components/schemas/Erro'))]
#[OA\Response(response: 'Validacao', description: 'Erro de validação', content: new OA\JsonContent(ref: '#/components/schemas/ErroValidacao'))]
#[OA\Parameter(parameter: 'TipoRelatorio', name: 'tipo', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['utilizacao', 'quilometragem', 'abastecimentos', 'consumo', 'despesas', 'custos_veiculo', 'custos_motorista', 'manutencoes', 'multas', 'vencimentos', 'ocorrencias', 'centros']))]
#[OA\RequestBody(request: 'DespesaAvulsa', required: true, content: new OA\JsonContent(required: ['categoria_id', 'data', 'valor'], properties: [
    new OA\Property(property: 'categoria_id', type: 'integer', description: 'Categoria ativa da conta'),
    new OA\Property(property: 'veiculo_conta_id', type: 'integer', nullable: true),
    new OA\Property(property: 'motorista_id', type: 'integer', nullable: true),
    new OA\Property(property: 'centro_custo_id', type: 'integer', nullable: true),
    new OA\Property(property: 'data', type: 'string', format: 'date'),
    new OA\Property(property: 'valor', type: 'number', exclusiveMinimum: 0),
    new OA\Property(property: 'descricao', type: 'string', maxLength: 160, nullable: true),
    new OA\Property(property: 'comprovante', type: 'string', maxLength: 80, nullable: true),
]))]
#[OA\RequestBody(request: 'MotivoTrocaCentro', required: true, content: new OA\JsonContent(required: ['nome'], properties: [
    new OA\Property(property: 'nome', type: 'string', maxLength: 120, description: 'Único na conta'),
    new OA\Property(property: 'ativo', type: 'boolean'),
]))]
#[OA\RequestBody(request: 'ChecklistModelo', required: true, content: new OA\JsonContent(required: ['nome', 'momento', 'itens'], properties: [
    new OA\Property(property: 'nome', type: 'string', maxLength: 80, description: 'Único na conta'),
    new OA\Property(property: 'momento', type: 'string', enum: ['saida', 'devolucao', 'ambos']),
    new OA\Property(property: 'ativo', type: 'boolean'),
    new OA\Property(property: 'itens', type: 'array', minItems: 1, maxItems: 60, items: new OA\Items(required: ['rotulo'], properties: [
        new OA\Property(property: 'rotulo', type: 'string', maxLength: 80),
        new OA\Property(property: 'obrigatorio', type: 'boolean'),
        new OA\Property(property: 'chave', type: 'string', maxLength: 40, pattern: '^[a-z0-9-]+$', nullable: true),
    ])),
]))]
#[OA\RequestBody(request: 'Multa', required: true, description: 'Na criação, veiculo_conta_id, data_hora e descricao são obrigatórios; na edição, todos são opcionais', content: new OA\JsonContent(properties: [
    new OA\Property(property: 'veiculo_conta_id', type: 'integer'),
    new OA\Property(property: 'data_hora', type: 'string', format: 'date-time'),
    new OA\Property(property: 'descricao', type: 'string', maxLength: 160),
    new OA\Property(property: 'valor', type: 'number', minimum: 0, nullable: true),
    new OA\Property(property: 'pontos', type: 'integer', minimum: 0, maximum: 40, nullable: true),
    new OA\Property(property: 'situacao', type: 'string', enum: ['aberta', 'paga', 'recorrida']),
    new OA\Property(property: 'motorista_id', type: 'integer', nullable: true),
    new OA\Property(property: 'uso_veiculo_id', type: 'integer', nullable: true),
    new OA\Property(property: 'observacoes', type: 'string', maxLength: 1000, nullable: true),
]))]
#[OA\RequestBody(request: 'Ocorrencia', required: true, content: new OA\JsonContent(required: ['veiculo_conta_id', 'tipo', 'data_hora', 'descricao'], properties: [
    new OA\Property(property: 'veiculo_conta_id', type: 'integer'),
    new OA\Property(property: 'tipo', type: 'string', enum: ['acidente', 'avaria', 'dano', 'mecanico', 'uso']),
    new OA\Property(property: 'data_hora', type: 'string', format: 'date-time'),
    new OA\Property(property: 'local', type: 'string', maxLength: 160, nullable: true),
    new OA\Property(property: 'descricao', type: 'string', minLength: 3, maxLength: 2000),
    new OA\Property(property: 'uso_veiculo_id', type: 'integer', nullable: true),
    new OA\Property(property: 'motorista_id', type: 'integer', nullable: true),
    new OA\Property(property: 'prejuizo_estimado', type: 'number', minimum: 0, nullable: true),
    new OA\Property(property: 'valor_gasto', type: 'number', minimum: 0, nullable: true),
    new OA\Property(property: 'status', type: 'string', enum: ['aberta', 'em_analise', 'aguardando_orcamento', 'em_reparo', 'concluida', 'cancelada']),
]))]
class Componentes {}
