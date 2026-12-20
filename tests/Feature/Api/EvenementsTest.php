<?php

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('un événement et ses dépenses prévues et payées se synchronisent', function () {
    Sanctum::actingAs(User::factory()->create());
    $mariage = (string) Str::uuid();

    $this->postJson('/api/sync', [
        'evenements' => [[
            'uuid' => $mariage, 'nom' => 'Mariage de Fatou', 'type' => 'mariage', 'date' => '2027-02-14',
            'date_fin' => '2027-02-15', 'lieu' => 'Thiès', 'budget' => 1500000,
        ]],
        'depenses_evenements' => [
            ['uuid' => (string) Str::uuid(), 'evenement_uuid' => $mariage, 'designation' => 'Traiteur',
                'montant_prevu' => 700000, 'effectuee' => false],
            ['uuid' => (string) Str::uuid(), 'evenement_uuid' => $mariage, 'designation' => 'Salle',
                'montant_prevu' => 500000, 'effectuee' => true, 'montant' => 550000, 'date' => '2026-12-10',
                'mode_paiement' => 'wave'],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('evenements.0.nom', 'Mariage de Fatou')
        ->assertJsonPath('evenements.0.budget', 1500000)
        ->assertJsonPath('evenements.0.date_fin', '2027-02-15')
        ->assertJsonCount(2, 'depenses_evenements')
        ->assertJsonPath('depenses_evenements.0.effectuee', true)
        ->assertJsonPath('depenses_evenements.0.montant', 550000)
        ->assertJsonPath('depenses_evenements.1.effectuee', false)
        ->assertJsonPath('depenses_evenements.1.montant', null);
});

test('les événements restent privés', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/sync', [
        'evenements' => [['uuid' => (string) Str::uuid(), 'nom' => 'Baptême', 'date' => '2027-01-10']],
    ])->assertOk();

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/sync', [])->assertOk()->assertJsonCount(0, 'evenements');
});

test('une dépense payée sans montant ou un type inconnu sont refusés', function () {
    Sanctum::actingAs(User::factory()->create());
    $base = ['uuid' => (string) Str::uuid(), 'evenement_uuid' => (string) Str::uuid(), 'designation' => 'Sono'];

    $this->postJson('/api/sync', ['depenses_evenements' => [[...$base, 'effectuee' => true, 'date' => '2026-12-10']]])
        ->assertUnprocessable();
    $this->postJson('/api/sync', ['evenements' => [['uuid' => (string) Str::uuid(), 'nom' => 'X', 'type' => 'concert', 'date' => '2027-01-01']]])
        ->assertUnprocessable();
});

test('les participations (dons en argent ou en nature) se synchronisent et restent privées', function () {
    Sanctum::actingAs(User::factory()->create());
    $mariage = (string) Str::uuid();
    $awa = (string) Str::uuid();

    $this->postJson('/api/sync', [
        'personnes' => [['uuid' => $awa, 'nom' => 'Tante Awa']],
        'evenements' => [['uuid' => $mariage, 'nom' => 'Mariage', 'date' => '2027-02-14']],
        'participations_evenements' => [
            ['uuid' => (string) Str::uuid(), 'evenement_uuid' => $mariage, 'personne_uuid' => $awa, 'nature' => 'argent',
                'montant' => 200000, 'mode_paiement' => 'wave', 'date' => '2026-12-12'],
            ['uuid' => (string) Str::uuid(), 'evenement_uuid' => $mariage, 'nature' => 'nature', 'montant' => 60000,
                'description' => '2 sacs de riz', 'date' => '2026-12-13'],
        ],
    ])
        ->assertOk()
        ->assertJsonCount(2, 'participations_evenements')
        ->assertJsonPath('participations_evenements.0.nature', 'nature')
        ->assertJsonPath('participations_evenements.0.description', '2 sacs de riz')
        ->assertJsonPath('participations_evenements.1.personne_uuid', $awa)
        ->assertJsonPath('participations_evenements.1.montant', 200000);

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/sync', [])->assertOk()->assertJsonCount(0, 'participations_evenements');
});

test('une participation de nature inconnue est refusée', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/sync', ['participations_evenements' => [[
        'uuid' => (string) Str::uuid(), 'evenement_uuid' => (string) Str::uuid(), 'nature' => 'cheque',
        'montant' => 1000, 'date' => '2026-12-12',
    ]]])->assertUnprocessable();
});

test('les listes à faire et à améliorer d\'un événement se synchronisent et restent privées', function () {
    Sanctum::actingAs(User::factory()->create());
    $mariage = (string) Str::uuid();

    $this->postJson('/api/sync', [
        'taches_evenements' => [
            ['uuid' => (string) Str::uuid(), 'evenement_uuid' => $mariage, 'liste' => 'a_faire',
                'titre' => 'Réserver la salle', 'faite' => true, 'echeance' => '2027-01-15'],
            ['uuid' => (string) Str::uuid(), 'evenement_uuid' => $mariage, 'liste' => 'a_ameliorer',
                'titre' => 'Prévoir plus de chaises', 'note' => 'Une vingtaine de personnes debout'],
        ],
    ])
        ->assertOk()
        ->assertJsonCount(2, 'taches_evenements')
        ->assertJsonPath('taches_evenements.0.liste', 'a_ameliorer')
        ->assertJsonPath('taches_evenements.0.faite', false)
        ->assertJsonPath('taches_evenements.1.faite', true)
        ->assertJsonPath('taches_evenements.1.echeance', '2027-01-15');

    $this->postJson('/api/sync', ['taches_evenements' => [[
        'uuid' => (string) Str::uuid(), 'evenement_uuid' => $mariage, 'liste' => 'plus_tard', 'titre' => 'X',
    ]]])->assertUnprocessable();

    Sanctum::actingAs(User::factory()->create());
    $this->postJson('/api/sync', [])->assertOk()->assertJsonCount(0, 'taches_evenements');
});
