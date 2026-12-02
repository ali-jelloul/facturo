<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Gestion de l'équipe (admin uniquement) : liste, ajout, changement de
 * rôle et suppression des utilisateurs de l'entreprise.
 */
class EquipeController extends Controller
{
    public function index(Request $request)
    {
        $users = User::where('company_id', $request->user()->company_id)
            ->orderBy('name')
            ->get();

        return response()->json([
            'users' => $users->map(fn (User $u) => $this->ressource($u)),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['assistant', 'user'])],
        ]);

        $user = User::create([
            'company_id' => $request->user()->company_id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
        ]);

        return response()->json(['user' => $this->ressource($user)], 201);
    }

    public function update(Request $request, int $id)
    {
        $user = $this->trouver($request, $id);

        $data = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        if ($user->role === 'admin' && $data['role'] !== 'admin' && $this->estDernierAdmin($request, $user)) {
            return response()->json([
                'message' => 'Impossible de retirer le rôle administrateur au dernier administrateur de l’entreprise.',
            ], 422);
        }

        $user->update(['role' => $data['role']]);

        return response()->json(['user' => $this->ressource($user->fresh())]);
    }

    public function destroy(Request $request, int $id)
    {
        $user = $this->trouver($request, $id);

        if ($user->role === 'admin' && $this->estDernierAdmin($request, $user)) {
            return response()->json([
                'message' => 'Impossible de supprimer le dernier administrateur de l’entreprise.',
            ], 422);
        }

        $user->delete();

        return response()->json(['message' => 'Membre de l’équipe supprimé.']);
    }

    /** Ne retourne l'utilisateur que s'il appartient à l'entreprise de l'utilisateur (sinon 404). */
    private function trouver(Request $request, int $id): User
    {
        return User::where('company_id', $request->user()->company_id)->findOrFail($id);
    }

    private function estDernierAdmin(Request $request, User $user): bool
    {
        return User::where('company_id', $request->user()->company_id)
            ->where('role', 'admin')
            ->where('id', '!=', $user->id)
            ->count() === 0;
    }

    private function ressource(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'created_at' => $user->created_at?->toDateTimeString(),
        ];
    }
}
