# Design — authentification simple, dépôt requis et comptes de test

- **Date** : 2026-12-16
- **Statut** : approuvé par le demandeur
- **Périmètre** : retrait du TOTP et des OTP, connexion Google, activation à 100 000 XOF et comptes de test par rôle.

## Intention

Simplifier l'accès à CORIS BOURSE sans réécrire son architecture Laravel : inscription et connexion par mot de passe, authentification Google, activation financière obligatoire par un dépôt confirmé, et comptes de test permettant d'exercer les quatre rôles.

## Objectifs

- Retirer le TOTP de l'authentification staff et les OTP e-mail/SMS/WhatsApp du parcours applicatif.
- Permettre à un nouvel investisseur de se connecter après son inscription, sans code de vérification.
- Garder la récupération de mot de passe par lien e-mail Laravel; retirer le changement autonome de numéro tant qu'il n'existe pas de vérification sûre.
- Utiliser Laravel Socialite déjà installé et rendre Google accessible depuis les écrans de connexion et d'inscription.
- Exiger exactement 100 000 XOF pour le dépôt d'activation; seule la confirmation du prestataire active le compte. Ne pas permettre à l'interface d'administration de modifier ce montant.
- Fournir un compte de test pour chacun des rôles : `investor`, `back_office`, `admin`, `super_admin`.
- Autoriser explicitement les comptes de test en production uniquement avec des identifiants distincts injectés comme secrets d'environnement. Aucun identifiant privilégié ni mot de passe de production ne sera codé en dur ou journalisé.
- Garder les demandes de retrait et le flux d'approbation/refus admin existants.

## Non-objectifs

- Ne pas supprimer ni contourner les permissions RBAC, la limitation des tentatives, les sessions auditées, les contrôles financiers ou la validation des paiements par le serveur.
- Ne pas créer de paiement confirmé ni d'investisseur déjà validé à travers un seeder.
- Ne pas supprimer les tables ou migrations historiques OTP/TOTP, afin de ne pas perdre de données existantes; aucune fonctionnalité active ne doit continuer à en dépendre.
- Pas de refonte générale de l'inscription, de l'espace investisseur ou du back-office.

## Anti-objectifs

- Aucun mot de passe de test partagé, prévisible et actif en production par défaut.
- Aucun dépôt traité comme validé sur la base d'une réponse du navigateur ou d'un statut de paiement non vérifié.
- Aucun retrait payé automatiquement : l'approbation reste administrative.

## Approches considérées

| Approche | Avantages / compromis | Décision |
|---|---|---|
| Retirer seulement le TOTP et garder les OTP métier | Changement minimal, mais conserve les étapes de code que le demandeur veut éliminer. | Écartée. |
| Retirer tous les OTP et TOTP; utiliser un lien e-mail de réinitialisation et retirer le changement autonome de téléphone | Parcours simple sans abandonner la récupération de compte; les numéros restent inchangés sans vérification. | **Retenue.** |
| Laisser l'activation à 100 000 XOF configurable | Préserve le réglage administrateur mais ne garantit pas le montant demandé. | Écartée : montant fixe. |
| Comptes de production avec identifiants fixes | Facile à partager, mais crée un accès privilégié réutilisable. | Écartée. |
| Seeder de production activable explicitement avec secrets séparés par rôle | Permet les tests sans publier de mots de passe; les comptes staff de production restent des accès privilégiés sensibles. | **Retenue, sous activation explicite.** |

## Décisions d'implémentation

1. **Inscription sans code** : enregistrer l'investisseur et son compte dans une transaction; permettre à l'état `created` de se connecter et de commencer le dépôt d'activation. Ne pas prétendre que le téléphone a été vérifié.
2. **Google** : réutiliser les routes et le contrôleur Socialite existants; ne pas créer de compte staff depuis Google. Conserver la création de session et l'audit existants. Si un nouvel investisseur n'a pas de téléphone, lui demander son numéro une seule fois avant le dépôt; le valider au format international et vérifier son unicité, sans OTP. Ne jamais présenter ce numéro comme vérifié ni permettre sa modification ultérieure depuis le portail.
3. **Réinitialisation** : remplacer le flux de codes par les jetons e-mail à usage limité du Password Broker Laravel, avec réponses non révélatrices de l'existence d'un compte.
4. **TOTP/MFA** : retirer le second facteur TOTP et les barrières de permission qui exigent un état MFA désormais impossible à atteindre; conserver tous les contrôles de rôle, permission et session.
5. **Montant d'activation** : centraliser la valeur fixe de 100 000 XOF, l'utiliser pour créer et confirmer le dépôt, les données de session et l'affichage. Retirer le réglage éditable de l'interface d'administration; garder les historiques déjà enregistrés.
6. **Retraits** : aucune modification au cycle existant; vérifier que l'investisseur ne peut toujours pas approuver sa propre demande et que l'administration seule décide.
7. **Seeder des rôles** : comptes locaux/CI prévisibles uniquement hors production. En production, la création exige un indicateur explicite et une adresse e-mail ainsi qu'un mot de passe distinct et robuste pour chaque rôle. L'absence de configuration ou une collision d'e-mail doit échouer clairement; ne jamais écraser un compte existant ou exposer un secret dans les logs.
8. **Données historiques** : conserver les anciennes migrations, tables et données OTP/TOTP. Retirer les routes, écrans et composants applicatifs qui pourraient encore les utiliser; ne pas réécrire les migrations exécutées.

## Contraintes et vérification

- Laravel 12, Socialite déjà présent, PHPUnit avec SQLite en tests.
- Conserver les protections d'inscription/connexion contre l'abus et les sessions applicatives persistées/auditées.
- Vérifier l'inscription sans OTP, le login staff sans TOTP, l'accès Google (avec Socialite simulé), la récupération par lien, le montant de dépôt immuable, l'approbation admin des retraits et le refus du seeder production sans opt-in/configuration complète.
- Tester que l'activation de compte n'est possible qu'après confirmation serveur du dépôt de 100 000 XOF.
- Ne jamais exécuter de paiement réel comme test.

## Arbitrages restants au constructeur

- Garder les anciennes tables et historiques, mais retirer leurs modèles/services actifs et les indicateurs OTP de l'état technique.
- Utiliser les comptes locaux pour la commodité de développement; exiger en production des secrets propres à chaque rôle et un opt-in dédié.
- Un compte investisseur de test en production reste soumis au dépôt réel de 100 000 XOF; le seeder ne contourne pas cette règle.
