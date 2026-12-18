<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $racine.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Première mise en ligne : pas encore de configuration, on lance l'assistant d'installation.
// Application installée dans un sous-dossier du site (ex. evidencia.dz/plan) : chemin du code dans chemin-application.txt.
$racine = is_file(__DIR__.'/chemin-application.txt') ? trim((string) file_get_contents(__DIR__.'/chemin-application.txt')) : __DIR__.'/..';

if (! file_exists($racine.'/.env') && file_exists(__DIR__.'/installation.php')) {
    header('Location: '.rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/').'/installation.php', true, 302);
    exit;
}

// Register the Composer autoloader...
require $racine.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
(require_once $racine.'/bootstrap/app.php')
    ->handleRequest(Request::capture());
