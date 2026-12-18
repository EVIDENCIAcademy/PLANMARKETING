<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($titre) ? $titre.' · ' : '' }}Plan Marketing EVIDENCIA</title>
    <link rel="icon" href="{{ asset('img/evidencia-logo.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.polices')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-nuit antialiased">
    <header class="bg-nuit text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
            <a href="{{ route('accueil') }}" class="flex items-center gap-2">
                <img src="{{ asset('img/evidencia-logo.svg') }}" alt="" class="h-9 w-9">
                <span class="font-extrabold tracking-wide">EVIDENCIA</span>
                <span class="font-semibold text-ciel">· Plan Marketing</span>
            </a>
            @auth
                <nav class="flex flex-wrap gap-4 text-sm">
                    @if (auth()->user()->estAdmin())
                        <a href="{{ route('admin.tableau') }}" class="text-ciel-100 hover:text-white">Tableau de bord</a>
                        <a href="{{ route('admin.sessions.index') }}" class="text-ciel-100 hover:text-white">Sessions</a>
                        <a href="{{ route('admin.users.index') }}" class="text-ciel-100 hover:text-white">Comptes</a>
                        <a href="{{ route('admin.import') }}" class="text-ciel-100 hover:text-white">Import CSV</a>
                        <a href="{{ route('admin.projets') }}" class="text-ciel-100 hover:text-white">Projets</a>
                    @else
                        <a href="{{ route('accueil') }}" class="text-ciel-100 hover:text-white">Mes projets</a>
                    @endif
                </nav>
                <div class="ml-auto flex items-center gap-3 text-sm">
                    <a href="{{ route('mot-de-passe.edit') }}" class="hidden text-ciel-100 hover:text-white sm:inline">{{ auth()->user()->nomComplet() }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-md border border-ciel/50 px-3 py-1 text-ciel-100 hover:bg-white/10">Déconnexion</button></form>
                </div>
            @endauth
        </div>
    </header>
    <main class="mx-auto {{ ($large ?? false) ? 'max-w-screen-2xl' : 'max-w-6xl' }} px-4 py-8">
        @if (session('succes'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ session('succes') }}</div>
        @endif
        @if ($errors->any() && ! ($masquerErreurs ?? false))
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        {{ $slot ?? '' }}
        @yield('contenu')
    </main>
    <footer class="mx-auto max-w-6xl px-4 pb-8 text-xs text-slate-400">EVIDENCIA · Formation et conseil en management · Données strictement confidentielles</footer>
</body>
</html>
