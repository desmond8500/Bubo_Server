<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Achats à faire : liste de courses commune au foyer, rangée par fournisseur.
 * Donnée partagée et collaborative : tout membre peut cocher ou modifier n'importe quelle ligne.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achats', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('article_uuid')->nullable();
            $table->string('designation')->nullable();
            $table->decimal('quantite', 10, 2)->default(1);
            $table->decimal('montant_estime', 14, 2)->nullable();
            $table->uuid('fournisseur_uuid')->nullable()->index();
            $table->boolean('urgent')->default(false);
            $table->boolean('fait')->default(false);
            $table->date('fait_le')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achats');
    }
};
