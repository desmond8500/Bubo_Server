<?php

use App\Models\Recette;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

function uneRecette(string $nom = 'Thiéboudienne', array $extra = []): array
{
    return array_merge([
        'uuid' => (string) Str::uuid(),
        'nom' => $nom,
        'moments' => ['dejeuner', 'fete'],
        'type_plat' => 'plat',
        'personnes' => 6,
        'duree' => 120,
        'difficulte' => 'moyen',
        'ingredients' => "1 kg de poisson\n500 g de riz brisé",
        'etapes' => "Préparer le poisson\nCuire le riz dans le bouillon",
    ], $extra);
}

test('les recettes sont communes et gardent leurs moments', function () {
    $alice = User::factory()->create(['name' => 'Alice']);
    Sanctum::actingAs($alice);
    $this->postJson('/api/sync', ['recettes' => [uneRecette()]])
        ->assertOk()
        ->assertJsonPath('recettes.0.moments', ['dejeuner', 'fete']);

    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/recettes')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.nom', 'Thiéboudienne')
        ->assertJsonPath('0.duree', 120)
        ->assertJsonPath('0.auteur.name', 'Alice');
});

test('un moment ou une difficulté inconnus sont refusés', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/sync', ['recettes' => [uneRecette('Brunch', ['moments' => ['gouter_de_nuit']])]])
        ->assertUnprocessable();
    $this->postJson('/api/sync', ['recettes' => [uneRecette('Brunch', ['difficulte' => 'extreme'])]])
        ->assertUnprocessable();

    expect(Recette::count())->toBe(0);
});

test('une recette supprimée part à la corbeille', function () {
    Sanctum::actingAs(User::factory()->create());
    $recette = uneRecette('Bouillie de mil', ['moments' => ['petit_dejeuner']]);

    $this->postJson('/api/sync', ['recettes' => [$recette]])->assertOk();
    $this->postJson('/api/sync', ['recettes' => [array_merge($recette, ['deleted' => true])]])
        ->assertOk()
        ->assertJsonCount(0, 'recettes');

    expect(Recette::withTrashed()->count())->toBe(1);
});
