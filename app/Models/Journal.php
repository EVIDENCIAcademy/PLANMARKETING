<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    protected $table = 'journal';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'cible', 'ip'];

    public static function noter(string $action, ?string $cible = null, ?int $userId = null): void
    {
        static::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'cible' => $cible ? mb_substr($cible, 0, 190) : null,
            'ip' => request()?->ip(),
        ]);
    }
}
