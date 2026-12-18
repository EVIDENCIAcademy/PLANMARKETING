<?php

namespace App\Support;

class MotDePasse
{
    /** Mot de passe lisible (sans caractères ambigus : 0/O, 1/l/I), 10 caractères. */
    public static function generer(int $longueur = 10): string
    {
        $lettres = 'abcdefghjkmnpqrstuvwxyz';
        $majuscules = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $chiffres = '23456789';
        $tous = $lettres.$majuscules.$chiffres;
        $mdp = [
            $majuscules[random_int(0, strlen($majuscules) - 1)],
            $chiffres[random_int(0, strlen($chiffres) - 1)],
            $lettres[random_int(0, strlen($lettres) - 1)],
        ];
        while (count($mdp) < $longueur) {
            $mdp[] = $tous[random_int(0, strlen($tous) - 1)];
        }
        for ($i = count($mdp) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$mdp[$i], $mdp[$j]] = [$mdp[$j], $mdp[$i]];
        }
        return implode('', $mdp);
    }
}
