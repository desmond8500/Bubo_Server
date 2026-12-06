<?php

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('un emprunt à plusieurs personnes et ses remboursements se synchronisent', function () {
    Sanctum::actingAs(User::factory()->create());
    $moussa = (string) Str::uuid();
    $awa = (string) Str::uuid();
    $emprunt = (string) Str::uuid();

    $this->postJson('/api/sync', [
        'personnes' => [
            ['uuid' => $moussa, 'nom' => 'Moussa'],
            ['uuid' => $awa, 'nom' => 'Awa', 'telephone' => '77 000 00 00'],
        ],
        'emprunts' => [[
            'uuid' => $emprunt,
            'description' => 'Loyer de janvier',
            'sens' => 'emprunt',
            'montant' => 100000,
            'parts' => [
                ['personne_uuid' => $moussa, 'montant' => 60000],
                ['personne_uuid' => $awa, 'montant' => 40000],
            ],
            'date' => '2026-12-01',
        ]],
        'remboursements' => [
            ['uuid' => (string) Str::uuid(), 'emprunt_uuid' => $emprunt, 'personne_uuid' => $moussa, 'montant' => 20000,
                'date' => '2026-12-05', 'mode_paiement' => 'wave'],
        ],
    ])
        ->assertOk()
        ->assertJsonCount(2, 'personnes')
        ->assertJsonPath('emprunts.0.sens', 'emprunt')
        ->assertJsonPath('emprunts.0.parts.1.personne_uuid', $awa)
        ->assertJsonPath('remboursements.0.montant', 20000)
        ->assertJsonPath('remboursements.0.personne_uuid', $moussa);
});

test('personnes et remboursements restent privés', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/sync', ['personnes' => [['uuid' => (string) Str::uuid(), 'nom' => 'Moussa']]])->assertOk();

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/sync', [])->assertOk()->assertJsonCount(0, 'personnes');
});

test('un sens inconnu ou une part sans personne sont refusés', function () {
    Sanctum::actingAs(User::factory()->create());
    $base = ['uuid' => (string) Str::uuid(), 'description' => 'Prêt', 'montant' => 1000, 'date' => '2026-12-01'];

    $this->postJson('/api/sync', ['emprunts' => [[...$base, 'sens' => 'don']]])->assertUnprocessable();
    $this->postJson('/api/sync', ['emprunts' => [[...$base, 'parts' => [['montant' => 1000]]]]])->assertUnprocessable();
});
