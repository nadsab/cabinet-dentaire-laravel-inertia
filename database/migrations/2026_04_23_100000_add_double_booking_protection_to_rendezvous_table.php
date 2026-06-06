<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rendezvous', function (Blueprint $table) {
            $table->unique(['medecin_id', 'date_debut'], 'rendezvous_medecin_date_debut_unique');
            $table->unique(['patient_id', 'date_debut'], 'rendezvous_patient_date_debut_unique');
        });
    }

    public function down(): void
    {
        Schema::table('rendezvous', function (Blueprint $table) {
            $table->dropUnique('rendezvous_medecin_date_debut_unique');
            $table->dropUnique('rendezvous_patient_date_debut_unique');
        });
    }
};
