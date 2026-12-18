// Tests de l'export PowerPoint : on fabrique les decks des 4 cas (complet + chaque partie)
// avec le même module que le navigateur, puis on inspecte le XML produit.
import { describe, it, expect } from 'vitest';
import { readFileSync, readdirSync, mkdirSync, writeFileSync } from 'node:fs';
import PptxGenJS from 'pptxgenjs';
import JSZip from 'jszip';
import { construireDeck, nomFichier, TAILLE_MIN } from '../../resources/js/export/deck.js';

const DOSSIER = new URL('../fixtures/', import.meta.url);
const SORTIE = process.env.PPTX_SORTIE; // si défini, on garde les fichiers produits
const fixtures = readdirSync(DOSSIER).filter((f) => f.endsWith('.json')).sort();

const echap = (t) => String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/'/g, '&apos;').replace(/"/g, '&quot;');

async function fabriquer(donnees) {
    const pptx = new PptxGenJS();
    construireDeck(pptx, donnees, {});
    const buffer = await pptx.write({ outputType: 'nodebuffer', compression: true });
    const zip = await JSZip.loadAsync(buffer);
    const slides = Object.keys(zip.files).filter((n) => /^ppt\/slides\/slide\d+\.xml$/.test(n));
    const xml = await Promise.all(slides.map((n) => zip.file(n).async('string')));
    return { buffer, slides: xml };
}

describe('export PowerPoint', () => {
    it('trouve les 24 jeux de données (4 cas × complet + 5 parties)', () => {
        expect(fixtures).toHaveLength(24);
    });

    for (const f of fixtures) {
        it(`construit ${f}`, async () => {
            const donnees = JSON.parse(readFileSync(new URL(f, DOSSIER), 'utf8'));
            const { buffer, slides } = await fabriquer(donnees);
            const complet = !donnees.partie;
            expect(slides.length).toBeGreaterThan(complet ? 20 : 3);

            const tout = slides.join('\n');
            // Aucune taille de police sous 14 pt (sz est en centièmes de point).
            const tailles = [...tout.matchAll(/\bsz="(\d+)"/g)].map((m) => Number(m[1]));
            expect(tailles.length).toBeGreaterThan(0);
            expect(Math.min(...tailles)).toBeGreaterThanOrEqual(TAILLE_MIN * 100);
            // Police Nunito, texte natif (pas d'image de texte) et charte EVIDENCIA.
            expect(tout.includes('typeface="Nunito"')).toBe(true);
            expect(tout.includes('0B1F3A')).toBe(true);
            expect(tout.includes(echap(donnees.projet.entreprise || donnees.projet.nom))).toBe(true);
            expect(tout.includes('formation EVIDENCIA'), 'mention').toBe(true);
            // Chaque section exportée a au moins une slide titrée.
            for (const p of donnees.parties) for (const s of p.sections) {
                expect(tout.includes(echap(s.titre).slice(0, 18)), 'titre ' + s.titre).toBe(true);
            }
            const nom = nomFichier(donnees);
            expect(nom).toMatch(/^PlanMarketing_[A-Za-z0-9-]+_(Complet|Partie[1-5])_\d{4}-\d{2}-\d{2}\.pptx$/);
            if (SORTIE) { mkdirSync(SORTIE, { recursive: true }); writeFileSync(`${SORTIE}/${f.replace('.json', '')}__${nom}`, buffer); }
        });
    }

    it('respecte la mention désactivable', async () => {
        const d = JSON.parse(readFileSync(new URL('industrie-partie1.json', DOSSIER), 'utf8'));
        d.projet.mention_evidencia = false;
        const { slides } = await fabriquer(d);
        expect(slides.join('').includes('formation EVIDENCIA')).toBe(false);
    });

    it('affiche le mix 4P pour un projet produits et 7P pour un projet services', async () => {
        const ind = JSON.parse(readFileSync(new URL('industrie-partie4.json', DOSSIER), 'utf8'));
        const srv = JSON.parse(readFileSync(new URL('services-entreprises-partie4.json', DOSSIER), 'utf8'));
        expect(ind.projet.mix).toBe('4P');
        expect(srv.projet.mix).toBe('7P');
        const a = (await fabriquer(ind)).slides.join('');
        const b = (await fabriquer(srv)).slides.join('');
        expect(a.includes('Preuve physique')).toBe(false);
        expect(b.includes('Preuve physique')).toBe(true);
    });
});
