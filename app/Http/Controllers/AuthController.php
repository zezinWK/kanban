<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use App\Models\User;

class AuthController extends Controller
{
    private function makeToken($length = 10) {
        $s = '';
        for ($i = 0; $i < $length; $i++) {
            $s .= random_int(0, 9);
        }
        return $s;
    }

    private function issueToken($userId, $name, $abilities, $ttlMinutes) {
        $tokenPlain = $this->makeToken();
        $hashed = hash('sha256', $tokenPlain);
        $now = Carbon::now();
        $expiresAt = $now->copy()->addMinutes($ttlMinutes);

        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => User::class,
            'tokenable_id'   => $userId,
            'name'           => $name,
            'token'          => $hashed,
            'abilities'      => json_encode($abilities),
            'expires_at'     => $expiresAt,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        return ['plain' => $tokenPlain, 'expires_at' => $expiresAt->toIso8601String()];
    }

    private function checkAccess(Request $request, $ability = null) {
        $tokenPlain = $request->bearerToken();
        if (!$tokenPlain) return null;

        $token = DB::table('personal_access_tokens')
            ->where('token', hash('sha256', $tokenPlain))
            ->first();

        if (!$token) return null;

        if ($token->expires_at && Carbon::parse($token->expires_at)->isPast()) {
            DB::table('personal_access_tokens')->where('id', $token->id)->delete();
            return null;
        }

        $abilities = json_decode($token->abilities ?: '[]', true);
        if ($ability && !in_array($ability, $abilities) && !in_array('*', $abilities)) {
            return null;
        }

        return $token;
    }

    public function login(Request $request) {
        $data = $request->validate([
            'email' => ['required','email'],
            'password' => ['required','string'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['error'=>'Credenciais inválidas'], 401);
        }

        $access  = $this->issueToken($user->id, 'access', ['*'], 60);      // 1 hora
        $refresh = $this->issueToken($user->id, 'refresh', ['refresh'], 60*24*14); // 14 dias

        return response()->json([
            'access_token'  => $access['plain'],
            'refresh_token' => $refresh['plain'],
            'expires_at'    => $access['expires_at'],
            'user'          => $user,
        ]);
    }

    public function refresh(Request $request) {
        $data = $request->validate(['refresh_token' => 'required|string']);

        $token = DB::table('personal_access_tokens')
            ->where('token', hash('sha256', $data['refresh_token']))
            ->first();

        if (!$token) return response()->json(['error' => 'Refresh inválido'], 401);
        if ($token->expires_at && Carbon::parse($token->expires_at)->isPast()) {
            return response()->json(['error' => 'Refresh expirado'], 401);
        }

        DB::table('personal_access_tokens')->where('id', $token->id)->delete();

        $access  = $this->issueToken($token->tokenable_id, 'access', ['*'], 60);
        $refresh = $this->issueToken($token->tokenable_id, 'refresh', ['refresh'], 60*24*14);

        return response()->json([
            'access_token'  => $access['plain'],
            'refresh_token' => $refresh['plain'],
            'expires_at'    => $access['expires_at'],
        ]);
    }

    public function logout(Request $request) {
        $token = $this->checkAccess($request);
        if (!$token) return response()->json(['error'=>'Não autenticado'], 401);

        DB::table('personal_access_tokens')->where('id', $token->id)->delete();
        return response()->json(['message'=>'Logout realizado com sucesso']);
    }
}
