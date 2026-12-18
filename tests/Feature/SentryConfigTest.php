<?php

namespace Tests\Feature;

use Sentry\Options;
use Sentry\State\HubInterface;
use Tests\TestCase;

class SentryConfigTest extends TestCase
{
    public function test_sem_dsn_nada_e_enviado(): void
    {
        $this->assertEmpty(config('sentry.dsn'));
    }

    public function test_nao_envia_corpo_de_requisicao_nem_dados_pessoais(): void
    {
        $this->assertSame('never', config('sentry.max_request_body_size'));
        $this->assertFalse(config('sentry.send_default_pii'));
    }

    public function test_cliente_montado_com_dsn_herda_as_restricoes(): void
    {
        config(['sentry.dsn' => 'https://chave-publica@sentry.invalid/1']);
        $this->app->forgetInstance(HubInterface::class);
        $this->app->forgetInstance('sentry');

        /** @var Options $opcoes */
        $opcoes = $this->app->make('sentry')->getClient()->getOptions();

        $this->assertSame('never', $opcoes->getMaxRequestBodySize());
        $this->assertFalse($opcoes->shouldSendDefaultPii());
    }
}
