<?php

namespace App\Http\Controllers;

use App\Models\Projet;
use App\Support\Svg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LogoController extends Controller
{
    public const TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/svg+xml' => 'svg'];

    public function store(Request $request, Projet $projet)
    {
        Gate::authorize('modifier', $projet);
        $request->validate(['logo' => ['required', 'file', 'max:2048']], ['logo.max' => 'Le logo ne doit pas dépasser 2 Mo.'], ['logo' => 'logo']);
        $fichier = $request->file('logo');
        $contenu = file_get_contents($fichier->getRealPath());
        $type = self::typeReel($contenu);
        if (! $type) {
            return back()->withErrors(['logo' => 'Format non accepté : envoyez une image PNG, JPG ou SVG.']);
        }
        if ($type === 'image/svg+xml') {
            $contenu = Svg::nettoyer($contenu);
            if ($contenu === null) {
                return back()->withErrors(['logo' => 'Ce fichier SVG contient des éléments non autorisés (scripts ou liens externes).']);
            }
        }
        if ($projet->logo) {
            Storage::disk('local')->delete($projet->logo);
        }
        $chemin = 'logos/'.$projet->id.'/'.Str::random(16).'.'.self::TYPES[$type];
        Storage::disk('local')->put($chemin, $contenu);
        $projet->update(['logo' => $chemin]);
        return back()->with('succes', 'Logo enregistré.');
    }

    public function show(Projet $projet)
    {
        Gate::authorize('voir', $projet);
        abort_unless($projet->logo && Storage::disk('local')->exists($projet->logo), 404);
        $ext = pathinfo($projet->logo, PATHINFO_EXTENSION);
        return response(Storage::disk('local')->get($projet->logo), 200, [
            'Content-Type' => array_flip(self::TYPES)[$ext] ?? 'application/octet-stream',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function destroy(Projet $projet)
    {
        Gate::authorize('modifier', $projet);
        if ($projet->logo) {
            Storage::disk('local')->delete($projet->logo);
            $projet->update(['logo' => null]);
        }
        return back()->with('succes', 'Logo supprimé.');
    }

    /** Type déterminé par le contenu réel du fichier, jamais par son nom. */
    public static function typeReel(string $contenu): ?string
    {
        if (str_starts_with($contenu, "\x89PNG\r\n\x1a\n") && @getimagesizefromstring($contenu)) {
            return 'image/png';
        }
        if (str_starts_with($contenu, "\xFF\xD8\xFF") && @getimagesizefromstring($contenu)) {
            return 'image/jpeg';
        }
        $debut = ltrim(substr($contenu, 0, 2048));
        if (preg_match('/^(<\?xml[^>]*>\s*)?(<!--.*?-->\s*)*(<!DOCTYPE svg[^>]*>\s*)?<svg[\s>]/is', $debut)) {
            return 'image/svg+xml';
        }
        return null;
    }
}
