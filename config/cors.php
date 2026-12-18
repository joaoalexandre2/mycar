<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],

    // Em produção, defina CORS_ALLOWED_ORIGINS no .env (separado por vírgula).
    // Sem a variável, cai nas origens de desenvolvimento local.
    'allowed_origins' => array_filter(array_map(
        'trim',
        explode(',', env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173,http://127.0.0.1:5173'))
    )),

    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    // O frontend lê o id da requisição para mostrar e reportar junto com o erro.
    'exposed_headers' => ['X-Request-Id'],
    'max_age' => 0,
    // O navegador envia o cookie da sessão: só origens listadas em allowed_origins recebem.
    'supports_credentials' => true,
];
