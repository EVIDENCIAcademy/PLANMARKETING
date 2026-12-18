{{-- Visuels d'aide à la lecture propres à certaines sections --}}
@if ($code === 'p2_cycle_vie')
    <figure class="carte">
        <svg viewBox="0 0 640 240" class="w-full" role="img" aria-label="Courbe du cycle de vie">
            <path d="M40 200 C 120 198, 150 170, 200 130 S 300 40, 380 40 S 520 70, 600 150" fill="none" stroke="#2C6FB7" stroke-width="4"/>
            <line x1="40" y1="210" x2="610" y2="210" stroke="#0B1F3A"/>
            @foreach ([['Lancement', 40, 150], ['Croissance', 190, 300], ['Maturité', 340, 470], ['Déclin', 490, 610]] as [$ph, $x1, $x2])
                <rect x="{{ $x1 }}" y="212" width="{{ $x2 - $x1 - 4 }}" height="22" rx="4" fill="#E1F3FA"/>
                <text x="{{ ($x1 + $x2) / 2 }}" y="228" text-anchor="middle" font-size="12" font-weight="700" fill="#0B1F3A">{{ $ph }}</text>
            @endforeach
            @for ($i = 0; $i < 15; $i++)
                <g x-data="{ i: {{ $i }}, get o() { return (d.offres || [])[{{ $i }}] || {}; } }" x-show="o.phase">
                    <circle :cx="positionPhase(o.phase, i).x" :cy="positionPhase(o.phase, i).y" r="7" fill="#0B1F3A"/>
                    <text :x="positionPhase(o.phase, i).x" :y="positionPhase(o.phase, i).y + (i % 2 ? 26 : -12)" text-anchor="middle" font-size="11" fill="#0B1F3A" x-text="(o.offre || '').slice(0, 26)"></text>
                </g>
            @endfor
        </svg>
    </figure>
@elseif ($code === 'p2_porter')
    <figure class="carte">
        <svg viewBox="0 0 420 330" class="mx-auto w-full max-w-md" role="img" aria-label="Radar des 5 forces">
            @foreach ([1, 2, 3] as $niv)
                <polygon :points="radar({{ $niv }})" fill="none" stroke="#87CEEB"/>
            @endforeach
            <polygon :points="radarValeurs()" fill="#2C6FB7" fill-opacity="0.25" stroke="#2C6FB7" stroke-width="3"/>
            @foreach (['Rivalité', 'Nouveaux entrants', 'Substituts', 'Clients', 'Fournisseurs'] as $i => $l)
                <text :x="pointRadar({{ $i }}, 3.55).x" :y="pointRadar({{ $i }}, 3.55).y" text-anchor="middle" font-size="12" font-weight="700" fill="#0B1F3A">{{ $l }}</text>
            @endforeach
        </svg>
        <figcaption class="text-center text-xs text-slate-500">Plus la surface est grande, plus la pression sur votre rentabilité est forte.</figcaption>
    </figure>
@elseif ($code === 'p3_positionnement')
    <div class="carte border-gauloise/40 bg-gauloise-50">
        <p class="text-xs font-bold uppercase tracking-wide text-gauloise">Votre phrase de positionnement</p>
        <p class="mt-2 text-lg font-bold leading-relaxed">
            Pour <span x-text="d.cible || '[cible]'" class="text-gauloise"></span>,
            <span x-text="d.marque || '[marque]'" class="text-gauloise"></span>
            est <span x-text="d.categorie || '[catégorie]'" class="text-gauloise"></span>
            qui <span x-text="d.benefice || '[bénéfice]'" class="text-gauloise"></span>,
            car <span x-text="d.preuve || '[preuve]'" class="text-gauloise"></span>.
        </p>
    </div>
@endif
