<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pneus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            // Vínculo atual: o histórico de montagens fica em pneu_movimentacoes.
            $table->foreignId('veiculo_conta_id')->nullable()->constrained('veiculos_conta')->nullOnDelete();

            // Número de fogo (a marcação do pneu), único por conta.
            $table->string('identificacao', 40);
            $table->string('marca', 60)->nullable();
            $table->string('modelo', 60)->nullable();
            $table->string('medida', 30)->nullable();
            $table->string('dot', 8)->nullable();
            $table->date('data_aquisicao')->nullable();
            $table->decimal('valor_aquisicao', 10, 2)->nullable();

            // estoque | em_uso | recapagem | sucateado
            $table->string('situacao', 20)->default('estoque');
            $table->string('posicao', 10)->nullable();
            $table->unsignedTinyInteger('recapagens')->default(0);

            $table->decimal('sulco_inicial_mm', 4, 1)->nullable();
            $table->decimal('sulco_mm', 4, 1)->nullable();
            $table->unsignedSmallInteger('pressao_psi')->nullable();
            $table->dateTime('medido_em')->nullable();

            // Km do veículo na montagem atual, e o que o pneu já rodou nas montagens anteriores.
            $table->unsignedInteger('km_instalacao')->nullable();
            $table->unsignedInteger('km_rodados')->default(0);
            $table->text('observacoes')->nullable();

            $table->timestamps();

            $table->unique(['conta_id', 'identificacao']);
            $table->index(['conta_id', 'situacao']);
            $table->index(['veiculo_conta_id']);
        });

        Schema::create('pneu_movimentacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            // Histórico: não se apaga um pneu que já foi movimentado.
            $table->foreignId('pneu_id')->constrained('pneus')->restrictOnDelete();
            $table->foreignId('veiculo_conta_id')->nullable()->constrained('veiculos_conta')->nullOnDelete();

            // montagem | rodizio | desmontagem | recapagem_retorno
            $table->string('tipo', 20);
            $table->string('posicao', 10)->nullable();
            $table->string('posicao_anterior', 10)->nullable();
            // Para onde o pneu foi ao sair do veículo: estoque | recapagem | sucata.
            $table->string('destino', 20)->nullable();
            $table->unsignedInteger('km_veiculo')->nullable();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('realizado_em');
            $table->timestamps();

            $table->index(['pneu_id', 'realizado_em'], 'pneu_mov_pneu_data_idx');
        });

        Schema::create('pneu_medicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            $table->foreignId('pneu_id')->constrained('pneus')->restrictOnDelete();
            $table->decimal('sulco_mm', 4, 1)->nullable();
            $table->unsignedSmallInteger('pressao_psi')->nullable();
            $table->unsignedInteger('km_veiculo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('medido_em');
            $table->timestamps();

            $table->index(['pneu_id', 'medido_em'], 'pneu_med_pneu_data_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pneu_medicoes');
        Schema::dropIfExists('pneu_movimentacoes');
        Schema::dropIfExists('pneus');
    }
};
