<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocages_patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('motif');
            $table->string('source')->default('SYSTEME');
            $table->dateTime('date_blocage');
            $table->dateTime('date_deblocage')->nullable();
            $table->foreignId('leve_par_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::create('dents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('numero');
            $table->string('etat_actuel')->default('SAIN');
            $table->text('observation')->nullable();
            $table->timestamps();

            $table->unique(['patient_id', 'numero']);
        });

        Schema::table('historiques_soins', function (Blueprint $table) {
            $table->foreignId('dent_id')
                ->nullable()
                ->after('medecin_id')
                ->constrained('dents')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('historiques_soins', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dent_id');
        });

        Schema::dropIfExists('dents');
        Schema::dropIfExists('blocages_patients');
    }
};
