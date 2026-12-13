# Spécifications fonctionnelles — CORIS BOURSE (Laravel)

Ce document décrit le comportement fonctionnel attendu de l'application et
sert de référence de recette. Il complète `CAHIER_DES_CHARGES_COMPLET.md`
(expression du besoin) et `ARCHITECTURE.md` (implémentation technique).

## 1. Objet et principes

CORIS BOURSE est un portail d'investissement qui présente les offres, permet
l'ouverture de compte, la vérification d'identité et, après validation des
partenaires, les dépôts, ordres et positions. L'application **sépare toujours**
ce qui est *demandé par le client* de ce qui est *confirmé par un partenaire*.

Trois invariants s'appliquent à toutes les opérations :

1. **Fail-closed** : sans fournisseur configuré et validé, l'opération échoue
   explicitement (`503`), sans écriture comptable.
2. **Aucune donnée fictive** : un paiement, une exécution ou un solde n'est
   jamais simulé pour « faire joli » en production.
3. **Traçabilité** : toute décision sensible est auditée et, le cas échéant,
   notifiée au client.

## 2. Acteurs et rôles

| Rôle | Portée |
|---|---|
| `investor` | Son profil, son KYC, ses dépôts, ses ordres, son portefeuille, son grand livre, ses notifications. **Ne peut pas initier de retrait.** |
| `back_office` | Consultation des dossiers KYC, utilisateurs, instruments, ordres, dépôts et demandes de retrait ; décisions KYC et suivi opérationnel selon permissions. |
| `admin` | Tout le back-office + opérations financières internes dans la limite de sa délégation (plafond, échéance) + annulation/exécution d'ordres. |
| `super_admin` | Accès total : personnel, permissions, réglages globaux, audit, opérations sans plafond. |

Le personnel doit disposer d'un **TOTP** et d'une **élévation MFA de moins de
15 minutes** pour les actions sensibles.

## 3. Parcours investisseur

1. **Inscription** : nom, e-mail, téléphone, pays, identifiant, mot de passe
   fort. Un OTP vérifie le contact.
2. **Dépôt d'activation** : montant fixé par le serveur (100 000 XOF par
   défaut). Redirection vers la page hébergée Saspay. La confirmation n'est
   jamais déduite du retour navigateur.
3. **KYC** : après confirmation vérifiée du dépôt d'activation, l'investisseur
   transmet son document. Le compte passe en attente d'examen.
4. **Activation** : à l'approbation KYC, le compte devient `active`.
5. **Marché et ordres** : consultation des cours BRVM, fiche instrument,
   transmission d'un ordre achat/vente au marché ou à cours limité.
6. **Suivi** : état des ordres, exécutions, positions, dépôts, demandes de
   retrait, grand livre et notifications.
7. **Retrait** : le client ne peut pas le déclencher ; il est enregistré par le
   personnel pour un compte éligible.

## 4. Règles fonctionnelles par module

### 4.1 Compte et authentification

- Un seul compte par e-mail et par identifiant.
- Mot de passe fort ; hachage Laravel ; aucune journalisation du secret.
- Sessions en base, révocables ; expiration 60 min (investisseur) / 15 min
  (personnel), révocation à la déconnexion, au changement de rôle et à la
  suspension.
- OTP à durée limitée, tentatives bornées, réponses neutres (pas d'énumération
  de comptes).
- TOTP obligatoire pour tout le personnel.

### 4.2 Dépôt d'activation

- Montant **serveur**, jamais fourni par le client.
- Une seule tentative ouverte à la fois : une nouvelle demande renvoie l'état
  de la tentative existante (`activation_payment_pending`).
- Idempotence par clé UUID ; une clé réutilisée avec un autre contenu est
  rejetée (`payment_reference_conflict`).
- Le dépôt reste `initiated`/`pending` tant que Saspay n'a pas confirmé.
- La recette gérant est reconnue à la confirmation fournisseur, sans crédit du
  portefeuille client.
- Un dépôt confirmé est consommé par **un seul** dossier KYC.

### 4.3 KYC

- Conditions : compte actif, dépôt d'activation confirmé, vérifié, au bon
  montant, non utilisé.
- Formats : PDF, JPEG, PNG ; taille bornée ; type réel vérifié.
- Document chiffré AES-256-GCM, stocké hors `public/`, empreinte SHA-256.
- Lecture du document réservée aux rôles habilités et auditée.
- Décision : `approve` active le compte ; `reject` exige un motif et remet le
  compte en `activation_pending`. Toute nouvelle soumission exige un nouveau
  dépôt confirmé.

### 4.4 Dépôt général

- Montant dans les bornes `deposit_min_xof` / `deposit_max_xof`.
- Idempotent, fail-closed tant que Saspay est désactivé.
- Crédit du portefeuille interne (`wallet_xof`) **uniquement** après
  confirmation vérifiée ; une seule écriture par dépôt.

### 4.5 Marché et ordres

- Instruments BRVM actifs et négociables uniquement.
- Quantité entière, multiple du lot.
- Achat : solde disponible moins les engagements des ordres ouverts.
- Vente : titres détenus moins les ventes déjà engagées.
- Frais estimés au taux `trading_fee_bps`.
- Statut initial `pending` ; **aucun prix d'exécution n'est promis**.
- Exécution : enregistrée par le personnel à partir de la confirmation du
  courtier (référence obligatoire). Contrôles : reliquat, limite de prix, écart
  de 20 % pour un ordre au marché, solde/titres, frais plafonnés.
- Écritures : wallet débité (achat) ou crédité (vente), contrepartie
  `broker_settlement_xof`, frais en `fee_income_xof`.
- Rejeu de la même référence : idempotent, aucune double écriture.
- Annulation motivée possible tant que l'ordre est ouvert ; les exécutions déjà
  enregistrées ne sont pas annulées.

### 4.6 Retrait

Initiation **exclusivement** par `admin`/`super_admin` disposant de
`admin.requests.manage` et d'une MFA récente. Conditions :

- KYC approuvé, compte actif ;
- cumul de dépôts confirmés ≥ 500 000 XOF ;
- 230 jours depuis l'activation ;
- montant ≥ 20 000 XOF ;
- destination Cameroun (`+237`) en XAF.

La demande est seulement **enregistrée** (`requested`) : aucun débit et aucun
paiement automatique. La destination est chiffrée et sa consultation est
auditée. Un refus exige un motif.

### 4.7 Opérations financières internes

- Réservées aux `admin` (dans la limite de leur délégation) et `super_admin`.
- Plafond et échéance contrôlés à chaque opération.
- Écritures en partie double ; interdiction de solde négatif.
- Marquées comme écritures internes, **jamais** comme paiement prestataire.

### 4.8 Notifications

- Toute notification est d'abord mise en file (`notification_jobs`, statut
  `queued`) avec destination chiffrée.
- La commande `coris:send-notifications` envoie les e-mails en attente,
  journalise `last_error`, réessaie avec un maximum de 5 tentatives puis passe
  en `failed`.
- Les canaux SMS/WhatsApp restent en échec explicite tant qu'aucun fournisseur
  n'est configuré.
- L'utilisateur consulte l'historique dans la vue `notifications`.

### 4.9 Administration et réglages

- Réglages modifiables par le super-admin uniquement, avec motif obligatoire,
  historisation et audit.
- Création de personnel : mot de passe temporaire et secret TOTP affichés une
  seule fois.
- Permissions financières déléguées : plafond obligatoire, échéance optionnelle,
  activation/désactivation motivée.
- Journal d'audit append-only chaîné par SHA-256, vérifiable par commande.

## 5. États des objets

### Compte (`users.status`)

| État | Sens | Transitions |
|---|---|---|
| `created` | Inscription créée, contact non vérifié | → `contact_verified` après OTP |
| `contact_verified` | Contact vérifié | → `activation_pending` (dépôt requis) |
| `activation_pending` | En attente du dépôt d'activation ou d'un nouveau dépôt après rejet KYC | → `kyc_submitted` à la soumission KYC |
| `kyc_submitted` | Dossier KYC en examen | → `kyc_approved` / retour `activation_pending` (rejet) |
| `kyc_approved` | Identité validée, activation en cours | → `active` |
| `active` | Compte opérationnel | → `suspended` (décision staff) |
| `suspended` | Accès et opérations bloqués | → `active` (réactivation) |

### KYC (`kyc_submissions.status`)

| État | Sens | Transitions |
|---|---|---|
| `submitted` | Document reçu, en attente | → `approved` / `rejected` |
| `approved` | Identité validée | terminal (nouveau dossier si reprise) |
| `rejected` | Refusé avec motif | nouveau dossier possible après nouveau dépôt |

### Dépôt (`deposits.status`)

| État | Sens | Transitions |
|---|---|---|
| `initiated` | Demande créée | → `pending` (session fournisseur) / `failed` |
| `pending` | En attente de confirmation prestataire | → `confirmed` / `failed` / `cancelled` |
| `confirmed` | Preuve vérifiée côté serveur | terminal (écriture unique) |
| `failed` | Échec fournisseur | terminal |
| `expired` | Tentative expirée | terminal |
| `cancelled` | Tentative abandonnée | terminal |
| `refunded` | Paiement remboursé par le prestataire | terminal |

### Retrait (`withdrawals.status`)

| État | Sens |
|---|---|
| `requested` | Demande enregistrée par le staff, aucun mouvement |
| `reserved` | Fonds réservés selon le circuit interne |
| `approved` | Validée pour exécution |
| `executing` | En cours chez le partenaire (désactivé par défaut) |
| `paid` | Confirmée payée (exige une preuve prestataire) |
| `rejected` | Refusée avec motif |
| `failed` | Échec d'exécution |
| `reconciled` | Rapprochée avec le relevé partenaire |

### Ordre (`orders.status`)

| État | Sens | Transitions |
|---|---|---|
| `pending` | Reçu, non transmis | → `partially_filled` / `filled` / `cancelled` |
| `partially_filled` | Exécution partielle confirmée | → `filled` / `cancelled` |
| `filled` | Exécution complète | terminal |
| `cancelled` | Annulé avant exécution complète | terminal |
| `rejected` / `failed` | Refusé / échec partenaire | terminal |

### Opération financière interne

| État | Sens |
|---|---|
| `recorded` | Écriture en partie double enregistrée (interne, non prestataire) |

## 6. Matrice fail-closed

| Fonction | Condition d'ouverture | Comportement sinon |
|---|---|---|
| Paiement d'activation / dépôt | `SASPAY_ENABLED=true`, `SASPAY_XOF_CONFIRMED=true`, clé `sk_*` valide, URL autorisée | `503 payment_provider_unavailable` |
| Webhook Saspay | Secret de signature configuré + signature et horodatage valides | `401` / `503` |
| Payout Saspay | Payload activé + frais confirmés + whitelist IP côté Saspay | `503 payout_provider_unavailable` |
| Transmission d'ordre | Compte actif + KYC approuvé + instrument négociable | Refus explicite |
| Exécution d'ordre | Référence courtier fournie par le personnel habilité | Ordre laissé `pending` |
| Envoi SMS/WhatsApp | Fournisseur configuré | Échec journalisé, aucun faux envoi |
| Cours BRVM | Source officielle joignable | Repli sur le dernier cours connu, jamais inventé |

## 7. Éléments à contractualiser avant mise en service

- Compte marchand Saspay, devise XOF, clés live, secret de webhook, whitelist IP
  des payouts et barème des frais.
- Courtier/SGI : API de transmission, formats de confirmation d'exécution,
  délais de règlement-livraison, gestion des annulations.
- Source des cours autorisée et droits d'affichage.
- Politique de conservation des données KYC et des journaux.
- Procédure de rapprochement des données historiques (voir
  `docs/MIGRATION_HISTORIQUE.md`).
