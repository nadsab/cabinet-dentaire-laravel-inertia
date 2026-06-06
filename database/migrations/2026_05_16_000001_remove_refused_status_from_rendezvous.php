<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rendezvous')) {
            return;
        }

        DB::table('rendezvous')
            ->where('statut', 'REFUSE')
            ->where('paiement_statut', 'PAYE')
            ->update([
                'statut' => 'CONFIRME',
                'updated_at' => now(),
            ]);

        DB::table('rendezvous')
            ->where('statut', 'REFUSE')
            ->update([
                'statut' => 'ANNULE',
                'updated_at' => now(),
            ]);

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE rendezvous MODIFY statut ENUM('DEMANDE', 'CONFIRME', 'ANNULE') NOT NULL DEFAULT 'DEMANDE'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('rendezvous')) {
            return;
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE rendezvous MODIFY statut ENUM('DEMANDE', 'CONFIRME', 'ANNULE', 'REFUSE') NOT NULL DEFAULT 'DEMANDE'");
        }
    }
};
