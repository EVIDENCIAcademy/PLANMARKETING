@extends('layouts.app', ['titre' => 'Mot de passe'])
@section('contenu')
<div class="mx-auto max-w-lg">
    <div class="carte">
        <h1 class="text-xl font-extrabold">{{ $impose ? 'Choisissez votre mot de passe' : 'Changer mon mot de passe' }}</h1>
        @if ($impose)
            <p class="mt-1 text-sm text-slate-600">Pour protéger les données de votre entreprise, remplacez le mot de passe provisoire remis par EVIDENCIA avant de commencer.</p>
        @endif
        <form method="POST" action="{{ route('mot-de-passe.update') }}" class="mt-5 space-y-4">
            @csrf @method('PUT')
            <div>
                <label for="actuel" class="etiquette">{{ $impose ? 'Mot de passe provisoire' : 'Mot de passe actuel' }}</label>
                <input id="actuel" name="actuel" type="password" class="champ" autocomplete="current-password" required>
            </div>
            <div>
                <label for="nouveau" class="etiquette">Nouveau mot de passe</label>
                <input id="nouveau" name="nouveau" type="password" class="champ" autocomplete="new-password" minlength="10" required>
                <p class="mt-1 text-xs text-slate-500">10 caractères minimum, avec au moins une lettre et un chiffre.</p>
            </div>
            <div>
                <label for="nouveau_confirmation" class="etiquette">Confirmer le nouveau mot de passe</label>
                <input id="nouveau_confirmation" name="nouveau_confirmation" type="password" class="champ" autocomplete="new-password" required>
            </div>
            <button class="btn-primaire">Enregistrer</button>
        </form>
    </div>
</div>
@endsection
