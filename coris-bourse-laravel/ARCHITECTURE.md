# Architecture — CORIS BOURSE sur Laravel

## 0. Frontend React + Inertia

Le front public et le portail sont rendus par React/Inertia. Le serveur reste
l'unique source d'autorisation :

```text
resources/js/
├── app.jsx                     Bootstrap Inertia + Vite
├── Layouts/                    AuthLayout, PublicLayout, PortalLayout
├── Components/                   Icônes, champs, tableaux, KPI, carrousels, en-tête/pied
└── Pages/
    ├── Welcome.jsx             Accueil public
    ├── Auth/                   Login, Register, Otp, Reset, MfaSetup
    └── Portal/Index.jsx        Portail rôle-aware (investisseur / admin / super-admin)
```

- Les pages `Auth/*` appellent les routes Breeze (`/login`, `/register`, etc.) ;
  leurs contrôleurs délèguent aux services métier, sans dupliquer les règles.
- Les pages `Portal/*` chargent leurs données via `/api/v1/data`, qui applique
  RBAC, MFA récente et rate limiting. Le front ne décide jamais d'un accès.
- Aucun fichier `public/**/*.html` n'est servi : les écrans statiques ont été
  supprimés. Seuls `/api/v1/**` (et ses alias `.php`) restent exposés pour les
  clients qui consomment encore ces contrats.

## 1. Objectif et principes

Le projet historique mêlait :

- des pages HTML statiques et un front JavaScript ;
- des endpoints PHP procéduraux (`public/api/v1/**/*.php`) ;
- des endpoints TypeScript déployés sur Vercel ;
- PostgreSQL/Supabase pour certaines fonctions récentes (retraits, admin) ;
- des assets et règles métier dupliqués entre les deux backends.

La cible remplace cette dispersion par **une seule application Laravel**,
monolithique et déployable sur un hébergement PHP classique, tout en
conservant :

- le domaine fonctionnel et les libellés français ;
- les contrats d'API consommés par les assets existants ;
- le niveau de sécurité (fail-closed, chiffrement, audit, RBAC, MFA).

Principe directeur : **le front React reprend le domaine fonctionnel et la mise
en page du site historique**. Laravel ne sert plus aucune page statique ; seuls
les contrats d'API (`/api/v1/**`, y compris les alias `.php`) sont conservés
inchangés afin que la migration reste progressive et réversible.

## 2. Couches de l'application

```text
public/                         Racine web
├── index.php                   Front controller Laravel
├── .htaccess                   Réécriture Apache
├── build/                      Bundles Vite (JS compilé + CSS Tailwind)
├── assets/                     Marque, polices, images et vidéos du site
└── ...

routes/
├── web.php                     Session, CSRF, API métier, coquilles Blade
├── api.php                     Callbacks fournisseur + statut (sans session)
└── console.php                 Planification / commandes

app/
├── Http/Controllers/Api/       Endpoints JSON
├── Http/Controllers/PageController.php
├── Http/Middleware/            Rôles, permissions, MFA, session, en-têtes
├── Models/                     Eloquent
├── Services/                   Logique métier transactionnelle
├── Support/                    Crypto historique, TOTP
├── Enums/                      Rôles, statuts, canaux, purposes
├── Rules/                      Mot de passe fort
├── Console/Commands/           Bootstrap, audit, notifications, rapprochement,
│                               supervision, export courtier, import historique

database/
├── migrations/                 Schéma canonique
├── seeders/                    Réglages, marché, état d'audit
└── market-seed.json            Instantané BRVM
```

### Rôle des contrôleurs

Les contrôleurs ne portent pas de logique métier complexe. Ils :

1. valident l'entrée (`FormRequest` implicite via `$request->validate`) ;
2. délèguent aux services (`AuthService`, `KycService`, `WithdrawalService`,
   `ActivationPaymentService`, `SuperAdminController` pour l'administration) ;
3. traduisent les exceptions métier en réponses JSON françaises via
   `ApiResponds`.

### Rôle des services

- `AuthService` : authentification, sessions applicatives, TOTP, payload de
  session.
- `OtpService` : émission/consommation des codes, hachage, rate limiting.
- `ActivationPaymentService` : réservation idempotente du dépôt, vérification
  fournisseur, application d'un événement vérifié, reconnaissance immédiate de
  la recette gérant à la confirmation, crédit du wallet pour un dépôt général.
- `DepositService` : initiation des dépôts généraux, fail-closed si le
  prestataire est désactivé, consultation de statut filtrée par propriétaire.
- `KycService` : stockage chiffré, décision, activation du compte.
- `OrderService` : réception des ordres, contrôles KYC/compte/lot/fonds/titres,
  frais estimés, bornes et plafond d'ordres ouverts, séance configurable,
  idempotence, statut `pending`, puis transmission si un courtier est activé.
- `OrderExecutionService` : constat des exécutions confirmées par le courtier
  (référence obligatoire), mise à jour des statuts, écritures en partie double
  et annulation motivée.
- `OrderTransmissionService` + `OrderTransmitter` : connecteur courtier HTTP
  générique (HMAC optionnel) ou adaptateur neutre ; un échec laisse l'ordre
  `pending` et trace l'erreur.
- `WithdrawalService` : cycle complet (enregistrement, refus, approbation
  réservant les fonds, exécution, paiement constaté, échec avec restitution,
  rapprochement), chiffrement de destination, consultations auditées.
- `ActivationRefundService` : remboursement d'un dépôt d'activation, réservé au
  `super_admin`, écriture `manager_activation_revenue_xof` → `cash_xof`.
- `ProfileService` : nom/langue, changement de numéro par OTP, mot de passe et
  révocation des autres sessions.
- `ContactService` : dépôt public persisté, déduplication, notification interne,
  transitions de traitement.
- `MarketSessionService` : séance de marché (désactivée par défaut).
- `MessageSenderFactory` + `HttpMessageSender` / `TwilioMessageSender` : envoi
  SMS/WhatsApp des notifications ; `OtpDispatcher` gère aussi `provider=http`.
- `AdminFinancialService` : dépôts/retraits internes administrés, plafonds de
  délégation, partie double et audit.
- `LedgerService` : écritures en partie double idempotentes.
- `AuditService` : chaîne d'audit append-only.
- `NotificationService` : mise en file des notifications applicatives (email,
  SMS, WhatsApp).
- `SendNotifications` (`coris:send-notifications`) : envoi des messages en file,
  avec tentatives bornées et journalisation des erreurs.
- `ReconcileOperations` (`coris:reconcile`) et `SuperviseOperations`
  (`coris:supervise`) : rapprochement et supervision exploitables par cron.
- `OrdersExport` / `FillsImport` : repli CSV du connecteur courtier.
- `ImportLegacy` (`coris:import-legacy`) : reprise historique idempotente,
  lecture seule par défaut.
- `SaspayClient` : client serveur de l'agrégateur Saspay (checkout hébergé,
  vérification de paiement, payouts désactivés, signature de webhook).
- `RbacService` : permissions par rôle + permissions déléguées plafonnées.
- `SettingsService` : réglages métier et historisation.
- `RateLimitService` : fenêtres persistantes en base.

## 3. Modèle de domaine

| Agrégat | Tables | Notes |
|---|---|---|
| Identité | `users`, `accounts`, `user_sessions` | Rôles, statuts, TOTP, sessions révocables |
| Vérification | `otp_challenges`, `notification_jobs` | Code haché, tentatives, expiration |
| KYC | `kyc_submissions` | Document chiffré, empreinte SHA-256, décision |
| Marché | `instruments`, `market_quotes`, `user_market_references` | BRVM, cotations horodatées |
| Dépôts | `deposits` | Référence publique, idempotence, vérification fournisseur |
| Retraits | `withdrawals` | Destination chiffrée, seuils, décision |
| Ordres | `orders`, `fills` | Achat/vente, exécutions |
| Comptabilité | `ledger_transactions`, `ledger_entries`, `ledger_accounts` | Partie double, idempotence |
| Administration | `admin_permission_grants`, `admin_financial_operations` | Plafonds, opérations simulées |
| Réglages | `settings`, `setting_history` | Valeurs autorisées, historique motivé |
| Audit | `audit_logs`, `audit_chain_state` | Chaîne SHA-256 |
| Trésorerie | `manager_treasury_payouts`, `manager_treasury_payout_events` | Circuit gérant, désactivé par défaut |
| Webhooks | `provider_webhooks` | Idempotence des événements fournisseur |

Les montants sont des entiers en XOF. Les devises sont des codes ISO à trois
lettres. Les dates sont stockées en UTC et affichées selon la locale.

## 4. Cartographie ancien → nouveau

### Endpoints PHP historiques

| Ancien chemin | Nouveau contrôleur / méthode | Remarque |
|---|---|---|
| `GET /api/v1/session.php` | `SessionController@show` | CSRF + état de session |
| `POST /api/v1/auth/login.php` | `SessionController@login` | TOTP staff |
| `POST /api/v1/auth/logout.php` | `SessionController@logout` | Révocation session DB |
| `GET /api/v1/auth/me.php` | `SessionController@me` | Profil courant |
| `POST /api/v1/auth/register.php` | `RegistrationController@register` | OTP |
| `POST /api/v1/auth/verify-otp.php` | `RegistrationController@verifyOtp` | Vérifie le contact |
| `POST /api/v1/auth/resend-otp.php` | `RegistrationController@resendOtp` | Rate limité |
| `POST /api/v1/auth/request-password-reset.php` | `RegistrationController@requestPasswordReset` | Réponse neutre |
| `POST /api/v1/auth/reset-password.php` | `RegistrationController@resetPassword` | Révoque les sessions |
| `POST /api/v1/auth/mfa-setup/start.php` | `SessionController@mfaStart` | UUID de facteur + QR SVG |
| `POST /api/v1/auth/mfa-setup/verify.php` | `SessionController@mfaSetupVerify` | Active le TOTP |
| `POST /api/v1/auth/mfa-verify.php` | `SessionController@mfaVerify` | Élévation MFA |
| `GET /api/v1/data.php` | `DataController` | Vues filtrées par permission |
| `POST /api/v1/investor/kyc-submit.php` | `KycController@submit` | Chiffrement + audit |
| `POST /api/v1/investor/activation-payment.php` | `ActivationPaymentController@start` | Idempotent |
| `GET /api/v1/investor/activation-payment-status.php` | `ActivationPaymentController@status` | Revérification |
| `POST /api/v1/investor/deposits.php` | `DepositController@start` | Fail-closed Saspay |
| `GET /api/v1/investor/deposits-status.php` | `DepositController@status` | Filtré propriétaire |
| `POST /api/v1/investor/orders.php` | `OrderController@place` | Statut `pending` |
| `POST /api/v1/admin/withdrawal-request.php` | `WithdrawalController@book` | Initiation staff, aucun débit |
| `POST /api/v1/admin/financial-operation.php` | `AdminFinancialController@execute` | Plafonds + partie double |
| `GET /api/v1/admin/kyc-document.php` | `KycController@document` | Lecture auditée |
| `POST /api/v1/admin/kyc-decision.php` | `KycController@decide` | Approuver/rejeter |
| `POST /api/v1/admin/withdrawal-decision.php` | `WithdrawalController@reject` | Refus motivé |
| `POST /api/v1/admin/withdrawal-destination.php` | `WithdrawalController@destination` | Révélation auditée |
| `POST /api/v1/super-admin/settings.php` | `SuperAdminController@updateSetting` | Historique + audit |
| `POST /api/v1/super-admin/staff.php` | `SuperAdminController@staff` | Création/suspension/rôle |
| `POST /api/v1/super-admin/permissions.php` | `SuperAdminController@permissions` | Plafond + expiration |
| `GET /api/status.php` | `StatusController` | Sans session |
| `POST /api/v1/admin/order-execution.php` | `AdminOrderController@execute` | Exécution confirmée par le courtier |
| `POST /api/v1/admin/order-cancellation.php` | `AdminOrderController@cancel` | Annulation motivée |
| `POST /api/v1/payment/saspay-callback.php` | `PaymentCallbackController@saspay` | Signature + revérification |
| `POST /api/v1/payment/saspay-payout-callback.php` | `PaymentCallbackController@saspayPayout` | Désactivé |

Chaque route métier est exposée avec une URL propre (`/api/v1/session`) **et**
son alias `.php` (`/api/v1/session.php`). Les clients qui consomment encore ces
contrats continuent donc de fonctionner sans modification.

### Endpoints TypeScript/Supabase historiques

Les anciennes fonctions `api/v1/withdrawals.ts` et `api/v1/admin.ts` ont été
portées dans `WithdrawalService`, `AdminFinancialService`,
`SuperAdminController` et les politiques RBAC. Les règles Supabase (RLS, RPC)
sont remplacées par :

- des vérifications de rôle/permission dans les middlewares ;
- des transactions PostgreSQL et des verrous `lockForUpdate` ;
- des contraintes d'unicité/idempotence en base.

### Pages

Il n'existe **aucune page HTML** : `public/**/*.html` et l'ancien bundle
statique (`public/assets/*.js` / `*.css`) ont été supprimés. Chaque URL est
rendue par React/Inertia (`PageController` ne fournit plus que la cartographie
des pages), et tout le style est produit par Tailwind à partir des fichiers
`resources/js/**` — `resources/css/app.css` ne contient que les directives
`@tailwind` et les déclarations `@font-face`.

### Marché en direct

`BrvmMarketService` interroge les pages officielles `brvm.org/fr/resume` et
`brvm.org/fr/cours-actions/0` (cache court, timeout borné), et `DataViewService`
fusionne les cotations directes avec le référentiel local. Si la source est
injoignable, l'affichage retombe sur la base : jamais de valeur inventée.

## 5. Flux sensibles

### Dépôt d'activation

1. L'investisseur appelle `activation-payment` avec une clé UUID.
2. Le service verrouille l'utilisateur, vérifie l'état et l'absence de dépôt en
   attente, puis crée un dépôt `initiated` avec un montant fixé serveur.
3. Le fournisseur est appelé ; aucune réponse de création n'est considérée
   comme une preuve de paiement.
4. Le callback signé (ou le polling de statut) revérifie le statut **auprès du
   fournisseur**, contrôle montant/devise/référence, puis applique l'événement.
5. Un webhook est enregistré pour idempotence ; un doublon ne réécrit rien.

### KYC

1. Un dépôt d'activation confirmé, vérifié, au bon montant et non consommé est
   requis.
2. Le document est chiffré avant persistance ; son SHA-256 est conservé.
3. La recette gérant (`provider_receivable` → `manager_activation_revenue`) est
   reconnue dès la confirmation fournisseur, sans crédit du portefeuille client.
   La décision KYC active ensuite le compte sans rejouer la recette.
4. Un rejet remet le compte en `activation_pending` ; une nouvelle soumission
   exige un nouveau dépôt confirmé.

### Dépôt général

1. L'investisseur appelle `investor/deposits` avec un montant et une clé UUID.
2. Tant que Saspay est désactivé, la demande échoue en `503` sans mouvement.
3. À la confirmation fournisseur vérifiée, le wallet interne `wallet_xof` est
   crédité une seule fois (idempotence par dépôt).

### Ordre

1. Compte actif + KYC approuvé.
2. Instrument BRVM actif et négociable, quantité conforme au lot.
3. Achat : solde disponible moins les engagements des ordres ouverts.
   Vente : titres détenus moins les ventes déjà engagées.
4. Frais estimés au taux `trading_fee_bps` (50 bps par défaut).
5. L'ordre est enregistré `pending`, audité et notifié ; aucun prix
   d'exécution n'est garanti sans courtier/SGI raccordé.
6. Si un connecteur courtier est activé, la transmission est tentée aussitôt :
   succès → `submitted` + référence partenaire ; échec → l'ordre reste `pending`
   avec l'erreur auditée. Sans connecteur, l'export CSV prend le relais.
7. Lorsque le courtier confirme une exécution, le personnel habilité enregistre
   la ligne (référence d'exécution, quantité, prix, frais). Le service contrôle
   le reliquat, les limites et les disponibilités, passe l'ordre en
   `partially_filled` ou `filled`, et comptabilise en partie double. Un rejeu de
   la même référence est idempotent.
8. Une annulation motivée est possible tant que l'ordre est ouvert ; les
   exécutions déjà enregistrées ne sont pas annulées.

### Retrait

1. Initiation par un `admin` ou `super_admin` disposant de
   `admin.requests.manage` et d'une MFA récente ; l'investisseur n'a pas de
   route d'initiation.
2. KYC approuvé, compte actif.
3. Dépôts confirmés cumulés ≥ 500 000 XOF.
4. 230 jours depuis l'activation.
5. Montant ≥ 20 000 XOF, destination `+237` / XAF.
6. La demande est seulement enregistrée (`requested`) : aucun débit ni paiement.
7. L'approbation (`admin.withdrawals.approve`) réserve les fonds
   (`wallet_xof` → `withdrawal_hold_xof`) ; l'exécution est manuelle.
8. Le paiement est constaté avec la référence du prestataire ; un échec motive
   la restitution des fonds réservés.
9. La consultation de la destination est réservée aux rôles habilités et
   journalisée.

## 6. Sécurité

### Sessions et CSRF

- Session Laravel (`database` en production) + jeton applicatif haché stocké
  dans `user_sessions`.
- Inactivité : 60 min investisseur, 15 min personnel.
- Révocation explicite en base à la déconnexion, au changement de rôle ou à la
  suspension.
- CSRF vérifié sur toutes les routes web ; en-tête `X-CSRF-Token` accepté
  (insensible à la casse).
- Callbacks fournisseur hors groupe `web`, donc sans CSRF, mais protégés par
  signature HMAC et revérification serveur.

### RBAC

- Rôles : `investor`, `back_office`, `admin`, `super_admin`.
- Permissions communes aux investisseurs ; permissions staff ; permissions
  financières déléguées aux `admin` avec plafond et échéance.
- `super_admin` possède un accès total explicite.
- Les vues d'administration exigent en plus une MFA récente.

### Chiffrement

- `CORIS_APP_KEY` (32 octets hexadécimaux) pour AES-256-GCM.
- Documents KYC : `base64(IV | TAG | ciphertext)`, compatible avec l'ancien
  format.
- Destinations de retrait : clé dérivée HKDF-SHA256, domaine et usage séparés.
- Aucun secret fournisseur n'est exposé au navigateur.

### Audit

- Événements append-only avec `previous_hash` et `event_hash`.
- La tête de chaîne est verrouillée pendant l'écriture.
- `coris:verify-audit-chain` recalcule toute la chaîne et échoue en cas
  d'altération.

## 7. Choix et compromis

- **Monolithe Laravel** plutôt que microservices : simplicité de déploiement,
  transactions locales, pas de dépendance à Supabase/Vercel.
- **Interface React unique** : toutes les pages du portail sont rendues par
  Inertia/Tailwind, sans page HTML statique ni double front.
- **Alias `.php` maintenus** : compatibilité avec les anciens contrats d'URL ;
  les URL propres peuvent être adoptées progressivement.
- **PostgreSQL** comme cible de production : contraintes relationnelles, index
  et transactions matures. SQLite sert uniquement au développement local et aux
  tests automatisés.
- **Aucun mouvement réel de fonds** : le circuit de payout gérant reste
  explicitement désactivé jusqu'à validation des frais et du sandbox.
- **Pas de réutilisation de `Crypt` Laravel pour les données historiques** :
  format AES-GCM conservé pour relire les données existantes.

## 8. Points d'exploitation

- Sauvegarder la base et `storage/app/private/kyc`.
- Surveiller `rate_limit_buckets`, `provider_webhooks`, `audit_logs`.
- Exécuter `coris:verify-audit-chain` périodiquement.
- Faire tourner `CORIS_APP_KEY` uniquement avec un plan de re-chiffrement des
  données concernées.
- Garder `APP_DEBUG=false` et `SESSION_SECURE_COOKIE=true` en production HTTPS.
