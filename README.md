# Plan Marketing EVIDENCIA

Application web qui guide les managers en formation EVIDENCIA dans la construction du plan marketing de leur entreprise, en 5 parties, avec export PowerPoint modifiable.

**Stack** : Laravel 11 (PHP 8.2+), MySQL / MariaDB, Blade + Alpine.js + Tailwind, police Nunito. Conçue pour un hébergement mutualisé cPanel : ni Node.js ni Docker sur le serveur (le PowerPoint est fabriqué dans le navigateur avec pptxgenjs).

## Ce que fait l'application

| Étape | Contenu | État |
| --- | --- | --- |
| 1 | Connexion par identifiant, administration, sessions de formation, import CSV | Terminée |
| 2 | Formulaires des parties 1 à 5, enregistrement automatique, logo de l'entreprise | Terminée |
| 3 | Adaptation sectorielle (4 cas fictifs, vocabulaire, 4P / 7P, B2B / B2C) | Terminée |
| 4 | Export PowerPoint complet ou par partie (16:9, Nunito, charte EVIDENCIA) | Terminée |
| 5 | Pédagogie (aide « ? », exemples, questions-guides, erreurs fréquentes, rappels de cohérence) | Terminée |
| 6 | Installation cPanel, HTTPS imposé, sauvegarde quotidienne, durée de conservation | Terminée |

## Installer sur cPanel (plan.evidencia.dz), environ 10 minutes

**Ce qu'il faut** : un accès cPanel à evidencia.dz et l'archive `plan-marketing-cpanel.zip` (fournie, ou téléchargeable dans l'onglet *Actions* du dépôt GitHub, artefact `plan-marketing-cpanel`).

1. **Sous-domaine** : cPanel › *Domaines* › *Créer un domaine* : `plan.evidencia.dz`. Décochez « Partager la racine » et indiquez comme racine du document **`plan.evidencia.dz/public`**.
2. **PHP** : cPanel › *MultiPHP Manager* : cochez `plan.evidencia.dz`, choisissez **PHP 8.2 ou plus**.
3. **Base de données** : cPanel › *Bases de données MySQL* : créez une base (ex. `compte_plan`), un utilisateur avec un mot de passe fort, puis *Ajouter l'utilisateur à la base* avec **Tous les privilèges**. Notez les trois informations.
4. **Fichiers** : cPanel › *Gestionnaire de fichiers* › dossier `plan.evidencia.dz` › *Charger* l'archive, puis clic droit › *Extraire*. Vous devez voir `app`, `public`, `vendor`… directement dans `plan.evidencia.dz`.
5. **HTTPS** : cPanel › *SSL/TLS Status* › cochez `plan.evidencia.dz` › *Run AutoSSL*. Attendez le cadenas vert.
6. **Assistant** : ouvrez `https://plan.evidencia.dz`. L'assistant vérifie les prérequis (tout doit être vert), puis demande la base de données et le mot de passe administrateur. Cochez « Précharger les 4 cas » pour disposer des comptes de démonstration. Notez le mot de passe de démonstration affiché une seule fois.
7. **Nettoyage** : supprimez `public/installation.php` (il est verrouillé de toute façon après usage).
8. **Tâche planifiée** : cPanel › *Tâches Cron* › *Une fois par minute* (`* * * * *`) avec la commande :
   ```
   /usr/local/bin/php /home/VOTRE_COMPTE/plan.evidencia.dz/artisan schedule:run >/dev/null 2>&1
   ```
   (remplacez `VOTRE_COMPTE` par l'identifiant cPanel ; le chemin de PHP est indiqué en haut de la page *Tâches Cron*). Elle lance chaque nuit la sauvegarde (2 h) et la purge selon la durée de conservation (3 h).

Si la racine du sous-domaine ne peut pas être réglée sur `public`, le fichier `.htaccess` placé à la racine redirige vers `public/` et bloque l'accès aux fichiers sensibles.

### Mettre à jour

Déposez la nouvelle archive et extrayez-la par-dessus (le fichier `.env`, les logos et les sauvegardes ne sont pas dans l'archive : ils sont conservés), puis exécutez une fois dans *Terminal* (ou en tâche Cron ponctuelle) : `php artisan migrate --force`.

### Sauvegardes

- Chaque nuit : `storage/app/sauvegardes/base_AAAA-MM-JJ_HHMMSS.sql.gz` (toute la base) et `logos_….zip`. Les 14 plus récentes sont conservées (`SAUVEGARDES_A_GARDER` dans `.env`).
- Copiez-les régulièrement hors du serveur (téléchargement depuis le Gestionnaire de fichiers, ou sauvegarde cPanel).
- Restaurer : cPanel › *phpMyAdmin* › base › *Importer* le fichier `.sql.gz`.
- Sauvegarde à la demande : `php artisan sauvegarde:base`.

### Réglages (`.env`)

| Variable | Rôle | Défaut |
| --- | --- | --- |
| `CONSERVATION_MOIS` | Projets des comptes désactivés ou expirés, non modifiés depuis cette durée : supprimés. Journal de connexion purgé au-delà. | 12 |
| `SAUVEGARDES_A_GARDER` | Nombre de sauvegardes quotidiennes conservées | 14 |
| `SESSION_LIFETIME` | Déconnexion après inactivité (minutes) | 120 |

Aucun secret n'est dans le code : la clé d'application et les accès à la base sont écrits dans `.env` par l'assistant (fichier lisible par le seul propriétaire du compte). `.env.example` décrit toutes les variables.

## Sécurité

- Pas d'inscription publique : seuls les comptes créés par l'administrateur (un par un ou par import CSV) peuvent se connecter, par identifiant.
- Confidentialité stricte : chaque manager ne voit que ses projets, y compris au sein d'une même session ; contrôle d'accès côté serveur sur chaque page, chaque enregistrement, chaque export et chaque logo (politiques Laravel, testées). L'administrateur consulte en lecture seule.
- HTTPS imposé (redirection 301), cookies de session `Secure`, `HttpOnly`, `SameSite=Lax`, chiffrés ; protection CSRF sur tous les formulaires ; en-têtes anti-clickjacking et `nosniff`.
- 5 tentatives de connexion ratées : blocage de 15 minutes. Mots de passe provisoires générés aléatoirement, affichés une seule fois, changement imposé à la première connexion.
- Toutes les saisies sont validées et nettoyées côté serveur selon le schéma de chaque section (champs inconnus supprimés, longueurs bornées). Logos : 2 Mo maximum, type vérifié sur le contenu réel du fichier (PNG, JPG, SVG), SVG refusés s'ils contiennent des scripts ou liens externes, servis avec une politique de sécurité stricte.

## Contenus pédagogiques (modifiables sans développeur)

Le dossier `contenus/` contient des fichiers JSON :

- `secteurs.json` : secteurs proposés et famille d'exemple associée ;
- `sections.json` : champs de chaque section (libellés, aides à la saisie, minimums) ;
- `vocabulaire.json` : mots adaptés au type d'offre et à la famille (`{produit}`, `{gamme}`…) ;
- `aide.json` : définitions « ? », questions-guides par famille, erreurs fréquentes, rappels de cohérence ;
- `kpi.json` : bibliothèque d'indicateurs par famille ;
- `cas/*.json` : les 4 entreprises fictives algériennes (industrie, services aux entreprises, services aux particuliers, commerce).

## Développement

```bash
composer install && npm install
cp .env.example .env     # puis : DB_CONNECTION=sqlite, APP_ENV=local, APP_DEBUG=true, SESSION_SECURE_COOKIE=false
php artisan key:generate
php artisan migrate --seed   # admin + 4 comptes de démonstration
npm run build
php artisan serve            # http://localhost:8000
```

### Tests

- `php artisan test` (30 tests) : connexion et blocage, mot de passe imposé, administration, import CSV de 20 managers, confidentialité entre managers d'une même session, toutes les sections de tous les secteurs, 4P / 7P, vocabulaire, enregistrement automatique et conflits, logos refusés, export complet et par partie, sauvegarde, purge, HTTPS.
- `npm test` (vitest) : fabrique les 24 PowerPoint des 4 cas (complet + chaque partie) et vérifie qu'aucun texte n'est sous 14 pt, la police Nunito, la charte, la mention EVIDENCIA désactivable, 4P / 7P, le nom de fichier. Les données viennent de `tests/fixtures` (`php artisan demo:export-json tests/fixtures` pour les régénérer).
- `tests/e2e/recette.cjs` (Playwright) : recette complète sur une copie installée depuis l'archive, avec MySQL et HTTPS : assistant d'installation, import de 20 managers, saisie et enregistrement automatique, exports téléchargés, confidentialité, 4 comptes de démonstration, lecture seule de l'administrateur.

### Fabriquer l'archive cPanel

`scripts/construire-archive.sh plan-marketing-cpanel.zip` (compile l'interface, installe les dépendances de production, exclut tests et outils). GitHub Actions le fait à chaque envoi.
