<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recettes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('nom');
            $table->text('description')->nullable();
            // Moments du repas : petit_dejeuner, dejeuner, diner, fete (plusieurs possibles).
            $table->json('moments')->nullable();
            $table->string('type_plat')->nullable();
            $table->unsignedSmallInteger('personnes')->nullable();
            $table->unsignedSmallInteger('duree')->nullable(); // minutes
            $table->string('difficulte')->nullable();
            $table->text('ingredients')->nullable(); // un ingrédient par ligne
            $table->text('etapes')->nullable(); // une étape par ligne
            $table->json('images')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recettes');
    }
};
