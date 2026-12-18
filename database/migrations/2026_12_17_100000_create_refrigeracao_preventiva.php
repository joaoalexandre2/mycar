<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refrigeracao_planos_preventivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            $table->string('nome', 80);
            // Nulo = vale para todos os modelos.
            $table->foreignId('modelo_id')->nullable()->constrained('refrigeracao_modelos')->nullOnDelete();
            // Pelo menos um dos dois intervalos é obrigatório (validado na aplicação).
            $table->unsignedInteger('intervalo_dias')->nullable();
            $table->unsignedInteger('intervalo_horas')->nullable();
            $table->unsignedSmallInteger('antecedencia_dias')->default(15);
            $table->unsignedInteger('antecedencia_horas')->default(100);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->unique(['conta_id', 'nome']);
        });

        Schema::create('refrigeracao_execucoes_preventivas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            // Histórico: não se apaga equipamento nem plano que já tenha execuções.
            $table->foreignId('equipamento_id')->constrained('refrigeracao_equipamentos')->restrictOnDelete();
            $table->foreignId('plano_id')->constrained('refrigeracao_planos_preventivos')->restrictOnDelete();
            $table->dateTime('realizado_em');
            $table->unsignedInteger('horimetro')->nullable();
            $table->string('oficina', 120)->nullable();
            $table->decimal('custo', 12, 2)->nullable();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Nome explícito: o automático passa de 64 caracteres, o limite de identificador do MySQL.
            $table->index(['equipamento_id', 'plano_id', 'realizado_em'], 'refr_exec_prev_equip_plano_data_idx');
        });

        Schema::table('refrigeracao_equipamentos', function (Blueprint $table) {
            $table->dateTime('horimetro_atualizado_em')->nullable()->after('horimetro');
        });
    }

    public function down(): void
    {
        Schema::table('refrigeracao_equipamentos', function (Blueprint $table) {
            $table->dropColumn('horimetro_atualizado_em');
        });
        Schema::dropIfExists('refrigeracao_execucoes_preventivas');
        Schema::dropIfExists('refrigeracao_planos_preventivos');
    }
};
