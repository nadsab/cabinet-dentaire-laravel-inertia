<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->date('date_naissance')->nullable()->change();
            $table->string('telephone')->nullable()->change();
            $table->string('adresse')->nullable()->change();
            $table->boolean('est_bloque')->default(false)->after('adresse');
            $table->unsignedTinyInteger('nombre_absences')->default(0)->after('est_bloque');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['est_bloque', 'nombre_absences']);

            $table->date('date_naissance')->nullable(false)->change();
            $table->string('telephone')->nullable(false)->change();
            $table->string('adresse')->nullable(false)->change();
        });
    }
};
