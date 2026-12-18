<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Perfil estética (rotas /estetica, middleware perfil:estetica).
 * Espelha routes/api.php; depois de mudar, rode `php artisan l5-swagger:generate`.
 */
class EsteticaEndpoints
{
    #[OA\Get(
        path: '/estetica/atendimentos',
        summary: 'Lista atendimentos do pátio (até 300, por ordem de entrada)',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'etapa', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['entrada', 'atendimento', 'entrega', 'entregue'])),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function atendimentos(): void {}

    #[OA\Post(
        path: '/estetica/atendimentos',
        summary: 'Registra a entrada de um carro (check-in)',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['placa'], properties: [
            new OA\Property(property: 'placa', type: 'string', maxLength: 10),
            new OA\Property(property: 'modelo', type: 'string', maxLength: 120, nullable: true),
            new OA\Property(property: 'cliente_nome', type: 'string', maxLength: 120, nullable: true),
            new OA\Property(property: 'cliente_telefone', type: 'string', maxLength: 30, nullable: true),
            new OA\Property(property: 'servicos', type: 'array', items: new OA\Items(type: 'integer'), nullable: true),
            new OA\Property(property: 'pacote_id', type: 'integer', nullable: true),
            new OA\Property(property: 'previsao_entrega', type: 'string', format: 'date-time', nullable: true),
            new OA\Property(property: 'observacoes', type: 'string', maxLength: 2000, nullable: true),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarAtendimento(): void {}

    #[OA\Get(
        path: '/estetica/atendimentos/{id}',
        summary: 'Detalhe do atendimento, com serviços e fotos',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function atendimento(): void {}

    #[OA\Put(
        path: '/estetica/atendimentos/{id}',
        summary: 'Atualiza valor, pagamento, previsão e dados do cliente (campos parciais)',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'valor', type: 'number', minimum: 0),
            new OA\Property(property: 'forma_pagamento', type: 'string', enum: ['pix', 'cartao', 'dinheiro', 'boleto'], nullable: true),
            new OA\Property(property: 'pago', type: 'boolean'),
            new OA\Property(property: 'previsao_entrega', type: 'string', format: 'date-time', nullable: true),
            new OA\Property(property: 'cliente_nome', type: 'string', maxLength: 120, nullable: true),
            new OA\Property(property: 'cliente_telefone', type: 'string', maxLength: 30, nullable: true),
            new OA\Property(property: 'observacoes', type: 'string', maxLength: 2000, nullable: true),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarAtendimento(): void {}

    #[OA\Delete(
        path: '/estetica/atendimentos/{id}',
        summary: 'Remove o atendimento',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Removido'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerAtendimento(): void {}

    #[OA\Post(
        path: '/estetica/atendimentos/{id}/avancar',
        summary: 'Avança para a próxima etapa (entrada → atendimento → entrega → entregue)',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(response: 422, description: 'Carro já entregue, ou falta a foto de checkout para entregar', content: new OA\JsonContent(ref: '#/components/schemas/Erro')),
        ],
    )]
    public function avancarAtendimento(): void {}

    #[OA\Post(
        path: '/estetica/atendimentos/{id}/fotos',
        summary: 'Envia foto do carro no check-in ou no check-out',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(required: ['momento', 'foto'], properties: [
            new OA\Property(property: 'momento', type: 'string', enum: ['checkin', 'checkout']),
            new OA\Property(property: 'foto', type: 'string', format: 'binary', description: 'jpg, png ou webp, até 8 MB'),
        ]))),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
            new OA\Response(response: 429, description: 'Muitas requisições (60 por minuto)'),
        ],
    )]
    public function enviarFoto(): void {}

    #[OA\Get(
        path: '/estetica/fotos/{foto}',
        summary: 'Serve a foto por URL assinada e temporária (a API devolve a URL pronta)',
        tags: ['Estética'],
        parameters: [
            new OA\Parameter(name: 'foto', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'expires', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'signature', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'A imagem', content: new OA\MediaType(mediaType: 'image/*')),
            new OA\Response(response: 403, description: 'Assinatura inválida ou expirada'),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function mostrarFoto(): void {}

    #[OA\Get(
        path: '/estetica/financeiro',
        summary: 'Resumo financeiro dos atendimentos',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function financeiro(): void {}

    #[OA\Get(
        path: '/estetica/pacotes',
        summary: 'Lista pacotes de serviços',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
        ],
    )]
    public function pacotes(): void {}

    #[OA\Post(
        path: '/estetica/pacotes',
        summary: 'Cria pacote de serviços',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['nome', 'preco', 'servicos'], properties: [
            new OA\Property(property: 'nome', type: 'string', maxLength: 120),
            new OA\Property(property: 'preco', type: 'number', minimum: 0),
            new OA\Property(property: 'servicos', type: 'array', minItems: 1, items: new OA\Items(type: 'integer')),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarPacote(): void {}

    #[OA\Delete(
        path: '/estetica/pacotes/{id}',
        summary: 'Remove pacote',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Removido'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerPacote(): void {}

    #[OA\Get(
        path: '/estetica/placas/{placa}',
        summary: 'Histórico de atendimentos de uma placa',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'placa', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
        ],
    )]
    public function historicoPlaca(): void {}

    #[OA\Get(
        path: '/estetica/servicos',
        summary: 'Lista o catálogo de serviços',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
        ],
    )]
    public function servicos(): void {}

    #[OA\Post(
        path: '/estetica/servicos',
        summary: 'Cria serviço no catálogo',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['nome', 'preco'], properties: [
            new OA\Property(property: 'nome', type: 'string', maxLength: 120),
            new OA\Property(property: 'preco', type: 'number', minimum: 0),
            new OA\Property(property: 'dias_previstos', type: 'integer', minimum: 0, maximum: 365, nullable: true),
            new OA\Property(property: 'ativo', type: 'boolean'),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarServico(): void {}

    #[OA\Put(
        path: '/estetica/servicos/{id}',
        summary: 'Atualiza serviço do catálogo (campos parciais)',
        tags: ['Estética'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'nome', type: 'string', maxLength: 120),
            new OA\Property(property: 'preco', type: 'number', minimum: 0),
            new OA\Property(property: 'dias_previstos', type: 'integer', minimum: 0, maximum: 365, nullable: true),
            new OA\Property(property: 'ativo', type: 'boolean'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarServico(): void {}
}
