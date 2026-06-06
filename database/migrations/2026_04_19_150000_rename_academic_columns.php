<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')
            && Schema::hasColumn('users', 'mot_de_passe_hash')
            && ! Schema::hasColumn('users', 'mot_de_passe_securise')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('mot_de_passe_hash', 'mot_de_passe_securise');
            });
        }

        if (Schema::hasTable('historiques_soins')
            && Schema::hasColumn('historiques_soins', 'type_soin')
            && ! Schema::hasColumn('historiques_soins', 'categorie_soin')) {
            Schema::table('historiques_soins', function (Blueprint $table) {
                $table->renameColumn('type_soin', 'categorie_soin');
            });
        }

        if (Schema::hasTable('avis')
            && Schema::hasColumn('avis', 'commentaire_moderation')
            && ! Schema::hasColumn('avis', 'motif_moderation')) {
            Schema::table('avis', function (Blueprint $table) {
                $table->renameColumn('commentaire_moderation', 'motif_moderation');
            });
        }

        if (Schema::hasTable('odontogrammes')) {
            if (Schema::hasColumn('odontogrammes', 'updated_by_medecin_id')
                && ! Schema::hasColumn('odontogrammes', 'medecin_mise_a_jour_id')) {
                Schema::table('odontogrammes', function (Blueprint $table) {
                    $table->dropForeign(['updated_by_medecin_id']);
                });

                Schema::table('odontogrammes', function (Blueprint $table) {
                    $table->renameColumn('updated_by_medecin_id', 'medecin_mise_a_jour_id');
                });

                Schema::table('odontogrammes', function (Blueprint $table) {
                    $table->foreign('medecin_mise_a_jour_id')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                });
            }

            if (Schema::hasColumn('odontogrammes', 'schema_json')
                && ! Schema::hasColumn('odontogrammes', 'schema_dentaire')) {
                Schema::table('odontogrammes', function (Blueprint $table) {
                    $table->renameColumn('schema_json', 'schema_dentaire');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')
            && Schema::hasColumn('users', 'mot_de_passe_securise')
            && ! Schema::hasColumn('users', 'mot_de_passe_hash')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('mot_de_passe_securise', 'mot_de_passe_hash');
            });
        }

        if (Schema::hasTable('historiques_soins')
            && Schema::hasColumn('historiques_soins', 'categorie_soin')
            && ! Schema::hasColumn('historiques_soins', 'type_soin')) {
            Schema::table('historiques_soins', function (Blueprint $table) {
                $table->renameColumn('categorie_soin', 'type_soin');
            });
        }

        if (Schema::hasTable('avis')
            && Schema::hasColumn('avis', 'motif_moderation')
            && ! Schema::hasColumn('avis', 'commentaire_moderation')) {
            Schema::table('avis', function (Blueprint $table) {
                $table->renameColumn('motif_moderation', 'commentaire_moderation');
            });
        }

        if (Schema::hasTable('odontogrammes')) {
            if (Schema::hasColumn('odontogrammes', 'medecin_mise_a_jour_id')
                && ! Schema::hasColumn('odontogrammes', 'updated_by_medecin_id')) {
                Schema::table('odontogrammes', function (Blueprint $table) {
                    $table->dropForeign(['medecin_mise_a_jour_id']);
                });

                Schema::table('odontogrammes', function (Blueprint $table) {
                    $table->renameColumn('medecin_mise_a_jour_id', 'updated_by_medecin_id');
                });

                Schema::table('odontogrammes', function (Blueprint $table) {
                    $table->foreign('updated_by_medecin_id')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                });
            }

            if (Schema::hasColumn('odontogrammes', 'schema_dentaire')
                && ! Schema::hasColumn('odontogrammes', 'schema_json')) {
                Schema::table('odontogrammes', function (Blueprint $table) {
                    $table->renameColumn('schema_dentaire', 'schema_json');
                });
            }
        }
    }
};
