<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usos_veiculo', function (Blueprint $table) {
            // Texto livre: o cadastro de locais ainda não existe.
            $table->string('origem_local', 160)->nullable()->after('finalidade');
            $table->string('destino_local', 160)->nullable()->after('origem_local');
        });
    }

    public function down(): void
    {
        Schema::table('usos_veiculo', function (Blueprint $table) {
            $table->dropColumn(['origem_local', 'destino_local']);
        });
    }
};
