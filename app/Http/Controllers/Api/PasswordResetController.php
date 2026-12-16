<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\CodeReinitialisation;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Mot de passe oublié : un code à 6 chiffres est envoyé par e-mail, puis échangé contre un nouveau mot de passe.
 * - Le code est stocké haché (table password_reset_tokens), valable VALIDITE minutes, et annulé après ESSAIS erreurs.
 * - La réponse est la même que l'adresse existe ou non (on ne révèle pas quels comptes existent).
 * - Une fois le mot de passe changé, toutes les sessions du compte sont fermées et une nouvelle est ouverte.
 */
class PasswordResetController extends Controller
{
    public const VALIDITE = 15;

    public const ESSAIS = 5;

    private const MESSAGE = 'Si un compte existe avec cette adresse, un code vient d’y être envoyé.';

    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $email = mb_strtolower(trim($data['email']));
        $user = User::whereRaw('lower(email) = ?', [$email])->first();

        if ($user) {
            $code = (string) random_int(100000, 999999);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($code), 'created_at' => now()],
            );
            Cache::forget($this->essaisKey($user->email));

            try {
                Mail::to($user->email)->send(new CodeReinitialisation($user, $code));
            } catch (\Throwable $e) {
                Log::error('Envoi du code de réinitialisation impossible', ['email' => $user->email, 'erreur' => $e->getMessage()]);

                return response()->json([
                    'message' => 'L’e-mail n’a pas pu être envoyé. Demandez à un administrateur de réinitialiser votre mot de passe.',
                ], 503);
            }

            Journal::enregistrer($user, 'mot_de_passe_oublie', 'users', null, 'Code de réinitialisation envoyé');
        }

        return response()->json(['message' => self::MESSAGE]);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);
        $email = mb_strtolower(trim($data['email']));
        $user = User::whereRaw('lower(email) = ?', [$email])->first();
        $ligne = $user ? DB::table('password_reset_tokens')->where('email', $user->email)->first() : null;

        $invalide = fn (string $message) => ValidationException::withMessages(['code' => [$message]]);

        if (! $user || ! $ligne || Carbon::parse($ligne->created_at)->addMinutes(self::VALIDITE)->isPast()) {
            if ($ligne) DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            throw $invalide('Code expiré ou inconnu. Demandez un nouveau code.');
        }

        if (! Hash::check(preg_replace('/\D/', '', $data['code']), $ligne->token)) {
            // add() d'abord : certains magasins de cache (base de données) n'incrémentent pas une clé absente.
            Cache::add($this->essaisKey($user->email), 0, now()->addMinutes(self::VALIDITE));
            $essais = (int) Cache::increment($this->essaisKey($user->email));
            if ($essais >= self::ESSAIS) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                Cache::forget($this->essaisKey($user->email));
                throw $invalide('Trop d’essais : ce code est annulé. Demandez-en un nouveau.');
            }
            throw $invalide('Code incorrect.');
        }

        $user->password = Hash::make($data['password']);
        $user->save();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        Cache::forget($this->essaisKey($user->email));
        $user->tokens()->delete();

        Journal::enregistrer($user, 'mot_de_passe_reinitialise', 'users', null, 'Mot de passe changé avec un code');

        return response()->json([
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => $user->only(['id', 'name', 'email', 'role']),
        ]);
    }

    private function essaisKey(string $email): string
    {
        return 'reset-essais:'.sha1(mb_strtolower($email));
    }
}
