<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refrigeracao_fabricantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->timestamps();

            $table->unique(['conta_id', 'nome']);
        });

        Schema::create('refrigeracao_modelos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas')->cascadeOnDelete();
            $table->foreignId('fabricante_id')->constrained('refrigeracao_fabricantes')->cascadeOnDelete();
            $table->string('nome', 80);
            $table->timestamps();

            $table->unique(['conta_id', 'fabricante_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refrigeracao_modelos');
        Schema::dropIfExists('refrigeracao_fabricantes');
    }
};
