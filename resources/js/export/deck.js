// Construction du PowerPoint « Plan Marketing EVIDENCIA » avec pptxgenjs.
// Module pur : utilisé dans le navigateur (export) et dans Node (tests unitaires).

export const COULEURS = { nuit: '0B1F3A', gauloise: '2C6FB7', ciel: '87CEEB', cielClair: 'E1F3FA', gris: '5B6B7F', blanc: 'FFFFFF', vert: 'E7F6EE', ambre: 'FFF4E0', rouge: 'FDECEC' };
export const POLICE = 'Nunito';
export const TAILLE_MIN = 14; // jamais de texte sous 14 pt : on découpe plutôt sur plusieurs slides

const W = 13.333;
const X0 = 0.6;
const LARGEUR = W - 2 * X0;
const Y_CONTENU = 1.5;
const Y_BAS = 6.75;
const HAUTEUR = Y_BAS - Y_CONTENU;
const T = { corps: 16, petit: 14, titre: 28 };

// ---------- Outils de mesure et de découpage ----------

export function lignes(texte, largeurPouces, taille) {
    const parLigne = Math.max(8, Math.floor((largeurPouces * 72) / (taille * 0.5)));
    return String(texte ?? '').split('\n').reduce((n, p) => n + Math.max(1, Math.ceil(p.length / parLigne)), 0);
}

export function hauteurLignes(n, taille) { return (n * taille * 1.25) / 72; }

/** Répartit des blocs de hauteur connue en pages qui tiennent dans `hauteurMax`. */
export function paginer(blocs, hauteurMax, mesure) {
    const pages = [];
    let page = [];
    let h = 0;
    for (const b of blocs) {
        const hb = mesure(b);
        if (page.length && h + hb > hauteurMax) { pages.push(page); page = []; h = 0; }
        page.push(b);
        h += hb;
    }
    if (page.length) pages.push(page);
    return pages.length ? pages : [[]];
}

const rempli = (v) => !(v === null || v === undefined || v === '' || (Array.isArray(v) && v.length === 0));
const nettoyerListe = (l) => (Array.isArray(l) ? l : []).map((x) => String(x ?? '').trim()).filter(Boolean);
const dzd = (n) => new Intl.NumberFormat('fr-FR').format(Math.round(Number(n) || 0)).replace(/\u202f|\u00a0/g, ' ') + ' DZD';
const valeur = (col, v) => (col && col.monnaie && rempli(v) ? dzd(v) : String(v ?? ''));

export function nomFichier(donnees) {
    const ent = (donnees.projet.entreprise || donnees.projet.nom || 'Entreprise')
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z0-9]+/g, '').slice(0, 40) || 'Entreprise';
    const partie = donnees.partie ? 'Partie' + donnees.partie : 'Complet';
    return `PlanMarketing_${ent}_${partie}_${donnees.projet.date}.pptx`;
}

// ---------- Construction ----------

export function construireDeck(pptx, donnees, options = {}) {
    const { logoEntreprise = null, logoEvidencia = null } = options;
    const p = donnees.projet;
    pptx.layout = 'LAYOUT_WIDE';
    pptx.author = p.auteur || 'EVIDENCIA';
    pptx.company = p.entreprise;
    pptx.title = 'Plan marketing — ' + p.entreprise;
    pptx.theme = { headFontFace: POLICE, bodyFontFace: POLICE };

    const texte = (o) => Object.assign({ fontFace: POLICE, color: COULEURS.nuit, fontSize: T.corps, valign: 'top', margin: 0.05 }, o);
    const imageContain = (img, x, y, w, h) => {
        const r = img.ratio || 1;
        let iw = w, ih = w / r;
        if (ih > h) { ih = h; iw = h * r; }
        return { data: img.data, x: x + (w - iw) / 2, y: y + (h - ih) / 2, w: iw, h: ih };
    };

    let numero = 0;
    function slide(titre, sousTitre = null) {
        const s = pptx.addSlide();
        numero++;
        s.background = { color: COULEURS.blanc };
        s.addText(titre, texte({ x: X0, y: 0.35, w: LARGEUR - 1.3, h: 0.75, fontSize: T.titre, bold: true, valign: 'middle', fit: 'none' }));
        s.addShape(pptx.ShapeType.rect, { x: X0, y: 1.12, w: 1.2, h: 0.06, fill: { color: COULEURS.gauloise }, line: { color: COULEURS.gauloise } });
        if (sousTitre) s.addText(sousTitre, texte({ x: X0 + 1.4, y: 1.0, w: LARGEUR - 1.4, h: 0.32, fontSize: T.petit, color: COULEURS.gris, valign: 'middle' }));
        if (logoEntreprise) s.addImage(imageContain(logoEntreprise, W - X0 - 1.1, 0.3, 1.1, 0.8));
        s.addText(`${p.entreprise} · Plan marketing`, texte({ x: X0, y: 6.95, w: 8, h: 0.35, fontSize: T.petit, color: COULEURS.gris, valign: 'middle' }));
        s.addText(String(numero), texte({ x: W - X0 - 1, y: 6.95, w: 1, h: 0.35, fontSize: T.petit, color: COULEURS.gris, align: 'right', valign: 'middle' }));
        return s;
    }
    const suite = (titre, i, n) => (n > 1 && i > 0 ? `${titre} (suite ${i + 1}/${n})` : titre);
    const aCompleter = (s, msg = 'Section à compléter dans l\'application.') =>
        s.addText(msg, texte({ x: X0, y: 3, w: LARGEUR, h: 0.8, fontSize: 20, color: COULEURS.gris, italic: true, align: 'center' }));

    // Liste à puces, découpée sur plusieurs slides si nécessaire.
    function slidesPuces(titre, items, sousTitre = null, taille = T.corps + 2) {
        items = nettoyerListe(items);
        const pages = paginer(items, HAUTEUR, (t) => hauteurLignes(lignes(t, LARGEUR - 0.4, taille), taille) + 0.12);
        pages.forEach((page, i) => {
            const s = slide(suite(titre, i, pages.length), sousTitre);
            if (!page.length) return aCompleter(s);
            s.addText(page.map((t) => ({ text: t, options: { bullet: { indent: 18 }, breakLine: true, paraSpaceAfter: 8 } })), texte({ x: X0, y: Y_CONTENU, w: LARGEUR, h: HAUTEUR, fontSize: taille }));
        });
    }

    // Fiches « libellé : texte », découpées sur plusieurs slides si nécessaire.
    function slidesFiches(titre, fiches, sousTitre = null) {
        fiches = fiches.filter((f) => rempli(f.texte));
        const mesure = (f) => hauteurLignes(1, T.petit) + hauteurLignes(lignes(f.texte, LARGEUR, T.corps), T.corps) + 0.22;
        const pages = paginer(fiches, HAUTEUR, mesure);
        pages.forEach((page, i) => {
            const s = slide(suite(titre, i, pages.length), sousTitre);
            if (!page.length) return aCompleter(s);
            const runs = [];
            page.forEach((f) => {
                runs.push({ text: f.libelle.toUpperCase(), options: { fontSize: T.petit, bold: true, color: COULEURS.gauloise, breakLine: true } });
                runs.push({ text: String(f.texte), options: { fontSize: T.corps, breakLine: true, paraSpaceAfter: 12 } });
            });
            s.addText(runs, texte({ x: X0, y: Y_CONTENU, w: LARGEUR, h: HAUTEUR }));
        });
    }

    // Tableau natif découpé par lignes, en-tête répété.
    function slidesTableau(titre, colonnes, lignesTab, opts = {}) {
        const largeurs = opts.largeurs || colonnes.map(() => LARGEUR / colonnes.length);
        const taille = T.petit;
        const hLigne = (l) => Math.max(...colonnes.map((c, j) => hauteurLignes(lignes(valeur(c, l[c.cle]), largeurs[j] - 0.15, taille), taille))) + 0.18;
        const enTete = hauteurLignes(Math.max(...colonnes.map((c, j) => lignes(c.libelle, largeurs[j] - 0.15, taille))), taille) + 0.2;
        const utiles = lignesTab.filter((l) => colonnes.some((c) => rempli(l[c.cle]) && c.type !== 'fixe') || colonnes.some((c) => c.type === 'fixe'));
        const reserve = opts.total ? 0.55 : 0;
        const pages = paginer(utiles, HAUTEUR - enTete - reserve - (opts.sousTexte ? 0.5 : 0), hLigne);
        pages.forEach((page, i) => {
            const s = slide(suite(titre, i, pages.length), opts.sousTitre);
            if (opts.sousTexte) s.addText(opts.sousTexte, texte({ x: X0, y: Y_CONTENU - 0.05, w: LARGEUR, h: 0.45, fontSize: T.petit, color: COULEURS.gris }));
            if (!page.length) return aCompleter(s);
            const enteteCells = colonnes.map((c) => ({ text: c.libelle, options: { bold: true, color: COULEURS.blanc, fill: { color: COULEURS.nuit } } }));
            const rows = [enteteCells, ...page.map((l, k) => colonnes.map((c) => ({ text: valeur(c, l[c.cle]), options: { fill: { color: k % 2 ? COULEURS.blanc : COULEURS.cielClair }, bold: c.type === 'fixe', align: c.type === 'nombre' ? 'right' : 'left' } })))];
            if (opts.total && i === pages.length - 1) {
                rows.push(colonnes.map((c, j) => ({ text: j === 0 ? 'Total' : (c.cle === opts.total.colonne ? dzd(opts.total.valeur) : ''), options: { bold: true, color: COULEURS.blanc, fill: { color: COULEURS.gauloise }, align: c.cle === opts.total.colonne ? 'right' : 'left' } })));
            }
            s.addTable(rows, { x: X0, y: Y_CONTENU + (opts.sousTexte ? 0.5 : 0), w: LARGEUR, colW: largeurs, fontFace: POLICE, fontSize: taille, color: COULEURS.nuit, border: { type: 'solid', pt: 0.75, color: 'C9D6E3' }, valign: 'top', margin: 0.06 });
        });
    }

    const champ = (section, cle) => section.champs.find((c) => c.cle === cle);
    const fichesDe = (section, cles = null) => section.champs
        .filter((c) => ['texte', 'zone', 'nombre', 'choix'].includes(c.type) && (!cles || cles.includes(c.cle)))
        .map((c) => ({ libelle: c.libelle, texte: valeur(c, section.donnees[c.cle]) }));

    // ---------- Slides d'ouverture ----------
    const titreDoc = donnees.partie ? `Partie ${donnees.partie} — ${donnees.parties[0].titre}` : 'Plan marketing';
    {
        const s = pptx.addSlide();
        numero++;
        s.background = { color: COULEURS.blanc };
        s.addShape(pptx.ShapeType.rect, { x: 0, y: 0, w: 0.35, h: 7.5, fill: { color: COULEURS.nuit }, line: { color: COULEURS.nuit } });
        s.addShape(pptx.ShapeType.rect, { x: 0.35, y: 0, w: 0.12, h: 7.5, fill: { color: COULEURS.ciel }, line: { color: COULEURS.ciel } });
        if (logoEntreprise) s.addImage(imageContain(logoEntreprise, 1.2, 0.9, 3.2, 1.6));
        s.addText(p.entreprise, texte({ x: 1.2, y: 2.8, w: 11, h: 1.1, fontSize: 40, bold: true, valign: 'bottom' }));
        s.addText(titreDoc, texte({ x: 1.2, y: 3.95, w: 11, h: 0.7, fontSize: 26, color: COULEURS.gauloise, bold: true }));
        s.addText(`${p.secteur} · ${new Date(p.date + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' })}`, texte({ x: 1.2, y: 4.7, w: 11, h: 0.5, fontSize: 18, color: COULEURS.gris }));
        if (p.mention_evidencia) {
            if (logoEvidencia) s.addImage(imageContain(logoEvidencia, 1.2, 6.25, 0.7, 0.7));
            s.addText('Réalisé dans le cadre d\'une formation EVIDENCIA', texte({ x: logoEvidencia ? 2.05 : 1.2, y: 6.35, w: 8, h: 0.5, fontSize: T.petit, color: COULEURS.gris, valign: 'middle' }));
        }
    }
    {
        const s = slide('Sommaire');
        const entrees = donnees.partie ? donnees.parties[0].sections.map((sec) => ({ n: '•', t: sec.titre })) : donnees.parties.map((pa) => ({ n: String(pa.numero), t: pa.titre }));
        const hauteur = Math.min(0.9, HAUTEUR / Math.max(1, entrees.length));
        const taille = entrees.length > 8 ? 16 : 22;
        entrees.forEach((e, i) => {
            const y = Y_CONTENU + i * hauteur;
            s.addShape(pptx.ShapeType.ellipse, { x: X0, y: y + (hauteur - 0.55) / 2, w: 0.55, h: 0.55, fill: { color: i % 2 ? COULEURS.ciel : COULEURS.gauloise }, line: { color: COULEURS.blanc } });
            s.addText(e.n, texte({ x: X0, y: y + (hauteur - 0.55) / 2, w: 0.55, h: 0.55, fontSize: 18, bold: true, color: COULEURS.blanc, align: 'center', valign: 'middle', margin: 0 }));
            s.addText(e.t, texte({ x: X0 + 0.8, y, w: LARGEUR - 0.8, h: hauteur, fontSize: taille, bold: true, valign: 'middle' }));
        });
    }

    // ---------- Parties ----------
    for (const partie of donnees.parties) {
        const s = pptx.addSlide();
        numero++;
        s.background = { color: COULEURS.blanc };
        s.addShape(pptx.ShapeType.rect, { x: 0, y: 2.4, w: W, h: 2.7, fill: { color: COULEURS.nuit }, line: { color: COULEURS.nuit } });
        s.addText(`Partie ${partie.numero}`, texte({ x: X0 + 0.4, y: 2.65, w: 10, h: 0.7, fontSize: 24, color: COULEURS.ciel, bold: true }));
        s.addText(partie.titre, texte({ x: X0 + 0.4, y: 3.3, w: 11.5, h: 1.3, fontSize: 40, color: COULEURS.blanc, bold: true }));
        if (logoEntreprise) s.addImage(imageContain(logoEntreprise, W - X0 - 1.1, 0.3, 1.1, 0.8));
        const au = partie.sections.map((x) => x.titre).join('  ·  ');
        s.addText(au, texte({ x: X0 + 0.4, y: 5.35, w: LARGEUR - 0.4, h: 1.2, fontSize: lignes(au, LARGEUR - 0.4, 18) > 2 ? T.corps : 18, color: COULEURS.gris, valign: 'top' }));

        for (const sec of partie.sections) {
            const rendu = rendus()[sec.code] || renduGenerique;
            rendu(sec);
        }
    }
    return { nombreSlides: numero };

    // ---------- Rendus par section ----------
    function renduGenerique(sec) {
        const fiches = fichesDe(sec);
        if (fiches.some((f) => rempli(f.texte)) || !sec.champs.some((c) => c.type === 'tableau' || c.type === 'liste')) slidesFiches(sec.titre, fiches);
        for (const c of sec.champs) {
            if (c.type === 'liste') slidesPuces(c.libelle, sec.donnees[c.cle], sec.titre);
            if (c.type === 'tableau') slidesTableau(sec.titre, c.colonnes, sec.donnees[c.cle] || [], { sousTitre: c.libelle });
        }
    }

    function identite(sec) {
        const d = sec.donnees;
        const faits = [
            ['Forme juridique', [d.forme_juridique, d.statut].filter(Boolean).join(' · ')],
            ['Création', d.annee_creation ? String(d.annee_creation) : ''],
            ['Implantation', [d.ville, d.wilaya].filter(Boolean).join(', ')],
            ['Effectif', d.effectif_exact ? `${d.effectif_exact} salariés` : (d.effectif_tranche ? `${d.effectif_tranche} salariés` : '')],
            ['Chiffre d\'affaires', d.chiffre_affaires ? dzd(d.chiffre_affaires) : ''],
            ['Offre et clientèle', [{ produits: 'Produits', services: 'Services', mixte: 'Produits et services' }[p.type_offre], { b2b: 'Entreprises (B2B)', b2c: 'Particuliers (B2C)', les_deux: 'B2B et B2C' }[p.clientele]].join(' · ')],
            ['Web et réseaux', [d.site_web, d.reseaux].filter(Boolean).join(' · ')],
            ['Secteur', p.secteur],
        ].filter(([, v]) => rempli(v));
        const s = slide(d.raison_sociale || p.entreprise, 'Carte d\'identité');
        if (!faits.length) aCompleter(s);
        const cw = (LARGEUR - 0.6) / 4;
        faits.slice(0, 8).forEach(([l, v], i) => {
            const x = X0 + (i % 4) * (cw + 0.2);
            const y = Y_CONTENU + Math.floor(i / 4) * 2.55;
            s.addShape(pptx.ShapeType.roundRect, { x, y, w: cw, h: 2.35, rectRadius: 0.08, fill: { color: i % 2 ? COULEURS.cielClair : 'F2F6FB' }, line: { color: COULEURS.cielClair } });
            s.addText(l.toUpperCase(), texte({ x: x + 0.15, y: y + 0.15, w: cw - 0.3, h: 0.45, fontSize: T.petit, bold: true, color: COULEURS.gauloise }));
            const taille = lignes(v, cw - 0.3, 20) > 4 ? T.corps : 20;
            s.addText(v, texte({ x: x + 0.15, y: y + 0.65, w: cw - 0.3, h: 1.6, fontSize: taille, bold: true }));
        });
        const offres = champ(sec, 'offres');
        slidesTableau(offres.libelle, offres.colonnes, d.offres || [], { largeurs: [3, 4.33, 2.4, 2.4] });
        slidesFiches('Vision et mission', fichesDe(sec, ['vision', 'mission']));
        const valeurs = nettoyerListe(d.valeurs);
        if (valeurs.length) {
            const s2 = slide('Nos valeurs');
            const n = valeurs.length;
            const cw2 = (LARGEUR - (n - 1) * 0.2) / n;
            valeurs.forEach((v, i) => {
                const x = X0 + i * (cw2 + 0.2);
                s2.addShape(pptx.ShapeType.roundRect, { x, y: 2.4, w: cw2, h: 2.6, rectRadius: 0.1, fill: { color: i % 2 ? COULEURS.gauloise : COULEURS.nuit }, line: { color: COULEURS.blanc } });
                s2.addText(v, texte({ x: x + 0.15, y: 2.5, w: cw2 - 0.3, h: 2.4, fontSize: lignes(v, cw2 - 0.3, 22) > 4 ? T.corps : 22, bold: true, color: COULEURS.blanc, align: 'center', valign: 'middle' }));
            });
        } else slidesPuces('Nos valeurs', []);
    }

    function swot(sec) {
        const d = sec.donnees;
        const cases = [
            ['Forces', 'forces', COULEURS.vert, '1E7B4F'], ['Faiblesses', 'faiblesses', COULEURS.ambre, '9A6A00'],
            ['Opportunités', 'opportunites', COULEURS.cielClair, COULEURS.gauloise], ['Menaces', 'menaces', COULEURS.rouge, 'B42318'],
        ];
        const cw = (LARGEUR - 0.2) / 2;
        const ch = (HAUTEUR - 0.2) / 2;
        const tient = cases.every(([, k]) => nettoyerListe(d[k]).reduce((h, t) => h + hauteurLignes(lignes(t, cw - 0.5, T.petit), T.petit) + 0.06, 0.5) <= ch);
        if (tient) {
            const s = slide('Matrice SWOT', 'Interne (haut) · Externe (bas)');
            cases.forEach(([l, k, fond, encre], i) => {
                const x = X0 + (i % 2) * (cw + 0.2);
                const y = Y_CONTENU + Math.floor(i / 2) * (ch + 0.2);
                s.addShape(pptx.ShapeType.roundRect, { x, y, w: cw, h: ch, rectRadius: 0.06, fill: { color: fond }, line: { color: fond } });
                s.addText(l, texte({ x: x + 0.15, y: y + 0.08, w: cw - 0.3, h: 0.42, fontSize: 18, bold: true, color: encre }));
                const items = nettoyerListe(d[k]);
                s.addText(items.length ? items.map((t) => ({ text: t, options: { bullet: true, breakLine: true, paraSpaceAfter: 4 } })) : [{ text: 'À compléter', options: { italic: true, color: COULEURS.gris } }],
                    texte({ x: x + 0.15, y: y + 0.5, w: cw - 0.3, h: ch - 0.6, fontSize: T.petit }));
            });
        } else {
            cases.forEach(([l, k]) => slidesPuces(`SWOT — ${l}`, d[k]));
        }
    }

    function cycleVie(sec) {
        const offres = (sec.donnees.offres || []).filter((o) => rempli(o.offre) || rempli(o.phase));
        const s = slide(sec.titre, 'Position de chaque offre sur la courbe');
        const gx = X0 + 0.3, gy = Y_CONTENU + 0.3, gw = LARGEUR - 0.6, gh = 3.9;
        const courbe = (t) => { // t de 0 à 1 → hauteur relative (0 = bas)
            if (t < 0.25) return 0.05 + 0.1 * (t / 0.25) ** 2;
            if (t < 0.5) return 0.15 + 0.7 * ((t - 0.25) / 0.25);
            if (t < 0.75) return 0.85 + 0.12 * Math.sin(((t - 0.5) / 0.25) * Math.PI / 2);
            return 0.97 - 0.55 * ((t - 0.75) / 0.25) ** 1.4;
        };
        const points = [];
        for (let i = 0; i <= 60; i++) { const t = i / 60; points.push({ x: t * gw, y: gh * (1 - courbe(t)) }); }
        s.addShape(pptx.ShapeType.custGeom, { x: gx, y: gy, w: gw, h: gh, points, line: { color: COULEURS.gauloise, width: 4 }, fill: { type: 'none' } });
        s.addShape(pptx.ShapeType.line, { x: gx, y: gy + gh, w: gw, h: 0, line: { color: COULEURS.nuit, width: 1.5 } });
        const phases = ['Lancement', 'Croissance', 'Maturité', 'Déclin'];
        phases.forEach((ph, i) => {
            s.addShape(pptx.ShapeType.rect, { x: gx + i * gw / 4 + 0.03, y: gy + gh + 0.1, w: gw / 4 - 0.06, h: 0.45, fill: { color: COULEURS.cielClair }, line: { color: COULEURS.cielClair } });
            s.addText(ph, texte({ x: gx + i * gw / 4, y: gy + gh + 0.1, w: gw / 4, h: 0.45, fontSize: T.petit, bold: true, align: 'center', valign: 'middle' }));
        });
        const compte = {};
        offres.filter((o) => phases.includes(o.phase)).forEach((o) => {
            const i = phases.indexOf(o.phase);
            const k = (compte[o.phase] = (compte[o.phase] || 0) + 1) - 1;
            const t = (i + 0.3 + 0.4 * ((k % 3) / 2)) / 4;
            const x = gx + t * gw, y = gy + gh * (1 - courbe(t));
            s.addShape(pptx.ShapeType.ellipse, { x: x - 0.11, y: y - 0.11, w: 0.22, h: 0.22, fill: { color: COULEURS.nuit }, line: { color: COULEURS.blanc, width: 1.5 } });
            s.addText(o.offre || '—', texte({ x: x - 1.3, y: y - 0.62 - (k % 2) * 0.42, w: 2.6, h: 0.42, fontSize: T.petit, bold: true, align: 'center', valign: 'bottom', fit: 'none' }));
        });
        if (!offres.length) aCompleter(s);
        slidesTableau(`${sec.titre} — analyse`, champ(sec, 'offres').colonnes, sec.donnees.offres || [], { largeurs: [2.6, 1.6, 3.95, 3.98] });
    }

    function porter(sec) {
        const forces = sec.donnees.forces || [];
        const v = { Faible: 1, Moyenne: 2, Forte: 3 };
        const courts = ['Rivalité', 'Nouveaux entrants', 'Substituts', 'Clients', 'Fournisseurs'];
        const s = slide('Les 5 forces de Porter', 'Intensité de 1 (faible) à 3 (forte)');
        s.addChart(pptx.ChartType.radar, [{ name: 'Intensité', labels: courts, values: forces.map((f) => v[f.intensite] || 0) }], {
            x: X0, y: Y_CONTENU, w: 6.2, h: HAUTEUR, radarStyle: 'filled', chartColors: [COULEURS.gauloise], chartColorsOpacity: 45,
            valAxisMinVal: 0, valAxisMaxVal: 3, valAxisMajorUnit: 1, valAxisLabelFontSize: T.petit, valAxisLabelFontFace: POLICE,
            catAxisLabelFontSize: T.petit, catAxisLabelFontFace: POLICE, catAxisLabelColor: COULEURS.nuit, showLegend: false,
        });
        const couleur = { Faible: '1E7B4F', Moyenne: '9A6A00', Forte: 'B42318' };
        forces.forEach((f, i) => {
            const y = Y_CONTENU + 0.2 + i * 1.0;
            s.addText(f.force, texte({ x: 7.2, y, w: 3.9, h: 0.8, fontSize: T.corps, bold: true, valign: 'middle' }));
            s.addShape(pptx.ShapeType.roundRect, { x: 11.2, y: y + 0.17, w: 1.5, h: 0.46, rectRadius: 0.2, fill: { color: f.intensite ? couleur[f.intensite] : 'C9D6E3' }, line: { color: COULEURS.blanc } });
            s.addText(f.intensite || '?', texte({ x: 11.2, y: y + 0.17, w: 1.5, h: 0.46, fontSize: T.petit, bold: true, color: COULEURS.blanc, align: 'center', valign: 'middle', margin: 0 }));
        });
        slidesTableau('Les 5 forces — commentaires', champ(sec, 'forces').colonnes, forces, { largeurs: [3.4, 1.6, 7.13] });
    }

    function personas(sec) {
        let n = 0;
        for (const c of sec.champs) {
            for (const per of (sec.donnees[c.cle] || []).filter((x) => Object.values(x).some(rempli))) {
                n++;
                const b2b = c.cle === 'personas_b2b';
                const s = slide(`Persona : ${per.prenom || 'sans nom'}`, b2b ? 'Personas · acheteur professionnel' : 'Personas · client particulier');
                const initiales = (per.prenom || '?').split(/\s+/).map((x) => x[0]).join('').slice(0, 2).toUpperCase();
                s.addShape(pptx.ShapeType.roundRect, { x: X0, y: Y_CONTENU, w: 3.6, h: HAUTEUR, rectRadius: 0.08, fill: { color: COULEURS.nuit }, line: { color: COULEURS.nuit } });
                s.addShape(pptx.ShapeType.ellipse, { x: X0 + 0.95, y: Y_CONTENU + 0.3, w: 1.7, h: 1.7, fill: { color: COULEURS.ciel }, line: { color: COULEURS.blanc, width: 3 } });
                s.addText(initiales, texte({ x: X0 + 0.95, y: Y_CONTENU + 0.3, w: 1.7, h: 1.7, fontSize: 40, bold: true, align: 'center', valign: 'middle', margin: 0 }));
                const ident = b2b ? [per.fonction, per.taille_entreprise, per.role ? `Rôle : ${per.role}` : ''] : [per.age ? `${per.age} ans` : '', per.profession, per.situation];
                s.addText([{ text: per.prenom || '', options: { fontSize: 24, bold: true, breakLine: true } }, ...ident.filter(rempli).map((t) => ({ text: t, options: { fontSize: T.petit, breakLine: true } }))],
                    texte({ x: X0 + 0.2, y: Y_CONTENU + 2.2, w: 3.2, h: 2.2, color: COULEURS.blanc, align: 'center' }));
                if (per.citation) s.addText(`« ${per.citation} »`, texte({ x: X0 + 0.2, y: Y_CONTENU + 4.0, w: 3.2, h: 1.15, fontSize: T.petit, italic: true, color: COULEURS.ciel, align: 'center' }));
                const blocs = (b2b ? [['Enjeux', per.enjeux], ['Critères de choix', per.criteres], ['Objections', per.objections]] : [['Objectifs', per.objectifs], ['Freins', per.freins], ['Canaux préférés', per.canaux]]).filter(([, t]) => rempli(t));
                const runs = [];
                blocs.forEach(([l, t]) => { runs.push({ text: l.toUpperCase(), options: { fontSize: T.petit, bold: true, color: COULEURS.gauloise, breakLine: true } }); runs.push({ text: t, options: { fontSize: T.corps, breakLine: true, paraSpaceAfter: 14 } }); });
                const hauteurNecessaire = blocs.reduce((h, [, t]) => h + hauteurLignes(1, T.petit) + hauteurLignes(lignes(t, 7.9, T.corps), T.corps) + 0.25, 0);
                if (hauteurNecessaire <= HAUTEUR) s.addText(runs, texte({ x: X0 + 4.0, y: Y_CONTENU, w: LARGEUR - 4.0, h: HAUTEUR }));
                else { s.addText(runs.slice(0, 2), texte({ x: X0 + 4.0, y: Y_CONTENU, w: LARGEUR - 4.0, h: HAUTEUR })); slidesFiches(`Persona : ${per.prenom} (suite)`, blocs.slice(1).map(([l, t]) => ({ libelle: l, texte: t }))); }
            }
        }
        if (!n) aCompleter(slide('Personas'));
    }

    function segmentation(sec) {
        slidesPuces('Critères de segmentation', sec.donnees.criteres, null);
        slidesTableau('Segments de marché', champ(sec, 'segments').colonnes, sec.donnees.segments || [], { largeurs: [2.8, 5.33, 2.4, 1.6] });
    }

    function ciblage(sec) {
        const d = sec.donnees;
        const s = slide('Ciblage', 'Où nous concentrons nos efforts');
        s.addShape(pptx.ShapeType.roundRect, { x: X0, y: Y_CONTENU, w: LARGEUR, h: 1.2, rectRadius: 0.08, fill: { color: COULEURS.nuit }, line: { color: COULEURS.nuit } });
        s.addText([{ text: 'STRATÉGIE : ', options: { color: COULEURS.ciel, bold: true } }, { text: d.strategie || 'à compléter', options: { color: COULEURS.blanc, bold: true } }], texte({ x: X0 + 0.3, y: Y_CONTENU, w: LARGEUR - 0.6, h: 1.2, fontSize: 22, valign: 'middle' }));
        const segs = nettoyerListe(d.segments_retenus);
        const cw = segs.length ? (LARGEUR - (segs.length - 1) * 0.2) / segs.length : LARGEUR;
        segs.forEach((t, i) => {
            const x = X0 + i * (cw + 0.2);
            s.addShape(pptx.ShapeType.roundRect, { x, y: Y_CONTENU + 1.5, w: cw, h: 1.6, rectRadius: 0.08, fill: { color: COULEURS.cielClair }, line: { color: COULEURS.ciel } });
            s.addText(t, texte({ x: x + 0.15, y: Y_CONTENU + 1.5, w: cw - 0.3, h: 1.6, fontSize: lignes(t, cw - 0.3, 20) > 3 ? T.corps : 20, bold: true, align: 'center', valign: 'middle' }));
        });
        if (rempli(d.justification)) {
            const h = hauteurLignes(lignes(d.justification, LARGEUR, T.corps), T.corps) + 0.5;
            if (h <= HAUTEUR - 3.4) s.addText([{ text: 'POURQUOI CE CHOIX', options: { fontSize: T.petit, bold: true, color: COULEURS.gauloise, breakLine: true } }, { text: d.justification }], texte({ x: X0, y: Y_CONTENU + 3.4, w: LARGEUR, h: HAUTEUR - 3.4 }));
            else slidesFiches('Ciblage — justification', [{ libelle: 'Pourquoi ce choix', texte: d.justification }]);
        }
    }

    function positionnement(sec) {
        const d = sec.donnees;
        const s = slide('Notre positionnement');
        const phrase = [
            { text: 'Pour ', options: {} }, { text: d.cible || '[cible]', options: { color: COULEURS.gauloise, bold: true } },
            { text: ', ', options: {} }, { text: d.marque || '[marque]', options: { color: COULEURS.gauloise, bold: true } },
            { text: ' est ', options: {} }, { text: d.categorie || '[catégorie]', options: { color: COULEURS.gauloise, bold: true } },
            { text: ' qui ', options: {} }, { text: d.benefice || '[bénéfice]', options: { color: COULEURS.gauloise, bold: true } },
            { text: ', car ', options: {} }, { text: d.preuve || '[preuve]', options: { color: COULEURS.gauloise, bold: true } }, { text: '.', options: {} },
        ];
        s.addShape(pptx.ShapeType.rect, { x: X0, y: Y_CONTENU + 0.6, w: 0.12, h: 3.6, fill: { color: COULEURS.ciel }, line: { color: COULEURS.ciel } });
        const long = phrase.map((r) => r.text).join('');
        s.addText(phrase, texte({ x: X0 + 0.5, y: Y_CONTENU + 0.6, w: LARGEUR - 0.8, h: 3.6, fontSize: lignes(long, LARGEUR - 0.8, 30) > 6 ? 22 : 30, valign: 'middle' }));

        const marques = (d.marques || []).filter((m) => rempli(m.nom) && rempli(m.x) && rempli(m.y));
        const s2 = slide('Carte de positionnement', 'Notre marque face aux concurrents');
        const cx = X0 + 1.0, cy = Y_CONTENU + 0.1, cw = 8.6, ch = HAUTEUR - 0.7;
        s2.addShape(pptx.ShapeType.rect, { x: cx, y: cy, w: cw, h: ch, fill: { color: 'F2FAFD' }, line: { color: COULEURS.cielClair } });
        s2.addShape(pptx.ShapeType.line, { x: cx, y: cy + ch / 2, w: cw, h: 0, line: { color: COULEURS.ciel, width: 2 } });
        s2.addShape(pptx.ShapeType.line, { x: cx + cw / 2, y: cy, w: 0, h: ch, line: { color: COULEURS.ciel, width: 2 } });
        s2.addText(d.axe_x || 'Axe horizontal', texte({ x: cx, y: cy + ch + 0.05, w: cw, h: 0.45, fontSize: T.petit, bold: true, align: 'center' }));
        s2.addText(d.axe_y || 'Axe vertical', texte({ x: cx - 0.45 - ch / 2, y: cy + ch / 2 - 0.25, w: ch, h: 0.5, fontSize: T.petit, bold: true, align: 'center', rotate: 270, valign: 'middle' }));
        marques.forEach((m) => {
            const nous = m.nous === 'Oui';
            const x = cx + ((Number(m.x) - 0.5) / 10) * cw;
            const y = cy + ch - ((Number(m.y) - 0.5) / 10) * ch;
            const r = nous ? 0.32 : 0.22;
            s2.addShape(pptx.ShapeType.ellipse, { x: x - r / 2, y: y - r / 2, w: r, h: r, fill: { color: nous ? COULEURS.gauloise : COULEURS.nuit }, line: { color: COULEURS.blanc, width: 1.5 } });
            const largeurNom = Math.min(2.6, 0.12 * String(m.nom).length + 0.2);
            const aGauche = x + r / 2 + 0.05 + largeurNom > cx + cw;
            s2.addText(m.nom, texte({ x: aGauche ? x - r / 2 - 0.05 - largeurNom : x + r / 2 + 0.05, y: y - 0.22, w: largeurNom, h: 0.44, fontSize: T.petit, bold: nous, valign: 'middle', align: aGauche ? 'right' : 'left', fit: 'none' }));
        });
        if (!marques.length) aCompleter(s2, 'Carte à compléter dans l\'application.');
        s2.addText([{ text: 'Lecture', options: { bold: true, color: COULEURS.gauloise, breakLine: true } }, { text: 'Notre marque est en bleu gauloise. Les zones vides de la carte signalent des positions que personne n\'occupe.' }], texte({ x: cx + cw + 0.3, y: Y_CONTENU + 0.3, w: LARGEUR - (cw + 1.3), h: 3, fontSize: T.petit }));
    }

    // Mix : synthèse en quadrants (4P) ou en grille (7P), puis détail de chaque P.
    function mixSynthese(sections) {
        const resumes = sections.map((sec) => {
            const premier = sec.champs.map((c) => (c.type === 'liste' ? nettoyerListe(sec.donnees[c.cle])[0] : (['texte', 'zone', 'choix'].includes(c.type) ? sec.donnees[c.cle] : ''))).filter(rempli);
            return { titre: sec.titre, texte: premier.slice(0, 2).join(' — ') };
        });
        const n = resumes.length;
        const colonnes = n <= 4 ? 2 : 4;
        const rangs = Math.ceil(n / colonnes);
        const cw = (LARGEUR - (colonnes - 1) * 0.2) / colonnes;
        const ch = (HAUTEUR - (rangs - 1) * 0.2) / rangs;
        const s = slide(n <= 4 ? 'Mix marketing : les 4P' : `Mix marketing : les ${n}P`, 'Synthèse');
        resumes.forEach((r, i) => {
            const x = X0 + (i % colonnes) * (cw + 0.2);
            const y = Y_CONTENU + Math.floor(i / colonnes) * (ch + 0.2);
            const sept = i >= 4;
            s.addShape(pptx.ShapeType.roundRect, { x, y, w: cw, h: ch, rectRadius: 0.06, fill: { color: sept ? COULEURS.cielClair : 'F2F6FB' }, line: { color: sept ? COULEURS.ciel : COULEURS.cielClair } });
            s.addText(r.titre, texte({ x: x + 0.15, y: y + 0.1, w: cw - 0.3, h: 0.5, fontSize: 20, bold: true, color: COULEURS.gauloise }));
            const place = ch - 0.75;
            let t = r.texte || 'À compléter';
            const max = Math.floor(place / hauteurLignes(1, T.petit)) * Math.floor(((cw - 0.3) * 72) / (T.petit * 0.5));
            if (t.length > max) t = t.slice(0, Math.max(0, max - 30)).replace(/\s+\S*$/, '') + '… (détail plus loin)';
            s.addText(t, texte({ x: x + 0.15, y: y + 0.62, w: cw - 0.3, h: place, fontSize: T.petit, italic: !r.texte, color: r.texte ? COULEURS.nuit : COULEURS.gris }));
        });
    }

    function communication(sec) {
        slidesFiches('Communication', fichesDe(sec));
        slidesPuces('Messages clés', sec.donnees.messages, 'Communication', 24);
        const actions = sec.donnees.actions || [];
        const total = actions.reduce((t, a) => t + (Number(a.budget) || 0), 0);
        slidesTableau('Plan de communication', champ(sec, 'actions').colonnes, actions, { largeurs: [2.4, 5.33, 2.2, 2.2], total: total ? { colonne: 'budget', valeur: total } : null });
    }

    function prix(sec) {
        slidesFiches('Prix', fichesDe(sec));
        slidesTableau('Prix pratiqués', champ(sec, 'prix').colonnes, sec.donnees.prix || [], { largeurs: [4.5, 3.3, 4.33] });
    }

    function budget(sec) {
        const postes = sec.donnees.postes || [];
        const total = postes.reduce((t, l) => t + (Number(l.montant) || 0), 0);
        slidesTableau('Budget marketing', champ(sec, 'postes').colonnes, postes, { largeurs: [4.6, 3.0, 4.53], total: { colonne: 'montant', valeur: total }, sousTexte: `Budget total : ${dzd(total)}` });
    }

    function tableauSeul(titre, cle, largeurs) {
        return (sec) => slidesTableau(titre, champ(sec, cle).colonnes, sec.donnees[cle] || [], { largeurs });
    }

    function rendus() { return {
        p1_identification: identite,
        p2_swot: swot,
        p2_cycle_vie: cycleVie,
        p2_porter: porter,
        p2_pestel: tableauSeul('Analyse PESTEL', 'facteurs', [2.4, 6.53, 1.3, 1.9]),
        p3_personas: personas,
        p3_segmentation: segmentation,
        p3_ciblage: ciblage,
        p3_positionnement: positionnement,
        p4_produit: (sec) => { mixSynthese(donnees.parties.find((pa) => pa.numero === 4).sections); slidesFiches(sec.titre, fichesDe(sec)); },
        p4_prix: prix,
        p4_communication: communication,
        p5_smart: tableauSeul('Objectifs SMART', 'objectifs', [4.6, 2.6, 2.6, 2.33]),
        p5_kpi: tableauSeul('Tableau de bord des KPI', 'kpi', [4.6, 2.6, 2.4, 2.53]),
        p5_budget: budget,
        p5_plan_action: tableauSeul('Plan d\'action', 'actions', [5.6, 2.4, 2.0, 2.13]),
        p5_correctifs: tableauSeul('Actions correctives prévues', 'correctifs', [4.2, 2.6, 5.33]),
    }; }
}
