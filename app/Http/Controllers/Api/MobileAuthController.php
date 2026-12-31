<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MobileGoogleVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MobileAuthController extends Controller
{
    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 ()-]{8,24}$/'],
            'password' => 'required|string|min:8|max:128|confirmed',
        ]);
        $user = User::create([
            'name' => trim($data['first_name'].' '.$data['last_name']),
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => preg_replace('/[ ()-]/', '', $data['phone']),
            'password' => $data['password'],
        ]);

        return $this->session($user, 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string|max:128']);
        $user = User::where('email', strtolower(trim($data['email'])))->first();
        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email or password is incorrect.']);
        }

        return $this->session($user);
    }

    public function google(Request $request, MobileGoogleVerifier $verifier)
    {
        $data = $request->validate(['id_token' => 'required|string|max:10000']);
        $claims = $verifier->verify($data['id_token']);
        $user = User::where('google_id', $claims['sub'])->first();
        if (! $user) {
            // Do not automatically link a password account using an email claim.
            if (User::where('email', $claims['email'])->exists()) {
                throw ValidationException::withMessages(['google' => 'This email already has an account. Please sign in with your password.']);
            }
            $user = User::create([
                'name' => $claims['name'] ?? 'Google customer',
                'first_name' => $claims['given_name'] ?? '',
                'last_name' => $claims['family_name'] ?? '',
                'email' => $claims['email'],
                'google_id' => $claims['sub'],
                'password' => null,
            ]);
        }

        return $this->session($user);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out.']);
    }

    private function session(User $user, int $status = 200)
    {
        return response()->json([
            'token' => $user->createToken('mobile', ['*'], now()->addDays(30))->plainTextToken,
            'user' => $this->profile($user),
        ], $status);
    }

    private function profile(User $user): array
    {
        return $user->only(['id', 'name', 'first_name', 'last_name', 'email', 'phone']);
    }
}
