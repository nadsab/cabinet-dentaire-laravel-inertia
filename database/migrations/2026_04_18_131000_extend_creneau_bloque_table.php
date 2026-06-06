<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creneau_bloque', function (Blueprint $table) {
            $table->foreignId('medecin_id')
                ->nullable()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('date_debut')->nullable()->after('medecin_id');
            $table->dateTime('date_fin')->nullable()->after('date_debut');
            $table->string('raison')->nullable()->after('date_fin');
        });
    }

    public function down(): void
    {
        Schema::table('creneau_bloque', function (Blueprint $table) {
            $table->dropConstrainedForeignId('medecin_id');
            $table->dropColumn(['date_debut', 'date_fin', 'raison']);
        });
    }
};
