<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('creneau_bloque') && ! Schema::hasTable('indisponibilites')) {
            Schema::rename('creneau_bloque', 'indisponibilites');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('indisponibilites') && ! Schema::hasTable('creneau_bloque')) {
            Schema::rename('indisponibilites', 'creneau_bloque');
        }
    }
};
