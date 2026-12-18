<?php

namespace App\Policies;

use App\Models\Projet;
use App\Models\User;

/**
 * Confidentialité stricte : un projet n'est accessible qu'à son propriétaire
 * et aux administrateurs EVIDENCIA, jamais aux autres managers (même session).
 */
class ProjetPolicy
{
    public function voir(User $user, Projet $projet): bool
    {
        return $user->estAdmin() || $projet->user_id === $user->id;
    }

    public function modifier(User $user, Projet $projet): bool
    {
        return $projet->user_id === $user->id;
    }

    public function supprimer(User $user, Projet $projet): bool
    {
        return $projet->user_id === $user->id;
    }
}
