@extends('layouts.app', ['titre' => 'Import CSV'])
@section('contenu')
<h1 class="mb-2 text-2xl font-extrabold">Importer des managers</h1>
<p class="mb-6 text-slate-600">Un fichier CSV (séparateur point-virgule ou virgule, export Excel accepté) avec l'en-tête <code class="rounded bg-ciel-50 px-1">identifiant;nom;prenom;entreprise;email</code>. Seuls le nom et le prénom sont obligatoires : si l'identifiant est vide, il est construit sous la forme <code class="rounded bg-ciel-50 px-1">m.benali</code>. <a href="{{ route('admin.import.modele') }}" class="lien">Télécharger le modèle</a></p>

@if (session('erreurs_import'))
    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
        <p class="font-bold">Aucun compte n'a été créé : corrigez ces lignes puis réimportez le fichier.</p>
        <ul class="mt-2 list-disc pl-5">@foreach (session('erreurs_import') as $ligne => $msg)<li>{{ $ligne ? "Ligne $ligne : " : '' }}{{ $msg }}</li>@endforeach</ul>
        @if (session('lignes_valides'))<p class="mt-2">{{ session('lignes_valides') }} autre(s) ligne(s) sont correctes.</p>@endif
    </div>
@endif

<form method="POST" action="{{ route('admin.import.store') }}" enctype="multipart/form-data" class="carte grid gap-5 md:grid-cols-3 md:items-end">
    @csrf
    <div><label for="session_formation_id" class="etiquette">Session de formation</label>
        <select id="session_formation_id" name="session_formation_id" class="champ" required>
            <option value="">Choisir…</option>
            @foreach ($sessions as $s)<option value="{{ $s->id }}" @selected(old('session_formation_id', request('session')) == $s->id)>{{ $s->nom }}</option>@endforeach
        </select>
        @if ($sessions->isEmpty())<p class="mt-1 text-xs text-red-700">Créez d'abord une <a href="{{ route('admin.sessions.index') }}" class="lien">session de formation</a>.</p>@endif
    </div>
    <div><label for="acces_jusqu_au" class="etiquette">Accès jusqu'au (facultatif)</label><input id="acces_jusqu_au" type="date" name="acces_jusqu_au" value="{{ old('acces_jusqu_au') }}" class="champ"></div>
    <div><label for="fichier" class="etiquette">Fichier CSV (1 Mo max)</label><input id="fichier" type="file" name="fichier" accept=".csv,text/csv" class="champ" required></div>
    <div class="md:col-span-3"><button class="btn-primaire">Importer et générer les mots de passe</button></div>
</form>
@endsection
