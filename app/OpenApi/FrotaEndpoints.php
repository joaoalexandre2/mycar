<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Rotas de /conta que faltavam no contrato: frota (despesas, checklists,
 * multas, ocorrências, pessoas, relatórios, painel, QR, hodômetro) e serviços
 * dos perfis pessoa e frota. Espelha routes/api.php; depois de mudar, rode
 * `php artisan l5-swagger:generate`.
 */
class FrotaEndpoints
{
    // ----------------------------------------------------------------- despesas avulsas (pessoa e frota)

    #[OA\Get(
        path: '/conta/despesas/avulsas',
        summary: 'Lista despesas avulsas',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'de', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'ate', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'veiculo_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'categoria_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'motorista_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'centro_custo_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function despesas(): void {}

    #[OA\Post(
        path: '/conta/despesas/avulsas',
        summary: 'Registra despesa avulsa',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/DespesaAvulsa'),
        responses: [
            new OA\Response(response: 201, description: 'Criada'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarDespesa(): void {}

    #[OA\Put(
        path: '/conta/despesas/avulsas/{id}',
        summary: 'Atualiza despesa avulsa',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/DespesaAvulsa'),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarDespesa(): void {}

    #[OA\Delete(
        path: '/conta/despesas/avulsas/{id}',
        summary: 'Remove despesa avulsa',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 204, description: 'Removida'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerDespesa(): void {}

    #[OA\Get(
        path: '/conta/despesas/categorias',
        summary: 'Lista categorias de despesa',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function categorias(): void {}

    #[OA\Post(
        path: '/conta/despesas/categorias',
        summary: 'Cria categoria de despesa (nome único na conta)',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['nome'], properties: [
            new OA\Property(property: 'nome', type: 'string', maxLength: 60),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Criada'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarCategoria(): void {}

    #[OA\Put(
        path: '/conta/despesas/categorias/{id}',
        summary: 'Renomeia ou ativa/desativa categoria',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'nome', type: 'string', maxLength: 60),
            new OA\Property(property: 'ativo', type: 'boolean'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarCategoria(): void {}

    // ----------------------------------------------------------------- serviços (pessoa e frota)

    #[OA\Put(
        path: '/conta/servicos/{id}',
        summary: 'Atualiza serviço (manutenção) do veículo',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['veiculo_conta_id', 'tipo', 'realizado_em'], properties: [
            new OA\Property(property: 'veiculo_conta_id', type: 'integer'),
            new OA\Property(property: 'tipo', type: 'string', description: 'Uma das chaves de config/servicos.php'),
            new OA\Property(property: 'titulo', type: 'string', maxLength: 80, nullable: true, description: 'Obrigatório quando tipo = outro'),
            new OA\Property(property: 'realizado_em', type: 'string', format: 'date', description: 'Hoje ou antes'),
            new OA\Property(property: 'km', type: 'integer', minimum: 0, nullable: true),
            new OA\Property(property: 'valor', type: 'number', minimum: 0, nullable: true),
            new OA\Property(property: 'valor_pecas', type: 'number', minimum: 0, nullable: true),
            new OA\Property(property: 'valor_mao_obra', type: 'number', minimum: 0, nullable: true),
            new OA\Property(property: 'natureza', type: 'string', nullable: true),
            new OA\Property(property: 'oficina', type: 'string', maxLength: 80, nullable: true),
            new OA\Property(property: 'pecas', type: 'array', maxItems: 50, nullable: true, items: new OA\Items(required: ['descricao', 'quantidade', 'valor_unitario'], properties: [
                new OA\Property(property: 'descricao', type: 'string', maxLength: 120),
                new OA\Property(property: 'quantidade', type: 'number'),
                new OA\Property(property: 'valor_unitario', type: 'number', minimum: 0),
            ])),
            new OA\Property(property: 'observacoes', type: 'string', maxLength: 255, nullable: true),
            new OA\Property(property: 'intervalo_meses', type: 'integer', minimum: 1, maximum: 120, nullable: true),
            new OA\Property(property: 'intervalo_km', type: 'integer', minimum: 100, maximum: 1000000, nullable: true),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarServico(): void {}

    #[OA\Post(
        path: '/conta/servicos/{id}/anexos',
        summary: 'Anexa nota ou foto ao serviço',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(required: ['arquivo'], properties: [
            new OA\Property(property: 'arquivo', type: 'string', format: 'binary', description: 'pdf, jpg, png ou webp, até 8 MB'),
        ]))),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function anexarServico(): void {}

    #[OA\Delete(
        path: '/conta/servicos/anexos/{anexo}',
        summary: 'Remove anexo de serviço',
        tags: ['Conta (pessoa/frota)'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'anexo', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Removido; devolve a lista de serviços'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerAnexoServico(): void {}

    // ----------------------------------------------------------------- pessoas e acessos da frota

    #[OA\Get(
        path: '/conta/pessoas',
        summary: 'Lista as pessoas com acesso à frota (só administrador)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function pessoas(): void {}

    #[OA\Post(
        path: '/conta/pessoas',
        summary: 'Convida pessoa (administrador ou gestor) por e-mail',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['nome', 'email', 'papel'], properties: [
            new OA\Property(property: 'nome', type: 'string', maxLength: 255),
            new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255),
            new OA\Property(property: 'papel', type: 'string', enum: ['administrador', 'gestor']),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Criada e convite enviado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(response: 422, description: 'Validação, ou e-mail já cadastrado', content: new OA\JsonContent(ref: '#/components/schemas/ErroValidacao')),
            new OA\Response(response: 429, description: 'Muitas requisições (10 por minuto)'),
        ],
    )]
    public function convidarPessoa(): void {}

    #[OA\Post(
        path: '/conta/pessoas/{id}/convite',
        summary: 'Reenvia o convite',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Convite reenviado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(response: 429, description: 'Muitas requisições (20 por minuto)'),
        ],
    )]
    public function reenviarConvite(): void {}

    #[OA\Put(
        path: '/conta/pessoas/{id}/papel',
        summary: 'Troca o papel da pessoa (não vale para o próprio usuário)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['papel'], properties: [
            new OA\Property(property: 'papel', type: 'string', enum: ['administrador', 'gestor', 'motorista']),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function papelPessoa(): void {}

    #[OA\Post(
        path: '/conta/pessoas/{id}/motorista',
        summary: 'Liga o login a um motorista: um já cadastrado (motorista_id) ou um novo (centro_custo_id)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'motorista_id', type: 'integer', description: 'Informe este ou centro_custo_id, nunca os dois'),
            new OA\Property(property: 'centro_custo_id', type: 'integer', description: 'Cria o cadastro do motorista neste centro'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Ligado a motorista existente'),
            new OA\Response(response: 201, description: 'Motorista criado e ligado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(response: 422, description: 'Validação, ou motorista já ligado a outro login', content: new OA\JsonContent(ref: '#/components/schemas/ErroValidacao')),
        ],
    )]
    public function ligarMotorista(): void {}

    #[OA\Get(
        path: '/conta/acessos-frota',
        summary: 'Histórico das mudanças de acesso: papéis, grupos e convites (só administrador)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function acessosFrota(): void {}

    // ----------------------------------------------------------------- modelos de grupo e motivos

    #[OA\Get(
        path: '/conta/modelos-grupo',
        summary: 'Lista modelos de grupo de permissões',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function modelosGrupo(): void {}

    #[OA\Post(
        path: '/conta/modelos-grupo',
        summary: 'Cria modelo de grupo (nome único na conta)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['nome', 'permissoes', 'menus_liberados'], properties: [
            new OA\Property(property: 'nome', type: 'string', maxLength: 80),
            new OA\Property(property: 'descricao', type: 'string', maxLength: 255, nullable: true),
            new OA\Property(property: 'permissoes', type: 'array', items: new OA\Items(type: 'string'), description: 'Chaves de App\Support\PermissoesFrota'),
            new OA\Property(property: 'menus_liberados', type: 'array', items: new OA\Items(type: 'string')),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarModeloGrupo(): void {}

    #[OA\Delete(
        path: '/conta/modelos-grupo/{id}',
        summary: 'Remove modelo de grupo',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Removido'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerModeloGrupo(): void {}

    #[OA\Get(
        path: '/conta/motivos-troca-centro',
        summary: 'Lista motivos de troca de centro de custo',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function motivosTroca(): void {}

    #[OA\Post(
        path: '/conta/motivos-troca-centro',
        summary: 'Cria motivo de troca de centro (nome único na conta)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/MotivoTrocaCentro'),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarMotivoTroca(): void {}

    #[OA\Put(
        path: '/conta/motivos-troca-centro/{id}',
        summary: 'Atualiza motivo de troca de centro',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/MotivoTrocaCentro'),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarMotivoTroca(): void {}

    // ----------------------------------------------------------------- checklists

    #[OA\Get(
        path: '/conta/checklists/modelos',
        summary: 'Lista modelos de checklist',
        tags: ['Frota - Usos'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function modelosChecklist(): void {}

    #[OA\Post(
        path: '/conta/checklists/modelos',
        summary: 'Cria modelo de checklist',
        tags: ['Frota - Usos'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/ChecklistModelo'),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarModeloChecklist(): void {}

    #[OA\Put(
        path: '/conta/checklists/modelos/{id}',
        summary: 'Atualiza modelo de checklist',
        tags: ['Frota - Usos'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/ChecklistModelo'),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarModeloChecklist(): void {}

    #[OA\Delete(
        path: '/conta/checklists/modelos/{id}',
        summary: 'Remove modelo de checklist',
        tags: ['Frota - Usos'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 204, description: 'Removido'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerModeloChecklist(): void {}

    #[OA\Get(
        path: '/conta/usos/{id}/checklist',
        summary: 'Checklists de saída e devolução da reserva',
        tags: ['Frota - Usos'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function checklistDoUso(): void {}

    #[OA\Post(
        path: '/conta/usos/{id}/checklist',
        summary: 'Registra o checklist de saída ou de devolução (uma vez cada)',
        tags: ['Frota - Usos'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['momento', 'itens'], properties: [
            new OA\Property(property: 'momento', type: 'string', enum: ['saida', 'devolucao']),
            new OA\Property(property: 'checklist_modelo_id', type: 'integer', nullable: true),
            new OA\Property(property: 'itens', type: 'array', items: new OA\Items(required: ['item'], properties: [
                new OA\Property(property: 'item', type: 'string', maxLength: 40),
                new OA\Property(property: 'ok', type: 'boolean'),
                new OA\Property(property: 'situacao', type: 'string', enum: ['ok', 'problema', 'na']),
            ])),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Criado'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(response: 422, description: 'Validação, reserva cancelada ou checklist já feito', content: new OA\JsonContent(ref: '#/components/schemas/ErroValidacao')),
        ],
    )]
    public function registrarChecklist(): void {}

    // ----------------------------------------------------------------- multas

    #[OA\Get(
        path: '/conta/multas',
        summary: 'Lista multas (paginado)',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'veiculo_conta_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'situacao', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['aberta', 'paga', 'recorrida'])),
            new OA\Parameter(name: 'per_page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 50)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function multas(): void {}

    #[OA\Post(
        path: '/conta/multas',
        summary: 'Registra multa',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/Multa'),
        responses: [
            new OA\Response(response: 201, description: 'Criada'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarMulta(): void {}

    #[OA\Get(
        path: '/conta/multas/sugerir-responsavel',
        summary: 'Sugere o motorista e a reserva do momento da multa',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'veiculo_conta_id', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'data_hora', in: 'query', required: true, schema: new OA\Schema(type: 'string', format: 'date-time')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function sugerirResponsavel(): void {}

    #[OA\Put(
        path: '/conta/multas/{id}',
        summary: 'Atualiza multa (campos parciais)',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/Multa'),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarMulta(): void {}

    #[OA\Delete(
        path: '/conta/multas/{id}',
        summary: 'Remove multa',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Removida'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerMulta(): void {}

    // ----------------------------------------------------------------- ocorrências

    #[OA\Get(
        path: '/conta/ocorrencias',
        summary: 'Lista ocorrências e avarias',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'tipo', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['acidente', 'avaria', 'dano', 'mecanico', 'uso'])),
            new OA\Parameter(name: 'status', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['aberta', 'em_analise', 'aguardando_orcamento', 'em_reparo', 'concluida', 'cancelada'])),
            new OA\Parameter(name: 'veiculo_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'motorista_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'de', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'ate', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function ocorrencias(): void {}

    #[OA\Post(
        path: '/conta/ocorrencias',
        summary: 'Registra ocorrência (qualquer papel da frota, inclusive motorista)',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/Ocorrencia'),
        responses: [
            new OA\Response(response: 201, description: 'Criada'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function criarOcorrencia(): void {}

    #[OA\Put(
        path: '/conta/ocorrencias/{id}',
        summary: 'Atualiza ocorrência (administrador ou gestor)',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(ref: '#/components/requestBodies/Ocorrencia'),
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function atualizarOcorrencia(): void {}

    #[OA\Delete(
        path: '/conta/ocorrencias/{id}',
        summary: 'Remove ocorrência (administrador ou gestor)',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 204, description: 'Removida'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerOcorrencia(): void {}

    #[OA\Post(
        path: '/conta/ocorrencias/{id}/fotos',
        summary: 'Envia foto da ocorrência (antes ou depois do reparo)',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(required: ['momento', 'arquivo'], properties: [
            new OA\Property(property: 'momento', type: 'string', enum: ['antes', 'depois']),
            new OA\Property(property: 'arquivo', type: 'string', format: 'binary', description: 'jpg, png ou webp, até 8 MB'),
        ]))),
        responses: [
            new OA\Response(response: 201, description: 'Criada'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function enviarFotoOcorrencia(): void {}

    #[OA\Delete(
        path: '/conta/ocorrencias/fotos/{foto}',
        summary: 'Remove foto da ocorrência (administrador ou gestor)',
        tags: ['Frota - Multas e ocorrências'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'foto', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 204, description: 'Removida'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function removerFotoOcorrencia(): void {}

    // ----------------------------------------------------------------- painel, relatórios, QR e hodômetro

    #[OA\Get(
        path: '/conta/alertas',
        summary: 'Alertas da frota: CNH, checklists com problema, multas abertas e ocorrências pendentes',
        tags: ['Frota - Relatórios'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function alertas(): void {}

    #[OA\Get(
        path: '/conta/painel-frota',
        summary: 'Disponibilidade dos veículos no período',
        tags: ['Frota - Relatórios'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'de', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'ate', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function painel(): void {}

    #[OA\Get(
        path: '/conta/relatorios',
        summary: 'Lista os relatórios disponíveis',
        tags: ['Frota - Relatórios'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
        ],
    )]
    public function relatorios(): void {}

    #[OA\Get(
        path: '/conta/relatorios/{tipo}',
        summary: 'Dados de um relatório',
        tags: ['Frota - Relatórios'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/TipoRelatorio'),
            new OA\Parameter(name: 'de', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'ate', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'veiculo_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'motorista_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'centro_custo_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'categoria_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
        ],
    )]
    public function relatorio(): void {}

    #[OA\Get(
        path: '/conta/relatorios/{tipo}/csv',
        summary: 'Exporta o relatório em CSV (mesmos filtros)',
        tags: ['Frota - Relatórios'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/TipoRelatorio'),
            new OA\Parameter(name: 'de', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'ate', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'veiculo_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'motorista_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'centro_custo_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'categoria_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Arquivo CSV', content: new OA\MediaType(mediaType: 'text/csv')),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function relatorioCsv(): void {}

    #[OA\Post(
        path: '/conta/veiculos/{id}/qr',
        summary: 'Gera o QR Code do veículo na primeira vez; depois devolve o mesmo (token e url)',
        tags: ['Frota - Cadastros'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(ref: '#/components/parameters/Id')],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SemPermissao', response: 403),
            new OA\Response(ref: '#/components/responses/NaoEncontrado', response: 404),
        ],
    )]
    public function gerarQr(): void {}

    #[OA\Get(
        path: '/conta/qr/{token}',
        summary: 'Resolve o QR Code lido para o veículo da frota',
        tags: ['Frota - Usos'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'token', in: 'path', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Sucesso'),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(response: 404, description: 'QR Code não reconhecido para esta frota', content: new OA\JsonContent(ref: '#/components/schemas/Erro')),
        ],
    )]
    public function resolverQr(): void {}

    #[OA\Post(
        path: '/conta/hodometro/leitura',
        summary: 'Lê o km na foto do hodômetro (IA); a pessoa confirma ou corrige',
        tags: ['Frota - Usos'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(required: ['foto'], properties: [
            new OA\Property(property: 'foto', type: 'string', format: 'binary', description: 'Imagem até 5 MB'),
        ]))),
        responses: [
            new OA\Response(response: 200, description: 'Km lido', content: new OA\JsonContent(properties: [new OA\Property(property: 'km', type: 'integer', nullable: true)])),
            new OA\Response(ref: '#/components/responses/NaoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/Validacao', response: 422),
            new OA\Response(response: 429, description: 'Muitas requisições (20 por minuto)'),
            new OA\Response(response: 502, description: 'Não foi possível ler a foto agora', content: new OA\JsonContent(ref: '#/components/schemas/Erro')),
            new OA\Response(response: 503, description: 'Leitura automática desativada', content: new OA\JsonContent(ref: '#/components/schemas/Erro')),
        ],
    )]
    public function lerHodometro(): void {}
}
