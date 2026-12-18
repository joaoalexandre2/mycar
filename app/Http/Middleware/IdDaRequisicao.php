<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dá a cada requisição um id que aparece no cabeçalho X-Request-Id da resposta,
 * em toda linha de log dela (e dos jobs que ela disparar) e no erro do Sentry.
 * Com o id que o usuário ou o frontend reportar, acha-se o que aconteceu.
 *
 * Um id recebido de fora só é aproveitado se tiver formato seguro; senão, gera um.
 */
class IdDaRequisicao
{
    public const CABECALHO = 'X-Request-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $recebido = (string) $request->headers->get(self::CABECALHO, '');
        $id = preg_match('/^[A-Za-z0-9._-]{8,64}$/', $recebido) ? $recebido : (string) Str::uuid();

        Context::add('request_id', $id);

        if (function_exists('Sentry\configureScope')) {
            \Sentry\configureScope(fn ($escopo) => $escopo->setTag('request_id', $id));
        }

        $resposta = $next($request);
        $resposta->headers->set(self::CABECALHO, $id);

        return $resposta;
    }
}
