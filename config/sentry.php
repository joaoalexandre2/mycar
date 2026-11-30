<?php

/*
 * Só o que o MyCar muda no Sentry; o resto vem do padrão do pacote
 * (vendor/sentry/sentry-laravel/config/sentry.php), mesclado por cima deste.
 *
 * O padrão do SDK anexa ao erro o corpo da requisição (até 10 KB), mesmo com
 * send_default_pii desligado. O corpo do login e da troca de senha leva a
 * senha, e os cadastros levam dados de clientes: nenhum corpo é enviado.
 */
return [
    'dsn' => env('SENTRY_LARAVEL_DSN', env('SENTRY_DSN')),

    'send_default_pii' => false,

    'max_request_body_size' => 'never',
];
