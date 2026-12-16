# États et transitions de référence

Ce document décrit les machines à états implémentées dans `app/Enums`. Toute
transition non listée est refusée (`409` côté API) ; les services ne doivent
jamais écrire un statut « au hasard ».

## Compte utilisateur (`UserStatus`)

| État | Sens | Transitions autorisées |
|---|---|---|
| `created` | Compte créé; peut se connecter et initier le dépôt d'activation | `contact_verified`, `activation_pending`, `suspended` |
| `contact_verified` | État historique de contact vérifié | `kyc_submitted`, `activation_pending`, `suspended` |
| `kyc_submitted` | Dossier KYC transmis | `kyc_approved`, `contact_verified`, `suspended` |
| `kyc_approved` | KYC approuvé | `activation_pending`, `active`, `suspended` |
| `activation_pending` | Dépôt d'activation requis | `active`, `suspended` |
| `active` | Compte opérationnel | `suspended` |
| `suspended` | Suspendu | `contact_verified`, `active` |

Le statut `created` n'autorise pas les opérations financières : seul le dépôt
d'activation confirmé de 100 000 XOF fait avancer le compte. `suspended` reste
inutilisable.

## KYC (`KycStatus`)

`draft → submitted → approved | rejected` ; `approved` et `rejected` peuvent
revenir à `draft` pour une nouvelle soumission (dans les règles métier du
service).

## Dépôt (`DepositStatus`)

| État | Transitions |
|---|---|
| `initiated` | `pending`, `confirmed`, `failed`, `cancelled`, `expired` |
| `pending` | `confirmed`, `failed`, `cancelled`, `expired` |
| `confirmed` | `refunded` |
| `failed`, `expired`, `cancelled`, `refunded` | terminal |

Un dépôt n'est `confirmed` qu'après vérification serveur du prestataire.

## Retrait (`WithdrawalStatus`)

| État | Transitions |
|---|---|
| `requested` | `reserved`, `approved`, `rejected` |
| `reserved` | `approved`, `rejected`, `failed` |
| `approved` | `executing`, `paid`, `failed` |
| `executing` | `paid`, `failed` |
| `paid` | `reconciled` |
| `failed` | `reconciled` |
| `rejected`, `reconciled` | terminal |

`reserved` est conservé pour les données historiques ; dans le flux courant,
l'approbation vaut réservation comptable des fonds.

## Ordre (`OrderStatus`)

| État | Transitions |
|---|---|
| `pending` | `submitted`, `rejected`, `failed`, `cancelled` |
| `submitted` | `partially_filled`, `filled`, `cancelled`, `rejected`, `failed` |
| `partially_filled` | `partially_filled`, `filled`, `cancelled` |
| `filled`, `cancelled`, `rejected`, `failed` | terminal |

États ouverts : `pending`, `submitted`, `partially_filled` (utilisés pour les
disponibilités et le plafond d'ordres).

## Demande de contact (`contact_requests.status`)

| État | Transitions |
|---|---|
| `new` | `acknowledged`, `resolved` |
| `acknowledged` | `resolved` |
| `resolved` | terminal |

Une résolution peut porter une note (`resolution`), historisée et auditée.

## Règles transverses

- Toute décision sensible est auditée (`audit_logs`) et notifiée.
- Aucun endpoint ne permet de forcer un statut final sans preuve
  (référence fournisseur, référence d'exécution, motif de refus).
- Les transitions sont vérifiées par `canTransitionTo()` avant écriture.
