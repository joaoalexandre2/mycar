<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refrigeracao_transferencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            // Histórico: não se apaga um equipamento que já tem transferências registradas.
            $table->foreignId('equipamento_id')->constrained('refrigeracao_equipamentos')->restrictOnDelete();
            $table->foreignId('veiculo_origem_id')->nullable()->constrained('veiculos_conta')->nullOnDelete();
            $table->foreignId('veiculo_destino_id')->nullable()->constrained('veiculos_conta')->nullOnDelete();
            $table->unsignedInteger('horimetro')->nullable();
            $table->string('motivo', 120)->nullable();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('realizado_em');
            $table->timestamps();

            $table->index(['equipamento_id', 'realizado_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refrigeracao_transferencias');
    }
};
