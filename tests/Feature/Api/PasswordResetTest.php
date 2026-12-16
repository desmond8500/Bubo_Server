<?php

use App\Mail\CodeReinitialisation;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

function codeEnvoye(): string
{
    $code = null;
    Mail::assertSent(CodeReinitialisation::class, function (CodeReinitialisation $mail) use (&$code) {
        $code = $mail->code;

        return true;
    });

    return $code;
}

test('un code envoyé par e-mail permet de choisir un nouveau mot de passe', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'awa@example.com', 'password' => Hash::make('ancien-mdp')]);
    $user->createToken('vieux');

    $this->postJson('/api/forgot-password', ['email' => 'AWA@example.com'])->assertOk();
    $code = codeEnvoye();
    expect($code)->toMatch('/^\d{6}$/');

    $this->postJson('/api/reset-password', [
        'email' => 'awa@example.com', 'code' => $code, 'password' => 'nouveau-mdp', 'password_confirmation' => 'nouveau-mdp',
    ])->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email']]);

    $user->refresh();
    expect(Hash::check('nouveau-mdp', $user->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(1);

    // Le code ne sert qu'une fois.
    $this->postJson('/api/reset-password', [
        'email' => 'awa@example.com', 'code' => $code, 'password' => 'encore-autre', 'password_confirmation' => 'encore-autre',
    ])->assertUnprocessable();
});

test('une adresse inconnue reçoit la même réponse, sans e-mail', function () {
    Mail::fake();
    $this->postJson('/api/forgot-password', ['email' => 'personne@example.com'])
        ->assertOk()->assertJsonPath('message', 'Si un compte existe avec cette adresse, un code vient d’y être envoyé.');
    Mail::assertNothingSent();
});

test('un code faux est refusé, puis annulé après 5 essais', function () {
    Mail::fake();
    User::factory()->create(['email' => 'awa@example.com']);
    $this->postJson('/api/forgot-password', ['email' => 'awa@example.com']);
    $code = codeEnvoye();
    $faux = $code === '000000' ? '111111' : '000000';
    $essai = fn (string $c) => $this->postJson('/api/reset-password', [
        'email' => 'awa@example.com', 'code' => $c, 'password' => 'nouveau-mdp', 'password_confirmation' => 'nouveau-mdp',
    ]);

    foreach (range(1, 5) as $i) $essai($faux)->assertUnprocessable();
    // Même le bon code ne marche plus : il faut en redemander un.
    $essai($code)->assertUnprocessable()->assertJsonPath('errors.code.0', 'Code expiré ou inconnu. Demandez un nouveau code.');
});

test('un code expiré est refusé', function () {
    Mail::fake();
    User::factory()->create(['email' => 'awa@example.com']);
    $this->postJson('/api/forgot-password', ['email' => 'awa@example.com']);
    $code = codeEnvoye();

    $this->travel(16)->minutes();
    $this->postJson('/api/reset-password', [
        'email' => 'awa@example.com', 'code' => $code, 'password' => 'nouveau-mdp', 'password_confirmation' => 'nouveau-mdp',
    ])->assertUnprocessable();
});

test("un administrateur peut donner un mot de passe temporaire, pas un membre", function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $membre = User::factory()->create(['role' => 'membre']);
    $membre->createToken('session');

    Sanctum::actingAs($membre);
    $this->postJson("/api/users/{$admin->id}/password")->assertForbidden();

    Sanctum::actingAs($admin);
    $mdp = $this->postJson("/api/users/{$membre->id}/password")->assertOk()->json('password');

    expect($mdp)->toHaveLength(10)
        ->and(Hash::check($mdp, $membre->refresh()->password))->toBeTrue()
        ->and($membre->tokens()->count())->toBe(0);
});

test('changer son mot de passe demande l’actuel et ferme les autres sessions', function () {
    $user = User::factory()->create(['password' => Hash::make('temporaire1')]);
    $user->createToken('autre-telephone');
    $token = $user->createToken('ce-telephone')->plainTextToken;
    $auth = ['Authorization' => "Bearer {$token}"];

    $this->postJson('/api/password', [
        'current_password' => 'faux', 'password' => 'nouveau-mdp', 'password_confirmation' => 'nouveau-mdp',
    ], $auth)->assertUnprocessable()->assertJsonValidationErrors('current_password');

    $this->postJson('/api/password', [
        'current_password' => 'temporaire1', 'password' => 'nouveau-mdp', 'password_confirmation' => 'nouveau-mdp',
    ], $auth)->assertOk();

    expect(Hash::check('nouveau-mdp', $user->refresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(1);
});
