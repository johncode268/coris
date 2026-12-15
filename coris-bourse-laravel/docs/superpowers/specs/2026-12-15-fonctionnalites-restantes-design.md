# Design — solde fonctionnel CORIS BOURSE

- **Date** : 2026-12-15
- **Statut** : proposition à approuver
- **Périmètre** : fonctionnalités du cahier des charges v1.1 non implémentées ou
  partielles, hors clés de production
- **Décisions du demandeur** : retraits en exécution **manuelle** ; courtier en
  **connecteur HTTP générique + export/import CSV** ; OTP et notifications
  **Twilio + fournisseur HTTP générique**

## 1. Intention

Le code doit couvrir tout le reste du périmètre métier **sans aucune clé en
dur**. Chaque intégration externe est pilotée par `.env`, désactivée par défaut,
et échoue explicitement (`503`) tant que sa configuration est incomplète. Le
demandeur renseignera les clés en production ; le comportement doit alors
s'activer sans modification de code.

## 2. Objectifs

1. Cycle de vie complet des retraits (réservation, décision, exécution manuelle,
   paiement constaté, échec, rapprochement) avec écritures comptables.
2. Remboursement du dépôt d'activation, opération administrative auditée,
   désactivée par défaut.
3. Tâche de rapprochement planifiée et supervision active.
4. Profil investisseur modifiable et changement de mot de passe.
5. Fiches instruments détaillées.
6. Réclamations et demandes de contact persistées côté serveur.
7. Matrice d'états de référence formalisée (enums + document + tests).
8. Horaires de marché et règles d'ordre configurables.
9. Transmission des ordres : connecteur HTTP configurable, export/import CSV.
10. OTP et notifications : Twilio + fournisseur HTTP générique.
11. Outil d'import des données historiques (rapport à blanc + confirmation).
12. Supervision : sonde enrichie, commande d'alerte.

## 3. Non-objectifs

- Aucune clé, aucun identifiant de prestataire fourni ni deviné.
- Pas de refonte graphique : l'interface n'est complétée que là où le parcours
  doit être actionnable (formulaires, boutons, tableaux).
- Aucune migration de données réelles exécutée (l'outil est livré, le dump reste
  à fournir).
- Pas de contrat courtier réel : le connecteur est générique, sans schéma
  métier présumé.
- Le montant du dépôt d'activation, le caractère remboursable, les frais et les
  corridors restent des valeurs configurables, pas des décisions produit.

## 4. Anti-objectifs

- Simuler un paiement, une exécution ou un envoi pour « faire joli ».
- Accepter un statut financier venant du navigateur.
- Écrire une opération comptable non équilibrée.
- Rendre une fonctionnalité active par défaut sans configuration.

## 5. Approches considérées

| Sujet | Options | Retenue |
|---|---|---|
| Retraits | automatique Saspay / manuel / les deux | **manuel** (décision du demandeur) : la machine à états, le grand livre et le rapprochement restent identiques, seul le déclencheur de paiement change. Aucun appel `payout` n'est câblé ; la référence Mobile Money constatée est la preuve. |
| Courtier | REST spécifique / CSV seul / HTTP générique + CSV | **HTTP générique + CSV** : adaptateur configurable (URL, en-têtes, HMAC), fail-closed, export CSV de secours et import des exécutions. |
| Canaux | Twilio / HTTP générique / retrait | **Twilio + HTTP générique** : abstraction `MessageSender`, fournisseur choisi par `.env`. |

## 6. Contraintes

- Laravel 12 / PHP 8.3, PostgreSQL en production, SQLite en tests.
- Aucune dépendance nouvelle : `Illuminate\Support\Facades\Http` suffit.
- Montants entiers en XOF, jamais de flottants.
- Journalisation chaînée obligatoire pour toute décision sensible.
- Tests PHPUnit (`RefreshDatabase`) sur chaque service nouveau.
- Les routes conservent l'alias `.php` quand elles appartiennent à l'API
  existante.

## 7. Décisions d'implémentation (mes arbitrages)

1. **Séparation des droits** : `admin.requests.manage` reste au back-office
   (enregistrement, rejet, consultation de destination) ; nouvelles permissions
   `admin.withdrawals.approve` et `admin.withdrawals.execute` réservées à
   `admin` (et `super_admin` via `*`) ; la lecture reste couverte par
   `admin.withdrawals.read`, déjà attribuée au staff.
2. **Comptes du grand livre** : `withdrawal_hold_xof` (fonds client réservés) et
   `withdrawal_payable_xof` (dette envers le bénéficiaire) s'ajoutent aux codes
   existants. Remboursement d'activation : `manager_activation_revenue_xof` →
   `cash_xof`.
3. **Frais de retrait** : paramètres `withdrawal_fee_bps` (défaut 0) et
   `withdrawal_fee_bearer` (`beneficiary` par défaut), calculés à l'approbation
   et figés sur la demande, en réutilisant l'énumération existante
   (`platform` / `beneficiary` / `undefined`).
4. **Remboursement d'activation** : réservé à `super_admin`, exige une référence
   de paiement Mobile Money et un motif, refuse un dépôt non confirmé, déjà
   remboursé ou rattaché à un KYC approuvé. Réglage `activation_refund_enabled`
   (défaut `false`).
5. **Horaires de marché** : `coris.trading.session.enforce` (défaut `false` pour
   ne pas casser les tests ni bloquer une mise en service hors séance).
6. **Contact** : stockage en base + notification interne, pas d'e-mail direct
   depuis le navigateur.
7. **Import historique** : colonne `legacy_id` sur les entités reprises,
   idempotence par `legacy_id`, rapport JSON, `--dry-run` par défaut.
8. **Sonde `/api/status`** : reste publique mais ne divulgue aucun montant ni
   identifiant ; seulement des états (`ok`/`degraded`/`down`).

## 8. Chantiers

### W1 — Cycle de vie des retraits

**Schéma** (`2026_12_15_000100_extend_withdrawals_table.php`)
`requested_by`, `approved_by`, `approved_at`, `executed_by`, `executed_at`,
`failed_by`, `failed_at`, `failure_reason`, `net_amount_xof`, `reconciled_at`,
`reconcile_note`. La référence du paiement Mobile Money réutilise la colonne
existante `provider_reference` ; l'état `reserved` n'est pas utilisé (la
réservation est acquise à l'approbation) et ce choix est consigné dans la
matrice d'états.

**Machine à états**
`requested → approved | rejected` ; `approved → executing | failed` ;
`executing → paid | failed` ; `paid | failed → reconciled`. Toute autre
transition lève `409`.

**Service** `WithdrawalService` (étendu)
- `approve(actor, reference, reason)` : contrôle des droits, calcule les frais,
  réserve les fonds (`wallet_xof` → `withdrawal_hold_xof`), passe en `approved`.
- `startExecution(actor, reference)` : `approved → executing`.
- `markPaid(actor, reference, paidReference, paidAt)` : exige une référence
  non vide, solde la réserve (`withdrawal_hold_xof` → `cash_xof` +
  `fee_income_xof`), passe en `paid`.
- `markFailed(actor, reference, reason)` : reverse la réserve vers
  `wallet_xof`, passe en `failed`.
- `reconcile(actor, reference, note)` : `paid|failed → reconciled`.
- `reject` : refuse désormais une demande déjà approuvée (la réserve doit être
  annulée par `markFailed`).

**Routes** (alias `.php` inclus, `role:admin,super_admin`, `mfa`)
`POST /admin/withdrawal-approval`, `/admin/withdrawal-execution`,
`/admin/withdrawal-failure`, `/admin/withdrawal-reconciliation`.

**Interface** : boutons Approuver / Exécuter / Marquer payé / Échouer dans
`AdminWithdrawalActions`, colonnes de statut et de frais dans la vue.

**Tests** : transitions, soldes du grand livre, double approbation refusée,
paiement sans référence refusé, échec qui restitue les fonds, idempotence.

### W2 — Rapprochement et supervision

- `coris:reconcile` : redemande le statut des dépôts `pending` avec transaction
  fournisseur (réutilise la logique de callback, idempotente), signale les
  retraits `approved`/`executing` trop anciens, les notifications `failed` et
  les transactions déséquilibrées ; planifié toutes les 15 minutes.
- `coris:supervise` : vérifie l'espace disque, l'âge de la file, les
  notifications en échec, les dépôts bloqués, l'intégrité de la chaîne d'audit ;
  envoie un e-mail à `CORIS_ALERT_EMAIL` si configuré, journalise sinon ; code
  de sortie non nul en cas d'anomalie critique.
- `/api/status` enrichi (base, cache, file, stockage, chaîne d'audit).

### W3 — Remboursement du dépôt d'activation

- `POST /admin/activation-refund` (`super_admin`, `mfa`) : motif + référence de
  paiement + date ; écriture `manager_activation_revenue_xof` →
  `cash_xof` ; dépôt `refunded` ; champs `refunded_at`, `refunded_by`,
  `refund_reference` ; audit `activation.refunded`.
- Réglage `activation_refund_enabled` (défaut `false`), message `503` explicite
  sinon.

### W4 — Profil investisseur

- `ProfileService` : mise à jour du nom et de la langue ; changement de numéro
  soumis à un code OTP envoyé au nouveau numéro ; audit et notification.
- `POST /api/v1/investor/profile`, `POST /api/v1/investor/change-password`
  (mot de passe actuel exigé, `StrongPassword`, révocation des autres sessions,
  audit, notification).
- `investor.settings` expose les champs éditables ; deux formulaires React.

### W5 — Fiche instrument

- `GET /marche/{symbol}` (public) : identité, dernier cours, variations,
  historique des cotations, lot, négociabilité, frais estimés, avertissement
  risques.
- Depuis le tableau de marché investisseur et public, un lien par ligne.
- Instrument inconnu ou retiré : `404`, jamais de page vide.

### W6 — Contact et réclamations

- Table `contact_requests` : référence publique, identité, coordonnées,
  catégorie, message, statut (`new`, `acknowledged`, `resolved`), traitement,
  horodatages, empreinte IP.
- `POST /api/v1/public/contact` (limité par `RateLimitService`, validation
  stricte, anti-doublon par empreinte) ; notification interne.
- `admin.requests.read` (nouvelle permission staff) : vue `admin.requests` et
  `POST /admin/contact-status`.

### W7 — Matrice d'états

- Méthodes `canTransitionTo()` sur `UserStatus`, `KycStatus`, `DepositStatus`,
  `WithdrawalStatus`, `OrderStatus`.
- `docs/ETATS_REFERENCE.md` : table des transitions autorisées, priorités et
  réactivation.
- Tests unitaires par enum.

### W8 — Horaires et règles d'ordre

- `coris.trading.session` (fuseau, jours, ouverture, fermeture, `enforce`),
  `max_open_orders_per_user`, `minimum_order_xof`, `maximum_order_xof`.
- `OrderService` : refus `market_closed`, `order_below_minimum`,
  `order_above_maximum`, `too_many_open_orders`.

### W9 — Courtier HTTP + CSV

- `App\Contracts\OrderTransmitter` ; `HttpOrderTransmitter`
  (URL, en-têtes, HMAC `BROKER_HMAC_SECRET`, délai) ; `NullOrderTransmitter`
  quand `BROKER_ENABLED=false`.
- Après création : transmission tentée si activée ; succès → `submitted` +
  `broker_reference` ; échec → ordre conservé en `pending`, erreur tracée et
  auditée, jamais d'exécution simulée.
- `POST /admin/order-retransmission` pour rejouer une transmission.
- `coris:orders-export --path=` (CSV des ordres à transmettre),
  `coris:fills-import --path=` (CSV des exécutions, réutilise
  `OrderExecutionService`, idempotent par référence).

### W10 — OTP et notifications

- `HttpMessageSender` (URL, méthode, en-têtes, gabarit avec `{to}` et
  `{message}`, jeton, codes de succès) ; `TwilioMessageSender` existant
  réutilisé ; `MessageSenderFactory` choisit par canal.
- `OtpDispatcher` accepte `provider=http` pour `sms` et `whatsapp`.
- `SendNotifications` traite les canaux `sms` et `whatsapp` via la factory ;
  échec explicite si non configuré, comme aujourd'hui.
- `/api/status` publie les canaux disponibles ; l'inscription n'affiche que
  ceux qui le sont.

### W11 — Import historique

- `coris:import-legacy --source=<dossier> [--dry-run|--confirm]`.
- Fichiers attendus : `users.csv`, `accounts.csv`, `deposits.csv`,
  `withdrawals.csv`, `orders.csv`, `fills.csv` ; colonnes documentées dans
  `docs/MIGRATION_HISTORIQUE.md`.
- Correspondance de statuts reprise du document existant ; statut inconnu =
  ligne signalée et ignorée, jamais convertie au hasard.
- `--dry-run` par défaut ; `--confirm` exige une sauvegarde mentionnée et écrit
  dans une transaction par lot ; rapport JSON horodaté.

### W12 — Documentation

- Mise à jour de `docs/API.md`, `docs/DEPLOIEMENT.md`, `docs/GUIDE_OPERATEUR.md`,
  `docs/GUIDE_INVESTISSEUR.md`, `ARCHITECTURE.md`, `.env.example`.

## 9. Nouvelles variables d'environnement

```
BROKER_ENABLED=false
BROKER_BASE_URL=
BROKER_API_KEY=
BROKER_HMAC_SECRET=
BROKER_TIMEOUT_SECONDS=15
BROKER_SUBMIT_PATH=/orders
BROKER_STATUS_PATH=/orders/{reference}

CORIS_OTP_SMS_PROVIDER=unset        # twilio | http
CORIS_OTP_WHATSAPP_PROVIDER=unset   # twilio | http
CORIS_NOTIFY_SMS_PROVIDER=unset
CORIS_NOTIFY_WHATSAPP_PROVIDER=unset
SMS_HTTP_URL=
SMS_HTTP_METHOD=POST
SMS_HTTP_TOKEN=
SMS_HTTP_BODY={"to":"{to}","message":"{message}"}

CORIS_ALERT_EMAIL=
CORIS_ENFORCE_SESSION=false
ACTIVATION_REFUND_ENABLED=false
```

## 10. Phasage

1. Schéma, enums, permissions, matrice d'états (W1 schéma, W7).
2. Retraits, remboursement, grand livre (W1, W3).
3. Rapprochement, supervision, sonde (W2).
4. Profil, contact, fiche instrument (W4, W5, W6).
5. Courtier, CSV, OTP/notifications, horaires (W8, W9, W10).
6. Import historique, documentation, passe complète de tests (W11, W12).

Chaque phase se termine par `php artisan test`, `vendor/bin/pint --test` et une
migration vérifiée sur SQLite.

## 11. Risques

- **Migration PostgreSQL non rejouable localement** (pas de `pdo_pgsql`) : les
  migrations seront écrites sans construction spécifique à SQLite et relues
  pour PostgreSQL ; la validation réelle reste à faire sur l'environnement cible.
- **Connecteur courtier sans schéma** : l'adaptateur reste volontairement
  générique et ne présume aucune sémantique de réponse au-delà d'une référence.
- **Machine à états et données existantes** : les retraits déjà `requested`
  restent valides ; aucune donnée n'est réécrite par la migration.

## 12. Ce qui reste à la charge du demandeur

- Renseigner les clés (Saspay, courtier, SMS, SMTP, alertes) en production.
- Fournir l'extraction MySQL et valider la correspondance des statuts.
- Trancher les valeurs métier : montant et remboursabilité du dépôt d'activation,
  frais, seuils et corridors de retrait.
- Exécuter la recette en préproduction, dont le test de restauration et les
  alertes.
