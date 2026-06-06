<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('rendezvous', 'montant_acompte_rembourse')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->decimal('montant_acompte_rembourse', 8, 2)
                    ->default(0)
                    ->after('mode_paiement');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'date_remboursement_acompte')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->dateTime('date_remboursement_acompte')
                    ->nullable()
                    ->after('montant_acompte_rembourse');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'mode_remboursement_acompte')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->string('mode_remboursement_acompte', 50)
                    ->nullable()
                    ->after('date_remboursement_acompte');
            });
        }
    }

    public function down(): void
    {
        $columns = array_filter([
            Schema::hasColumn('rendezvous', 'mode_remboursement_acompte') ? 'mode_remboursement_acompte' : null,
            Schema::hasColumn('rendezvous', 'date_remboursement_acompte') ? 'date_remboursement_acompte' : null,
            Schema::hasColumn('rendezvous', 'montant_acompte_rembourse') ? 'montant_acompte_rembourse' : null,
        ]);

        if ($columns !== []) {
            Schema::table('rendezvous', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
