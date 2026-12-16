# Migration des données historiques

Le portail Laravel remplace l'application PHP/MySQL historique. Le schéma cible
est déjà en place ; ce document décrit le **plan de reprise des données** et les
contrôles à effectuer avant bascule. Aucune donnée de production n'est
actuellement importée par les migrations.

## 1. Périmètre

| Domaine historique | Table cible | Remarque |
|---|---|---|
| Comptes / profils | `users`, `accounts` | Rôles et statuts à normaliser |
| Sessions | `user_sessions` | Ne pas migrer : reconnexion obligatoire |
| KYC | `kyc_submissions` | Documents chiffrés, format AES-GCM conservé |
| OTP | `otp_challenges` | Ne pas migrer (codes expirés) |
| Dépôts | `deposits` | Références et statuts à rapprocher |
| Retraits | `withdrawals` | Destinations chiffrées, historique des décisions |
| Ordres / exécutions | `orders`, `fills` | Exécutions uniquement si preuve courtier |
| Grand livre | `ledger_accounts`, `ledger_transactions`, `ledger_entries` | Partie double à équilibrer |
| Permissions staff | `admin_permission_grants` | Plafonds et échéances à repréciser |
| Réglages | `settings`, `setting_history` | Valeurs et historique |
| Notifications | `notification_jobs` | Ne migrer que les messages utiles |
| Audit | `audit_logs`, `audit_chain_state` | Chaîne à reconstruire, jamais à trouer |

## 2. Préalables

1. **Sauvegarde complète** de la base historique et des fichiers KYC.
2. **Clé historique** `CORIS_APP_KEY` (64 caractères hexadécimaux) disponible et
   testée : sans elle, les documents KYC et destinations de retrait sont
   illisibles.
3. **Dictionnaire de correspondance** validé : statuts, rôles, devises, pays,
   opérateurs, sources de cours.
4. **Environnement de répétition** isolé (base vierge + copie des fichiers).
5. **Fenêtre de bascule** et responsable désigné.

## 3. Correspondance des statuts

### Comptes

| Historique | Cible |
|---|---|
| `pending`, `email_pending`, `otp_pending` | `created` / `contact_verified` selon vérification |
| `active`, `approved`, `verified` | `active` |
| `kyc_pending`, `under_review` | `kyc_submitted` |
| `activation_required`, `awaiting_activation` | `activation_pending` |
| `suspended`, `blocked`, `disabled` | `suspended` |

Tout statut inconnu doit être listé et arbitré, jamais converti au hasard.

### Dépôts

| Historique | Cible |
|---|---|
| `pending`, `processing`, `initiated` | `pending` |
| `success`, `paid`, `completed`, `confirmed` | `confirmed` **seulement avec preuve** |
| `failed`, `error` | `failed` |
| `cancelled`, `expired` | `cancelled` / `expired` |
| `refunded`, `reversed` | `refunded` |

Un dépôt « payé » sans référence fournisseur vérifiable est importé en
`pending` et signalé : il ne crédite pas le portefeuille.

### Ordres

| Historique | Cible |
|---|---|
| `new`, `received`, `open` | `pending` |
| `partial`, `partially_executed` | `partially_filled` |
| `executed`, `filled`, `done` | `filled` **seulement si `fills` existent** |
| `cancelled` | `cancelled` |
| `rejected`, `error` | `rejected` / `failed` |

## 4. Procédure

### Phase A — Extraction et profilage

- Extraire les tables sources en lecture seule.
- Compter les lignes, détecter doublons d'e-mail/identifiant, téléphones
  invalides, montants nuls/négatifs, dates incohérentes.
- Produire un rapport d'anomalies à arbitrer avant toute écriture.

### Phase B — Import sur environnement de répétition

Ordre recommandé (respecter les dépendances) :

1. `users` puis `accounts` ;
2. `kyc_submissions` (fichiers + empreintes) ;
3. `settings` et historique ;
4. `instruments` / `market_quotes` ;
5. `deposits` ;
6. `withdrawals` ;
7. `orders` puis `fills` ;
8. `ledger_accounts` / `ledger_transactions` / `ledger_entries` ;
9. permissions staff ;
10. `notification_jobs` (facultatif).

Chaque import doit être **idempotent** (clé naturelle ou empreinte) et traçable
(fichier source, ligne, décision).

### Phase C — Rapprochement

Contrôles bloquants :

- somme des débits = somme des crédits par transaction ;
- solde `wallet_xof` recalculé = solde historique justifié ;
- chaque KYC approuvé possède un dépôt d'activation confirmé non consommé ;
- chaque `fill` appartient à un ordre du même utilisateur/instrument ;
- chaque retrait `paid` possède une référence partenaire ;
- aucune référence publique dupliquée ;
- aucun document KYC illisible après déchiffrement.

Écarts : produire un tableau (attendu / constaté / écart / décision) signé par
le responsable métier.

### Phase D — Bascule

1. Geler les écritures de l'ancienne application.
2. Sauvegarder une dernière fois.
3. Exécuter l'import final.
4. Vérifier les contrôles de la phase C.
5. Basculer le DNS / le serveur web vers Laravel.
6. Réinitialiser les mots de passe ou forcer une reconnexion : les sessions et
   codes OTP ne sont pas migrés.
7. Vérifier `php artisan coris:verify-audit-chain`.

### Phase E — Après bascule

- Surveillance renforcée 72 h (erreurs 5xx, files, webhooks).
- Support : comptes nécessitant une réactivation ou un nouveau KYC.
- Figer l'ancienne base en lecture seule pendant la période de rétention.

## 5. Audit

La chaîne d'audit cible ne peut pas être « recollée » à partir d'un historique
non chaîné. Deux options, à trancher :

1. **Repartir d'une chaîne neuve** au moment de la bascule, avec un événement
   d'initialisation documenté (recommandé) ;
2. Importer l'historique dans une table d'archive séparée, sans le présenter
   comme la chaîne active.

Ne jamais insérer directement dans `audit_logs` sans recalculer `previous_hash`
et `event_hash` : l'intégrité serait rompue dès la première vérification.

## 6. Retour arrière

- Conserver l'ancienne application et sa base en lecture seule jusqu'à
  validation.
- En cas d'échec bloquant : restaurer la sauvegarde finale, remettre l'ancien
  serveur en service, consigner l'incident.
- Le retour arrière ne doit entraîner **aucune** perte de paiement confirmé
  pendant la fenêtre : geler les paiements avant la bascule.

## 7. Livrables attendus

- Rapport de profilage et liste d'anomalies.
- Scripts d'import versionnés, idempotents, avec journal d'exécution.
- Tableau de rapprochement signé.
- Procédure de bascule et de retour arrière testée.
- Preuve de vérification de la chaîne d'audit après import.

## 8. Import automatisé (`coris:import-legacy`)

```bash
# Lecture seule : compte les lignes, signale les statuts inconnus
php artisan coris:import-legacy --source=/tmp/legacy

# Écriture : la confirmation cite la sauvegarde réalisée
php artisan coris:import-legacy \
  --source=/tmp/legacy \
  --confirm="pg_dump du 2026-12-16 03:00, vérifié" \
  --report=/tmp/rapport-import.json
```

Le dossier source contient les fichiers suivants (UTF-8, séparateur virgule,
première ligne = en-têtes). Les colonnes inconnues sont ignorées ; les colonnes
obligatoires manquantes font échouer la ligne, pas le fichier.

### `users.csv`

`legacy_id,full_name,email,username,phone_e164,country_code,preferred_language,password_hash,status,email_verified_at,contact_verified_at`

- `legacy_id` obligatoire et unique ;
- `password_hash` accepté s'il est déjà bcrypt (`$2…`) ou Argon2 (`$argon…`) ;
  sinon un mot de passe aléatoire est posé et la ligne est signalée
  « reconnexion obligatoire » ;
- un e-mail déjà présent n'est jamais écrasé : la ligne est ignorée et signalée.

### `accounts.csv`

`user_legacy_id,status,activated_at,suspended_at` — une ligne par utilisateur
(mise à jour si elle existe déjà).

### `deposits.csv`

`legacy_id,user_legacy_id,public_reference,provider,provider_reference,provider_transaction_id,country_code,operator_code,amount_xof,purpose,status,confirmed_at`

Un dépôt mappé `confirmed` **sans** `provider_reference` est importé en
`pending` et signalé : il ne crédite pas le portefeuille.

### `withdrawals.csv`

`legacy_id,user_legacy_id,public_reference,provider,amount_xof,fee_xof,destination_country,destination_operator,destination_last4,provider_reference,status,paid_at`

### `orders.csv`

`legacy_id,user_legacy_id,public_reference,symbol,side,order_type,quantity,limit_price_xof,reference_price_xof,estimated_fee_xof,status,broker_reference`

Le symbole doit exister dans `instruments` (marché BRVM).

### `fills.csv`

`order_legacy_id,order_public_reference,provider_fill_reference,quantity,price_xof,fee_xof,executed_at`

Idempotent par `provider_fill_reference`. Une exécution n'est importée que si
l'ordre correspondant existe déjà.

### Garanties

- `--dry-run` implicite : sans `--confirm`, aucune écriture ;
- chaque ligne est écrite dans sa propre transaction ;
- `legacy_id` (ou la référence d'exécution) empêche tout doublon ;
- un statut inconnu est listé dans le rapport et ignoré, jamais converti ;
- un rapport JSON horodaté est écrit dans `storage/app/legacy-reports/` (ou via
  `--report`) ;
- aucun événement n'est inséré dans `audit_logs` : la chaîne d'audit n'est pas
  recollée artificiellement (voir section 5).
