<?php

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('la liste d’achats est commune au foyer', function () {
    $awa = User::factory()->create(['role' => 'membre']);
    $moussa = User::factory()->create(['role' => 'membre']);
    $riz = (string) Str::uuid();

    Sanctum::actingAs($awa);
    $this->postJson('/api/sync', ['achats' => [[
        'uuid' => $riz, 'designation' => 'Riz', 'quantite' => 2, 'montant_estime' => 13000,
        'fournisseur_uuid' => (string) Str::uuid(), 'urgent' => true, 'fait' => false,
    ]]])->assertOk();

    Sanctum::actingAs($moussa);
    $this->postJson('/api/sync', [])
        ->assertOk()
        ->assertJsonPath('achats.0.designation', 'Riz')
        ->assertJsonPath('achats.0.urgent', true)
        ->assertJsonPath('achats.0.auteur.name', $awa->name);
});

test('un membre peut cocher l’achat d’un autre, un lecteur non', function () {
    $awa = User::factory()->create(['role' => 'membre']);
    $moussa = User::factory()->create(['role' => 'membre']);
    $lecteur = User::factory()->create(['role' => 'lecteur']);
    $uuid = (string) Str::uuid();
    $ligne = ['uuid' => $uuid, 'designation' => 'Savon', 'quantite' => 3, 'fait' => false];

    Sanctum::actingAs($awa);
    $this->postJson('/api/sync', ['achats' => [$ligne]])->assertOk();

    Sanctum::actingAs($lecteur);
    $this->postJson('/api/sync', ['achats' => [[...$ligne, 'fait' => true, 'fait_le' => '2026-12-16']]])
        ->assertOk()->assertJsonPath('refuses.achats', 1)->assertJsonPath('achats.0.fait', false);

    Sanctum::actingAs($moussa);
    $this->postJson('/api/sync', ['achats' => [[...$ligne, 'fait' => true, 'fait_le' => '2026-12-16']]])
        ->assertOk()->assertJsonPath('achats.0.fait', true)->assertJsonPath('achats.0.fait_le', '2026-12-16')
        // L'auteur reste la personne qui a ajouté l'achat.
        ->assertJsonPath('achats.0.auteur.name', $awa->name);

    // Et le retirer de la liste.
    $this->postJson('/api/sync', ['achats' => [[...$ligne, 'deleted' => true]]])
        ->assertOk()->assertJsonCount(0, 'achats');
});

test('un achat sans article ni désignation est refusé', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/sync', ['achats' => [['uuid' => (string) Str::uuid(), 'quantite' => 1]]])
        ->assertUnprocessable();
});
