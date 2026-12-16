# Déploiement, sauvegarde et restauration

Ce document couvre la mise en service sur un hébergement PHP classique
(Apache/Nginx + PostgreSQL), l'exploitation courante et les procédures de reprise.

## 1. Prérequis serveur

- PHP 8.2+ (8.3 recommandé) : `openssl`, `mbstring`, `fileinfo`, `pdo_pgsql`,
  `tokenizer`, `xml`, `ctype`, `json`, `curl`, `gd`, `intl`, `zip`.
- Composer 2.
- PostgreSQL 14+ (16 recommandé).
- Node.js 20+ **uniquement pour reconstruire les assets** ; `public/build` est
  versionné et livré prêt à l'emploi.
- Racine documentaire pointée sur `public/`.
- HTTPS obligatoire (cookies `Secure`).

## 2. Variables d'environnement critiques

Le modèle complet est fourni dans `.env.production.example` : le copier en
`.env` puis compléter les secrets.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://portail.coris-bourse.com
APP_KEY=base64:...                 # php artisan key:generate
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
LOG_CHANNEL=daily

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=coris_bourse
DB_USERNAME=coris
DB_PASSWORD=...
DB_SSLMODE=prefer

# Clé historique AES-256-GCM (64 caractères hex). Ne pas régénérer sans plan
# de re-chiffrement : elle protège les documents KYC et destinations de retrait.
CORIS_APP_KEY=...

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@coris-bourse.com
MAIL_FROM_NAME="CORIS BOURSE"

# Connexion Google via Laravel Socialite
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://portail.coris-bourse.com/auth/google/callback

# Saspay — serveur uniquement, jamais exposé au front.
# Les noms sont sensibles à la casse sous Linux : toujours en MAJUSCULES.
SASPAY_ENABLED=false
SASPAY_XOF_CONFIRMED=false
SASPAY_BASE_URL=https://sandbox-api.saspay.me/api/v1
SASPAY_SECRET_KEY=sk_test_...
SASPAY_WEBHOOK_SECRET=...
SASPAY_RETURN_URL=https://portail.coris-bourse.com/investor/activation
SASPAY_TIMEOUT_SECONDS=15
SASPAY_PAYOUT_ENABLED=false
SASPAY_PAYOUT_FEES_CONFIRMED=false

# Cours BRVM
CORIS_MARKET_LIVE=true
CORIS_MARKET_CACHE_SECONDS=300
CORIS_MARKET_TIMEOUT_SECONDS=8
```

Règles :

- `SASPAY_ENABLED` et `SASPAY_XOF_CONFIRMED` restent `false` jusqu'à validation
  du compte marchand et des tests sandbox.
- À l'inscription, le compte reste limité à la page d'activation jusqu'à la
  confirmation vérifiée du dépôt initial de 100 000 XOF. Configurez le webhook
  Saspay sur `/api/v1/payment/saspay-callback` ; le retour navigateur ne confirme
  jamais un paiement à lui seul.
- Les clés `sk_live_…` ne doivent jamais apparaître dans le dépôt ni dans un
  bundle JS. Une clé ayant séjourné dans un fichier local doit être révoquée.
- `APP_DEBUG=false` en production, sans exception.

## 3. Première mise en service

```bash
composer install --no-dev --optimize-autoloader
cp .env.production.example .env
php artisan key:generate
# renseigner .env puis :
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`public/build` est versionné : `npm ci && npm run build` n'est nécessaire que
si les sources React/CSS ont changé.

Les comptes de démonstration sont créés uniquement en local/test par défaut.
En production, ne les activez que pour une recette explicitement autorisée :
définissez `CORIS_SEED_TEST_USERS=true` et les huit variables `CORIS_TEST_*`
avec une adresse et un mot de passe fort, distincts pour chacun des quatre
rôles. Stockez ces valeurs dans le gestionnaire de secrets, jamais dans Git.
Le compte investisseur de test doit lui aussi effectuer un dépôt confirmé de
100 000 XOF avant d'être activé. Pour lancer uniquement ce seeder après avoir
configuré les secrets dans un déploiement déjà en service, reconstruisez le
cache de configuration avant de lancer le seeder :

```bash
php artisan config:clear
php artisan db:seed --class="Database\Seeders\DemoUsersSeeder" --force
php artisan config:cache
```

Le seeder ne lit pas les identifiants à chaque connexion. Il ne modifie pas le
mot de passe d'un compte existant : gardez les mêmes variables que lors de sa
création ou effectuez une réinitialisation contrôlée du mot de passe.

Créer le premier super-administrateur :

```bash
export CORIS_BOOTSTRAP_SUPER_ADMIN_CONFIRM=CREATE_FIRST_SUPER_ADMIN
php artisan coris:bootstrap-super-admin \
  --email=admin@exemple.com \
  --name="Administrateur Principal" \
  --country=CI
unset CORIS_BOOTSTRAP_SUPER_ADMIN_CONFIRM
```

Le mot de passe temporaire est affiché **une seule fois**.

### Droits fichiers

```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

### Serveur web

- **Apache** : le `.htaccess` de `public/` suffit si `AllowOverride All`.
- **Nginx** :

```nginx
root /var/www/coris/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    include fastcgi_params;
    fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
}
```

- **Reverse proxy / load balancer** : transmettre `X-Forwarded-Proto` et
  configurer les proxys de confiance (`$middleware->trustProxies(...)` dans
  `bootstrap/app.php`) afin que Laravel génère des URL HTTPS correctes.

## 4. Planification et files

Cron unique :

```cron
* * * * * cd /var/www/coris && php artisan schedule:run >> /dev/null 2>&1
```

Le planificateur exécute :

- `coris:send-notifications --limit=100` chaque minute ;
- `coris:reconcile` toutes les 15 minutes (dépôts en attente, retraits
  anciens, notifications en échec, transactions déséquilibrées) ;
- `coris:supervise` toutes les 10 minutes (base, file, stockage, audit) ;
- `coris:verify-audit-chain` chaque jour à 03:15.

Opérations manuelles utiles :

```bash
# Export des ordres à transmettre (repli sans connecteur courtier)
php artisan coris:orders-export --path=/tmp/ordres.csv

# Import des exécutions constatées (lecture seule par défaut)
php artisan coris:fills-import --path=/tmp/executions.csv
php artisan coris:fills-import --path=/tmp/executions.csv --confirm --actor=ops@coris-bourse.com

# Reprise historique (lecture seule par défaut)
php artisan coris:import-legacy --source=/tmp/legacy
php artisan coris:import-legacy --source=/tmp/legacy --confirm="sauvegarde pg_dump 2026-12-16"
```

Les deux imports écrivent un rapport JSON horodaté (par défaut dans
`storage/app/legacy-reports/` ou à côté du fichier CSV).

Si des jobs Laravel sont introduits, ajouter un worker supervisé :

```ini
[program:coris-worker]
command=php /var/www/coris/artisan queue:work --sleep=3 --tries=3 --timeout=120
autostart=true
autorestart=true
user=www-data
```

## 5. Sauvegarde

### Base de données

```bash
pg_dump -Fc -U coris -d coris_bourse > /backup/coris-db-$(date +%F-%H%M).dump
```

Fréquence recommandée : quotidienne + avant chaque migration.

### Fichiers

- `storage/app/private/` (documents KYC chiffrés) ;
- `.env` (coffre de secrets, sauvegarde chiffrée séparée) ;
- `public/build/` (artefact reproductible, non critique).

```bash
tar -czf /backup/coris-storage-$(date +%F).tar.gz -C /var/www/coris storage/app/private
```

Conserver les sauvegardes hors du serveur, chiffrées, avec une rétention
définie (ex. 30 jours quotidien + 12 mois mensuel).

### Vérification

- Restaurer régulièrement sur un environnement de test.
- Vérifier `php artisan coris:verify-audit-chain` après restauration.
- Contrôler que les fichiers KYC se déchiffrent avec le bon `CORIS_APP_KEY`.

## 6. Restauration

```bash
# 1. Mettre l'application en maintenance
php artisan down --retry=60

# 2. Restaurer la base (dump PostgreSQL au format custom)
pg_restore -U coris -d coris_bourse --clean --if-exists \
  /backup/coris-db-AAAA-MM-JJ.dump

# 3. Restaurer les fichiers privés
tar -xzf /backup/coris-storage-AAAA-MM-JJ.tar.gz -C /var/www/coris

# 4. Vérifier la configuration et les caches
php artisan config:clear
php artisan config:cache
php artisan route:cache

# 5. Contrôler l'intégrité
php artisan coris:verify-audit-chain

# 6. Remettre en service
php artisan up
```

Après restauration : tester une connexion investisseur, l'affichage d'un
document KYC (compte habilité) et le statut d'un dépôt. Ne jamais « réparer »
manuellement la table `audit_logs` : une incohérence doit être investiguée.

## 7. Mise à jour applicative

```bash
php artisan down --retry=60
git pull --ff-only
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build        # si le build n'est pas livré
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

En cas d'échec :

1. revenir au commit/tag précédent ;
2. restaurer la sauvegarde si la migration n'est pas réversible ;
3. vider les caches (`config:clear`, `route:clear`, `view:clear`) ;
4. relancer les vérifications.

## 8. Supervision

- `/api/status` : sonde technique sans session (`ok|degraded|down`,
  composants et canaux disponibles, sans aucun montant).
- `coris:supervise` : contrôle base, file, stockage, notifications, dépôts et
  chaîne d'audit ; code de sortie 1 si un contrôle critique échoue et e-mail
  d'alerte si `CORIS_ALERT_EMAIL` est défini.
- `coris:reconcile` : rafraîchit les dépôts en attente et signale les
  anomalies ; code de sortie 1 si une transaction est déséquilibrée.
- Journaux : `storage/logs/laravel-*.log` (rotation quotidienne).
- Surveiller :
  - `notification_jobs` en `failed` ;
  - `rate_limit_buckets` anormaux ;
  - échecs de webhook (`callback_verification_failed`) ;
  - `coris:verify-audit-chain` en échec ;
  - espace disque de `storage/`.
- Alertes : erreurs 5xx, échec de sauvegarde, certificat HTTPS à moins de
  30 jours.

## 9. Liste de contrôle avant ouverture

- [ ] `.env` de production complet, `APP_DEBUG=false`, HTTPS actif.
- [ ] `CORIS_APP_KEY` sauvegardée et testée sur un document existant.
- [ ] Migrations et seed exécutés ; premier super-admin créé ; connexion et permissions vérifiées.
- [ ] Saspay sandbox validé (XOF, webhook signé, statut revérifié) ; clés live
      installées seulement après recette.
- [ ] Whitelist IP des payouts configurée côté Saspay (si activés).
- [ ] Mailer testé ; notifications `sent`.
- [ ] Sauvegarde base + `storage/app/private` planifiée et restauration testée.
- [ ] Cron `schedule:run` actif ; `coris:reconcile` et `coris:supervise`
      planifiés ; vérification d'audit planifiée.
- [ ] Si courtier non raccordé : procédure `coris:orders-export` /
      `coris:fills-import` testée et responsable désigné.
- [ ] Si notifications SMS/WhatsApp activées : fournisseur testé et canaux à
      `ready` sur `/api/status`.
- [ ] Accès serveur restreints, secrets hors dépôt, journaux sans données
      sensibles.
- [ ] Procédure d'incident et contacts partenaires documentés.
