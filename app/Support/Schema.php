<?php

namespace App\Support;

use App\Models\Projet;

/**
 * Formulaires des sections (contenus/sections.json) : vocabulaire adapté au projet,
 * nettoyage et validation des données, calcul de la complétude.
 */
class Schema
{
    public const MAX_TEXTE = 300;
    public const MAX_ZONE = 3000;

    public static function brut(string $code): ?array
    {
        return Contenus::lire('sections.json')['sections'][$code] ?? null;
    }

    /** Mots à substituer pour ce projet (type d'offre + famille de secteur). */
    public static function vocabulaire(Projet $projet): array
    {
        $v = Contenus::lire('vocabulaire.json');
        return ($v['type_offre'][$projet->type_offre] ?? []) + ($v['famille'][$projet->famille] ?? []);
    }

    public static function appliquer(mixed $valeur, array $vocab): mixed
    {
        if (is_string($valeur)) {
            return preg_replace_callback('/\{([a-zA-Z_]+)\}/', function ($m) use ($vocab) {
                if (isset($vocab[$m[1]])) {
                    return $vocab[$m[1]];
                }
                $bas = lcfirst($m[1]);
                return isset($vocab[$bas]) ? mb_strtoupper(mb_substr($vocab[$bas], 0, 1)).mb_substr($vocab[$bas], 1) : $m[0];
            }, $valeur);
        }
        if (is_array($valeur)) {
            return array_map(fn ($v) => self::appliquer($v, $vocab), $valeur);
        }
        return $valeur;
    }

    /** Schéma de la section adapté au projet (vocabulaire, champs B2B/B2C). */
    public static function pour(Projet $projet, string $code): ?array
    {
        $s = self::brut($code);
        if (! $s) {
            return null;
        }
        $s['champs'] = array_values(array_filter($s['champs'], fn ($c) => self::champVisible($c, $projet)));
        foreach ($s['champs'] as &$c) {
            if (isset($c['suggestions']) && is_array($c['suggestions'])) {
                $c['suggestions'] = self::suggestionsPour($c['suggestions'], $projet->clientele);
            }
        }
        $s['code'] = $code;
        return self::appliquer($s, self::vocabulaire($projet));
    }

    private static function suggestionsPour(array $sugg, string $clientele): array
    {
        if (array_is_list($sugg)) {
            return $sugg;
        }
        if ($clientele === 'les_deux') {
            return array_values(array_unique(array_merge($sugg['b2c'] ?? [], $sugg['b2b'] ?? [])));
        }
        return $sugg[$clientele] ?? [];
    }

    public static function champVisible(array $champ, Projet $projet): bool
    {
        return ! isset($champ['si']) || in_array($projet->clientele, $champ['si'], true);
    }

    /** Ne garde que les clés connues, aux bons types et longueurs. Ne bloque jamais sur un champ vide. */
    public static function nettoyer(array $schema, mixed $donnees): array
    {
        $donnees = is_array($donnees) ? $donnees : [];
        $propre = [];
        foreach (self::brut($schema['code'])['champs'] as $champ) {
            $propre[$champ['cle']] = self::nettoyerValeur($champ, $donnees[$champ['cle']] ?? null);
        }
        return $propre;
    }

    private static function nettoyerValeur(array $champ, mixed $v): mixed
    {
        switch ($champ['type']) {
            case 'texte':
            case 'fixe':
                return is_scalar($v) ? mb_substr(trim((string) $v), 0, self::MAX_TEXTE) : '';
            case 'zone':
                return is_scalar($v) ? mb_substr(trim((string) $v), 0, self::MAX_ZONE) : '';
            case 'nombre':
                if ($v === null || $v === '' || ! is_numeric(str_replace([' ', ','], ['', '.'], (string) $v))) {
                    return null;
                }
                $n = (float) str_replace([' ', ','], ['', '.'], (string) $v);
                if (isset($champ['min'])) {
                    $n = max($champ['min'], $n);
                }
                if (isset($champ['max'])) {
                    $n = min($champ['max'], $n);
                }
                return floor($n) == $n ? (int) $n : round($n, 2);
            case 'choix':
                return is_string($v) && in_array($v, $champ['options'], true) ? $v : '';
            case 'liste':
                $liste = is_array($v) ? array_values(array_filter(array_map(fn ($x) => is_scalar($x) ? mb_substr(trim((string) $x), 0, self::MAX_TEXTE) : '', $v), fn ($x) => true)) : [];
                return array_slice($liste, 0, $champ['max'] ?? 20);
            case 'tableau':
                $lignes = [];
                foreach (array_slice(is_array($v) ? array_values($v) : [], 0, $champ['max'] ?? 30) as $i => $ligne) {
                    $ligne = is_array($ligne) ? $ligne : [];
                    $propre = [];
                    foreach ($champ['colonnes'] as $col) {
                        $propre[$col['cle']] = self::nettoyerValeur($col, $ligne[$col['cle']] ?? null);
                    }
                    if (isset($champ['lignes_fixes'])) {
                        $propre[$champ['colonnes'][0]['cle']] = $champ['lignes_fixes'][$i] ?? '';
                    }
                    $lignes[] = $propre;
                }
                if (isset($champ['lignes_fixes'])) {
                    foreach ($champ['lignes_fixes'] as $i => $libelle) {
                        if (! isset($lignes[$i])) {
                            $vide = [];
                            foreach ($champ['colonnes'] as $col) {
                                $vide[$col['cle']] = $col['type'] === 'nombre' ? null : '';
                            }
                            $vide[$champ['colonnes'][0]['cle']] = $libelle;
                            $lignes[$i] = $vide;
                        }
                    }
                }
                return $lignes;
        }
        return null;
    }

    public static function estRempli(mixed $v): bool
    {
        return ! ($v === null || $v === '' || $v === []);
    }

    /**
     * Complétude (0-100) et liste des éléments manquants (libellés).
     * @return array{0:int, 1:string[]}
     */
    public static function completude(array $schema, array $donnees): array
    {
        $total = 0;
        $faits = 0;
        $manquants = [];
        foreach ($schema['champs'] as $champ) {
            if (($champ['requis'] ?? true) === false) {
                continue;
            }
            $v = $donnees[$champ['cle']] ?? null;
            if ($champ['type'] === 'liste') {
                $min = $champ['min'] ?? 1;
                $n = count(array_filter($v ?? [], fn ($x) => trim((string) $x) !== ''));
                $total += $min;
                $faits += min($n, $min);
                if ($n < $min) {
                    $manquants[] = $champ['libelle'].($min > 1 ? " ($n sur $min minimum)" : '');
                }
            } elseif ($champ['type'] === 'tableau') {
                $min = max(1, $champ['min'] ?? 1);
                $cols = array_filter($champ['colonnes'], fn ($c) => $c['type'] !== 'fixe' && ($c['requis'] ?? true));
                $lignesCompletes = 0;
                $cellules = 0;
                foreach (array_slice($v ?? [], 0, max($min, count($v ?? []))) as $ligne) {
                    $remplies = count(array_filter($cols, fn ($c) => self::estRempli($ligne[$c['cle']] ?? null)));
                    if ($remplies === count($cols)) {
                        $lignesCompletes++;
                    }
                    $cellules += $remplies;
                }
                $attendu = $min * max(1, count($cols));
                $total += $attendu;
                $faits += min($attendu, $lignesCompletes >= $min ? $attendu : $cellules);
                if ($lignesCompletes < $min) {
                    $manquants[] = $champ['libelle']." ($lignesCompletes ligne(s) complète(s) sur $min minimum)";
                }
            } else {
                $total++;
                if (self::estRempli($v)) {
                    $faits++;
                } else {
                    $manquants[] = $champ['libelle'];
                }
            }
        }
        return [$total ? (int) floor(100 * $faits / $total) : 100, $manquants];
    }

    /** Données vides conformes au schéma (pour un nouveau formulaire). */
    public static function vide(array $schema): array
    {
        return self::nettoyer($schema, []);
    }
}
