<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuration_cabinets', function (Blueprint $table) {
            $table->id();
            $table->json('configuration');
            $table->dateTime('date_modification');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuration_cabinets');
    }
};
