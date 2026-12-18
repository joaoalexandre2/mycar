<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Rotas sem sessão: o healthcheck e os arquivos servidos por URL assinada e
 * temporária (a própria API devolve a URL pronta). Espelha routes/api.php;
 * depois de mudar, rode `php artisan l5-swagger:generate`.
 */
class PublicoEndpoints
{
    #[OA\Get(
        path: '/health',
        summary: 'Healthcheck: a aplicação responde e o banco está acessível (usado pelo deploy)',
        tags: ['Operação'],
        responses: [
            new OA\Response(response: 200, description: 'Tudo certo', content: new OA\JsonContent(properties: [new OA\Property(property: 'status', type: 'string', example: 'ok')])),
            new OA\Response(response: 503, description: 'Banco inacessível', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'status', type: 'string', example: 'erro'),
                new OA\Property(property: 'motivo', type: 'string', example: 'banco'),
            ])),
        ],
    )]
    public function health(): void {}

    #[OA\Get(
        path: '/abastecimentos/{abastecimento}/{tipo}',
        summary: 'Foto do comprovante ou do hodômetro do abastecimento (URL assinada)',
        tags: ['Mídia'],
        parameters: [
            new OA\Parameter(name: 'abastecimento', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'tipo', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['comprovante', 'hodometro'])),
            new OA\Parameter(name: 'expires', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'signature', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'A imagem', content: new OA\MediaType(mediaType: 'image/*')),
            new OA\Response(response: 403, description: 'Assinatura inválida ou expirada'),
            new OA\Response(response: 404, description: 'Não encontrado'),
        ],
    )]
    public function fotoAbastecimento(): void {}

    #[OA\Get(
        path: '/ocorrencias/fotos/{foto}',
        summary: 'Foto de ocorrência (URL assinada)',
        tags: ['Mídia'],
        parameters: [
            new OA\Parameter(name: 'foto', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'expires', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'signature', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'A imagem', content: new OA\MediaType(mediaType: 'image/*')),
            new OA\Response(response: 403, description: 'Assinatura inválida ou expirada'),
            new OA\Response(response: 404, description: 'Não encontrado'),
        ],
    )]
    public function fotoOcorrencia(): void {}

    #[OA\Get(
        path: '/servicos/anexos/{anexo}',
        summary: 'Anexo de serviço: nota em PDF ou foto (URL assinada)',
        tags: ['Mídia'],
        parameters: [
            new OA\Parameter(name: 'anexo', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'expires', in: 'query', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'signature', in: 'query', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'O arquivo', content: new OA\MediaType(mediaType: 'application/octet-stream')),
            new OA\Response(response: 403, description: 'Assinatura inválida ou expirada'),
            new OA\Response(response: 404, description: 'Não encontrado'),
        ],
    )]
    public function anexoServico(): void {}
}
