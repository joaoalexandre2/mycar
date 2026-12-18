<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Ficha do veículo da frota: motorista atual, manual de revisões e inventário.
 * Espelha routes/api.php; depois de mudar, rode `php artisan l5-swagger:generate`.
 */
class VeiculoFichaEndpoints
{
    #[OA\Get(
        path: '/conta/veiculos/{id}/ficha',
        summary: 'Ficha do veículo: motorista atual, manual de revisões e inventário',
        tags: ['Frota - Veículos'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function verFicha(): void {}

    #[OA\Put(
        path: '/conta/veiculos/{id}/ficha',
        summary: 'Define o motorista atual e o manual de revisões (administrador e gestor)',
        tags: ['Frota - Veículos'],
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
    public function atualizarFicha(): void {}

    #[OA\Post(
        path: '/conta/veiculos/{id}/inventario',
        summary: 'Inclui item no inventário do veículo (administrador e gestor)',
        tags: ['Frota - Veículos'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarItemDoInventario(): void {}

    #[OA\Put(
        path: '/conta/veiculos/{id}/inventario/{itemId}',
        summary: 'Atualiza item do inventário do veículo (administrador e gestor)',
        tags: ['Frota - Veículos'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Id'),
            new OA\Parameter(name: 'itemId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarItemDoInventario(): void {}

    #[OA\Delete(
        path: '/conta/veiculos/{id}/inventario/{itemId}',
        summary: 'Remove item do inventário do veículo (administrador e gestor)',
        tags: ['Frota - Veículos'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Id'),
            new OA\Parameter(name: 'itemId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerItemDoInventario(): void {}
}
