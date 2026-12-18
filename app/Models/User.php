<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_MANAGER = 'manager';

    protected $fillable = [
        'identifiant', 'nom', 'prenom', 'email', 'entreprise', 'role', 'actif',
        'doit_changer_mdp', 'session_formation_id', 'acces_jusqu_au', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
            'doit_changer_mdp' => 'boolean',
            'acces_jusqu_au' => 'date',
            'derniere_connexion' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function estAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Le compte peut-il se connecter aujourd'hui ? */
    public function peutSeConnecter(): bool
    {
        if (! $this->actif) {
            return false;
        }
        return $this->acces_jusqu_au === null || $this->acces_jusqu_au->endOfDay()->isFuture();
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    public function sessionFormation(): BelongsTo
    {
        return $this->belongsTo(SessionFormation::class);
    }

    public function projets(): HasMany
    {
        return $this->hasMany(Projet::class);
    }
}
