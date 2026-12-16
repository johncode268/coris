# CORIS BOURSE — portail Laravel

Réarchitecture du portail d'investissement CORIS BOURSE sur **Laravel 12**.
L'application historique (`Portail-investissement-local-final/`) reste intacte :
ce dossier est une nouvelle application autonome, prête à remplacer
progressivement le couple PHP procédural + Supabase/Vercel.

## Frontend React + Inertia

Le front public et le portail connecté sont servis par **React 18 + Inertia 2**
via Vite. L'authentification reprend les parcours de **Laravel Breeze**
(`login`, `register`, `password.*`, `logout`) et les services existants
(`AuthService`, `RegistrationController`) : sessions en base, révocation,
connexion Google via Socialite et journal d'audit chaîné.

Le design reproduit `coris-bourse.com` : mêmes jetons de couleur
(`coris-blue #1a4f9c`, `coris-red #ce1b2d`, `coris-ink #16223c`…), mêmes polices
auto-hébergées (`public/assets/fonts/`), même mise en page (bandeau utilitaire,
en-tête à navigation groupée, héros d'émissions, marché en direct, actualités,
pied de page). **Tout le style est exprimé en utilitaires Tailwind** :
`resources/css` ne contient que les directives `@tailwind` et les `@font-face`,
aucune feuille CSS maison n'existe plus.

```bash
npm install
npm run build      # production : public/build
npm run dev        # développement : serveur Vite
```

Pages React :

- `/` : accueil public fidèle à coris-bourse.com — hero à deux émissions (OPV),
  **cours BRVM en direct**, émissions en cours, présentation, actualités et
  **carrousel des deux vidéos** (spot institutionnel + tutoriel application,
  hébergées dans `public/assets/videos/`) ;
- `/presentation`, `/historique`, `/presence-geographique`, `/offres`,
  `/offres-particuliers`, `/offres-institutionnels`, `/offres-emetteurs`,
  `/offres-digital`, `/actualites`, `/marche`, `/operations`, `/formation`,
  `/contact`, `/devenir-client`, `/mentions-legales`, `/confidentialite` :
  **chaque lien du menu ouvre sa propre page**, avec les textes recopiés depuis
  `coris-bourse.com` (`app/Http/Controllers/PublicContentController.php` route
  les pages, `resources/js/lib/content.js` + `lib/glossary.js` contiennent les
  contenus — dont le glossaire complet de 152 termes) ;
- **bandeau de cotations défilant** sous l'en-tête sur toutes les pages
  publiques (`Components/MarketTicker.jsx`, animé par `animate-marquee`) et
  cote complète sur `/marche` (indices, volume, capitalisation, recherche,
  actualisation) ;
- `/login`, `/register`, `/forgot-password`, `/reset-password` :
  authentification simple et récupération par lien e-mail ;
- `/investor/{page}`, `/admin/{page}`, `/super-admin/{page}` : portail connecté,
  avec le même contrôle de rôle que les endpoints `/api/v1/*`.

Aucune page HTML n'est servie : les fichiers `public/**/*.html` et l'ancien
bundle statique (`public/assets/*.js`, `*.css`) ont été supprimés. Les
endpoints métier `/api/v1/...` (ainsi que leurs alias `.php`) restent
disponibles; les anciennes routes OTP/MFA ont été retirées.

## Ce que fait ce projet

- Authentification session + CSRF, rôles `investor`, `back_office`, `admin`,
  `super_admin` et permissions dérivées.
- Inscription et connexion par mot de passe ou Google (Socialite),
  réinitialisation par lien e-mail.
- Activation du compte après confirmation d'un premier dépôt exact de 100 000 XOF.
- Dépôt d'activation Saspay : création idempotente, statut **jamais** accepté
  depuis une simple page de retour ; vérification serveur obligatoire.
- KYC : dépôt chiffré AES-256-GCM, lecture auditée, décision approuver/rejeter.
  La recette gérant du dépôt d'activation est reconnue dès la confirmation
  fournisseur, sans attendre l'approbation KYC et sans crédit du portefeuille.
- Dépôts généraux : demande idempotente, fail-closed tant que Saspay est
  désactivé, crédit du portefeuille interne (`wallet_xof`) uniquement sur
  confirmation vérifiée du prestataire.
- Ordres BRVM : réception serveur achat/vente au marché ou à cours limité,
  contrôles KYC/compte/lot/fonds/titres/engagements, frais estimés et
  idempotence. Sans courtier/SGI raccordé, l'ordre reste `pending` et n'est
  jamais présenté comme exécuté. Les exécutions confirmées par le courtier sont
  enregistrées par le personnel habilité (référence obligatoire), avec contrôle
  du reliquat et des prix, écritures en partie double et annulation motivée.
- Retraits : initiés exclusivement par un administrateur ou un super-admin pour
  un compte éligible (20 000 XOF minimum, 500 000 XOF cumulés, 230 jours,
  destination Cameroun `+237`/XAF), coordonnées chiffrées, aucune exécution de
  paiement réel.
- Opérations financières administrées : dépôts/retraits internes en partie
  double, plafonnés par la délégation de l'admin, réservés au super-admin sans
  plafond, avec audit, notifications et interdiction de solde négatif.
- Notifications : file `notification_jobs` alimentée pour les confirmations de
  dépôt, décisions KYC, ordres, retraits et opérations administrées. La
  commande `coris:send-notifications` traite les e-mails en attente (tentatives
  bornées, erreurs journalisées) ; les canaux SMS/WhatsApp restent en échec
  explicite tant qu'aucun fournisseur n'est configuré.
- Marché BRVM : **cours en direct** depuis les pages officielles
  `brvm.org/fr/resume` et `brvm.org/fr/cours-actions/0` (`BrvmMarketService`,
  cache ~5 min, repli silencieux sur le référentiel local en cas d'échec) ;
  instruments et cotations de référence importés depuis
  `database/market-seed.json`.
- Journal d'audit append-only avec chaîne de hachage vérifiable.
- Réglages super-administrateur historisés, gestion du personnel et des
  permissions financières plafonnées.

## Prérequis

- PHP **8.2+** (8.3 recommandé), extensions `openssl`, `mbstring`, `fileinfo`,
  `pdo`, `pdo_pgsql` (production) ou `pdo_sqlite` (tests locaux), `tokenizer`,
  `xml`, `ctype`, `json`, `curl`, `gd`.
- Composer 2.
- Node.js 20+ et npm (build des assets React/Inertia).
- PostgreSQL 14+ en production (SQLite uniquement pour le développement local
  et les tests automatisés).
- Un serveur web dont la racine documentaire pointe vers `public/`.

## Installation locale

```bash
cd coris-bourse-laravel
composer install
cp .env.example .env
php artisan key:generate
```

`.env.example` est configuré pour SQLite (développement local). Renseigner
ensuite dans `.env` :

```dotenv
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite

# Clé historique de 64 caractères hexadécimaux. Indispensable pour relire les
# documents KYC et coordonnées de retrait produits par l'ancienne application.
CORIS_APP_KEY=...
```

Pour PostgreSQL, partir de `.env.production.example` et utiliser
`DB_CONNECTION=pgsql` avec `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`
et `DB_PASSWORD`.

`CORIS_APP_KEY` doit être une clé hexadécimale de **64 caractères** (32 octets).
La générer une seule fois, puis la conserver :

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

En production, la fournir via un gestionnaire de secrets, jamais via Git.

Créer la base puis :

```bash
php artisan migrate --seed
```

Le seed initialise :

- l'état de la chaîne d'audit ;
- les réglages métier (dépôt d'activation 100 000 XOF, seuils de retrait,
  frais, taux XOF/XAF) ;
- les instruments et cotations BRVM depuis `database/market-seed.json`.

## Créer le premier super-administrateur

Aucun mécanisme public ne permet de s'auto-attribuer le rôle `super_admin`.
La commande suivante refuse de s'exécuter sans confirmation explicite et
échoue si un super-administrateur existe déjà :

```bash
export CORIS_BOOTSTRAP_SUPER_ADMIN_CONFIRM=CREATE_FIRST_SUPER_ADMIN
php artisan coris:bootstrap-super-admin \
  --email=admin@exemple.com \
  --name="Administrateur Principal" \
  --country=CI
```

Le mot de passe initial est affiché **une seule fois**. Le transmettre par un
canal privé, puis retirer la variable de confirmation de l'environnement.

## Comptes de test

`php artisan db:seed` crée des comptes pour les quatre rôles en environnement
local/test. En production, `DemoUsersSeeder` est désactivé par défaut et exige
`CORIS_SEED_TEST_USERS=true` ainsi que des identifiants distincts et forts
fournis via le gestionnaire de secrets. Le compte investisseur reste non actif
tant que son dépôt d'activation de 100 000 XOF n'a pas été confirmé.

## Lancer l'application

```bash
php artisan serve
```

Ouvrir <http://localhost:8000>. Les URL propres rendent l'application React :
`/`, `/login`, `/register`, puis `/investor/dashboard`, `/admin/kyc`,
`/super-admin/users`… Plus aucune page `.html` n'est servie.

## Vérifier l'intégrité de l'audit

```bash
php artisan coris:verify-audit-chain
```

La commande échoue si un événement a été modifié, supprimé ou réordonné.

## Tests

```bash
composer test
# ou
php artisan test
```

Les tests utilisent SQLite en mémoire, une clé `CORIS_APP_KEY` de test et le
mailer `array`. `phpunit.xml` est la source de vérité de ces valeurs : aucun
`.env` local n'est nécessaire pour exécuter la suite. Le fichier `.env.testing`
reste optionnel et n'est pas versionné.

Ils couvrent notamment :

- session/CSRF et endpoint de statut ;
- contrôle d'accès par rôle et permission ;
- chiffrement KYC/retrait et sessions auditées ;
- chaîne d'audit et détection de falsification ;
- règles de retrait (initiation staff, seuils, absence de mouvement de fonds) ;
- ordres : KYC, fonds/titres, lots, idempotence et statut `pending` ;
- exécutions constatées auprès du courtier : reliquat, limites, partie double,
  idempotence des références, refus des rôles non habilités ;
- dépôts généraux : fail-closed, crédit wallet sur confirmation, idempotence ;
- opérations financières administrées : plafonds, échéance, audit, partie double ;
- cryptographie et historique des réglages super-administrateur ;
- approbation/rejet KYC, reconnaissance de la recette gérant à la confirmation
  fournisseur et absence de crédit du portefeuille client ;
- comptabilité en partie double (équilibre, idempotence, soldes).

Bonnes pratiques locales :

```bash
composer lint        # applique le style Laravel (Pint)
composer lint:test   # vérifie le style sans modifier
```

## Sécurité — invariants conservés

- **Fail-closed** : paiement, KYC et retrait refusent par défaut tant que le
  fournisseur, les secrets ou la devise ne sont pas explicitement confirmés.
- Aucun statut de paiement n'est accepté depuis le navigateur ; le callback
  signé est revérifié auprès du fournisseur avant écriture.
- Les documents KYC sont stockés hors `public/`, chiffrés, et leur lecture est
  journalisée.
- Les coordonnées de retrait sont chiffrées avec une clé dérivée (HKDF) et
  jamais renvoyées dans les listes.
- Rate limiting persistant en base pour les connexions, réinitialisations,
  vues de données et décisions.
- Journaux d'audit append-only chaînés par SHA-256.

## Cours BRVM en direct

`App\Services\BrvmMarketService` lit les pages publiques de la BRVM (source
officielle, cours différés de 15 minutes), parse les indices
(BRVM-C / BRVM-30 / BRVM-PRES), le volume de séance et la table des cotations,
puis met le résultat en cache. Aucun appel réseau n'est fait pendant les tests.

```dotenv
CORIS_MARKET_LIVE=true           # false : référentiel local uniquement
CORIS_MARKET_CACHE_SECONDS=300
CORIS_MARKET_TIMEOUT_SECONDS=8
```

Si la source est injoignable, le service échoue proprement (fail-closed) et
l'application affiche le dernier cours connu du référentiel local, jamais une
valeur inventée.

## Déploiement

1. Pointer la racine web vers `public/` (Apache : le `.htaccess` fourni suffit ;
   Nginx : `try_files $uri $uri/ /index.php?$query_string`).
2. `composer install --no-dev --optimize-autoloader`.
3. Copier `.env.production.example` en `.env`, puis renseigner PostgreSQL,
   l'URL HTTPS, le SMTP, les secrets Saspay et `CORIS_APP_KEY`
   (`APP_DEBUG=false` obligatoire).
4. `php artisan migrate --force`.
5. `php artisan storage:link` si des fichiers publics sont ajoutés.
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
7. Créer le premier super-administrateur (`coris:bootstrap-super-admin`).
8. Configurer le worker de queue si des notifications asynchrones sont
   activées : `php artisan queue:work`.
9. Planifier `php artisan schedule:run` chaque minute (cron Laravel standard).
10. Vérifier `php artisan coris:verify-audit-chain` et la sonde `/api/status`.

## Documentation

| Document | Contenu |
|---|---|
| `SPECIFICATIONS_FONCTIONNELLES.md` | Règles métier, états, matrice fail-closed, recette |
| `ARCHITECTURE.md` | Cartographie ancien → nouveau, flux sensibles, sécurité |
| `docs/API.md` | Contrats JSON, erreurs, exemples |
| `docs/GUIDE_INVESTISSEUR.md` | Parcours client |
| `docs/GUIDE_OPERATEUR.md` | Procédures du personnel |
| `docs/DEPLOIEMENT.md` | Installation, cron, sauvegarde, restauration, mise à jour |
| `docs/MIGRATION_HISTORIQUE.md` | Reprise des données, rapprochement, bascule |

Les secrets (`.env`, clés Saspay, `CORIS_APP_KEY`) ne sont **jamais** versionnés.

Voir `ARCHITECTURE.md` pour la cartographie détaillée ancien → nouveau.
