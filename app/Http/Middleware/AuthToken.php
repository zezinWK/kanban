<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\User;

class AuthToken
{
    public function handle(Request $request, Closure $next)
    {
        $tokenPlain = $request->bearerToken();
        if (!$tokenPlain) {
            return response()->json(['error' => 'Token não fornecido'], 401);
        }

        $token = DB::table('personal_access_tokens')
            ->where('token', hash('sha256', $tokenPlain))
            ->first();

        if (!$token) {
            return response()->json(['error' => 'Token inválido'], 401);
        }

        if ($token->expires_at && Carbon::parse($token->expires_at)->isPast()) {
            DB::table('personal_access_tokens')->where('id', $token->id)->delete();
            return response()->json(['error' => 'Token expirado'], 401);
        }

        $user = User::find($token->tokenable_id);
        $request->merge(['user' => $user]);

        return $next($request);
    }
}
