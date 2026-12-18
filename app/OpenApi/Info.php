<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'MyCar API',
    description: 'API do MyCar (oficina, pessoa, frota e estética). No navegador, a sessão vai no cookie HttpOnly mycar_sessao gravado por POST /login; outros clientes mandam o mesmo token no cabeçalho Authorization: Bearer. Toda resposta traz X-Request-Id.',
)]
#[OA\Server(url: '/api', description: 'API')]
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer', description: 'Token da sessão; no navegador ele vai no cookie mycar_sessao')]
#[OA\Schema(schema: 'Erro', properties: [new OA\Property(property: 'message', type: 'string')])]
#[OA\Schema(
    schema: 'ErroValidacao',
    properties: [
        new OA\Property(property: 'message', type: 'string'),
        new OA\Property(property: 'errors', type: 'object', additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string'))),
    ],
)]
class Info {}
