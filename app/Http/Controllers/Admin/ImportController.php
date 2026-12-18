<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\SessionFormation;
use App\Models\User;
use App\Support\ImportCsv;
use App\Support\MotDePasse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImportController extends Controller
{
    public function formulaire()
    {
        return view('admin.import', ['sessions' => SessionFormation::orderByDesc('id')->get()]);
    }

    public function importer(Request $request)
    {
        $request->validate([
            'fichier' => ['required', 'file', 'max:1024', 'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel'],
            'session_formation_id' => ['required', 'exists:sessions_formation,id'],
            'acces_jusqu_au' => ['nullable', 'date'],
        ], [], ['fichier' => 'fichier CSV', 'session_formation_id' => 'session', 'acces_jusqu_au' => 'fin d\'accès']);

        $resultat = ImportCsv::analyser(file_get_contents($request->file('fichier')->getRealPath()));
        if ($resultat['erreurs']) {
            return back()->withInput()->with('erreurs_import', $resultat['erreurs'])
                ->with('lignes_valides', count($resultat['lignes']));
        }

        $session = SessionFormation::findOrFail($request->integer('session_formation_id'));
        $remis = [];
        DB::transaction(function () use ($resultat, $session, $request, &$remis) {
            foreach ($resultat['lignes'] as $ligne) {
                $mdp = MotDePasse::generer();
                $user = User::create([
                    'identifiant' => $ligne['identifiant'],
                    'nom' => $ligne['nom'],
                    'prenom' => $ligne['prenom'],
                    'entreprise' => $ligne['entreprise'] ?: null,
                    'email' => $ligne['email'] ?: null,
                    'role' => User::ROLE_MANAGER,
                    'actif' => true,
                    'doit_changer_mdp' => true,
                    'session_formation_id' => $session->id,
                    'acces_jusqu_au' => $request->input('acces_jusqu_au') ?: null,
                    'password' => $mdp,
                ]);
                $remis[] = [$user->identifiant, $user->nomComplet(), $user->entreprise, $mdp];
            }
        });
        Journal::noter('import_csv', count($remis).' comptes → '.$session->nom);
        session()->put('identifiants', $remis);
        return redirect()->route('admin.identifiants')->with('succes', count($remis).' comptes créés dans la session « '.$session->nom.' ».');
    }

    public function modele()
    {
        $contenu = "\xEF\xBB\xBFidentifiant;nom;prenom;entreprise;email\nm.benali;Benali;Mourad;Laiterie du Tell;\n;Haddad;Samia;Clinique Ennour;s.haddad@exemple.dz\n";
        return response($contenu, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="modele_import_managers.csv"',
        ]);
    }
}
