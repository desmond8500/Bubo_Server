<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Emprunts à plusieurs personnes et remboursements en plusieurs fois.
 * - personnes : les prêteurs et emprunteurs de chacun (données privées) ;
 * - emprunts.sens : « emprunt » (on m'a prêté) ou « pret » (j'ai prêté) ;
 * - emprunts.parts : part de chaque personne [{personne_uuid, montant}] ; montant reste le total ;
 * - remboursements : chaque versement, rattaché à un emprunt et à une personne.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('nom');
            $table->string('telephone')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('emprunts', function (Blueprint $table) {
            $table->string('sens')->default('emprunt')->after('description');
            $table->json('parts')->nullable()->after('montant');
        });

        Schema::create('remboursements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->uuid('emprunt_uuid')->index();
            $table->uuid('personne_uuid')->nullable();
            $table->decimal('montant', 12, 2);
            $table->date('date');
            $table->string('mode_paiement')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remboursements');
        Schema::table('emprunts', function (Blueprint $table) {
            $table->dropColumn(['sens', 'parts']);
        });
        Schema::dropIfExists('personnes');
    }
};
