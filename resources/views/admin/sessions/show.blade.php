@extends('layouts.app', ['titre' => $session->nom])
@section('contenu')
<a href="{{ route('admin.sessions.index') }}" class="lien text-sm">← Sessions</a>
<h1 class="mb-6 mt-2 text-2xl font-extrabold">{{ $session->nom }}</h1>
<form method="POST" action="{{ route('admin.sessions.update', $session) }}" class="carte mb-8 grid gap-4 md:grid-cols-5 md:items-end">
    @csrf @method('PUT')
    <div class="md:col-span-2"><label for="nom" class="etiquette">Nom</label><input id="nom" name="nom" value="{{ old('nom', $session->nom) }}" class="champ" required maxlength="150"></div>
    <div><label for="date_debut" class="etiquette">Début</label><input id="date_debut" type="date" name="date_debut" value="{{ old('date_debut', $session->date_debut?->format('Y-m-d')) }}" class="champ"></div>
    <div><label for="date_fin" class="etiquette">Fin</label><input id="date_fin" type="date" name="date_fin" value="{{ old('date_fin', $session->date_fin?->format('Y-m-d')) }}" class="champ"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" class="accent-gauloise" @checked($session->active)> Session active</label>
    <div class="md:col-span-5 flex gap-3"><button class="btn-primaire">Enregistrer</button><a href="{{ route('admin.import', ['session' => $session->id]) }}" class="btn-secondaire">Importer des managers dans cette session</a></div>
</form>
<div class="carte overflow-x-auto p-0">
    <table class="tableau">
        <thead><tr><th>Identifiant</th><th>Nom</th><th>Entreprise</th><th>Projets</th><th>Dernière connexion</th><th>État</th></tr></thead>
        <tbody>
            @forelse ($managers as $m)
                <tr>
                    <td><a href="{{ route('admin.users.edit', $m) }}" class="lien">{{ $m->identifiant }}</a></td>
                    <td>{{ $m->nomComplet() }}</td>
                    <td>{{ $m->entreprise ?? '—' }}</td>
                    <td>{{ $m->projets_count }}</td>
                    <td>{{ $m->derniere_connexion?->timezone('Africa/Algiers')->format('d/m/Y H:i') ?? 'Jamais' }}</td>
                    <td>{{ $m->actif ? 'Actif' : 'Désactivé' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-slate-500">Aucun manager dans cette session. Importez-les par CSV.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
