<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('implementos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            // O caminhão ao qual o implemento está preso (baú, guincho, carroceria...). Pode ficar sem caminhão.
            $table->foreignId('veiculo_conta_id')->nullable()->constrained('veiculos_conta')->nullOnDelete();
            $table->string('nome', 80);
            $table->string('identificacao', 40)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->index(['conta_id', 'veiculo_conta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('implementos');
    }
};
