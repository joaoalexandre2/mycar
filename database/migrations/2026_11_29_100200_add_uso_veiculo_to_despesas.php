<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('despesas', function (Blueprint $table) {
            // Despesa de uma viagem (pedágio, estacionamento...). Sem uso, continua sendo despesa do veículo.
            $table->foreignId('uso_veiculo_id')->nullable()->after('veiculo_conta_id')
                ->constrained('usos_veiculo')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('despesas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('uso_veiculo_id');
        });
    }
};
