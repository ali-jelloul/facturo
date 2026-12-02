<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function showCompany(Request $request)
    {
        return response()->json(['company' => $request->user()->company]);
    }

    public function updateCompany(Request $request)
    {
        $company = $request->user()->company;

        $data = $request->validate([
            'raison_sociale' => ['required', 'string', 'max:255'],
            'ice' => ['nullable', 'string', 'max:50'],
            'if' => ['nullable', 'string', 'max:50'],
            'rc' => ['nullable', 'string', 'max:50'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'devise' => ['nullable', 'string', 'max:10'],
            'tva_defaut' => ['nullable', 'numeric', Rule::in([0, 7, 10, 14, 20])],
        ]);

        if (array_key_exists('if', $data)) {
            $data['if_fiscal'] = $data['if'];
            unset($data['if']);
        }

        $company->update($data);

        return response()->json(['company' => $company->fresh()]);
    }

    public function showTemplates(Request $request)
    {
        return response()->json([
            'templates' => $request->user()->company->templatesComplets(),
        ]);
    }

    public function updateTemplates(Request $request)
    {
        $company = $request->user()->company;

        $rules = [];
        foreach (Company::TYPES_DOCUMENTS as $type) {
            $rules[$type] = ['nullable', Rule::in(Company::TEMPLATES)];
        }

        $data = $request->validate($rules);

        $company->update([
            'templates' => array_merge($company->templatesComplets(), array_filter($data)),
        ]);

        return response()->json(['templates' => $company->fresh()->templatesComplets()]);
    }

    public function showNumerotation(Request $request)
    {
        return response()->json([
            'prefixes' => $request->user()->company->prefixesComplets(),
        ]);
    }

    public function updateNumerotation(Request $request)
    {
        $company = $request->user()->company;

        $rules = [];
        foreach (Company::TYPES_DOCUMENTS as $type) {
            $rules[$type] = ['nullable', 'string', 'max:10'];
        }

        $data = $request->validate($rules);

        $company->update([
            'prefixes' => array_merge($company->prefixesComplets(), array_filter($data)),
        ]);

        return response()->json(['prefixes' => $company->fresh()->prefixesComplets()]);
    }
}
