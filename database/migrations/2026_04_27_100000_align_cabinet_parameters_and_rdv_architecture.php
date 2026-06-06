<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rendezvous_id')->unique()->constrained('rendezvous')->cascadeOnDelete();
            $table->decimal('montant_acompte', 8, 2)->default(0);
            $table->enum('statut_paiement', ['NON_PAYE', 'PAYE'])->default('NON_PAYE');
            $table->dateTime('date_paiement')->nullable();
            $table->string('mode_paiement', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('propositions_reprogrammation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rendezvous_id')->constrained('rendezvous')->cascadeOnDelete();
            $table->dateTime('date_heure_proposee')->nullable();
            $table->dateTime('date_heure_choisie')->nullable();
            $table->date('date_limite_reponse');
            $table->enum('statut_proposition', ['EN_ATTENTE', 'ACCEPTEE', 'REFUSEE', 'EXPIREE'])->default('EN_ATTENTE');
            $table->timestamps();
        });

        Schema::table('rendezvous', function (Blueprint $table) {
            $table->index('medecin_id', 'rendezvous_medecin_id_index');
            $table->index('patient_id', 'rendezvous_patient_id_index');
            $table->dropUnique('rendezvous_medecin_date_debut_unique');
            $table->dropUnique('rendezvous_patient_date_debut_unique');
        });
    }

    public function down(): void
    {
        Schema::table('rendezvous', function (Blueprint $table) {
            $table->unique(['medecin_id', 'date_debut'], 'rendezvous_medecin_date_debut_unique');
            $table->unique(['patient_id', 'date_debut'], 'rendezvous_patient_date_debut_unique');
            $table->dropIndex('rendezvous_medecin_id_index');
            $table->dropIndex('rendezvous_patient_id_index');
        });

        Schema::dropIfExists('propositions_reprogrammation');
        Schema::dropIfExists('paiements');
    }
};
