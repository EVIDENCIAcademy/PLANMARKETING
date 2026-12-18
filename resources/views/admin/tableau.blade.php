@extends('layouts.app', ['titre' => 'Administration'])
@section('contenu')
<h1 class="mb-6 text-2xl font-extrabold">Administration EVIDENCIA</h1>
<div class="mb-8 grid gap-4 sm:grid-cols-3">
    @foreach ([['Managers', $nbManagers], ['Comptes actifs', $nbActifs], ['Projets', $nbProjets]] as [$l, $v])
        <div class="carte"><div class="text-sm text-slate-500">{{ $l }}</div><div class="text-3xl font-extrabold text-gauloise">{{ $v }}</div></div>
    @endforeach
</div>
<div class="mb-8 flex flex-wrap gap-3">
    <a href="{{ route('admin.sessions.index') }}" class="btn-primaire">Créer une session de formation</a>
    <a href="{{ route('admin.import') }}" class="btn-secondaire">Importer des managers (CSV)</a>
    <a href="{{ route('admin.users.create') }}" class="btn-secondaire">Créer un compte</a>
</div>
<section class="carte">
    <h2 class="mb-3 text-lg font-extrabold">Sessions en cours</h2>
    @forelse ($sessions as $s)
        <a href="{{ route('admin.sessions.show', $s) }}" class="flex justify-between border-b border-slate-100 py-2 hover:text-gauloise"><span class="font-bold">{{ $s->nom }}</span><span class="text-sm text-slate-500">{{ $s->managers_count }} managers</span></a>
    @empty
        <p class="text-sm text-slate-500">Aucune session active.</p>
    @endforelse
</section>
@endsection
