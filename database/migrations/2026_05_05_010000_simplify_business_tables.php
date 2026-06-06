<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->extendRendezvous();
        $this->extendPatients();

        $this->mergePaiementsIntoRendezvous();
        $this->mergeReprogrammingIntoRendezvous();
        $this->mergeBlocagesIntoPatients();
        $this->mergeOdontogrammesIntoDents();

        Schema::dropIfExists('paiements');
        Schema::dropIfExists('propositions_reprogrammation');
        Schema::dropIfExists('blocages_patients');
        Schema::dropIfExists('odontogrammes');
    }

    public function down(): void
    {
        $this->restoreRemovedTables();

        Schema::table('patients', function (Blueprint $table) {
            if (Schema::hasColumn('patients', 'debloque_par_user_id')) {
                $table->dropConstrainedForeignId('debloque_par_user_id');
            }
        });

        foreach ([
            'motif_blocage',
            'source_blocage',
            'date_blocage',
            'date_deblocage',
        ] as $column) {
            if (Schema::hasColumn('patients', $column)) {
                Schema::table('patients', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }

        foreach ([
            'montant_acompte',
            'date_paiement',
            'mode_paiement',
            'reprogrammation_statut',
            'reprogrammation_date_limite_reponse',
            'reprogrammation_date_heure_choisie',
        ] as $column) {
            if (Schema::hasColumn('rendezvous', $column)) {
                Schema::table('rendezvous', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }

    private function extendRendezvous(): void
    {
        if (! Schema::hasColumn('rendezvous', 'montant_acompte')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->decimal('montant_acompte', 8, 2)->default(0)->after('paiement_statut');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'date_paiement')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->dateTime('date_paiement')->nullable()->after('montant_acompte');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'mode_paiement')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->string('mode_paiement', 50)->nullable()->after('date_paiement');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'reprogrammation_statut')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->string('reprogrammation_statut', 20)->nullable()->after('motif');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'reprogrammation_date_limite_reponse')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->date('reprogrammation_date_limite_reponse')->nullable()->after('reprogrammation_statut');
            });
        }

        if (! Schema::hasColumn('rendezvous', 'reprogrammation_date_heure_choisie')) {
            Schema::table('rendezvous', function (Blueprint $table) {
                $table->dateTime('reprogrammation_date_heure_choisie')->nullable()->after('reprogrammation_date_limite_reponse');
            });
        }
    }

    private function extendPatients(): void
    {
        if (! Schema::hasColumn('patients', 'motif_blocage')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->string('motif_blocage')->nullable()->after('nombre_absences');
            });
        }

        if (! Schema::hasColumn('patients', 'source_blocage')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->string('source_blocage')->nullable()->after('motif_blocage');
            });
        }

        if (! Schema::hasColumn('patients', 'date_blocage')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->dateTime('date_blocage')->nullable()->after('source_blocage');
            });
        }

        if (! Schema::hasColumn('patients', 'date_deblocage')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->dateTime('date_deblocage')->nullable()->after('date_blocage');
            });
        }

        if (! Schema::hasColumn('patients', 'debloque_par_user_id')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->foreignId('debloque_par_user_id')
                    ->nullable()
                    ->after('date_deblocage')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    private function mergePaiementsIntoRendezvous(): void
    {
        if (! Schema::hasTable('paiements')) {
            return;
        }

        DB::table('paiements')->orderBy('id')->each(function ($paiement) {
            DB::table('rendezvous')
                ->where('id', $paiement->rendezvous_id)
                ->update([
                    'montant_acompte' => $paiement->montant_acompte ?? 0,
                    'paiement_statut' => $paiement->statut_paiement ?? 'NON_PAYE',
                    'date_paiement' => $paiement->date_paiement,
                    'mode_paiement' => $paiement->mode_paiement,
                ]);
        });
    }

    private function mergeReprogrammingIntoRendezvous(): void
    {
        if (! Schema::hasTable('propositions_reprogrammation')) {
            return;
        }

        DB::table('propositions_reprogrammation')->orderBy('id')->each(function ($proposal) {
            DB::table('rendezvous')
                ->where('id', $proposal->rendezvous_id)
                ->update([
                    'reprogrammation_statut' => $proposal->statut_proposition,
                    'reprogrammation_date_limite_reponse' => $proposal->date_limite_reponse,
                    'reprogrammation_date_heure_choisie' => $proposal->date_heure_choisie,
                ]);
        });
    }

    private function mergeBlocagesIntoPatients(): void
    {
        if (! Schema::hasTable('blocages_patients')) {
            return;
        }

        DB::table('blocages_patients')
            ->orderBy('actif')
            ->orderBy('date_blocage')
            ->each(function ($blocage) {
                DB::table('patients')
                    ->where('id', $blocage->patient_id)
                    ->update([
                        'est_bloque' => (bool) $blocage->actif,
                        'motif_blocage' => $blocage->motif,
                        'source_blocage' => $blocage->source,
                        'date_blocage' => $blocage->date_blocage,
                        'date_deblocage' => $blocage->date_deblocage,
                        'debloque_par_user_id' => $blocage->leve_par_user_id,
                    ]);
            });
    }

    private function mergeOdontogrammesIntoDents(): void
    {
        if (! Schema::hasTable('odontogrammes')) {
            return;
        }

        DB::table('odontogrammes')->orderBy('id')->each(function ($odontogramme) {
            $rawSchema = $odontogramme->schema_dentaire ?? $odontogramme->schema_json ?? null;
            $schema = is_string($rawSchema) ? json_decode($rawSchema, true) : (array) $rawSchema;

            if (! is_array($schema)) {
                return;
            }

            foreach ($schema as $numero => $etat) {
                $toothNumber = (int) $numero;

                if ($toothNumber < 1 || $toothNumber > 32) {
                    continue;
                }

                DB::table('dents')->updateOrInsert(
                    [
                        'patient_id' => $odontogramme->patient_id,
                        'numero' => $toothNumber,
                    ],
                    [
                        'etat_actuel' => (string) $etat,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
            }
        });
    }

    private function restoreRemovedTables(): void
    {
        if (! Schema::hasTable('paiements')) {
            Schema::create('paiements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rendezvous_id')->unique()->constrained('rendezvous')->cascadeOnDelete();
                $table->decimal('montant_acompte', 8, 2)->default(0);
                $table->enum('statut_paiement', ['NON_PAYE', 'PAYE'])->default('NON_PAYE');
                $table->dateTime('date_paiement')->nullable();
                $table->string('mode_paiement', 50)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('propositions_reprogrammation')) {
            Schema::create('propositions_reprogrammation', function (Blueprint $table) {
                $table->id();
                $table->foreignId('rendezvous_id')->constrained('rendezvous')->cascadeOnDelete();
                $table->dateTime('date_heure_choisie')->nullable();
                $table->date('date_limite_reponse');
                $table->enum('statut_proposition', ['EN_ATTENTE', 'ACCEPTEE', 'REFUSEE', 'EXPIREE'])->default('EN_ATTENTE');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('blocages_patients')) {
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
        }

        if (! Schema::hasTable('odontogrammes')) {
            Schema::create('odontogrammes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->unique()->constrained()->cascadeOnDelete();
                $table->foreignId('medecin_mise_a_jour_id')->nullable()->constrained('users')->nullOnDelete();
                $table->json('schema_dentaire')->nullable();
                $table->timestamps();
            });
        }
    }
};
