<?php

use App\Http\Controllers\ExportController;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('demo:export-json {dossier}', function (string $dossier) {
    @mkdir($dossier, 0775, true);
    foreach (DemoSeeder::COMPTES as $famille => [$identifiant]) {
        $user = User::where('identifiant', $identifiant)->firstOrFail();
        $projet = $user->projets()->latest('id')->firstOrFail();
        file_put_contents("$dossier/$famille.json", json_encode(ExportController::construire($projet), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        foreach (range(1, 5) as $n) {
            file_put_contents("$dossier/$famille-partie$n.json", json_encode(ExportController::construire($projet, $n), JSON_UNESCAPED_UNICODE));
        }
        $this->info("$famille : exporté");
    }
})->purpose('Écrit les données d\'export des 4 cas de démonstration (tests du PowerPoint)');

Schedule::command('sauvegarde:base')->dailyAt('02:00');
Schedule::command('donnees:purger')->dailyAt('03:00');
