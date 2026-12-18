<?php

namespace App\Support;

use RuntimeException;

/**
 * Lecture des contenus pédagogiques (dossier contenus/), modifiables sans développeur.
 */
class Contenus
{
    private static array $cache = [];

    public static function chemin(string $fichier): string
    {
        return base_path('contenus/'.$fichier);
    }

    public static function lire(string $fichier): array
    {
        if (isset(self::$cache[$fichier])) {
            return self::$cache[$fichier];
        }
        $chemin = self::chemin($fichier);
        if (! is_file($chemin)) {
            throw new RuntimeException("Fichier de contenu introuvable : contenus/$fichier");
        }
        $donnees = json_decode(file_get_contents($chemin), true);
        if (! is_array($donnees)) {
            throw new RuntimeException("Fichier de contenu illisible (JSON invalide) : contenus/$fichier — ".json_last_error_msg());
        }
        return self::$cache[$fichier] = $donnees;
    }

    /** @return array<int, array{code:string, libelle:string, famille:string}> */
    public static function secteurs(): array
    {
        return self::lire('secteurs.json')['secteurs'];
    }

    public static function secteur(string $code): ?array
    {
        foreach (self::secteurs() as $s) {
            if ($s['code'] === $code) {
                return $s;
            }
        }
        return null;
    }
}
