<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Gestion des utilisateurs et de leurs rôles (routes réservées aux administrateurs). */
class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::orderBy('id')->get(['id', 'name', 'email', 'role']));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        if ($user->role === 'admin' && $data['role'] !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            throw ValidationException::withMessages(['role' => ['Il doit rester au moins un administrateur.']]);
        }

        $ancien = $user->role;

        if ($ancien !== $data['role']) {
            $user->role = $data['role'];
            $user->save();

            Journal::enregistrer($request->user(), 'role', 'users', null, "{$user->name} : {$ancien} → {$user->role}");
        }

        return response()->json($user->only(['id', 'name', 'email', 'role']));
    }

    /**
     * Mot de passe oublié, sans e-mail : l'administrateur génère un mot de passe temporaire à transmettre à la personne,
     * qui le change ensuite. Les sessions ouvertes de ce compte sont fermées.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        // Sans caractères ambigus (0/O, 1/l/I) pour qu'il se dicte et se recopie facilement.
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $temporaire = collect(range(1, 10))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');

        $user->password = Hash::make($temporaire);
        $user->save();
        if ($user->id !== $request->user()->id) $user->tokens()->delete();

        Journal::enregistrer($request->user(), 'mot_de_passe_temporaire', 'users', null, "Mot de passe temporaire pour {$user->name}");

        return response()->json(['password' => $temporaire]);
    }
}
