<?php

namespace App\Support;

/** Transforme une valeur saisie en lignes de texte courtes (rappels de cohérence, aperçus). */
class Resume
{
    /** @return string[] */
    public static function lignes(?array $champ, mixed $v): array
    {
        if (! $champ || ! Schema::estRempli($v)) {
            return [];
        }
        return match ($champ['type']) {
            'liste' => array_values(array_filter(array_map('trim', $v), fn ($x) => $x !== '')),
            'tableau' => array_values(array_filter(array_map(function ($ligne) use ($champ) {
                $morceaux = [];
                foreach (array_slice($champ['colonnes'], 0, 3) as $col) {
                    $x = $ligne[$col['cle']] ?? '';
                    if (Schema::estRempli($x)) {
                        $morceaux[] = is_numeric($x) && ($col['monnaie'] ?? false) ? number_format((float) $x, 0, ',', ' ').' DZD' : (string) $x;
                    }
                }
                return implode(' — ', $morceaux);
            }, $v))),
            default => [is_numeric($v) && ($champ['monnaie'] ?? false) ? number_format((float) $v, 0, ',', ' ').' DZD' : (string) $v],
        };
    }
}
