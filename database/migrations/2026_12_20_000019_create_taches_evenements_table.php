<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Listes d'un événement (données privées) :
 * - liste « a_faire » : tâches à cocher (réserver la salle, envoyer les invitations…) ;
 * - liste « a_ameliorer » : points à améliorer, notés pendant ou après l'événement (cochés une fois pris en compte).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taches_evenements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->uuid('evenement_uuid')->index();
            $table->string('liste')->default('a_faire');
            $table->string('titre');
            $table->boolean('faite')->default(false);
            $table->date('echeance')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches_evenements');
    }
};
