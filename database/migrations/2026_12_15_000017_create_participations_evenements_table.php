<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Participations aux événements : dons reçus, en argent ou en nature (données privées).
 * - personne_uuid : qui a donné (facultatif) ; nature : « argent » ou « nature » ;
 * - montant : somme reçue, ou valeur estimée d'un don en nature (décrit dans description).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participations_evenements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->uuid('evenement_uuid')->index();
            $table->uuid('personne_uuid')->nullable();
            $table->string('nature')->default('argent');
            $table->decimal('montant', 14, 2);
            $table->string('description')->nullable();
            $table->string('mode_paiement')->nullable();
            $table->date('date');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participations_evenements');
    }
};
