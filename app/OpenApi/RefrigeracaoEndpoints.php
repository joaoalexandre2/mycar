<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Refrigeração (fabricantes, modelos, equipamentos, transferências, planos e
 * preventiva) e implementos. Espelha routes/api.php; depois de mudar, rode
 * `php artisan l5-swagger:generate`.
 */
class RefrigeracaoEndpoints
{
    // ----------------------------------------------------------------- implementos (frota)

    #[OA\Get(
        path: '/conta/implementos',
        summary: 'Lista implementos (baú, carroceria...) presos a caminhões',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function implementos(): void {}

    #[OA\Post(
        path: '/conta/implementos',
        summary: 'Cadastra implemento (só administrador e gestor; vinculado a caminhão)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarImplemento(): void {}

    #[OA\Put(
        path: '/conta/implementos/{id}',
        summary: 'Atualiza implemento (só administrador e gestor)',
        tags: ['Frota - Cadastros'],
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
    public function atualizarImplemento(): void {}

    #[OA\Delete(
        path: '/conta/implementos/{id}',
        summary: 'Remove implemento (só administrador e gestor)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 204, description: 'Removido'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerImplemento(): void {}

    // ----------------------------------------------------------------- refrigeração: cadastros

    #[OA\Get(
        path: '/conta/refrigeracao/fabricantes',
        summary: 'Lista fabricantes de refrigeração',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function refrigeracaoFabricantes(): void {}

    #[OA\Post(
        path: '/conta/refrigeracao/fabricantes',
        summary: 'Cadastra fabricante (administrador e gestor)',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoCriarFabricante(): void {}

    #[OA\Put(
        path: '/conta/refrigeracao/fabricantes/{id}',
        summary: 'Atualiza fabricante (administrador e gestor)',
        tags: ['Refrigeração'],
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
    public function refrigeracaoAtualizarFabricante(): void {}

    #[OA\Get(
        path: '/conta/refrigeracao/modelos',
        summary: 'Lista modelos de equipamento de refrigeração',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function refrigeracaoModelos(): void {}

    #[OA\Post(
        path: '/conta/refrigeracao/modelos',
        summary: 'Cadastra modelo (administrador e gestor)',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoCriarModelo(): void {}

    #[OA\Put(
        path: '/conta/refrigeracao/modelos/{id}',
        summary: 'Atualiza modelo (administrador e gestor)',
        tags: ['Refrigeração'],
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
    public function refrigeracaoAtualizarModelo(): void {}

    // ----------------------------------------------------------------- refrigeração: equipamentos

    #[OA\Get(
        path: '/conta/refrigeracao/equipamentos',
        summary: 'Lista equipamentos de refrigeração',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function refrigeracaoEquipamentos(): void {}

    #[OA\Get(
        path: '/conta/refrigeracao/equipamentos/{id}',
        summary: 'Detalha equipamento, com histórico de transferências',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function refrigeracaoEquipamento(): void {}

    #[OA\Post(
        path: '/conta/refrigeracao/equipamentos',
        summary: 'Cadastra equipamento (administrador e gestor)',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoCriarEquipamento(): void {}

    #[OA\Put(
        path: '/conta/refrigeracao/equipamentos/{id}',
        summary: 'Atualiza equipamento (administrador e gestor; horímetro não pode diminuir)',
        tags: ['Refrigeração'],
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
    public function refrigeracaoAtualizarEquipamento(): void {}

    #[OA\Post(
        path: '/conta/refrigeracao/equipamentos/{id}/transferir',
        summary: 'Transfere equipamento para outro veículo ou para o estoque (administrador e gestor)',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Transferido'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoTransferir(): void {}

    // ----------------------------------------------------------------- refrigeração: preventiva

    #[OA\Get(
        path: '/conta/refrigeracao/planos',
        summary: 'Lista planos de manutenção preventiva',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function refrigeracaoPlanos(): void {}

    #[OA\Post(
        path: '/conta/refrigeracao/planos',
        summary: 'Cadastra plano preventivo: exige intervalo em dias, em horas, ou nos dois (administrador e gestor)',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoCriarPlano(): void {}

    #[OA\Put(
        path: '/conta/refrigeracao/planos/{id}',
        summary: 'Atualiza plano preventivo (administrador e gestor); não pode ficar sem intervalo',
        tags: ['Refrigeração'],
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
    public function refrigeracaoAtualizarPlano(): void {}

    #[OA\Get(
        path: '/conta/refrigeracao/preventivas',
        summary: 'Status da preventiva por equipamento e plano aplicável (em dia, vence em breve, vencida, sem base)',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'situacao', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['vencida', 'vence_em_breve', 'em_dia', 'sem_base'])),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoPreventivas(): void {}

    #[OA\Post(
        path: '/conta/refrigeracao/equipamentos/{id}/execucoes',
        summary: 'Registra execução de preventiva e recalcula o próximo vencimento (administrador e gestor)',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 201, description: 'Registrada, com a linha de status recalculada'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoRegistrarExecucao(): void {}

    #[OA\Put(
        path: '/conta/refrigeracao/equipamentos/{id}/execucoes/{execucaoId}',
        summary: 'Corrige uma revisão registrada (administrador e gestor); o horímetro do equipamento só sobe',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Id'),
            new OA\Parameter(name: 'execucaoId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoAtualizarExecucao(): void {}

    #[OA\Post(
        path: '/conta/refrigeracao/equipamentos/{id}/corretivas',
        summary: 'Registra manutenção corretiva do equipamento (administrador e gestor)',
        tags: ['Refrigeração'],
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
    public function refrigeracaoCriarCorretiva(): void {}

    #[OA\Put(
        path: '/conta/refrigeracao/equipamentos/{id}/corretivas/{corretivaId}',
        summary: 'Atualiza manutenção corretiva (administrador e gestor)',
        tags: ['Refrigeração'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/Id'),
            new OA\Parameter(name: 'corretivaId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function refrigeracaoAtualizarCorretiva(): void {}

    #[OA\Post(
        path: '/conta/refrigeracao/equipamentos/{id}/estoque',
        summary: 'Inclui item no inventário do equipamento (administrador e gestor)',
        tags: ['Refrigeração'],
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
    public function refrigeracaoCriarItemDeEstoque(): void {}

    #[OA\Put(
        path: '/conta/refrigeracao/equipamentos/{id}/estoque/{itemId}',
        summary: 'Atualiza item do inventário, como a quantidade (administrador e gestor)',
        tags: ['Refrigeração'],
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
    public function refrigeracaoAtualizarItemDeEstoque(): void {}
}
