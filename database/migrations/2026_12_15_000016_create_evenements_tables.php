<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Événements (mariage, baptême, voyage…) et leurs dépenses, prévues puis payées (données privées).
 * - evenements.budget : enveloppe prévue pour l'événement (facultative) ;
 * - depenses_evenements.montant_prevu : estimation ; effectuee + montant, date, mode_paiement : paiement réel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evenements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('nom');
            $table->string('type')->nullable();
            $table->date('date');
            $table->date('date_fin')->nullable();
            $table->string('lieu')->nullable();
            $table->decimal('budget', 14, 2)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('depenses_evenements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->uuid('evenement_uuid')->index();
            $table->string('designation');
            $table->uuid('categorie_uuid')->nullable();
            $table->decimal('montant_prevu', 14, 2)->nullable();
            $table->boolean('effectuee')->default(false);
            $table->decimal('montant', 14, 2)->nullable();
            $table->date('date')->nullable();
            $table->string('mode_paiement')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('depenses_evenements');
        Schema::dropIfExists('evenements');
    }
};
