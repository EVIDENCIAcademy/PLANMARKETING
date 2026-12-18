<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Lecture et validation d'un fichier CSV de managers.
 * Colonnes reconnues (ordre libre, en-tête obligatoire) : identifiant, nom, prenom, entreprise, email.
 * L'identifiant est facultatif : à défaut, il est construit à partir de prenom.nom.
 * Tout ou rien : si une seule ligne est invalide, rien n'est importé.
 */
class ImportCsv
{
    public const COLONNES = ['identifiant', 'nom', 'prenom', 'entreprise', 'email'];
    public const MAX_LIGNES = 500;

    /** @return array{lignes: array<int, array>, erreurs: array<int, string>} */
    public static function analyser(string $contenu): array
    {
        $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $contenu);
        if (! mb_check_encoding($contenu, 'UTF-8')) {
            $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252');
        }
        $lignesBrutes = preg_split('/\r\n|\r|\n/', trim($contenu));
        if (! $lignesBrutes || trim($lignesBrutes[0]) === '') {
            return ['lignes' => [], 'erreurs' => [0 => 'Le fichier est vide.']];
        }
        $separateur = substr_count($lignesBrutes[0], ';') >= substr_count($lignesBrutes[0], ',') ? ';' : ',';
        $entete = array_map(fn ($c) => self::normaliserEntete($c), str_getcsv($lignesBrutes[0], $separateur));

        $manquantes = array_diff(['nom', 'prenom'], $entete);
        if ($manquantes) {
            return ['lignes' => [], 'erreurs' => [1 => 'En-tête incomplet : colonnes obligatoires manquantes ('.implode(', ', $manquantes).'). Colonnes attendues : '.implode(';', self::COLONNES).'.']];
        }
        if (count($lignesBrutes) - 1 > self::MAX_LIGNES) {
            return ['lignes' => [], 'erreurs' => [0 => 'Le fichier dépasse '.self::MAX_LIGNES.' lignes.']];
        }

        $lignes = [];
        $erreurs = [];
        $vus = [];
        foreach (array_slice($lignesBrutes, 1) as $i => $brute) {
            $numero = $i + 2;
            if (trim($brute) === '' || trim(str_replace($separateur, '', $brute)) === '') {
                continue;
            }
            $valeurs = str_getcsv($brute, $separateur);
            $ligne = [];
            foreach ($entete as $j => $col) {
                if (in_array($col, self::COLONNES, true)) {
                    $ligne[$col] = trim((string) ($valeurs[$j] ?? ''));
                }
            }
            $ligne += array_fill_keys(self::COLONNES, '');
            if ($ligne['identifiant'] === '' && $ligne['nom'] !== '' && $ligne['prenom'] !== '') {
                $ligne['identifiant'] = self::identifiantPropose($ligne['prenom'], $ligne['nom']);
            }
            $ligne['identifiant'] = Str::lower($ligne['identifiant']);

            $v = Validator::make($ligne, [
                'identifiant' => ['required', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/'],
                'nom' => ['required', 'max:100'],
                'prenom' => ['required', 'max:100'],
                'entreprise' => ['nullable', 'max:150'],
                'email' => ['nullable', 'email', 'max:190'],
            ]);
            if ($v->fails()) {
                $erreurs[$numero] = implode(' ', $v->errors()->all());
                continue;
            }
            if (isset($vus[$ligne['identifiant']])) {
                $erreurs[$numero] = "Identifiant « {$ligne['identifiant']} » en double dans le fichier (déjà ligne {$vus[$ligne['identifiant']]}).";
                continue;
            }
            $vus[$ligne['identifiant']] = $numero;
            $lignes[$numero] = $ligne;
        }

        if ($lignes) {
            $existants = User::whereIn('identifiant', array_column($lignes, 'identifiant'))->pluck('identifiant')->all();
            foreach ($lignes as $numero => $ligne) {
                if (in_array($ligne['identifiant'], $existants, true)) {
                    $erreurs[$numero] = "L'identifiant « {$ligne['identifiant']} » existe déjà.";
                    unset($lignes[$numero]);
                }
            }
        }
        if (! $lignes && ! $erreurs) {
            $erreurs[0] = 'Aucune ligne de manager trouvée sous l\'en-tête.';
        }
        ksort($erreurs);
        return ['lignes' => $lignes, 'erreurs' => $erreurs];
    }

    public static function identifiantPropose(string $prenom, string $nom): string
    {
        $base = Str::slug(Str::substr($prenom, 0, 1).'.'.$nom, '.');
        return Str::limit(str_replace('-', '.', $base), 60, '');
    }

    private static function normaliserEntete(string $colonne): string
    {
        $c = Str::lower(Str::ascii(trim($colonne)));
        $c = preg_replace('/[^a-z]/', '', $c);
        return match ($c) {
            'login', 'identifiant', 'id' => 'identifiant',
            'prenom', 'firstname' => 'prenom',
            'nom', 'lastname', 'nomdefamille' => 'nom',
            'entreprise', 'societe', 'organisation' => 'entreprise',
            'email', 'mail', 'courriel', 'adresseemail' => 'email',
            default => $c,
        };
    }
}
