<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Rotas;
use Tests\TestCase;

/**
 * Toda rota da API precisa estar no storage/api-docs/api-docs.json, que é o
 * contrato lido pelo frontend. Rota nova sem documentação (ou JSON não
 * regenerado depois de documentar) quebra este teste.
 *
 * Para documentar: app/OpenApi/*.php e depois `php artisan l5-swagger:generate`.
 */
class CoberturaOpenApiTest extends TestCase
{
    /** Rotas fora do contrato, de propósito, cada uma com o motivo. */
    private const EXCECOES = [
        'GET /api/docs' => 'o próprio JSON do Swagger (l5-swagger)',
        'GET /api/oauth2-callback' => 'retorno OAuth da tela do Swagger (l5-swagger)',
    ];

    /** @return array<string, true> "MÉTODO /api/caminho/{}" documentados */
    private function documentadas(): array
    {
        $json = json_decode(file_get_contents(storage_path('api-docs/api-docs.json')), true);
        $ops = [];

        foreach ($json['paths'] as $caminho => $metodos) {
            foreach (array_keys($metodos) as $metodo) {
                if (in_array($metodo, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                    $ops[strtoupper($metodo) . ' ' . $this->normalizar('/api' . $caminho)] = true;
                }
            }
        }

        return $ops;
    }

    /** @return list<string> */
    private function rotasDaApi(): array
    {
        $rotas = [];

        /** @var Route $rota */
        foreach (Rotas::getRoutes() as $rota) {
            if (!str_starts_with($rota->uri(), 'api/') && $rota->uri() !== 'api') {
                continue;
            }

            foreach ($rota->methods() as $metodo) {
                if ($metodo !== 'HEAD') {
                    $rotas[] = $metodo . ' ' . $this->normalizar('/' . $rota->uri());
                }
            }
        }

        return array_values(array_unique($rotas));
    }

    private function normalizar(string $caminho): string
    {
        return preg_replace('/\{[^}]+\}/', '{}', rtrim($caminho, '/'));
    }

    public function test_toda_rota_da_api_esta_documentada(): void
    {
        $documentadas = $this->documentadas();
        $faltando = [];

        foreach ($this->rotasDaApi() as $rota) {
            if (!isset($documentadas[$rota]) && !array_key_exists($rota, self::EXCECOES)) {
                $faltando[] = $rota;
            }
        }

        sort($faltando);

        $this->assertSame([], $faltando, count($faltando) . " rota(s) sem documentação no api-docs.json:\n" . implode("\n", $faltando));
    }

    public function test_nada_documentado_que_nao_exista(): void
    {
        $rotas = array_flip($this->rotasDaApi());
        $sobrando = array_values(array_filter(array_keys($this->documentadas()), fn ($op) => !isset($rotas[$op])));

        $this->assertSame([], $sobrando, "Documentado mas sem rota:\n" . implode("\n", $sobrando));
    }

    public function test_excecoes_ainda_existem(): void
    {
        $rotas = array_flip($this->rotasDaApi());

        foreach (array_keys(self::EXCECOES) as $rota) {
            $this->assertArrayHasKey($rota, $rotas, "Exceção para rota que não existe mais: {$rota}");
        }
    }
}
