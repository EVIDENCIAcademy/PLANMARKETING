<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion · Plan Marketing EVIDENCIA</title>
    <link rel="icon" href="{{ asset('img/evidencia-logo.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css'])
    @include('partials.polices')
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-nuit to-nuit-700 px-4 font-sans text-nuit antialiased">
    <div class="w-full max-w-md">
        <div class="mb-6 flex flex-col items-center text-center text-white">
            <img src="{{ asset('img/evidencia-logo.svg') }}" alt="EVIDENCIA" class="h-20 w-20">
            <h1 class="mt-3 text-2xl font-extrabold tracking-wide">EVIDENCIA</h1>
            <p class="text-ciel">Plan Marketing</p>
        </div>
        <form method="POST" action="{{ url('/connexion') }}" class="carte space-y-4">
            @csrf
            <div>
                <h2 class="text-lg font-extrabold">Connexion</h2>
                <p class="text-sm text-slate-500">Utilisez l'identifiant et le mot de passe remis par EVIDENCIA.</p>
            </div>
            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">{{ $errors->first() }}</div>
            @endif
            <div>
                <label for="identifiant" class="etiquette">Identifiant</label>
                <input id="identifiant" name="identifiant" value="{{ old('identifiant') }}" class="champ" autocomplete="username" autocapitalize="none" required autofocus>
            </div>
            <div>
                <label for="password" class="etiquette">Mot de passe</label>
                <input id="password" name="password" type="password" class="champ" autocomplete="current-password" required>
            </div>
            <button class="btn-primaire w-full">Se connecter</button>
            <p class="text-center text-xs text-slate-500">Mot de passe oublié ? Adressez-vous à votre formateur EVIDENCIA.</p>
        </form>
    </div>
</body>
</html>
