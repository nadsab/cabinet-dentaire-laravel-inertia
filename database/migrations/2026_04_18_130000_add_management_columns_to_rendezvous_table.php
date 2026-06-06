<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('rendezvous', 'paiement_statut')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->enum('paiement_statut', ['NON_PAYE', 'PAYE'])
                    ->default('NON_PAYE')
                    ->after('statut');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'presence_statut')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->enum('presence_statut', ['PREVU', 'PRESENT', 'ABSENT'])
                    ->default('PREVU')
                    ->after('paiement_statut');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'reduction_appliquee')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->decimal('reduction_appliquee', 5, 2)
                    ->default(0)
                    ->after('presence_statut');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'motif')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->text('motif')->nullable()->after('reduction_appliquee');
            });
        }
    }

    public function down(): void
    {
        $columns = array_filter([
            Schema::hasColumn('rendezvous', 'motif') ? 'motif' : null,
            Schema::hasColumn('rendezvous', 'reduction_appliquee') ? 'reduction_appliquee' : null,
            Schema::hasColumn('rendezvous', 'presence_statut') ? 'presence_statut' : null,
            Schema::hasColumn('rendezvous', 'paiement_statut') ? 'paiement_statut' : null,
        ]);

        if (! empty($columns)) {
            Schema::table('rendezvous', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
