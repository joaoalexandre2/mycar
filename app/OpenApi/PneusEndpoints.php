<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Pneus (cadastro, montagem, rodízio, desmontagem, recapagem e medições). Espelha
 * routes/api.php; depois de mudar, rode `php artisan l5-swagger:generate`.
 */
class PneusEndpoints
{
    #[OA\Get(
        path: '/conta/pneus',
        summary: 'Lista pneus (filtros: situação, veículo)',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function lista(): void {}

    #[OA\Post(
        path: '/conta/pneus',
        summary: 'Cadastra pneu no estoque (só administrador e gestor)',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criar(): void {}

    #[OA\Get(
        path: '/conta/pneus/{id}',
        summary: 'Mostra o pneu com histórico e medições',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function mostrar(): void {}

    #[OA\Put(
        path: '/conta/pneus/{id}',
        summary: 'Atualiza os dados do pneu (só administrador e gestor)',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizar(): void {}

    #[OA\Post(
        path: '/conta/pneus/{id}/montar',
        summary: 'Monta um pneu do estoque numa posição do veículo',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function montar(): void {}

    #[OA\Post(
        path: '/conta/pneus/{id}/rodizio',
        summary: 'Troca a posição do pneu (troca com o que ocupa a posição)',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function rodizio(): void {}

    #[OA\Post(
        path: '/conta/pneus/{id}/desmontar',
        summary: 'Desmonta o pneu para estoque, recapagem ou sucata',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function desmontar(): void {}

    #[OA\Post(
        path: '/conta/pneus/{id}/retorno-recapagem',
        summary: 'Registra a volta do pneu da recapagem',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function retornoDaRecapagem(): void {}

    #[OA\Post(
        path: '/conta/pneus/{id}/medicoes',
        summary: 'Registra medição de sulco e/ou pressão',
        tags: ['Pneus'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function medir(): void {}
}
