<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('propositions_reprogrammation', function (Blueprint $table) {
            if (Schema::hasColumn('propositions_reprogrammation', 'date_heure_proposee')) {
                $table->dateTime('date_heure_proposee')->nullable()->change();
            }

            if (! Schema::hasColumn('propositions_reprogrammation', 'date_heure_choisie')) {
                $table->dateTime('date_heure_choisie')->nullable()->after('date_heure_proposee');
            }
        });
    }

    public function down(): void
    {
        Schema::table('propositions_reprogrammation', function (Blueprint $table) {
            if (Schema::hasColumn('propositions_reprogrammation', 'date_heure_choisie')) {
                $table->dropColumn('date_heure_choisie');
            }
        });
    }
};
