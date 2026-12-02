<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'company.raison_sociale' => ['required', 'string', 'max:255'],
            'company.ice' => ['nullable', 'string', 'max:50'],
            'company.if' => ['nullable', 'string', 'max:50'],
            'company.rc' => ['nullable', 'string', 'max:50'],
            'company.adresse' => ['nullable', 'string', 'max:255'],
            'company.ville' => ['nullable', 'string', 'max:100'],
            'company.telephone' => ['nullable', 'string', 'max:50'],
            'company.email' => ['nullable', 'email', 'max:255'],
            'user.name' => ['required', 'string', 'max:255'],
            'user.email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'user.password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        [$company, $user] = DB::transaction(function () use ($data) {
            $companyData = $data['company'];
            // « if » est exposé en JSON mais stocké en colonne if_fiscal.
            if (array_key_exists('if', $companyData)) {
                $companyData['if_fiscal'] = $companyData['if'];
                unset($companyData['if']);
            }

            $company = Company::create($companyData);

            $user = User::create([
                'company_id' => $company->id,
                'name' => $data['user']['name'],
                'email' => $data['user']['email'],
                'password' => $data['user']['password'],
                'role' => 'admin',
            ]);

            return [$company, $user];
        });

        $token = $user->createToken('facturo')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userResource($user),
            'company' => $company,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Identifiants incorrects.',
            ], 401);
        }

        $token = $user->createToken('facturo')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userResource($user),
            'company' => $user->company,
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $this->userResource($user),
            'company' => $user->company,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    /** Changement de son propre mot de passe (tous les rôles authentifiés). */
    public function changerMotDePasse(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Le mot de passe actuel est incorrect.',
            ], 422);
        }

        $user->update(['password' => $data['password']]);

        return response()->json(['message' => 'Mot de passe modifié.']);
    }

    private function userResource(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ];
    }
}
