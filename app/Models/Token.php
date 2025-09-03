<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Models\User; // <- ESSE IMPORT FALTAVA

class Token extends Model
{
    protected $fillable = [
        'user_id',
        'access_token',
        'refresh_token',
        'expires_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function generateFor(User $user)
    {
        return self::create([
            'user_id'       => $user->id,
            'access_token'  => Str::random(60),
            'refresh_token' => Str::random(60),
            'expires_at'    => now()->addHour(), // Access token = 1 hora
        ]);
    }
}
