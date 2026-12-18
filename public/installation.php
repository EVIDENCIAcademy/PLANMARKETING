<?php
/**
 * Assistant d'installation — Plan Marketing EVIDENCIA.
 *
 * Fonctionne une seule fois : il écrit le fichier .env, crée les tables, le compte
 * administrateur et (au choix) les 4 cas de démonstration, puis se verrouille.
 * Il refuse de s'exécuter si .env existe déjà ou si le verrou est présent.
 */

declare(strict_types=1);

$base = is_file(__DIR__.'/chemin-application.txt') ? trim((string) file_get_contents(__DIR__.'/chemin-application.txt')) : dirname(__DIR__);
$dossierWeb = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
$verrou = $base.'/storage/installation.verrou';
$fichierJeton = $base.'/storage/installation.jeton';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

function h(?string $t): string { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); }

function page(string $titre, string $corps): never
{
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
        .'<title>'.h($titre).' · Plan Marketing EVIDENCIA</title><style>'
        .'@font-face{font-family:Nunito;src:url(fonts/Nunito-Regular.ttf)}@font-face{font-family:Nunito;font-weight:800;src:url(fonts/Nunito-ExtraBold.ttf)}'
        .'body{font-family:Nunito,system-ui,sans-serif;background:#F2FAFD;color:#0B1F3A;margin:0}main{max-width:760px;margin:32px auto;padding:0 16px}'
        .'.carte{background:#fff;border:1px solid #E1F3FA;border-radius:16px;padding:24px;margin-bottom:16px;box-shadow:0 1px 3px rgba(11,31,58,.06)}'
        .'h1{font-weight:800;margin:0 0 4px}h2{font-size:18px;font-weight:800;margin:0 0 12px}label{display:block;font-weight:700;font-size:14px;margin:12px 0 4px}'
        .'input,select{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #87CEEB;border-radius:10px;font:inherit}'
        .'.grille{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}button{background:#2C6FB7;color:#fff;border:0;border-radius:10px;padding:12px 20px;font:inherit;font-weight:800;cursor:pointer;margin-top:20px}'
        .'.ok{color:#1E7B4F}.ko{color:#B42318;font-weight:700}.erreur{background:#FDECEC;border:1px solid #F5B5B5;border-radius:12px;padding:12px 16px;color:#8A1C12}'
        .'.bandeau{background:#0B1F3A;color:#fff;padding:18px 16px}.bandeau b{color:#87CEEB}li{margin:4px 0}code{background:#E1F3FA;padding:2px 6px;border-radius:6px}.aide{font-size:13px;color:#5B6B7F}'
        .'</style></head><body><div class="bandeau"><b>EVIDENCIA</b> · Plan Marketing — installation</div><main>'.$corps.'</main></body></html>';
    exit;
}

if (is_file($verrou) || is_file($base.'/.env')) {
    http_response_code(403);
    page('Déjà installée', '<div class="carte"><h1>Application déjà installée</h1><p>Cet assistant est verrouillé. Pour la sécurité, supprimez le fichier <code>public/installation.php</code> dans le gestionnaire de fichiers de cPanel.</p><p><a href="'.h($dossierWeb).'/">Aller à la page de connexion</a></p></div>');
}

// ---------- Prérequis ----------
$prerequis = [
    'PHP 8.2 ou plus (actuel : '.PHP_VERSION.')' => version_compare(PHP_VERSION, '8.2.0', '>='),
];
foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'xml', 'ctype', 'fileinfo', 'json', 'zlib', 'gd'] as $ext) {
    $prerequis["Extension PHP $ext"] = extension_loaded($ext);
}
foreach (['storage', 'storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $d) {
    $prerequis["Dossier $d accessible en écriture"] = is_writable($base.'/'.$d);
}
$prerequis['Dossier de l\'application accessible en écriture (pour .env)'] = is_writable($base);
$prerequis['Dépendances présentes (dossier vendor)'] = is_file($base.'/vendor/autoload.php');
$prerequis['Feuilles de style et scripts compilés (public/build)'] = is_file(__DIR__.'/build/manifest.json');
$bloquant = in_array(false, $prerequis, true);

$listePrerequis = '<ul>';
foreach ($prerequis as $libelle => $ok) {
    $listePrerequis .= '<li class="'.($ok ? 'ok' : 'ko').'">'.($ok ? '✓ ' : '✗ ').h($libelle).'</li>';
}
$listePrerequis .= '</ul>';

$hote = $_SERVER['HTTP_HOST'] ?? 'plan.evidencia.dz';
$v = [
    'url' => 'https://'.$hote.$dossierWeb, 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '', 'db_pass' => '',
    'admin_id' => 'admin', 'admin_mdp' => '', 'admin_mdp2' => '', 'demo' => '1', 'conservation' => '12',
];
$erreurs = [];

// Base préparée à l'avance (fichier hors de la racine web, supprimé après installation).
$fichierBase = $base.'/storage/installation.base.json';
$basePreparee = is_file($fichierBase) ? json_decode((string) file_get_contents($fichierBase), true) : null;
$basePreparee = is_array($basePreparee) && ! empty($basePreparee['db_name']) ? $basePreparee : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $defaut) {
        $v[$k] = trim((string) ($_POST[$k] ?? ($k === 'demo' ? '0' : '')));
    }
    if ($basePreparee) {
        foreach (['db_host', 'db_port', 'db_name', 'db_user', 'db_pass'] as $k) {
            $v[$k] = (string) ($basePreparee[$k] ?? $v[$k]);
        }
    }
    $jeton = is_file($fichierJeton) ? trim((string) file_get_contents($fichierJeton)) : '';
    if ($jeton === '' || ! hash_equals($jeton, (string) ($_POST['jeton'] ?? ''))) {
        $erreurs[] = 'Formulaire expiré : rechargez la page et recommencez.';
    }
    if ($bloquant) {
        $erreurs[] = 'Corrigez d\'abord les prérequis en rouge.';
    }
    if (! preg_match('#^https://[a-z0-9.-]+(:\d+)?(/[a-z0-9._-]+)*$#i', $v['url'])) {
        $erreurs[] = 'L\'adresse du site doit commencer par https:// (ex. https://plan.evidencia.dz ou https://evidencia.dz/plan), sans barre finale.';
    }
    if (! preg_match('/^[a-z0-9._-]{3,40}$/', $v['admin_id'])) {
        $erreurs[] = 'Identifiant administrateur : 3 à 40 caractères (lettres minuscules, chiffres, point, tiret).';
    }
    $mdpGenere = $v['admin_mdp'] === '' && $v['admin_mdp2'] === '';
    if ($mdpGenere) {
        $v['admin_mdp'] = $v['admin_mdp2'] = substr(str_replace(['+', '/', '=', 'l', 'I', 'O', '0'], '', base64_encode(random_bytes(24))), 0, 10).random_int(10, 99);
    }
    if (strlen($v['admin_mdp']) < 10 || ! preg_match('/[A-Za-z]/', $v['admin_mdp']) || ! preg_match('/\d/', $v['admin_mdp'])) {
        $erreurs[] = 'Mot de passe administrateur : au moins 10 caractères, avec des lettres et des chiffres.';
    } elseif ($v['admin_mdp'] !== $v['admin_mdp2']) {
        $erreurs[] = 'Les deux mots de passe administrateur ne sont pas identiques.';
    }
    $v['conservation'] = (string) max(1, min(120, (int) $v['conservation']));

    if (! $erreurs) {
        try {
            new PDO("mysql:host={$v['db_host']};port={$v['db_port']};dbname={$v['db_name']};charset=utf8mb4", $v['db_user'], $v['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
        } catch (Throwable $e) {
            $erreurs[] = 'Connexion à la base impossible : vérifiez le nom de la base, l\'utilisateur, son mot de passe et qu\'il est bien associé à la base avec « Tous les privilèges ». ('.$e->getMessage().')';
        }
    }

    if (! $erreurs) {
        // Valeurs entre apostrophes : lues telles quelles par Laravel (aucune interprétation de $ ou \\).
        $q = fn (string $s) => ! str_contains($s, "'") ? "'".$s."'" : '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $s).'"';
        $env = implode("\n", [
            '# Plan Marketing EVIDENCIA — généré par l\'assistant d\'installation le '.date('d/m/Y H:i'),
            'APP_NAME="Plan Marketing EVIDENCIA"',
            'APP_ENV=production',
            'APP_KEY=base64:'.base64_encode(random_bytes(32)),
            'APP_DEBUG=false',
            'APP_URL='.$v['url'],
            'APP_TIMEZONE=UTC',
            'APP_LOCALE=fr',
            'APP_FALLBACK_LOCALE=fr',
            'APP_FAKER_LOCALE=fr_FR',
            '',
            'LOG_CHANNEL=daily',
            'LOG_LEVEL=warning',
            '',
            'DB_CONNECTION=mysql',
            'DB_HOST='.$q($v['db_host']),
            'DB_PORT='.(int) $v['db_port'],
            'DB_DATABASE='.$q($v['db_name']),
            'DB_USERNAME='.$q($v['db_user']),
            'DB_PASSWORD='.$q($v['db_pass']),
            '',
            'SESSION_DRIVER=database',
            'SESSION_LIFETIME=120',
            'SESSION_ENCRYPT=true',
            'SESSION_SECURE_COOKIE=true',
            'SESSION_SAME_SITE=lax',
            'SESSION_HTTP_ONLY=true',
            'SESSION_PATH='.(parse_url($v['url'], PHP_URL_PATH) ?: '/'),
            '',
            'CACHE_STORE=database',
            'QUEUE_CONNECTION=sync',
            'FILESYSTEM_DISK=local',
            '',
            'CONSERVATION_MOIS='.$v['conservation'],
            'SAUVEGARDES_A_GARDER=14',
            '',
        ]);
        file_put_contents($base.'/.env', $env);
        @chmod($base.'/.env', 0600);

        $mdpDemo = '';
        try {
            $demo = $v['demo'] === '1';
            $mdpDemo = $demo ? substr(str_replace(['+', '/', '=', 'l', 'I', 'O', '0'], '', base64_encode(random_bytes(24))), 0, 8).random_int(10, 99) : '';
            foreach (['DONNEES_DEMO' => $demo ? 'true' : 'false', 'DEMO_MOT_DE_PASSE' => $mdpDemo, 'ADMIN_IDENTIFIANT' => $v['admin_id'], 'ADMIN_MOT_DE_PASSE' => $v['admin_mdp']] as $k => $val) {
                putenv("$k=$val");
                $_ENV[$k] = $_SERVER[$k] = $val;
            }
            require $base.'/vendor/autoload.php';
            $app = require $base.'/bootstrap/app.php';
            $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
            $kernel->bootstrap();
            $kernel->call('migrate', ['--force' => true]);
            $kernel->call('db:seed', ['--force' => true]);
            // L'administrateur vient de choisir son mot de passe : pas de changement imposé.
            if (! $mdpGenere) {
                App\Models\User::where('identifiant', $v['admin_id'])->update(['doit_changer_mdp' => false]);
            }
        } catch (Throwable $e) {
            @unlink($base.'/.env');
            $erreurs[] = 'L\'installation a échoué pendant la création des tables : '.$e->getMessage();
        }

        if (! $erreurs) {
            file_put_contents($verrou, date('c'));
            @unlink($fichierJeton);
            @unlink($fichierBase);
            $demoTexte = $mdpDemo
                ? '<h2>Comptes de démonstration</h2><p>4 managers fictifs, chacun avec un plan complet de son secteur. Mot de passe commun : <code>'.h($mdpDemo).'</code> (notez-le, il n\'est affiché qu\'une fois).</p><ul><li><code>demo.industrie</code> · Laiterie des Hauts Plateaux</li><li><code>demo.services-entreprises</code> · TransOran Logistique</li><li><code>demo.services-particuliers</code> · Clinique Ennour</li><li><code>demo.commerce</code> · ElectroDar Distribution</li></ul><p class="aide">Vous pouvez désactiver ces comptes à tout moment dans Administration › Comptes.</p>'
                : '';
            page('Installation terminée', '<div class="carte"><h1 class="ok">Installation terminée</h1><p>Connectez-vous avec l\'identifiant <code>'.h($v['admin_id']).'</code> et '.($mdpGenere ? 'le mot de passe provisoire <code>'.h($v['admin_mdp']).'</code> (notez-le : il ne sera plus affiché ; vous choisirez le vôtre à la première connexion).' : 'le mot de passe que vous venez de choisir.').'</p>'.$demoTexte
                .'<h2>Deux dernières actions dans cPanel</h2><ol><li>Supprimez le fichier <code>public/installation.php</code> (il est déjà verrouillé, mais autant l\'enlever).</li><li>Ajoutez la tâche Cron décrite dans le guide (sauvegarde quotidienne et purge).</li></ol><p><a href="'.h($dossierWeb).'/connexion"><button type="button">Aller à la connexion</button></a></p></div>');
        }
    }
}

$jeton = bin2hex(random_bytes(24));
@file_put_contents($fichierJeton, $jeton);

$messages = $erreurs ? '<div class="erreur"><ul>'.implode('', array_map(fn ($e) => '<li>'.h($e).'</li>', $erreurs)).'</ul></div>' : '';
$champ = fn (string $nom, string $libelle, string $type = 'text', string $aide = '') => '<label for="'.$nom.'">'.h($libelle).'</label><input id="'.$nom.'" name="'.$nom.'" type="'.$type.'" value="'.($type === 'password' ? '' : h($v[$nom])).'"'.($type === 'password' ? '' : ' required').' autocomplete="off">'.($aide ? '<div class="aide">'.$aide.'</div>' : '');

page('Installation', '<div class="carte"><h1>Installer Plan Marketing EVIDENCIA</h1><p>Trois minutes : vérifiez les prérequis, renseignez la base de données créée dans cPanel, choisissez le mot de passe administrateur.</p></div>'
    .$messages
    .'<div class="carte"><h2>1. Prérequis du serveur</h2>'.$listePrerequis.($bloquant ? '<p class="ko">Un prérequis manque : dans cPanel › « MultiPHP Manager », choisissez PHP 8.2 ou plus ; dans « Sélectionner une version de PHP », cochez les extensions manquantes.</p>' : '').'</div>'
    .'<form method="post" autocomplete="off"><input type="hidden" name="jeton" value="'.$jeton.'">'
    .'<div class="carte"><h2>2. Adresse du site</h2>'.$champ('url', 'Adresse publique (HTTPS)', 'url', 'Le certificat AutoSSL doit être actif sur ce sous-domaine.').'</div>'
    .($basePreparee ? '<div class="carte"><h2>3. Base de données MySQL</h2><p class="ok">✓ Base préparée : <code>'.h($basePreparee['db_name']).'</code> (utilisateur <code>'.h($basePreparee['db_user']).'</code>).</p></div>' : ''
    .'<div class="carte"><h2>3. Base de données MySQL</h2><p class="aide">Créée dans cPanel › « Bases de données MySQL » : une base, un utilisateur, puis « Ajouter l\'utilisateur à la base » avec tous les privilèges.</p><div class="grille"><div>'.$champ('db_host', 'Serveur').'</div><div>'.$champ('db_port', 'Port', 'number').'</div></div>'
    .$champ('db_name', 'Nom de la base (ex. compte_plan)').$champ('db_user', 'Utilisateur').'<label for="db_pass">Mot de passe de l\'utilisateur</label><input id="db_pass" name="db_pass" type="password" autocomplete="off"></div>')
    .'<div class="carte"><h2>4. Compte administrateur EVIDENCIA</h2>'.$champ('admin_id', 'Identifiant').'<div class="grille"><div>'.$champ('admin_mdp', 'Mot de passe', 'password', '10 caractères minimum, lettres et chiffres. Laissez vide pour recevoir un mot de passe provisoire.').'</div><div>'.$champ('admin_mdp2', 'Confirmation', 'password').'</div></div></div>'
    .'<div class="carte"><h2>5. Options</h2><label><input type="checkbox" name="demo" value="1" style="width:auto"'.($v['demo'] === '1' ? ' checked' : '').'> Précharger les 4 cas d\'entreprises fictives (industrie, services aux entreprises, services aux particuliers, commerce)</label>'
    .'<label for="conservation">Durée de conservation des données (mois)</label><input id="conservation" name="conservation" type="number" min="1" max="120" value="'.h($v['conservation']).'"><div class="aide">Les projets des comptes désactivés ou expirés, non modifiés depuis cette durée, sont supprimés automatiquement.</div>'
    .'<button type="submit"'.($bloquant ? ' disabled' : '').'>Installer</button></div></form>');
