# API — CORIS BOURSE

Toutes les routes métier existent sous deux formes : **URL propre** et **alias
`.php`** hérité des anciens contrats (`/api/v1/session` et
`/api/v1/session.php`). Les deux formes sont strictement équivalentes.

## Conventions

- **Session** : cookie de session Laravel + jeton CSRF. Les appels `fetch` du
  portail envoient `X-CSRF-Token` (en-tête accepté en plus du champ `_token`).
- **Erreurs** : JSON `{"error": "code_machine", "message": "texte français"}`.
  Les services métier renvoient `400`, `403`, `404`, `409`, `422` ou `503`.
- **Idempotence** : les créations sensibles exigent une clé UUID générée par le
  client (dépôt, ordre, opération financière).
- **Montants** : entiers en XOF, jamais de flottants.
- **Dates** : ISO 8601 / UTC.
- **Rate limiting** : réponses `429` avec `error=rate_limited`.
- **Aucun statut financier n'est accepté depuis le navigateur.** Les
  confirmations de paiement proviennent exclusivement d'un webhook signé
  revérifié côté serveur ou du polling serveur vers Saspay.

## Authentification (`/api/v1/auth`)

| Méthode | Chemin | Corps | Réponse |
|---|---|---|---|
| `GET` | `/session` | — | `{user, csrf_token, auth, activation}` |
| `POST` | `/auth/login` | `identifier`, `password`, `totp_code?` | session ou `requires_totp` |
| `POST` | `/auth/logout` | — | `{ok:true}` |
| `GET` | `/auth/me` | — | profil courant |
| `POST` | `/auth/register` | `full_name`, `email`, `phone_e164`, `country_code`, `username`, `password`, `password_confirmation` | `{ok:true}` + OTP |
| `POST` | `/auth/verify-otp` | `challenge_id` ou `identifier`, `code` | `{ok:true}` |
| `POST` | `/auth/resend-otp` | `identifier`, `channel` | réponse neutre |
| `POST` | `/auth/request-password-reset` | `identifier` | réponse neutre |
| `POST` | `/auth/reset-password` | `identifier`, `code`, `password`, `password_confirmation` | révoque les sessions |
| `POST` | `/auth/mfa-setup/start` | — | `{factor_id, otpauth_url, qr_svg}` |
| `POST` | `/auth/mfa-setup/verify` | `factor_id`, `code` | active le TOTP |
| `POST` | `/auth/mfa-verify` | `code` | élévation MFA (15 min) |

Le personnel (`back_office`, `admin`, `super_admin`) doit fournir un code TOTP.
Les routes d'administration exigent une élévation MFA récente.

## Données du portail

### `GET /api/v1/data?view=…&page=1`

Source unique des tableaux du portail. Le serveur vérifie le rôle, la
permission, la MFA et applique un rate limit.

Réponse :

```json
{
  "view": "admin.kyc",
  "title": "Dossiers KYC",
  "section": "Administration",
  "rows": [],
  "summary": null,
  "total": 0,
  "page": 1,
  "page_size": 50
}
```

Vues disponibles (extrait) :

| Rôle | Vues |
|---|---|
| Investisseur | `investor.dashboard`, `investor.kyc`, `investor.market`, `investor.instruments`, `investor.orders`, `investor.portfolio`, `investor.deposits`, `investor.withdrawals`, `investor.ledger`, `investor.settings`, `notifications` |
| Staff | `admin.dashboard`, `admin.users`, `admin.kyc`, `admin.instruments`, `admin.orders`, `admin.deposits`, `admin.withdrawals`, `admin.requests`, `notifications` |
| Admin | + `admin.transactions`, `admin.users.profile`, `admin.financial_operations` |
| Super-admin | + `super_admin.*` (personnel, permissions, réglages, audit, transactions) |

### Actions d'administration

| Méthode | Chemin | Permission | Corps |
|---|---|---|---|
| `POST` | `/admin/kyc-decision` | `admin.kyc.review` | `submission_id`, `decision` (`approve`/`reject`), `reason?` |
| `GET` | `/admin/kyc-document?id=` | `admin.kyc.review` | — (flux chiffré, lecture auditée) |
| `POST` | `/admin/withdrawal-request` | `admin.requests.manage` | `user_id`, `amount_xof`, `operator`, `phone_e164`, `reason`, `idempotency_key` |
| `POST` | `/admin/withdrawal-decision` | `admin.requests.manage` | `public_reference`, `reason` |
| `POST` | `/admin/withdrawal-destination` | `admin.requests.manage` | `public_reference` |
| `POST` | `/admin/withdrawal-approval` | `admin.withdrawals.approve` | `public_reference`, `reason` |
| `POST` | `/admin/withdrawal-execution` | `admin.withdrawals.execute` | `public_reference` |
| `POST` | `/admin/withdrawal-payment` | `admin.withdrawals.execute` | `public_reference`, `provider_reference`, `paid_at?` |
| `POST` | `/admin/withdrawal-failure` | `admin.withdrawals.execute` | `public_reference`, `reason` |
| `POST` | `/admin/withdrawal-reconciliation` | `admin.withdrawals.execute` | `public_reference`, `note?` |
| `POST` | `/admin/activation-refund` | `super_admin` | `public_reference`, `provider_reference`, `reason`, `refunded_at?` |
| `POST` | `/admin/contact-status` | `admin.requests.read` | `reference`, `status` (`acknowledged`/`resolved`), `resolution?` |
| `POST` | `/admin/order-retransmission` | `admin.orders.read` | `order_reference` |
| `POST` | `/admin/financial-operation` | rôle `admin`/`super_admin` + délégation | `operation_type`, `user_id`, `amount_xof`, `reason`, `idempotency_key`, `external_reference?` |
| `POST` | `/admin/order-execution` | `admin.orders.read` | `order_reference`, `fill_reference`, `quantity`, `price_xof`, `fee_xof`, `executed_at` |
| `POST` | `/admin/order-cancellation` | `admin.orders.read` | `order_reference`, `reason` |

**Exécution d'ordre** — exemple :

```json
{
  "order_reference": "0f0c8b9e-3d63-4c5f-a3d5-3f7c1f0f6a11",
  "fill_reference": "BRK-2026-000123",
  "quantity": 10,
  "price_xof": 5000,
  "fee_xof": 250,
  "executed_at": "2026-12-13T10:15:00Z"
}
```

Réponse `201` (ou `200` avec `duplicate: true` si la référence a déjà été
enregistrée) :

```json
{
  "ok": true,
  "duplicate": false,
  "order": {"public_reference": "…", "status": "filled", "broker_reference": "BRK-2026-000123"},
  "fill": {"reference": "BRK-2026-000123", "quantity": 10, "price_xof": 5000, "fee_xof": 250, "executed_at": "2026-12-13T10:15:00+00:00"}
}
```

Contrôles : ordre ouvert, reliquat suffisant, prix compatible avec la limite,
écart maximal de 20 % pour un ordre au marché, solde/titres disponibles, frais
plafonnés. Les écritures sont équilibrées (wallet, règlement courtier, frais).

| Méthode | Chemin | Rôle | Corps |
|---|---|---|---|
| `POST` | `/super-admin/settings` | `super_admin` | `setting_key`, `setting_value`, `reason` (≥ 8 caractères) |
| `POST` | `/super-admin/staff` | `super_admin` | `action` (`create`/`update`/`update_role`/`suspend`/`activate`) + champs |
| `POST` | `/super-admin/permissions` | `super_admin` | `admin_user_id`, `permission_code`, `max_amount_xof`, `expires_at?`, `enabled`, `reason` |

## Investisseur

### Dépôt d'activation

```http
POST /api/v1/investor/activation-payment
{"idempotency_key": "uuid-v4"}
```

Réponse `201` :

```json
{
  "public_reference": "uuid",
  "amount_xof": 100000,
  "currency": "XOF",
  "status": "pending",
  "checkout_url": "https://checkout.saspay.me/…"
}
```

Le montant est fixé par le serveur (`activation_deposit_xof`). `503
payment_provider_unavailable` tant que Saspay est désactivé ou non confirmé en
XOF.

```http
GET /api/v1/investor/activation-payment-status?reference={uuid}
```

Réponse identique ; le statut évolue uniquement après revérification serveur.

### Dépôt général

```http
POST /api/v1/investor/deposits
{"amount_xof": 50000, "idempotency_key": "uuid-v4"}
```

Réponse identique à l'activation (`status`, `checkout_url`). Le crédit du
portefeuille interne n'intervient qu'à la confirmation vérifiée.

```http
GET /api/v1/investor/deposits-status?reference={uuid}
```

### Ordre

```http
POST /api/v1/investor/orders
{
  "symbol": "SNTS",
  "side": "buy",
  "order_type": "market",
  "quantity": 10,
  "limit_price_xof": null,
  "idempotency_key": "uuid-v4"
}
```

Réponse `201` : `status = "pending"`, prix de référence, frais estimés. Aucun
prix d'exécution n'est promis. Erreurs : `order_kyc_required`,
`order_insufficient_funds`, `order_insufficient_securities`,
`order_lot_invalid`, `order_price_unavailable`, `order_instrument_unavailable`.

### KYC

```http
POST /api/v1/investor/kyc-submit   (multipart/form-data)
legal_full_name, date_of_birth, country_code, document_type, document_number,
document (PDF/JPEG/PNG), idempotency_key
```

Conditions : compte actif, dépôt d'activation confirmé et non consommé.

## Profil investisseur

| Méthode | Chemin | Corps | Effet |
|---|---|---|---|
| `POST` | `/api/v1/investor/profile` | `full_name`, `preferred_language` (`fr`/`en`) | met à jour l'identité, audité et notifié |
| `POST` | `/api/v1/investor/profile-phone` | `phone_e164` | envoie un code OTP au **nouveau** numéro |
| `POST` | `/api/v1/investor/profile-phone-confirm` | `phone_e164`, `code` (6 chiffres) | remplace le numéro vérifié |
| `POST` | `/api/v1/investor/change-password` | `current_password`, `password`, `password_confirmation` | exige l'ancien mot de passe, révoque les autres sessions |

Le changement de numéro reste indisponible (`503 profile_phone_otp_unavailable`)
tant qu'aucun canal SMS n'est configuré : aucun numéro n'est modifié sans
preuve de possession.

## Contact

```http
POST /api/v1/public/contact
{
  "full_name": "…",
  "email": "…",
  "phone_e164": "+226…",
  "category": "information|reclamation|technique|autre",
  "subject": "…",
  "message": "…",
  "locale": "fr"
}
```

Réponse `201 {ok, message, reference}`. La demande est **persistée avant**
notification, limitée par IP (`429 contact_rate_limited`) et dédupliquée sur
5 minutes (`429 contact_duplicate`). Le personnel habilité la traite ensuite
via `/admin/contact-status` (`new → acknowledged → resolved`).

## Fiche publique d'une valeur

```http
GET /marche/{symbol}
```

Page publique (Inertia `Public/Instrument`) : identité, dernier cours,
variation, historique des cotations locales, lot, négociabilité, frais estimés
et avertissement risques. `404` pour un symbole inconnu ou retiré.

## Webhooks Saspay

```http
POST /api/v1/payment/saspay-callback
X-Webhook-Signature: <hex hmac-sha256>
X-Webhook-Timestamp: <unix seconds>
X-Webhook-Event: transaction.success
```

Le corps brut est vérifié (`HMAC-SHA256(timestamp.body, SASPAY_WEBHOOK_SECRET)`,
tolérance ±300 s). Un événement valide est **revérifié** via
`GET /payments/{id}/verify/` avant toute écriture.

| Situation | Réponse |
|---|---|
| Signature invalide | `401 callback_verification_failed` |
| Événement hors périmètre | `200 {status:"ignored"}` |
| Transaction non rattachable | `200 {status:"unmatched"}` |
| Saspay indisponible pour revérifier | `503` (Saspay réessaiera) |
| Traité / doublon | `200 {ok:true, duplicate, status}` |

Le webhook de payout reste volontairement fermé (`503
payout_provider_unavailable`).

## État technique

```http
GET /api/status
```

Sans session ni CSRF. Retourne l'état de l'application et des dépendances
critiques sans exposer de secret :

```json
{
  "status": "ok|degraded|down",
  "database_ready": true,
  "payment_provider": "ready|disabled",
  "components": {"database": "ok", "cache": "ok", "queue": "ok", "storage": "ok", "audit_chain": "ok"},
  "channels": {"email": "ready", "sms": "disabled", "whatsapp": "disabled"}
}
```

Aucun montant, aucune référence et aucun identifiant client n'y figure.

## Codes d'erreur métier fréquents

| Code | HTTP | Sens |
|---|---|---|
| `payment_provider_unavailable` | 503 | Saspay désactivé/indisponible |
| `payment_status_unavailable` | 503 | Statut non revérifiable |
| `payment_reference_conflict` | 409 | Référence fournisseur incohérente |
| `activation_deposit_not_confirmed` | 409 | KYC sans dépôt valide |
| `activation_deposit_already_used` | 409 | Dépôt consommé par un dossier |
| `withdrawal_deposit_threshold` / `withdrawal_waiting_period` | 409 | Conditions de retrait non atteintes |
| `withdrawal_kyc_required` | 403 | KYC non approuvé |
| `order_idempotency_conflict` | 409 | Clé réutilisée pour un autre ordre |
| `order_not_executable` | 409 | Ordre clos |
| `fill_quantity_exceeds_order` | 409 | Reliquat insuffisant |
| `fill_price_above_limit` / `fill_price_below_limit` | 422 | Prix hors limite |
| `amount_exceeds_delegation` / `permission_denied` | 403 | Plafond ou délégation absents |
| `market_closed` | 409 | Séance de marché fermée (`CORIS_ENFORCE_SESSION=true`) |
| `order_below_minimum` / `order_above_maximum` | 422 | Montant hors bornes configurées |
| `too_many_open_orders` | 409 | Plafond d'ordres ouverts atteint |
| `broker_disabled` | 503 | Connecteur courtier non configuré |
| `order_not_transmittable` | 409 | Seul un ordre `pending` peut être retransmis |
| `profile_current_password_invalid` | 422 | Ancien mot de passe incorrect |
| `profile_phone_taken` | 409 | Numéro déjà rattaché à un autre compte |
| `profile_phone_otp_unavailable` | 503 | Aucun canal SMS configuré |
| `contact_duplicate` / `contact_rate_limited` | 429 | Dépôt trop rapproché ou trop fréquent |
| `contact_status_transition_invalid` | 409 | Transition de traitement non autorisée |
| `withdrawal_approval_unavailable` / `withdrawal_execution_unavailable` | 409 | État incompatible avec l'action |
| `refund_unavailable` | 409 | Remboursement non activé ou dossier non éligible |
