<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function bootstrap(Request $request, DashboardController $dashboard): JsonResponse
    {
        $user = $request->user();
        $admin = $user?->isAdmin() ? $user : null;

        return response()->json([
            'data' => [
                'csrf_token' => $request->session()->token(),
                'user' => $admin ? $this->userPayload($admin) : null,
                'dashboard' => $admin && $request->boolean('include_dashboard') ? $dashboard->payload() : null,
            ],
        ]);
    }

    public function csrf(Request $request): JsonResponse
    {
        return response()->json(['data' => ['token' => $request->session()->token()]]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = trim($credentials['email']);
        $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first();

        if (! $user || ! $user->isAdmin() || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Identifiants invalides.'], 422);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json(['data' => [
            ...$this->userPayload($user),
            'csrf_token' => $request->session()->token(),
        ]]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => $user?->isAdmin() ? $this->userPayload($user) : null,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
