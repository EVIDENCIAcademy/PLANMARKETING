<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Sauvegarde quotidienne : export SQL compressé de la base + archive des logos.
 * Écrit en PHP pur : fonctionne sur un hébergement mutualisé sans mysqldump ni exec().
 */
class SauvegardeBase extends Command
{
    protected $signature = 'sauvegarde:base {--garder= : nombre de sauvegardes conservées}';

    protected $description = 'Sauvegarde la base de données et les logos dans storage/app/sauvegardes';

    public function handle(): int
    {
        $garder = (int) ($this->option('garder') ?: env('SAUVEGARDES_A_GARDER', 14));
        $dossier = storage_path('app/sauvegardes');
        @mkdir($dossier, 0750, true);
        $horodatage = now('Africa/Algiers')->format('Y-m-d_His');

        $fichierSql = "$dossier/base_$horodatage.sql.gz";
        $gz = gzopen($fichierSql, 'wb6');
        $this->ecrireDump($gz);
        gzclose($gz);
        $this->info('Base : '.basename($fichierSql).' ('.round(filesize($fichierSql) / 1024).' Ko)');

        $logos = Storage::disk('local')->allFiles('logos');
        if ($logos && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            $fichierZip = "$dossier/logos_$horodatage.zip";
            $zip->open($fichierZip, \ZipArchive::CREATE);
            foreach ($logos as $l) {
                $zip->addFile(Storage::disk('local')->path($l), $l);
            }
            $zip->close();
            $this->info('Logos : '.basename($fichierZip).' ('.count($logos).' fichiers)');
        }

        foreach (['base_*.sql.gz', 'logos_*.zip'] as $motif) {
            $liste = glob("$dossier/$motif");
            rsort($liste);
            foreach (array_slice($liste, $garder) as $ancien) {
                unlink($ancien);
            }
        }
        return self::SUCCESS;
    }

    private function ecrireDump($gz): void
    {
        $pdo = DB::connection()->getPdo();
        $pilote = DB::connection()->getDriverName();
        gzwrite($gz, "-- Sauvegarde Plan Marketing EVIDENCIA du ".now('Africa/Algiers')->format('d/m/Y H:i')."\n");
        if ($pilote === 'mysql' || $pilote === 'mariadb') {
            gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = array_map(fn ($r) => array_values((array) $r)[0], DB::select('SHOW TABLES'));
        } else {
            $tables = array_map(fn ($r) => $r->name, DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"));
        }
        foreach ($tables as $table) {
            if ($pilote === 'mysql' || $pilote === 'mariadb') {
                $creation = array_values((array) DB::selectOne("SHOW CREATE TABLE `$table`"))[1];
                gzwrite($gz, "DROP TABLE IF EXISTS `$table`;\n$creation;\n\n");
            } else {
                $creation = DB::selectOne("SELECT sql FROM sqlite_master WHERE name = ?", [$table])->sql;
                gzwrite($gz, "DROP TABLE IF EXISTS \"$table\";\n$creation;\n\n");
            }
            foreach (DB::table($table)->cursor() as $ligne) {
                $valeurs = array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? $v : $pdo->quote((string) $v)), (array) $ligne);
                $colonnes = implode(',', array_map(fn ($c) => $pilote === 'sqlite' ? "\"$c\"" : "`$c`", array_keys((array) $ligne)));
                $nom = $pilote === 'sqlite' ? "\"$table\"" : "`$table`";
                gzwrite($gz, "INSERT INTO $nom ($colonnes) VALUES (".implode(',', $valeurs).");\n");
            }
            gzwrite($gz, "\n");
        }
        if ($pilote === 'mysql' || $pilote === 'mariadb') {
            gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
    }
}
