<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refrigeracao_equipamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            // Modelo e veículo são opcionais: equipamentos antigos entram só com o que se sabe.
            $table->foreignId('modelo_id')->nullable()->constrained('refrigeracao_modelos')->nullOnDelete();
            $table->foreignId('veiculo_conta_id')->nullable()->constrained('veiculos_conta')->nullOnDelete();

            $table->string('identificacao', 40)->nullable();
            $table->string('numero_serie', 60)->nullable();
            $table->unsignedSmallInteger('ano_fabricacao')->nullable();
            $table->date('data_aquisicao')->nullable();
            $table->date('data_instalacao')->nullable();
            $table->string('fornecedor', 120)->nullable();
            $table->date('garantia_ate')->nullable();

            // disponivel | em_operacao | em_manutencao | indisponivel | em_estoque | desativado
            $table->string('situacao', 20)->default('disponivel');
            $table->unsignedInteger('horimetro')->nullable();

            $table->string('refrigerante', 40)->nullable();
            $table->unsignedInteger('capacidade_btu')->nullable();
            $table->unsignedSmallInteger('tensao_v')->nullable();
            $table->text('observacoes')->nullable();

            $table->timestamps();

            // Número de série único por conta; várias linhas sem série são permitidas (NULL).
            $table->unique(['conta_id', 'numero_serie']);
            $table->index(['conta_id', 'situacao']);
            $table->index(['veiculo_conta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refrigeracao_equipamentos');
    }
};
