<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mesures relevées lors d'un contrôle de ruche.
        Schema::table('activites', function (Blueprint $table) {
            $table->decimal('temperature_ruche', 4, 1)->nullable()->after('etat_constate');
            $table->decimal('temperature_exterieure', 4, 1)->nullable()->after('temperature_ruche');
            $table->unsignedTinyInteger('humidite')->nullable()->after('temperature_exterieure');
        });
    }

    public function down(): void
    {
        Schema::table('activites', function (Blueprint $table) {
            $table->dropColumn(['temperature_ruche', 'temperature_exterieure', 'humidite']);
        });
    }
};
