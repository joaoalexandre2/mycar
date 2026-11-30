<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Há jobs esperando na fila além do prazo: o worker parou ou não está dando conta.
 * Só é reportada (Sentry e log), nunca lançada para o usuário.
 */
class FilaParadaException extends RuntimeException {}
