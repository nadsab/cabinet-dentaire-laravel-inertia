<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historiques_soins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medecin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rendezvous_id')->nullable()->constrained('rendezvous')->nullOnDelete();
            $table->unsignedTinyInteger('numero_dent')->nullable();
            $table->string('titre');
            $table->string('type_soin')->nullable();
            $table->text('description');
            $table->date('date_soin');
            $table->decimal('montant', 8, 2)->default(0);
            $table->decimal('reduction_appliquee', 5, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historiques_soins');
    }
};
