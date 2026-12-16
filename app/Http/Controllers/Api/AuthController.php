<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
        ]);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
        // Le tout premier compte est administrateur, les suivants sont membres.
        $user->role = User::count() === 0 ? 'admin' : 'membre';
        $user->save();

        Journal::enregistrer($user, 'register', 'users', null, "Compte créé ({$user->role})");

        return $this->tokenResponse($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            Journal::enregistrer(null, 'login_echec', 'users', null, null, ['email' => $data['email']]);

            throw ValidationException::withMessages(['email' => ['Identifiants incorrects.']]);
        }

        Journal::enregistrer($user, 'login');

        return $this->tokenResponse($user);
    }

    public function logout(Request $request): JsonResponse
    {
        Journal::enregistrer($request->user(), 'logout');
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté']);
    }

    /** Changer son mot de passe (par exemple après un mot de passe temporaire) : les autres sessions sont fermées. */
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8), 'different:current_password'],
        ], ['password.different' => 'Le nouveau mot de passe doit être différent de l’actuel.']);

        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Mot de passe actuel incorrect.']]);
        }

        $user->password = Hash::make($data['password']);
        $user->save();
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        Journal::enregistrer($user, 'mot_de_passe_change', 'users', null, 'Mot de passe changé');

        return response()->json(['message' => 'Mot de passe changé.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user()->only(['id', 'name', 'email', 'role']));
    }

    private function tokenResponse(User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => $user->only(['id', 'name', 'email', 'role']),
        ], $status);
    }
}
