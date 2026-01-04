<?php

namespace App\Http\Controllers;

use App\Models\SsoToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    // Generate a code/token for an existing user and redirect back to the provided URI with ?code=...
    public function authorizeRedirect(Request $request)
    {
        $redirectUri = $request->query('redirect_uri');
        $email = $request->query('email');

        if (! $redirectUri) {
            return response()->json(['message' => 'redirect_uri required'], 422);
        }

        if (! $email) {
            return response()->json(['message' => 'email required'], 422);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return response()->json(['message' => 'User not found for SSO'], 404);
        }

        $code = Str::uuid()->toString();
        $token = 'housify_' . Str::random(32);

        SsoToken::create([
            'code' => $code,
            'token' => $token,
            'user_id' => $user->id,
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        $separator = str_contains($redirectUri, '?') ? '&' : '?';

        return redirect($redirectUri . $separator . 'code=' . urlencode($code));
    }

    // Exchange code for token
    public function exchangeToken(Request $request)
    {
        $code = $request->input('code');
        if (! $code) {
            return response()->json(['message' => 'code is required'], 422);
        }

        $record = SsoToken::where('code', $code)->first();
        if (! $record || ! $record->isValid()) {
            return response()->json(['message' => 'invalid or expired code'], 400);
        }

        return response()->json([
            'token' => $record->token,
            'expires_at' => $record->expires_at,
        ]);
    }

    // Simple API login to issue an SSO token using email/password
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! \Illuminate\Support\Facades\Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = 'housify_' . Str::random(32);
        $code = Str::uuid()->toString();

        $record = SsoToken::create([
            'code' => $code,
            'token' => $token,
            'user_id' => $user->id,
            'expires_at' => Carbon::now()->addMinutes(30),
        ]);

        return response()->json([
            'token' => $record->token,
            'expires_at' => $record->expires_at,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $user->role ?? 'client',
            ],
        ]);
    }

    // Userinfo endpoint using bearer token
    public function user(Request $request)
    {
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $record = SsoToken::where('token', $token)->first();
        if (! $record || ! $record->isValid()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $user = $record->user;
        if (! $user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'roles' => [
                    ['name' => $user->role ?? 'client'],
                ],
                'role' => $user->role ?? 'client',
                'user_type' => $user->role ?? 'client',
            ],
        ]);
    }
}
