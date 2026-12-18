@extends('layouts.app', ['titre' => 'Identifiants à remettre'])
@section('contenu')
<h1 class="mb-2 text-2xl font-extrabold">Identifiants à remettre</h1>
<p class="mb-6 text-slate-600">Ces mots de passe provisoires ne sont affichés qu'ici : ils ne sont conservés nulle part en clair. Téléchargez le fichier ou notez-les, puis effacez-les de l'écran. Chaque manager devra choisir son propre mot de passe à sa première connexion.</p>
<div class="mb-4 flex flex-wrap gap-3">
    <a href="{{ route('admin.identifiants.csv') }}" class="btn-primaire">Télécharger (CSV)</a>
    <form method="POST" action="{{ route('admin.identifiants.oublier') }}">@csrf<button class="btn-secondaire">J'ai terminé : effacer de l'écran</button></form>
</div>
<div class="carte overflow-x-auto p-0">
    <table class="tableau">
        <thead><tr><th>Identifiant</th><th>Nom</th><th>Entreprise</th><th>Mot de passe provisoire</th></tr></thead>
        <tbody>
            @foreach ($lignes as [$id, $nom, $entreprise, $mdp])
                <tr><td class="font-bold">{{ $id }}</td><td>{{ $nom }}</td><td>{{ $entreprise ?? '—' }}</td><td><code class="rounded bg-ciel-50 px-2 py-0.5 text-base">{{ $mdp }}</code></td></tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
