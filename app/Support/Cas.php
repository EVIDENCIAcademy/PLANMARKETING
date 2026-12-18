<?php

namespace App\Support;

/** Entreprises fictives d'exemple (contenus/cas/*.json). */
class Cas
{
    public const FAMILLES = ['industrie' => 'Industrie', 'services-entreprises' => 'Services aux entreprises', 'services-particuliers' => 'Services aux particuliers', 'commerce' => 'Commerce et distribution'];

    public static function pour(string $famille): array
    {
        return Contenus::lire('cas/'.$famille.'.json');
    }

    public static function section(string $famille, string $code): ?array
    {
        return self::pour($famille)['sections'][$code] ?? null;
    }
}
