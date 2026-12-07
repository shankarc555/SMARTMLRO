<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'organization_name' => ['required', 'string', 'max:255'],
            'country_code' => ['required', 'string', 'size:2', 'alpha'],
            'regulatory_framework' => ['nullable', 'string', 'max:120'],
            'entity_type' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $baseSlug = Str::slug($validated['organization_name']) ?: 'organization';
            $slug = $baseSlug;
            $counter = 1;

            while (Organization::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $organization = Organization::create([
                'name' => $validated['organization_name'],
                'slug' => $slug,
                'country_code' => strtoupper($validated['country_code']),
                'regulatory_framework' => $validated['regulatory_framework'] ?? null,
                'entity_type' => $validated['entity_type'] ?? null,
                'status' => 'active',
                'created_by' => $user->id,
            ]);

            $organization->users()->attach($user->id, [
                'role' => 'organization_admin',
                'status' => 'active',
                'joined_at' => now(),
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
