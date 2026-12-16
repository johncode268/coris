# Guide opérateur

Procédures quotidiennes du personnel CORIS BOURSE. Toute action sensible exige
une session staff, un TOTP validé et, pour les opérations de back-office, une
élévation MFA de moins de 15 minutes (bouton **Vérifier mon MFA**).

## 1. Prise de poste

1. Se connecter sur `/login` avec identifiant/e-mail, mot de passe et code TOTP.
2. Vérifier que le bandeau indique le bon rôle (`back_office`, `admin`,
   `super_admin`).
3. Consulter le **Tableau de bord** : dossiers KYC en attente, demandes de
   retrait, ordres ouverts.

## 2. Dossiers KYC

Écran **KYC** :

- **Document** ouvre le fichier chiffré (lecture auditée).
- **Approuver** active le compte.
- **Rejeter** exige un motif d'au moins 8 caractères.

Contrôles avant décision :

- nom légal identique à la pièce ;
- document lisible, non expiré, type accepté ;
- cohérence pays/date de naissance ;
- dépôt d'activation confirmé et non déjà consommé (le serveur le vérifie).

En cas de doute, rejeter avec un motif clair plutôt que d'approuver.

## 3. Demandes de retrait

Les retraits sont **enregistrés** par le personnel, jamais par l'investisseur.

### Enregistrer une demande

Écran **Demandes de retrait** → formulaire :

- identifiant du client ;
- montant (≥ 20 000 XOF) ;
- opérateur et numéro `+237…` ;
- motif ;
- clé d'idempotence générée automatiquement.

Le serveur vérifie KYC, compte actif, cumul de dépôts (≥ 500 000 XOF),
ancienneté (230 jours) et format de destination. Aucun débit n'est exécuté.

### Traiter une demande

- **Destination** révèle le numéro chiffré (action auditée).
- **Refuser** exige un motif.
- **Approuver** (permission `admin.withdrawals.approve`) réserve les fonds du
  portefeuille client sans les payer.
- **Exécuter** (permission `admin.withdrawals.execute`) marque la demande en
  cours de paiement ; le paiement doit ensuite être constaté manuellement avec
  la référence du prestataire.
- **Échec** exige un motif et restitue les fonds réservés.
- **Rapprocher** clôt une demande payée ou échouée.

Le back-office peut enregistrer et refuser une demande, mais seuls les profils
habilités approuvent et exécutent. Ne jamais communiquer un numéro complet hors
canal sécurisé.

## 4. Ordres

Écran **Ordres** : liste des ordres, sens, type, quantité, statut, reliquat et
référence courtier.

### Enregistrer une exécution

Uniquement après confirmation du courtier :

1. Cliquer **Exécuter**.
2. Saisir la référence d'exécution du courtier (obligatoire).
3. Saisir la quantité exécutée (≤ reliquat), le prix, les frais et la date.
4. Valider.

Le serveur contrôle la limite de prix, l'écart de 20 % pour un ordre au marché,
le solde/les titres et plafonne les frais. L'ordre passe en
`partiellement exécuté` ou `exécuté`, et les écritures sont équilibrées.

Un rejeu avec la même référence est idempotent : aucune double écriture.

### Annuler un ordre

**Annuler** exige un motif. L'annulation est refusée si l'ordre est déjà
intégralement exécuté. Les exécutions déjà enregistrées restent comptabilisées.

### Transmission au courtier

Sans connecteur activé (`BROKER_ENABLED=false`), les ordres restent `pending`.
Deux procédures de repli :

```bash
php artisan coris:orders-export --path=/tmp/ordres.csv
php artisan coris:fills-import --path=/tmp/executions.csv --confirm --actor=ops@coris-bourse.com
```

- L'export produit un CSV stable (`order_reference`, `symbol`, `side`, …).
- L'import relit le CSV des exécutions ; il est idempotent par référence
  d'exécution. Sans `--confirm`, il ne fait que compter les lignes.
- Si le connecteur est activé, **Retransmettre** rejoue un ordre `pending` ; un
  échec conserve l'ordre en attente et l'erreur est auditée.

## 5. Demandes de contact

Écran **Demandes** : demandes reçues depuis le formulaire public.

- `new` : à prendre en charge.
- **Prendre en charge** passe en `acknowledged`.
- **Résoudre** exige si possible une note de résolution.

Les demandes sont persistées avant notification : aucune ne doit être traitée
depuis la seule boîte e-mail.

## 6. Dépôts et opérations internes

- **Dépôts** : consultation uniquement ; la confirmation vient de Saspay.
- **Transactions / Opérations financières** : dépôt ou retrait interne en partie
  double.

Un `admin` ne peut agir que dans la limite de sa délégation (plafond et
échéance). Le `super_admin` n'a pas de plafond. Une opération interne est
toujours marquée comme telle : elle ne remplace jamais une preuve de paiement.

## 7. Notifications

Écran **Notifications** : historique des messages (canal, gabarit, statut,
tentatives, dernière erreur).

- `queued` : en attente d'envoi.
- `sent` : envoyé.
- `failed` : échec après 5 tentatives ; vérifier la destination et la
  configuration mail.

La commande d'envoi tourne chaque minute via le planificateur :

```bash
php artisan coris:send-notifications --limit=100
```

Les canaux SMS/WhatsApp utilisent la même file. Ils échouent explicitement
(`channel_not_configured`) tant que `CORIS_NOTIFY_SMS_PROVIDER` /
`CORIS_NOTIFY_WHATSAPP_PROVIDER` restent à `unset` : aucun message n'est
simulé.

## 8. Super-administration

### Réglages

Chaque modification exige un motif (≥ 8 caractères), est historisée et auditée.
Clés usuelles :

| Clé | Usage |
|---|---|
| `activation_deposit_xof` | Montant du dépôt d'activation |
| `withdrawal_min_xof` | Retrait minimum |
| `withdrawal_deposit_cumulative_xof` | Cumul de dépôts requis |
| `withdrawal_wait_days` | Ancienneté requise |
| `deposit_min_xof` / `deposit_max_xof` | Bornes des dépôts |
| `trading_fee_bps` | Frais de négociation (points de base) |
| `xof_xaf_rate` | Taux de conversion |

### Personnel

La création affiche **une seule fois** le mot de passe temporaire et le secret
TOTP. Les transmettre par un canal privé, puis vérifier que le compte se
connecte et configure son TOTP.

### Permissions financières

Accorder `admin.financial.deposit` ou `admin.financial.withdrawal` avec un
plafond obligatoire et, si utile, une échéance. Révoquer dès que la mission
prend fin.

## 9. Incidents courants

| Symptôme | Diagnostic | Action |
|---|---|---|
| Dépôt bloqué « en attente » | Saspay n'a pas confirmé | Vérifier le statut côté portail ; ne pas recréer de paiement |
| Webhook en `401` | Signature/horodatage invalide | Vérifier `SASPAY_WEBHOOK_SECRET` et l'heure serveur |
| `503 payment_provider_unavailable` | Saspay désactivé ou clé invalide | Vérifier `SASPAY_*` ; ne pas forcer en production |
| Ordre non exécutable | Ordre clos/annulé | Consulter l'historique et le journal d'audit |
| Notification `failed` | Destination ou mailer | Corriger la configuration, relancer la commande |
| Audit incohérent | `coris:verify-audit-chain` échoue | Geler les opérations, alerter le responsable sécurité |
| Courtier indisponible | Ordre reste `pending`, erreur auditée | Exporter le CSV, transmettre hors ligne, importer les exécutions |
| Canaux SMS/WhatsApp `disabled` | Fournisseur absent ou URL vide | Vérifier `CORIS_*_PROVIDER` et `SMS_HTTP_*` / `WHATSAPP_HTTP_*` |

## 10. Supervision et reprise

- `php artisan coris:supervise` : synthèse base/file/stockage/notifications/
  dépôts/audit. Code de sortie 1 = anomalie critique.
- `php artisan coris:reconcile` : rafraîchit les dépôts en attente et signale
  les retraits anciens, notifications échouées et transactions déséquilibrées.
- `php artisan coris:import-legacy --source=…` : lecture seule ; ajouter
  `--confirm="sauvegarde …"` après sauvegarde vérifiée. Le rapport JSON liste
  les statuts inconnus, jamais convertis automatiquement.

## 11. Journal d'audit

Écran **Journal d'audit** (super-admin) : action, acteur, cible, avant/après,
empreinte de chaîne. Toute anomalie doit être signalée sans modification
manuelle de la base.
