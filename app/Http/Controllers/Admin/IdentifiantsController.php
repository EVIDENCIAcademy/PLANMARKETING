<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

/** Remise des identifiants générés (affichage unique, puis téléchargement CSV). */
class IdentifiantsController extends Controller
{
    public function afficher()
    {
        $lignes = session('identifiants', []);
        if (! $lignes) {
            return redirect()->route('admin.users.index');
        }
        return view('admin.identifiants', compact('lignes'));
    }

    public function telecharger()
    {
        $lignes = session('identifiants', []);
        abort_if(! $lignes, 404);
        $flux = fopen('php://temp', 'r+');
        fwrite($flux, "\xEF\xBB\xBF");
        fputcsv($flux, ['identifiant', 'nom', 'entreprise', 'mot_de_passe_provisoire', 'adresse'], ';');
        foreach ($lignes as $l) {
            fputcsv($flux, [$l[0], $l[1], $l[2], $l[3], config('app.url')], ';');
        }
        rewind($flux);
        $contenu = stream_get_contents($flux);
        return response($contenu, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="identifiants_'.now()->format('Y-m-d_His').'.csv"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function oublier()
    {
        session()->forget('identifiants');
        return redirect()->route('admin.users.index')->with('succes', 'Les mots de passe provisoires ont été effacés de l\'écran.');
    }
}
