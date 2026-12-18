<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refrigeracao_equipamentos', function (Blueprint $table) {
            // Quem opera o equipamento hoje, como na planilha de controle ("Motorista atual").
            $table->string('motorista', 80)->nullable()->after('identificacao');
        });

        Schema::table('refrigeracao_planos_preventivos', function (Blueprint $table) {
            // O que a revisão inclui (o "manual de revisões" da planilha).
            $table->text('descricao')->nullable()->after('nome');
        });

        // Manutenção corretiva: o conserto fora do plano (vazamento, troca de peça, motor...).
        Schema::create('refrigeracao_corretivas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            // Histórico: não se apaga equipamento que já tem corretivas.
            $table->foreignId('equipamento_id')->constrained('refrigeracao_equipamentos')->restrictOnDelete();
            $table->text('descricao');
            // feito | pendente
            $table->string('situacao', 10)->default('feito');
            $table->date('realizado_em')->nullable();
            $table->unsignedInteger('horimetro')->nullable();
            $table->string('oficina', 120)->nullable();
            $table->decimal('custo', 12, 2)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['equipamento_id', 'realizado_em'], 'refr_corr_equip_data_idx');
        });

        // Inventário do equipamento: o que a equipe leva de reposição (correias, óleo, fluido).
        Schema::create('refrigeracao_estoque_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            $table->foreignId('equipamento_id')->constrained('refrigeracao_equipamentos')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->string('unidade', 10)->nullable();
            $table->decimal('quantidade', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['equipamento_id', 'nome'], 'refr_estq_equip_nome_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refrigeracao_estoque_itens');
        Schema::dropIfExists('refrigeracao_corretivas');

        Schema::table('refrigeracao_planos_preventivos', function (Blueprint $table) {
            $table->dropColumn('descricao');
        });

        Schema::table('refrigeracao_equipamentos', function (Blueprint $table) {
            $table->dropColumn('motorista');
        });
    }
};
