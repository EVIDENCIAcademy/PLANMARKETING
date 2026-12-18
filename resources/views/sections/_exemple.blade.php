{{-- Affichage en lecture seule des données de l'entreprise fictive --}}
<div class="space-y-3 text-sm">
    @foreach ($schema['champs'] as $c)
        @php($v = $exemple[$c['cle']] ?? null)
        @continue(! \App\Support\Schema::estRempli($v))
        <div>
            <div class="text-xs font-bold uppercase tracking-wide text-gauloise">{{ $c['libelle'] }}</div>
            @if ($c['type'] === 'liste')
                <ul class="list-disc pl-5">@foreach ($v as $x)<li>{{ $x }}</li>@endforeach</ul>
            @elseif ($c['type'] === 'tableau')
                <div class="overflow-x-auto">
                    <table class="tableau mt-1 bg-white">
                        <thead><tr>@foreach ($c['colonnes'] as $col)<th>{{ $col['libelle'] }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($v as $ligne)
                                <tr>@foreach ($c['colonnes'] as $col)<td>{{ is_numeric($ligne[$col['cle']] ?? null) && ($col['monnaie'] ?? false) ? number_format($ligne[$col['cle']], 0, ',', ' ') : ($ligne[$col['cle']] ?? '') }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p>{{ is_numeric($v) && ($c['monnaie'] ?? false) ? number_format($v, 0, ',', ' ').' DZD' : $v }}</p>
            @endif
        </div>
    @endforeach
</div>
