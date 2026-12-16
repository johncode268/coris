# Inscription avec paiement d’activation avant accès

**Statut :** proposition à approuver.

## Intention

Faire du premier dépôt de 100 000 XOF une étape obligatoire du parcours
d’inscription, avant tout accès au tableau de bord ou aux opérations investisseur.
L’accès est accordé uniquement après confirmation fiable du paiement par Saspay.

## État actuel et éléments réutilisables

- L’inscription e-mail crée un utilisateur `created` et un compte `pending`, puis
  renvoie vers la connexion.
- La connexion et le callback Google ouvrent actuellement le tableau de bord
  immédiatement, sans vérifier l’activation.
- Le tableau de bord contient déjà `ActivationPaymentPanel`. Le service de paiement
  crée une tentative de dépôt de 100 000 XOF et conserve sa référence Saspay.
- Un webhook signé est revérifié auprès de Saspay; une confirmation au montant et
  à la devise attendus active l’utilisateur et son compte. Le contrôle de statut
  existant interroge aussi Saspay côté serveur et peut servir de récupération si le
  webhook tarde.
- Les permissions sont attribuées par rôle, sans condition d’activation. Les
  contrôles d’accès aux pages et aux endpoints investisseur devront donc être
  renforcés côté serveur, pas seulement masqués dans l’interface.
- Les nouveaux comptes Google n’ont pas toujours de téléphone; le paiement
  Saspay en exige un. Le parcours doit demander ce numéro avant de lancer le paiement.

## Approches considérées

1. **Compte en attente, paiement lancé immédiatement — retenue.** Après validation
   du formulaire, créer le compte et sa session, initialiser le dépôt avec le
   service existant, puis rediriger vers le checkout Saspay. La confirmation
   vérifiée ouvre l’accès. Un compte dont le paiement est abandonné reste en
   attente et peut reprendre le paiement après reconnexion. Cette approche réutilise
   le modèle de dépôt déjà nécessaire au webhook et correspond au lancement
   automatique choisi.
2. **Inscription provisoire sans utilisateur jusqu’au paiement.** Il faudrait
   ajouter un stockage temporaire pour les coordonnées et une nouvelle association
   entre paiement, webhook et futur utilisateur. Cela augmente les cas de
   réconciliation et les risques de données orphelines sans améliorer le contrôle
   d’accès; cette approche n’est pas retenue.
3. **Paiement après connexion au tableau de bord.** C’est le parcours actuel et il
   ne respecte pas la demande; il est explicitement écarté.

## Parcours cible

```text
Formulaire d’inscription
  → compte et session en attente créés
  → tentative d’activation exacte de 100 000 XOF initialisée
  → redirection immédiate vers le checkout Saspay
  → webhook vérifié (ou vérification Saspay serveur de récupération)
  → accès au tableau de bord investisseur

Paiement abandonné/échoué
  → compte conservé sans accès aux actions
  → reconnexion vers l’écran de paiement en attente
  → reprise du checkout ou nouvelle tentative après clôture de l’ancienne
```

Le retour navigateur de Saspay n’est jamais une preuve de paiement. La page de
retour affiche l’état en attente jusqu’à ce qu’une confirmation serveur valide soit
disponible.

## Objectifs

- Démarrer le dépôt d’activation dans la continuité immédiate de l’inscription
  e-mail/mot de passe.
- Appliquer le même verrou aux nouveaux comptes issus de Google; collecter le
  téléphone avant le paiement lorsqu’il manque.
- Garder les inscriptions et paiements incomplets, sans supprimer les utilisateurs,
  leurs tentatives ou les références nécessaires à la réconciliation.
- Après abandon ou échec, permettre la reconnexion et la reprise du paiement sans
  créer de doublon.
- Tant que l’utilisateur n’est pas actif, ne lui donner accès qu’au parcours
  d’activation, à la saisie du téléphone si nécessaire, à la consultation/reprise
  du paiement et à la déconnexion.
- Bloquer côté serveur les pages du portail et toutes les opérations investisseur
  jusqu’à activation; un appel direct à une URL ou API ne doit pas contourner le
  verrou.
- Préserver l’accès existant des comptes investisseurs déjà `active` et ne pas
  changer les parcours des rôles employés.

## Règles d’activation et de reprise

- La création du compte précède l’appel à Saspay, car le dépôt doit être rattaché à
  un utilisateur avant l’arrivée du webhook.
- L’activation dépend d’une confirmation côté serveur pour exactement 100 000 XOF
  en XOF et d’une référence correspondant à la tentative enregistrée.
- Le webhook conserve la vérification de signature et la revérification auprès de
  Saspay. Une URL de retour, un paramètre navigateur ou un état fourni par le client
  ne peuvent pas activer un compte.
- Le contrôle de statut existant reste un mécanisme de récupération de confiance :
  il interroge Saspay côté serveur et doit respecter les mêmes validations que le
  webhook avant de confirmer l’activation.
- Si l’initialisation Saspay échoue, l’utilisateur et son compte restent en attente;
  l’application affiche une erreur claire et permet de retenter sans réutiliser une
  référence clôturée ni créer deux paiements actifs.
- Si une tentative est déjà `initiated` ou `pending`, la reprendre ou vérifier son
  état avant d’en créer une autre. Une tentative `failed` ou `cancelled` peut être
  suivie d’une nouvelle tentative.
- Après confirmation, garder le comportement comptable existant : reconnaissance
  de la recette et activation du compte; le dépôt ne crédite pas le portefeuille
  investisseur.
- L’URL de retour Saspay doit mener vers l’écran d’activation/attente, pas directement
  vers une page qui expose les actions du tableau de bord.

## Portée et limites

Inclus : inscription classique, inscription Google, redirection à la connexion
des comptes investisseurs non activés, écran d’attente/reprise, contrôles serveur
des pages et endpoints investisseur, traitement des confirmations et tests de
régression.

Exclus : modification du montant fixe, remplacement de Saspay, suppression
automatique des inscriptions abandonnées, changement des flux de dépôt général,
KYC, rôles employés ou validation manuelle par simple retour navigateur.

## Critères d’acceptation

1. Une inscription valide crée un compte en attente, initialise un dépôt d’activation
   de 100 000 XOF et redirige vers Saspay sans passer par le tableau de bord.
2. Un fournisseur indisponible ou un paiement abandonné laisse un compte récupérable
   mais sans accès aux pages/actions investisseur.
3. Un utilisateur en attente qui se reconnecte revient au parcours de paiement, pas
   au tableau de bord; un compte actif continue d’y accéder normalement.
4. Les mêmes règles s’appliquent après inscription Google, y compris la saisie du
   téléphone avant l’initialisation si nécessaire.
5. Seule une confirmation Saspay validée côté serveur au montant/devise/référence
   exacts permet l’accès; le retour navigateur, un webhook invalide ou un montant
   incorrect ne le permettent pas.
6. Après paiement confirmé, le compte reçoit les droits normaux et les dépôts
   comptables existants ne sont pas dupliqués.
7. Les endpoints de paiement et de reprise restent accessibles aux comptes en
   attente; les endpoints de portefeuille, ordres, retraits, dépôts généraux, KYC
   et les pages ordinaires du portail restent interdits jusqu’à activation.

## Choix confirmés et choix d’implémentation

- Confirmé par le demandeur : lancer le checkout automatiquement après le formulaire.
- Confirmé par le demandeur : conserver un compte en attente après abandon/échec et
  permettre de reprendre le paiement.
- À l’implémentation : réutiliser les contrôles de paiement/webhook existants;
  centraliser le verrou d’activation pour qu’il couvre pages et endpoints; garder
  les anciens comptes actifs accessibles.
- À l’implémentation : si Saspay est indisponible ou si un compte Google manque de
  téléphone, afficher l’écran d’activation avec l’action requise, sans tableau de
  bord ni erreur silencieuse.
