@extends('layouts.app', ['titre' => $user->exists ? 'Modifier un compte' : 'Créer un compte'])
@section('contenu')
<a href="{{ route('admin.users.index') }}" class="lien text-sm">← Comptes</a>
<h1 class="mb-6 mt-2 text-2xl font-extrabold">{{ $user->exists ? 'Modifier le compte '.$user->identifiant : 'Créer un compte' }}</h1>
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="carte grid gap-5 md:grid-cols-2">
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <div><label for="identifiant" class="etiquette">Identifiant de connexion</label><input id="identifiant" name="identifiant" value="{{ old('identifiant', $user->identifiant) }}" class="champ" placeholder="ex. m.benali" required maxlength="60"></div>
    <div><label for="role" class="etiquette">Rôle</label>
        <select id="role" name="role" class="champ" @disabled($user->id === auth()->id())>
            <option value="manager" @selected(old('role', $user->role) === 'manager')>Manager (participant)</option>
            <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrateur EVIDENCIA</option>
        </select>
        @if ($user->id === auth()->id())<input type="hidden" name="role" value="{{ $user->role }}">@endif
    </div>
    <div><label for="prenom" class="etiquette">Prénom</label><input id="prenom" name="prenom" value="{{ old('prenom', $user->prenom) }}" class="champ" required maxlength="100"></div>
    <div><label for="nom" class="etiquette">Nom</label><input id="nom" name="nom" value="{{ old('nom', $user->nom) }}" class="champ" required maxlength="100"></div>
    <div><label for="entreprise" class="etiquette">Entreprise</label><input id="entreprise" name="entreprise" value="{{ old('entreprise', $user->entreprise) }}" class="champ" maxlength="150"></div>
    <div><label for="email" class="etiquette">E-mail (facultatif)</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="champ" maxlength="190"></div>
    <div><label for="session_formation_id" class="etiquette">Session de formation</label>
        <select id="session_formation_id" name="session_formation_id" class="champ">
            <option value="">Aucune</option>
            @foreach ($sessions as $s)<option value="{{ $s->id }}" @selected(old('session_formation_id', $user->session_formation_id) == $s->id)>{{ $s->nom }}</option>@endforeach
        </select>
    </div>
    <div><label for="acces_jusqu_au" class="etiquette">Accès jusqu'au (facultatif)</label><input id="acces_jusqu_au" type="date" name="acces_jusqu_au" value="{{ old('acces_jusqu_au', $user->acces_jusqu_au?->format('Y-m-d')) }}" class="champ"></div>
    @if ($user->exists && $user->id !== auth()->id())
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="actif" value="0"><input type="checkbox" name="actif" value="1" class="accent-gauloise" @checked(old('actif', $user->actif))> Compte actif</label>
    @endif
    <div class="md:col-span-2">
        <button class="btn-primaire">{{ $user->exists ? 'Enregistrer' : 'Créer et générer le mot de passe' }}</button>
        @unless ($user->exists)<p class="mt-2 text-xs text-slate-500">Un mot de passe provisoire est généré et affiché une seule fois. Le manager devra le changer à sa première connexion.</p>@endunless
    </div>
</form>
@endsection
