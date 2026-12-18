<?php

namespace Tests\Feature;

use App\Models\Acesso;
use App\Models\Concerns\PertenceAConta;
use App\Models\Concerns\PertenceAOficina;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guarda o isolamento entre clientes: todo model cuja tabela tem conta_id ou
 * oficina_id precisa usar a trait que filtra por ela. Um model novo que esqueça
 * a trait passaria a listar dados de todas as contas; este teste falha antes.
 */
class TraitDeTenantTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Models com a coluna e sem a trait, de propósito. Cada um precisa de motivo.
     */
    private const EXCECOES = [
        // O próprio usuário: é por ele que o escopo descobre a conta e a oficina atuais.
        User::class => 'identidade do usuário',
        // Lista de MyCars a que a pessoa tem acesso, lida sempre por user_id.
        Acesso::class => 'acessos do usuário, filtrados por user_id',
    ];

    /** @return array<class-string<Model>> */
    private function models(): array
    {
        $classes = [];

        foreach (glob(app_path('Models/*.php')) as $arquivo) {
            $classe = 'App\\Models\\' . pathinfo($arquivo, PATHINFO_FILENAME);

            if (class_exists($classe) && is_subclass_of($classe, Model::class)) {
                $classes[] = $classe;
            }
        }

        return $classes;
    }

    public function test_todo_model_com_coluna_de_tenant_usa_a_trait(): void
    {
        $semTrait = [];

        foreach ($this->models() as $classe) {
            $tabela = (new $classe)->getTable();

            if (!Schema::hasTable($tabela)) {
                continue;
            }

            $traits = class_uses_recursive($classe);
            $temConta = Schema::hasColumn($tabela, 'conta_id');
            $temOficina = Schema::hasColumn($tabela, 'oficina_id');

            if (array_key_exists($classe, self::EXCECOES)) {
                continue;
            }

            if ($temConta && !in_array(PertenceAConta::class, $traits, true)
                && !in_array(PertenceAOficina::class, $traits, true)) {
                $semTrait[] = "{$classe} (tabela {$tabela} tem conta_id)";
            }

            if ($temOficina && !$temConta && !in_array(PertenceAOficina::class, $traits, true)) {
                $semTrait[] = "{$classe} (tabela {$tabela} tem oficina_id)";
            }
        }

        $this->assertSame([], $semTrait, "Models sem trait de isolamento:\n" . implode("\n", $semTrait));
    }

    public function test_toda_trait_aponta_para_uma_coluna_que_existe(): void
    {
        $semColuna = [];

        foreach ($this->models() as $classe) {
            $tabela = (new $classe)->getTable();
            $traits = class_uses_recursive($classe);

            if (in_array(PertenceAConta::class, $traits, true) && !Schema::hasColumn($tabela, 'conta_id')) {
                $semColuna[] = "{$classe} usa PertenceAConta, mas {$tabela} não tem conta_id";
            }

            if (in_array(PertenceAOficina::class, $traits, true) && !Schema::hasColumn($tabela, 'oficina_id')) {
                $semColuna[] = "{$classe} usa PertenceAOficina, mas {$tabela} não tem oficina_id";
            }
        }

        $this->assertSame([], $semColuna, implode("\n", $semColuna));
    }

    public function test_excecoes_continuam_existindo(): void
    {
        foreach (array_keys(self::EXCECOES) as $classe) {
            $this->assertTrue(class_exists($classe), "Exceção para classe que não existe mais: {$classe}");
        }
    }
}
