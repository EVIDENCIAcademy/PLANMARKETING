// Parcours de bout en bout de l'étape 1 (connexion + administration).
// Usage : BASE_URL=http://localhost:8000 ADMIN_MDP=Evidencia2027 node tests/e2e/etape1.cjs [dossier_captures]
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = process.env.BASE_URL || 'http://localhost:8000';
const CAPTURES = process.argv[2] || null;
const ok = (c, m) => { if (!c) throw new Error('ÉCHEC : ' + m); console.log('✓ ' + m); };

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1280, height: 800 }, deviceScaleFactor: 2 });
  const shot = async (nom) => { if (CAPTURES) await page.screenshot({ path: path.join(CAPTURES, nom + '.png'), fullPage: true }); };

  // CSRF : un POST sans jeton est refusé.
  const r = await page.request.post(BASE + '/connexion', { form: { identifiant: 'admin', password: 'x' } });
  ok(r.status() === 419, 'POST sans jeton CSRF refusé (419)');

  // Connexion administrateur + changement de mot de passe imposé.
  await page.goto(BASE + '/');
  await shot('01-connexion');
  await page.fill('#identifiant', 'admin');
  await page.fill('#password', process.env.ADMIN_MDP || 'Evidencia2027');
  await page.click('button:has-text("Se connecter")');
  await page.waitForURL('**/mot-de-passe');
  ok(true, 'changement de mot de passe imposé à la première connexion');
  await shot('02-mot-de-passe-impose');
  await page.fill('#actuel', process.env.ADMIN_MDP || 'Evidencia2027');
  await page.fill('#nouveau', 'AdminEvidencia2027');
  await page.fill('#nouveau_confirmation', 'AdminEvidencia2027');
  await page.click('button:has-text("Enregistrer")');
  await page.waitForURL('**/admin');

  // Session de formation.
  await page.goto(BASE + '/admin/sessions');
  await page.fill('#nom', 'Promo Marketing — Mars 2027');
  await page.fill('#date_debut', '2027-03-01');
  await page.fill('#date_fin', '2027-03-31');
  await page.click('button:has-text("Créer la session")');
  await page.waitForSelector('text=Session de formation créée');
  ok(true, 'session de formation créée');

  // Import CSV de 20 managers.
  let csv = 'identifiant;nom;prenom;entreprise;email\n';
  const entreprises = ['Laiterie du Tell', 'TransOran Logistique', 'Clinique Ennour', 'ElectroDar'];
  for (let i = 1; i <= 20; i++) csv += `manager${String(i).padStart(2, '0')};Nom${i};Prénom${i};${entreprises[i % 4]};\n`;
  const fichier = '/tmp/managers_e2e.csv';
  fs.writeFileSync(fichier, csv);
  await page.goto(BASE + '/admin/import');
  await page.selectOption('#session_formation_id', { label: 'Promo Marketing — Mars 2027' });
  await page.setInputFiles('#fichier', fichier);
  await shot('03-import-csv');
  await page.click('button:has-text("Importer")');
  await page.waitForURL('**/admin/identifiants');
  const lignes = await page.$$eval('table tbody tr', (trs) => trs.map((tr) => [...tr.querySelectorAll('td')].map((td) => td.innerText.trim())));
  ok(lignes.length === 20, '20 managers importés, mots de passe affichés une seule fois');
  await shot('04-identifiants');
  const [id1, , , mdp1] = lignes[0];
  const [id2, , , mdp2] = lignes[1];
  await page.click('button:has-text("J\'ai terminé")');
  await page.goto(BASE + '/admin/comptes');
  await shot('05-comptes');
  await page.click('button:has-text("Déconnexion")');

  // Manager 1 : première connexion, projet.
  async function connecterManager(id, mdp, nouveau) {
    await page.goto(BASE + '/connexion');
    await page.fill('#identifiant', id);
    await page.fill('#password', mdp);
    await page.click('button:has-text("Se connecter")');
    await page.waitForURL('**/mot-de-passe');
    await page.fill('#actuel', mdp);
    await page.fill('#nouveau', nouveau);
    await page.fill('#nouveau_confirmation', nouveau);
    await page.click('button:has-text("Enregistrer")');
    await page.waitForURL(BASE + '/');
  }
  await connecterManager(id1, mdp1, 'Manager1Secret');
  await shot('06-accueil-manager');
  await page.fill('#nom', 'Plan marketing 2027 – Laiterie');
  await page.selectOption('#secteur', 'agroalimentaire');
  await page.click('button:has-text("Créer le projet")');
  await page.waitForSelector('text=Projet créé');
  const urlProjet1 = page.url();
  ok(true, 'le manager 1 crée son projet');
  await page.goto(BASE + '/');
  await shot('07-tableau-de-bord-manager');
  await page.click('button:has-text("Déconnexion")');

  // Manager 2 (même session) : ne voit pas le projet du manager 1.
  await connecterManager(id2, mdp2, 'Manager2Secret');
  ok(!(await page.content()).includes('Laiterie'), 'le manager 2 ne voit pas le projet du manager 1 dans sa liste');
  const resp = await page.goto(urlProjet1);
  ok(resp.status() === 403, 'le manager 2 reçoit 403 sur l\'adresse du projet du manager 1');
  await page.goto(BASE + '/');
  await page.click('button:has-text("Déconnexion")');

  // Blocage après 5 échecs.
  for (let i = 0; i < 5; i++) {
    await page.goto(BASE + '/connexion');
    await page.fill('#identifiant', id2);
    await page.fill('#password', 'mauvais');
    await page.click('button:has-text("Se connecter")');
  }
  await page.fill('#identifiant', id2);
  await page.fill('#password', 'Manager2Secret');
  await page.click('button:has-text("Se connecter")');
  ok((await page.content()).includes('Trop de tentatives'), 'blocage après 5 échecs, même avec le bon mot de passe');
  await shot('08-blocage');

  await browser.close();
  console.log('Parcours étape 1 : OK');
})().catch((e) => { console.error(e); process.exit(1); });
