<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ficha do veículo da frota, como a planilha de controle: motorista atual,
 * manual de revisões (o que cada revisão inclui) e o inventário que acompanha
 * o veículo (cartão de abastecimento, manual, CRLV, gás, filtros...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('veiculos_conta', function (Blueprint $table) {
            $table->foreignId('motorista_id')->nullable()->after('centro_custo_id')
                ->constrained('motoristas')->nullOnDelete();
            $table->text('manual_revisoes')->nullable()->after('motorista_id');
        });

        Schema::create('veiculo_inventario_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            $table->foreignId('veiculo_conta_id')->constrained('veiculos_conta')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->decimal('quantidade', 10, 2)->default(0);
            $table->string('unidade', 10)->nullable();
            $table->timestamps();

            $table->unique(['veiculo_conta_id', 'nome'], 'veic_inv_veic_nome_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('veiculo_inventario_itens');

        Schema::table('veiculos_conta', function (Blueprint $table) {
            $table->dropConstrainedForeignId('motorista_id');
            $table->dropColumn('manual_revisoes');
        });
    }
};
