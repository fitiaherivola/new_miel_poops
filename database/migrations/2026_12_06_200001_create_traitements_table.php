<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Délai d'attente (en jours) d'un produit sanitaire : pas de récolte pendant ce délai après traitement.
        Schema::table('produits', function (Blueprint $table) {
            $table->unsignedSmallInteger('delai_attente_jours')->nullable()->after('prix_reference');
        });

        Schema::create('traitements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->cascadeOnDelete();
            $table->foreignId('activite_id')->constrained('activites')->cascadeOnDelete();
            $table->foreignId('rucher_id')->constrained('ruchers');
            $table->foreignId('ruche_id')->nullable()->constrained('ruches');
            $table->foreignId('produit_id')->constrained('produits');
            $table->string('motif')->nullable();
            $table->decimal('quantite', 12, 3);
            $table->date('date_traitement');
            $table->date('fin_delai');
            $table->timestamps();

            $table->index(['rucher_id', 'fin_delai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traitements');
        Schema::table('produits', function (Blueprint $table) {
            $table->dropColumn('delai_attente_jours');
        });
    }
};
