# CORIS BOURSE

## CAHIER DES CHARGES FONCTIONNEL ET TECHNIQUE

**Version :** 1.1  
**Date de rédaction :** 4 décembre 2026  
**Dernière mise à jour :** 8 décembre 2026 — alignement sur l’architecture Laravel + React/Inertia réellement livrée  
**Statut :** Document de référence

---

## Gestion du document

| Élément | Valeur |
|---|---|
| Projet | CORIS BOURSE |
| Nature du document | Spécifications fonctionnelles et techniques |
| Version | 1.1 |
| Statut | Document de référence |
| Langue | Français |
| Public visé | Décideurs, équipe produit, développeur, agence informatique, partenaire technique |

Ce document définit le périmètre produit visé, les règles fonctionnelles et les exigences de réalisation de CORIS BOURSE. Il décrit séparément l’état documenté du dépôt et la cible à réaliser. Une capacité décrite comme prévue ou en cours de raccordement ne doit pas être considérée comme disponible en production.

### Légende de statut

- **Préparé :** des écrans, modèles de données ou composants existent dans le projet.
- **Partiel :** une partie du parcours est raccordée, mais l’intégration ou la validation de bout en bout reste à accomplir.
- **À réaliser :** la capacité est prévue dans le périmètre produit et doit être livrée.
- **À arbitrer :** une décision métier, juridique ou opérationnelle est nécessaire avant réalisation définitive.

## Sommaire

1. Présentation générale  
2. Description générale de la plateforme  
3. Spécifications fonctionnelles  
4. Parcours utilisateurs  
5. Règles métier  
6. Spécifications techniques  
7. Sécurité et protection des données  
8. Expérience utilisateur et design  
9. Exigences non fonctionnelles  
10. Infrastructure et déploiement  
11. Livrables attendus  
12. Critères de réception  
13. Perspectives d’évolution  

---

# I. Présentation générale

## 1.1 Nom et nature du projet

**CORIS BOURSE** est un portail web destiné à accompagner des particuliers dans la consultation et, après raccordement des partenaires nécessaires, la réalisation d’opérations d’investissement sur des instruments associés au marché régional BRVM.

Le produit réunit un espace investisseur, des fonctions de vérification d’identité et de gestion de compte, ainsi que des espaces de traitement pour les équipes opérationnelles et administratives. Le dépôt ne démontre pas un service SaaS multi-tenant ni une offre d’abonnement à destination d’autres entreprises : le positionnement commercial exact reste à confirmer.

## 1.2 Contexte et problématique

L’accès à l’investissement en titres requiert un parcours cohérent couvrant l’information sur les instruments, l’identification du client, la collecte de fonds, la transmission des opérations à un intermédiaire habilité, le suivi des positions et le traitement des demandes de retrait. Ces étapes font intervenir plusieurs systèmes et contrôles.

CORIS BOURSE vise à réunir ces étapes dans une interface accessible, tout en séparant les opérations présentées au client des confirmations réellement obtenues auprès des prestataires et du teneur ou courtier concerné.

## 1.3 Vision du produit

La cible est un portail francophone, utilisable sur ordinateur et mobile, permettant à un investisseur de créer et sécuriser son compte, compléter son dossier KYC, suivre l’état de son compte, consulter des informations de marché et, lorsque les intégrations seront opérationnelles, consulter son portefeuille et initier des opérations de placement.

Les équipes autorisées doivent pouvoir traiter les dossiers et demandes dans un back-office contrôlé, avec des décisions motivées, une traçabilité des actions et une séparation des droits.

## 1.4 Objectifs principaux

1. Proposer un parcours d’inscription et de vérification du contact.
2. Gérer les profils investisseurs, leur statut et leur dossier KYC.
3. Consulter un référentiel d’instruments BRVM et des cours dont la source et l’horodatage sont visibles.
4. Permettre, après validation des partenaires, les dépôts, ordres et positions, ainsi que les retraits enregistrés par le personnel habilité pour un compte éligible.
5. Fournir aux équipes des outils de traitement des dossiers et de rapprochement.
6. Tenir un journal comptable en partie double et un historique d’audit des opérations sensibles.
7. Préparer une architecture pouvant évoluer sans confondre les données de référence, les données en attente et les opérations confirmées.

## 1.5 Valeur ajoutée attendue

- Regrouper les parcours investisseur dans un espace personnel.
- Rendre compréhensible l’état de chaque demande et opération.
- Mettre à disposition des équipes un suivi partagé des dossiers.
- Assurer la traçabilité des décisions et des écritures financières.
- Distinguer nettement une information indicative d’une cotation officielle et une demande initiée d’un paiement confirmé.

## 1.6 Public cible et acteurs

- Investisseurs particuliers souhaitant consulter ou réaliser des opérations sur des titres de la BRVM.
- Équipe de back-office chargée notamment de l’examen KYC.
- Administrateurs chargés du traitement opérationnel, dans le périmètre de leurs autorisations.
- Super-administrateurs chargés des comptes du personnel, des permissions financières et des paramètres globaux.
- Partenaires externes à sélectionner et contractualiser : fournisseur de paiement, fournisseur de données de marché et services de communication.

Les pays effectivement desservis, les entités contractantes, le statut réglementaire du service et les responsabilités des partenaires sont à confirmer avant toute mise en production.

---

# II. Description générale de la plateforme

## 2.1 Fonctionnement global

La plateforme se compose d’un site public, d’un espace investisseur et de deux niveaux d’administration. Le parcours prévu est le suivant :

1. Le visiteur consulte le service et crée un compte.
2. Le contact est vérifié par code à usage unique.
3. L’investisseur initie le dépôt d’activation ; sa confirmation provient exclusivement d’une vérification serveur auprès du prestataire.
4. Une fois le dépôt d’activation confirmé, l’investisseur transmet les renseignements et pièces demandés pour le KYC.
5. Le dossier est examiné par un membre du personnel habilité, avec une décision motivée et journalisée.
6. Après activation du compte, l’investisseur peut consulter le marché, déposer des fonds, transmettre des ordres et suivre son portefeuille selon les règles métier et la disponibilité des partenaires.
7. Les retraits ne sont pas initiés par l’investisseur : un administrateur ou un super-administrateur enregistre la demande pour un compte éligible, après vérification des conditions.
8. Les événements financiers et décisions sont consultables par les rôles habilités.

Les étapes financières et de négociation restent fail-closed tant que les intégrations prestataires et courtier ne sont pas validées de bout en bout : une demande n’est jamais présentée comme un paiement ou une exécution confirmée.

## 2.2 Espaces de la plateforme

| Espace | Principales fonctions |
|---|---|
| Site public | Présentation, inscription, connexion, vérification du contact, récupération du mot de passe |
| Espace investisseur | Tableau de bord, KYC, marché et fiches instruments, ordres, dépôts, portefeuille, suivi des retraits, grand livre, paramètres |
| Espace administrateur | Tableau de bord opérationnel, dossiers KYC, utilisateurs, instruments, ordres, dépôts, demandes de retrait, opérations financières internes, grand livre et audit selon autorisation |
| Espace super-administrateur | Vue globale, profils, personnel, permissions, opérations financières, audit global et paramètres |
| Interfaces partenaires | API et callbacks nécessaires aux paiements, aux données de marché et au courtier/SGI ; partenaires et contrats à confirmer |

## 2.3 Rôles et responsabilités

| Rôle | Responsabilités principales |
|---|---|
| Visiteur | Consulter l’information publique, s’inscrire ou se connecter |
| Investisseur | Gérer son profil, vérifier son contact, soumettre son KYC, consulter ses propres données, initier des dépôts et transmettre des ordres ; il ne peut pas initier de retrait |
| Back-office | Examiner les dossiers KYC et accéder aux pièces uniquement pour traiter une demande |
| Administrateur | Traiter les opérations autorisées, consulter les données nécessaires et enregistrer, dans la limite de ses délégations, des opérations financières internes ou des demandes de retrait |
| Super-administrateur | Gérer le personnel et ses rôles, attribuer ou retirer les permissions, gérer les paramètres globaux, exécuter les opérations financières non plafonnées et consulter l’audit |
| Prestataire externe | Confirmer les transactions ou fournir les données convenues au moyen d’interfaces serveur documentées |

Un rôle « gestionnaire de trésorerie » distinct n’est pas établi par le modèle des rôles présent. Les opérations de trésorerie éventuelles doivent être attribuées à un rôle métier et à des autorisations explicites.

## 2.4 État de référence du projet

Le dépôt contient une application monolithique Laravel (PHP 8.3) servie par un runtime PHP classique, une interface React rendue par Inertia.js et compilée par Vite, des styles Tailwind CSS, des migrations Eloquent/PostgreSQL (SQLite pour les tests), des services métier dédiés et des adaptateurs de fournisseurs. Il ne contient plus de cible Supabase, Vercel ou TypeScript : ces références ont été retirées du cahier des charges car elles ne correspondent pas à l’architecture livrée.

L’application historique PHP/MySQL demeure une source fonctionnelle et de données. La migration vers le schéma Laravel est réalisée pour les entités du portail (comptes, KYC, dépôts, retraits, ordres, grand livre, audit, permissions, paramètres, notifications) ; le rapprochement des données de production historiques reste à planifier avant mise en service.

Les dépôts Saspay, les paiements sortants et la transmission d’ordres à un courtier/SGI ne sont pas opérationnels. Les demandes de paiement d’activation et les dépôts généraux restent désactivés tant que la prise en charge XOF, le compte marchand et les preuves de confirmation côté serveur ne sont pas validés. Les ordres peuvent être enregistrés à l’état `pending`, mais aucun prix d’exécution n’est garanti et aucun ordre n’est présenté comme exécuté sans confirmation du partenaire.

---

# III. Spécifications fonctionnelles

Les descriptions détaillées des fonctions, des utilisateurs concernés, des règles et de leurs dépendances sont fournies dans [SPECIFICATIONS_FONCTIONNELLES.md](SPECIFICATIONS_FONCTIONNELLES.md). Les exigences ci-dessous fixent le périmètre global.

## 3.1 Site public

Le site public doit présenter le service, ses conditions d’accès et les informations tarifaires et risques validées. Il doit proposer l’inscription, la connexion, le parcours OTP et la récupération du mot de passe. Des pages légales et les contenus d’information financière restent à définir avec les responsables concernés.

## 3.2 Inscription et authentification

L’inscription recueille les informations minimales requises et vérifie le canal de contact retenu. La connexion distingue les investisseurs des membres du personnel. Une authentification renforcée par TOTP/MFA est requise pour le personnel et les fonctions sensibles. La politique de mot de passe, de session et de vérification du contact est appliquée côté serveur (`AuthService`, `OtpService`, `EnsureActiveUserSession`, `EnsureMfaVerified`) et ne dépend d’aucune valeur fournie par le navigateur.

## 3.3 Espace investisseur

L’investisseur doit pouvoir consulter son statut, son KYC, ses opérations et son portefeuille lorsqu’il existe. Les données affichées doivent provenir du compte authentifié et être filtrées par propriétaire. Il peut consulter le marché et transmettre des ordres sur les actions déjà disponibles, effectuer des dépôts, mais ne peut pas initier de retrait. Les retraits sont enregistrés par les administrateurs et super-administrateurs pour un compte éligible. Les fonds collectés sont destinés à être conservés sur le compte de la plateforme auprès de l’agrégateur de paiement, sous réserve de validation contractuelle et réglementaire.

## 3.4 Administration et super-administration

Le personnel doit disposer d’écrans de traitement selon son rôle. L’approbation ou le rejet d’un KYC doit comporter une décision motivée et être journalisé. Les actions de personnel et les paramètres financiers doivent être réservés au super-administrateur et historisés. Les droits financiers délégués doivent inclure une limite, une échéance éventuelle et un motif. Les administrateurs peuvent exécuter des dépôts et retraits internes sur les comptes investisseurs dans la limite de leur délégation ; le super-administrateur n’est pas plafonné. Ces écritures sont des opérations de registre (`simulated = true`) et ne valent pas preuve de paiement prestataire.

## 3.5 Comptes, opérations, paiements et notifications

La plateforme doit gérer les statuts de compte, dépôts, retraits, ordres, exécutions, écritures comptables, événements de paiement et notifications. Une demande n’est jamais assimilée à une opération réglée. Le système ne doit déclarer un paiement confirmé qu’à partir d’une preuve fournisseur contrôlée par le serveur. Les notifications sont mises en file dans la table `notification_jobs` et restent à l’état `queued` tant qu’aucun canal d’envoi validé n’est configuré.

Aucun abonnement payant n’est établi dans le périmètre actuel. Le dépôt d’activation est le seul élément économique décrit ; son statut contractuel et son caractère remboursable restent à confirmer.

---

# IV. Parcours utilisateurs

## 4.1 Visiteur

1. Accéder à la page publique.
2. Comprendre le service, les instruments couverts, les frais et les risques.
3. Choisir de créer un compte ou de se connecter.
4. Consulter les conditions et informations de confidentialité applicables.

## 4.2 Nouvel utilisateur

1. Renseigner les données d’inscription et choisir un canal de contact.
2. Recevoir un OTP sur le canal configuré.
3. Saisir le code dans sa période de validité.
4. Confirmer ses coordonnées et ouvrir une session.
5. Consulter le montant et les conditions du dépôt d’activation.
6. Une fois le parcours de paiement réellement disponible, initier le dépôt et suivre son statut.
7. Soumettre les informations et pièces KYC après confirmation vérifiée du dépôt.
8. Suivre la décision et, en cas de rejet, consulter le motif et les étapes de correction.



## 4.3 Investisseur inscrit

1. Se connecter et consulter son tableau de bord.
2. Vérifier le statut de son profil, de son KYC et de ses demandes.
3. Parcourir le marché et une fiche instrument avec source et date du cours.
4. Initier un dépôt général et suivre son statut ; le crédit n’intervient qu’après confirmation vérifiée du prestataire.
5. Après ouverture des fonctions de négociation, préparer un ordre, en voir l’estimation et le transmettre à l’intermédiaire.
6. Suivre l’état de l’ordre, les exécutions et les positions.
7. Consulter le grand livre. L’investisseur ne peut pas initier de retrait : la demande est enregistrée par un administrateur ou un super-administrateur.
8. Recevoir une notification de chaque changement d’état important, dans la file de notifications disponible.



## 4.4 Administrateur ou membre du back-office

1. S’authentifier avec le mécanisme renforcé exigé pour le personnel.
2. Consulter le tableau de bord adapté à son périmètre.
3. Ouvrir une file de dossiers ou d’opérations.
4. Examiner uniquement les informations nécessaires à son rôle.
5. Enregistrer une décision, un motif ou une action autorisée.
6. Consulter le résultat et l’historique de l’action.

## 4.5 Super-administrateur

1. S’authentifier avec MFA.
2. Consulter la vue globale et les événements d’audit.
3. Gérer les comptes de personnel et les statuts de ces comptes.
4. Attribuer ou retirer des permissions financières avec limites et motifs.
5. Modifier les paramètres autorisés, notamment le dépôt d’activation, et consulter leur historique.
6. Vérifier les opérations et les événements sans supprimer les traces comptables ou d’audit.
7. Effectuer des dépôts ou des retraits internes sur le compte des utilisateurs depuis le tableau de bord, avec écriture en partie double, audit et plafonds de délégation.

---

# V. Règles métier

## 5.1 Cycle de vie du compte

Le modèle prévoit des états de compte distincts : créé, contact vérifié, KYC soumis, KYC approuvé, activation en attente, actif et suspendu. Les transitions autorisées, la priorité entre statut de compte et statut KYC et les règles de réactivation après suspension doivent être formalisées dans une table d’états de référence.


## 5.2 Vérification d’identité

- Le dépôt d’un dossier KYC est conditionné à un dépôt d’activation confirmé et vérifié.
- Le dossier doit être relié au dépôt ayant satisfait cette condition.
- Un dépôt ne peut être affecté qu’à un dossier selon la règle actuelle.
- Une nouvelle soumission après rejet exige, dans le modèle documenté, un nouveau dépôt confirmé.
- L’approbation vérifie à nouveau que le dépôt appartient au client, est du montant attendu, en devise XOF et confirmé par le prestataire.
- Un rejet doit comporter un motif exploitable par le client.
- Le format et la limite de taille des pièces sont uniformisés : PDF, JPG ou PNG, 10 Mio maximum, stockés chiffrés sur un disque privé.

## 5.3 Dépôt d’activation et modèle économique

Le montant est configurable par un super-administrateur, avec motif et historique. Une valeur initiale de 100 000 XOF apparaît dans les écrans de cadrage, mais n’est pas une tarification approuvée. L’interface de gestion documente une plage de 10 000 à 10 000 000 XOF ; les bornes et le montant effectif doivent être validés.

Le dépôt d’activation de 100 000 FCFA doit être directement comptabilisé comme une recette de la plateforme dès confirmation effective du paiement par le prestataire.

Il ne doit pas rester en attente jusqu’à l’approbation du KYC et ne doit jamais être considéré comme un solde d’investissement, un portefeuille disponible ou un capital appartenant à l’investisseur.

La validation KYC reste indépendante du traitement comptable du dépôt. Elle conditionne uniquement l’accès aux fonctionnalités soumises à cette vérification.



Le montant, la devise, le bénéficiaire économique et le traitement comptable du dépôt d’activation doivent être confirmés contractuellement. Le caractère remboursable en cas de rejet KYC reste à arbitrer ; le code actuel ne rembourse pas automatiquement un dépôt d’activation confirmé.

## 5.4 Dépôts généraux, paiements et rapprochement

Les dépôts doivent suivre des états explicites : initié, en attente, confirmé, échoué, annulé ou remboursé. Le serveur associe référence publique, référence fournisseur, transaction fournisseur, montant, devise et utilisateur. Les callbacks doivent être authentifiés, contrôlés auprès du fournisseur et idempotents. Un dépôt général confirmé par le prestataire crédite le portefeuille interne de l’investisseur (`wallet_xof`) ; tant que le prestataire est désactivé, la demande échoue explicitement (HTTP 503) et aucun mouvement de fonds n’est créé.

Les bornes de 10 000 à 5 000 000 XOF affichées comme exemple pour un dépôt général sont des valeurs de cadrage et ne doivent pas être appliquées comme tarif de production sans validation.

Une saisie manuelle de référence par le client ou un administrateur ne constitue pas une preuve de paiement. Les écritures administrées internes sont autorisées pour la tenue de registre, mais elles sont marquées comme simulées et ne doivent jamais être présentées comme un paiement prestataire. Les écritures financières simulées ne doivent pas être utilisées comme preuve de règlement en production.

## 5.5 Grand livre et trésorerie

- Les écritures sont créées selon une comptabilité en partie double.
- Une transaction comptabilisée doit être équilibrée et référencée à sa source.
- Les écritures postées et les événements d’audit sont append-only.
- Toute correction passe par une nouvelle écriture liée à l’opération initiale ; une écriture historique ne doit pas être effacée.
- Les paiements de trésorerie sortants doivent être rapprochés d’une preuve fournisseur avant d’être marqués comme réglés.
- Les retraits internes du registre ne sont pas équivalents à un paiement effectif au bénéficiaire.
- Les opérations administrées créent une transaction équilibrée, une ligne `admin_financial_operations` et une trace d’audit ; le solde du portefeuille client ne peut jamais devenir négatif.
- La recette du dépôt d’activation est reconnue dès la confirmation fournisseur, au crédit de `manager_activation_revenue_xof` et au débit de `provider_receivable_xof`. Elle n’est pas créditée au portefeuille client.

## 5.6 Retraits

Le modèle prévoit une demande, une réservation, une décision, une exécution et un rapprochement. Le statut payé exige une confirmation fournisseur vérifiée. Les demandes de retrait sont initiées exclusivement par un administrateur ou un super-administrateur pour un compte investisseur éligible ; l’investisseur ne dispose pas d’un endpoint d’initiation de retrait. Les conditions indicatives appliquées sont : cumul des dépôts confirmés de 500 000 XOF, ancienneté de 230 jours après activation, retrait minimum de 20 000 XOF, destination Cameroun en XAF et numéro commençant par +237. Ces valeurs et ce périmètre géographique restent explicitement à arbitrer et sont pilotés par les paramètres `withdrawal_min_xof`, `withdrawal_deposit_cumulative_xof` et `withdrawal_wait_days`.

Le taux XOF/XAF de 1:1 figurant dans les écrans est une valeur de cadrage à confirmer. Les frais, le payeur des frais, les montants nets, les pays, opérateurs et motifs de refus doivent être définis avant l’intégration de paiements sortants. Une demande de retrait enregistrée ne réserve, ne débite et ne paie aucun fonds.

## 5.7 Marché et ordres

Le catalogue contient des instruments de la BRVM et des données de cours différées ou de référence. Les cours de développement ne constituent pas un flux de négociation officiel ; la source et l’horodatage sont affichés.

Le modèle d’ordre comprend achat/vente, marché/limite, quantité, prix limite éventuel, prix de référence, frais estimés et statuts allant de l’attente à l’exécution totale ou partielle, l’annulation ou le rejet. Lorsqu’aucun courtier/SGI n’est raccordé, l’ordre est enregistré à l’état `pending` et présenté comme non transmis : aucun prix d’exécution n’est garanti. Les contrôles serveur couvrent le statut du compte, le KYC approuvé, la négociabilité de l’instrument, le lot de négociation, les disponibilités de fonds ou de titres, les engagements des ordres ouverts et l’idempotence. Les règles d’horaires, de frais, de règlement-livraison et d’annulation restent à contractualiser avec le partenaire d’exécution.

## 5.8 Permissions et audit

- Les vues et actions sont filtrées selon le rôle et, pour les investisseurs, selon le propriétaire des données.
- L’administration des comptes de personnel et les réglages globaux appartiennent au super-administrateur.
- Les permissions investisseur couvrent notamment la soumission d’ordres (`user.orders.submit`) et l’initiation de dépôts (`user.deposits.start`), sans droit de retrait.
- Une permission financière ADMIN est explicite, limitée à un type d’opération (`admin.financial.deposit` ou `admin.financial.withdrawal`) et à un plafond, éventuellement expirante, avec motif.
- Les décisions KYC, modifications de privilèges, changements de paramètres, consultations de pièces, opérations financières sensibles et demandes de retrait sont journalisés.
- Aucun rôle applicatif ne doit être accordé sur la seule base d’une valeur reçue du navigateur.

---

# VI. Spécifications techniques

## 6.1 Architecture et technologies

L’application est un monolithe Laravel 12 (PHP 8.3) avec une interface React 18 rendue côté serveur par Inertia.js 2. Le frontend est compilé par Vite 7 et stylé exclusivement avec Tailwind CSS. Les pages et composants sont des fichiers React (`.jsx`) ; aucune page HTML statique n’est servie pour le portail. Les données métier sont exposées par des endpoints JSON versionnés sous `/api/v1`, protégés par la session Laravel et le jeton CSRF.

Les services métier sont séparés par domaine (`AuthService`, `KycService`, `ActivationPaymentService`, `DepositService`, `OrderService`, `WithdrawalService`, `AdminFinancialService`, `LedgerService`, `AuditService`, `NotificationService`, `RbacService`, `DataViewService`). Les contrôleurs se limitent à la validation, au contrôle d’accès et à la traduction des exceptions métier en réponses HTTP.

## 6.2 Base de données et API

Le modèle de données couvre profils, rôles, OTP, KYC, instruments, cotations, dépôts, retraits, ordres, exécutions, grand livre, permissions, paramètres, journaux d’audit, événements de paiement et files de notification. Les migrations Eloquent sont la source de vérité du schéma ; PostgreSQL est la cible de production et SQLite est utilisé pour le développement local et les tests automatisés.

Les API sont versionnées sous `/api/v1`, authentifiées par session et protégées par CSRF. Les alias `.php` sont conservés comme conventions d’URL et routés vers les contrôleurs Laravel ; ils n’exécutent aucun script PHP autonome. Les vues de lecture passent par une liste blanche (`DataController::ACCESS`) et un contrôle de permission côté serveur. Les écritures utilisent des clés d’idempotence et les callbacks fournisseurs sont vérifiés côté serveur avant toute évolution de statut.

## 6.3 Authentification et rôles

L’authentification s’appuie sur le guard de session Laravel et des sessions persistées en base (`user_sessions`), avec Breeze pour les parcours d’inscription, connexion et récupération. Les OTP et le TOTP sont gérés par les services applicatifs ; le personnel et les actions sensibles exigent une élévation MFA récente (`mfa_verified_at`). Les rôles applicatifs sont `investor`, `back_office`, `admin` et `super_admin`. Les permissions sont vérifiées côté serveur par `RbacService` ; le super-administrateur possède `*`, l’administrateur ne peut exercer une permission financière que dans la limite d’une délégation explicite (plafond et échéance).

Il n’y a ni Supabase Auth, ni JWT applicatif, ni politiques PostgreSQL RLS : l’isolation des données est assurée par les requêtes Eloquent filtrées par propriétaire et par les contrôles de permission des contrôleurs.

## 6.4 Services externes

- **Saspay :** adaptateur de paiement serveur ; fournisseur désactivé par défaut et paramètres XOF/compte marchand à confirmer. Les dépôts et callbacks échouent explicitement tant que le fournisseur n’est pas activé.
- **E-mail :** configuration SMTP Laravel ; aucun envoi réel validé. Les notifications sont d’abord mises en file dans `notification_jobs`.
- **SMS et WhatsApp :** adaptateurs Twilio présents dans le projet historique ; fournisseur non sélectionné ni configuré.
- **Cours BRVM :** instantané de développement et service de récupération des cours disponible ; flux temps réel autorisé non raccordé.
- **Courtier ou SGI :** aucune transmission d’ordre opérationnelle ; partenaire, API, compte de règlement et procédure de rapprochement à définir. Les ordres restent `pending`.
- **Paiements sortants :** aucun circuit de paiement au bénéficiaire opérationnel.

## 6.5 Documentation technique cible

Les livrables techniques devront préciser le schéma, les API, les rôles, les migrations, les flux financiers, les fournisseurs, les configurations par environnement et les procédures d’exploitation. Les variables sensibles seront injectées par le gestionnaire de secrets de l’environnement d’hébergement et jamais livrées dans le frontend ou le dépôt public.

---

# VII. Sécurité et protection des données

La plateforme doit appliquer le moindre privilège, le contrôle serveur des autorisations et l’isolation des données personnelles par utilisateur. Les pièces KYC doivent être stockées dans un espace privé, chiffrées, accessibles uniquement aux personnes habilitées et consultées pour un motif métier. Le téléchargement, la décision KYC, la modification d’un rôle et toute opération financière sensible doivent générer une trace d’audit.

Les exigences de livraison comprennent :

- Authentification renforcée du personnel et gestion sûre des sessions.
- Protection des formulaires d’écriture contre les requêtes non autorisées et les répétitions.
- Limitation et expiration des OTP, sans révéler l’existence d’un compte pendant la récupération.
- Secrets et clés de chiffrement stockés hors du client et séparés par environnement.
- Journalisation sans divulgation de mots de passe, OTP, documents ou secrets.
- Sauvegardes protégées et procédure vérifiable de restauration.
- Politique de conservation, rectification, suppression ou archivage à définir avec les responsables du traitement.
- Procédure de gestion des incidents et des accès du personnel à formaliser.

La conformité réglementaire, les durées de conservation, les bases légales et les responsabilités des entités restent à valider par les personnes compétentes avant production.

---

# VIII. Expérience utilisateur et design

L’expérience doit :

- fonctionner sur téléphone, tablette et ordinateur ;
- afficher clairement le statut, les échéances, les montants, la devise et les références ;
- distinguer une demande en attente d’une opération réglée ;
- afficher la provenance et la date de tout cours ;
- fournir des messages d’erreur compréhensibles et des confirmations explicites ;
- utiliser des formulaires accessibles au clavier et des libellés explicites ;
- présenter les informations de frais, risques et conditions au moment pertinent ;
- ne jamais présenter comme négociable un instrument non raccordé à un flux autorisé.

---

# IX. Exigences non fonctionnelles

La solution livrée devra être :

- **Fiable :** une indisponibilité externe ne doit pas créer de paiement ou d’ordre dupliqué.
- **Traçable :** les opérations sont recherchables par référence, utilisateur, état et date selon les droits.
- **Évolutive :** les composants de paiement, de marché et de courtage sont remplaçables ou extensibles.
- **Maintenable :** architecture documentée, conventions de code, migrations versionnées et configurations séparées.
- **Compatible :** navigateurs mobiles et desktop récents, avec rendu adapté aux écrans usuels.
- **Performante :** objectifs chiffrés à convenir avant recette, notamment pour l’affichage des tableaux et le temps de réponse API.
- **Disponible :** objectif de disponibilité à contractualiser avec l’hébergeur et les fournisseurs.
- **Restaurable :** RPO, RTO, fréquence de sauvegarde et procédure de restauration à définir.
- **Capable de montée en charge :** le dimensionnement devra être arrêté à partir des volumes attendus d’utilisateurs, de KYC, de transactions et de cotations.

Les engagements chiffrés de performance, volumétrie, disponibilité et reprise ne sont pas établis dans les éléments de cadrage.

---

# X. Infrastructure et déploiement

## 10.1 Environnements

Prévoir au minimum des environnements de développement, préproduction et production, chacun disposant de son hébergement PHP, de sa base de données PostgreSQL, de ses secrets, de ses URL de retour, de son stockage privé KYC et de ses fournisseurs isolés.

## 10.2 Hébergement et configuration

L’application s’exécute sur un hébergement PHP compatible Laravel 12 (PHP-FPM/Nginx ou Apache), avec une base PostgreSQL, un disque privé pour les documents KYC et, si nécessaire, Redis pour le cache et les files. Le frontend React est compilé par Vite en amont du déploiement et servi comme assets statiques. La configuration doit inclure les URL autorisées, variables d’environnement, secrets fournisseurs, règles de stockage, migrations et sauvegardes. Aucun déploiement Vercel ni projet Supabase n’est requis.

## 10.3 Migration et mise en production

Avant mise en production, le prestataire devra élaborer un plan de migration des données historiques MySQL vers le schéma Laravel, une procédure de rapprochement des comptes et dossiers KYC et une stratégie de retour arrière. La migration des données historiques n’est pas accomplie et la base cible ne contient pas les anciens comptes, opérations ou documents.

Le déploiement ne pourra être accepté avant validation du compte Saspay et de la devise, des preuves de paiement, des e-mails OTP, du stockage privé KYC, du courtier/SGI, des cours autorisés et des parcours de recette associés. Les fonctionnalités de paiement et de négociation restent fail-closed tant que ces validations ne sont pas obtenues.

## 10.4 Exploitation

Prévoir surveillance applicative, alertes d’erreurs, journalisation technique, sauvegardes, rotations de secrets, suivi des quotas fournisseurs, procédure de reprise, gestion des incidents et plan de maintenance. Les procédures doivent préciser les responsables et les délais d’intervention.

---

# XI. Livrables attendus

Le prestataire devra fournir :

1. Application web fonctionnelle et responsive.
2. Code source versionné et documenté.
3. Schéma de données, migrations et données de référence autorisées.
4. Espaces investisseur, administrateur et super-administrateur.
5. API documentées, avec contrats de requête/réponse et erreurs.
6. Intégrations fournisseurs configurées en préproduction et documentation de leur fonctionnement.
7. Documentation d’architecture, sécurité, déploiement et exploitation.
8. Guide utilisateur investisseur et guide opérateur du back-office.
9. Configuration des environnements et procédure de mise en production.
10. Plan et rapport de recette, cas de vérification, anomalies résiduelles et preuve de livraison.
11. Plan de reprise, de sauvegarde et de migration des données historiques.
12. Inventaire des décisions métier encore ouvertes et des éléments fournis par le client.

Les livrables ne doivent pas inclure de secrets de production dans le code ou les documents transmis.

---

# XII. Critères de réception

Le projet sera considéré conforme lorsque les critères suivants auront été démontrés dans l’environnement de préproduction convenu :

1. **Parcours et rôles :** inscription, vérification, connexion, récupération et accès aux espaces selon le rôle fonctionnent avec des comptes de recette autorisés.
2. **Isolation :** un investisseur ne peut consulter que ses propres informations et opérations.
3. **KYC :** soumission, consultation habilitée, décision motivée, refus et nouvelle soumission respectent les règles approuvées.
4. **Paiements :** les parcours sont intégrés au compte marchand convenu ; une demande n’est confirmée qu’après contrôle serveur du statut, du montant, de la devise et de la référence.
5. **Comptabilité :** les événements comptabilisés produisent des écritures équilibrées, idempotentes et consultables ; les corrections préservent l’historique.
6. **Marché et ordres :** la source des cours est autorisée et datée ; la transmission et le rapprochement des ordres sont démontrés avec le partenaire retenu.
7. **Retraits :** demandes initiées exclusivement par le personnel habilité ; règles, frais et destinations validés ; seuls les paiements confirmés par le prestataire sont déclarés payés.
8. **Administration :** décisions KYC, personnel, permissions, paramètres, opérations financières administrées et journal d’audit sont accessibles uniquement aux rôles autorisés, avec plafonds de délégation et écritures équilibrées.
9. **Notifications :** les messages requis sont enregistrés dans la file `notification_jobs` avec un statut visible ; la livraison réelle par un canal configuré et le traitement des échecs restent à démontrer.
10. **Sécurité et confidentialité :** stockage privé, MFA du personnel, gestion des secrets, sauvegardes et contrôles d’accès documentés.
11. **Migration :** rapprochement documenté des données historiques, avec décompte, traitement des anomalies et validation du propriétaire métier.
12. **Documentation et exploitation :** les guides, API, procédures de déploiement, restauration, supervision et support sont livrés.
13. **Qualité et performance :** les objectifs chiffrés convenus sont respectés ; les écarts et risques résiduels sont acceptés par écrit.
14. **Aucune donnée fictive :** les tableaux de production ne présentent pas de comptes, paiements, soldes, cours ou ordres de démonstration comme réels.

La recette doit être réalisée par les personnes désignées avec des comptes, données et transactions de préproduction clairement identifiés.

---

# XIII. Perspectives d’évolution

Les évolutions ci-dessous ne font pas partie du périmètre obligatoire tant qu’elles ne sont pas validées :

- Application mobile dédiée ou mode PWA enrichi.
- Ajout de marchés, pays, langues ou catégories d’instruments.
- Graphiques historiques, alertes de cours et listes de suivi.
- Relevés et documents fiscaux automatisés.
- Nouveaux moyens de paiement, opérateurs et corridors de retrait.
- Gestion étendue des rôles, workflows de double approbation et reporting.
- Offre de service multi-tenant ou abonnement professionnel, si le positionnement SaaS est confirmé.
- Outils de conseil, d’éducation financière ou d’accompagnement de portefeuille, sous réserve de validation du périmètre produit.

---

## Décisions à arrêter avant contractualisation

Les éléments suivants doivent faire l’objet d’une décision écrite du propriétaire produit :

1. Positionnement : portail d’investissement pour particuliers, logiciel SaaS pour tiers, ou combinaison des deux.
2. Entité porteuse, pays couverts, responsabilités réglementaires et partenaires agréés.
3. Nature et caractère remboursable du dépôt d’activation ; montant, devise et règle en cas de refus KYC.
4. Tarification : frais de dépôt, de retrait, de courtage et commission affichée à titre de cadrage de 0,5 %.
5. Règles de retrait : ancienneté, seuils, destinations, devise et taux de change.
6. Fournisseurs de paiement, OTP et notifications, ainsi que leurs comptes marchands.
7. Règles de KYC, documents acceptés, taille maximale et politique de conservation.
8. Volumétrie, disponibilité, performance et objectifs de reprise.
9. Plan de migration et traitement des dossiers historiques incomplets.
