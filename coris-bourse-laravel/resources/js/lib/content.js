/*
 * Textes des pages publiques, recopiés depuis coris-bourse.com (scraping des
 * pages officielles). Chaque entrée correspond à une route du menu principal.
 */

export const OFFICES = [
    {
        country: 'Bénin',
        city: 'Cotonou',
        lines: [
            'Bureau de Liaison Coris Bourse SA',
            'Immeuble Coris MESO FINANCE',
            'Cotonou / immeuble LA GOSPA / Parcelle C / St Michel',
        ],
        phone: '+229 01 99 07 82 82',
    },
    {
        country: 'Burkina Faso · Siège',
        city: 'Ouagadougou',
        lines: [
            'Avenue Loudun, Rue 05',
            'Immeuble Coris Bourse',
            '01 BP 6585 Ouagadougou 01',
        ],
        phone: '+226 25 33 14 85',
    },
    {
        country: 'Burkina Faso',
        city: 'Bobo-Dioulasso',
        lines: ['Coris Bank Bobo Prestige'],
        phone: '+226 78 11 81 51',
    },
    {
        country: "Côte d'Ivoire",
        city: 'Abidjan',
        lines: ['Agence CBI-CI Treichville', 'Avenue 16, Rue 38'],
        phone: '+225 27 20 30 75 15',
    },
    {
        country: 'Togo',
        city: 'Lomé',
        lines: [
            'Immeuble Coris Bank Togo',
            'Bvd du 13 Janvier, Quartier Béniglato',
            'BP 4032',
        ],
        phone: '+228 22 20 82 82',
    },
    {
        country: 'Mali',
        city: 'Bamako',
        lines: ['Siège CBI Mali', 'Quartier du Fleuve, Bvd du 22 Octobre'],
        phone: '+223 27 70 59 00',
    },
];

export const PAGES = {
    presentation: {
        title: 'Présentation',
        active: '/presentation',
        crumb: ['Coris Bourse', 'Présentation'],
        headerLabel: 'Notre institution',
        kicker: 'Coris Bourse',
        heading: "Un intermédiaire de référence dans l'Union",
        lead: "Filiale du groupe Coris, Coris Bourse met l'expertise des marchés financiers au service des particuliers, des institutionnels et de la diaspora ouest-africaine.",
        badge: 'SGI agréée par le AMF-UMOA',
        stats: [
            { value: '2010', label: 'Année de création' },
            { value: '5', label: 'Bureaux · Ouaga, Bobo, Abidjan, Lomé, Bamako' },
            { value: '8', label: 'Pays UEMOA couverts' },
        ],
        sections: [
            {
                kicker: 'Notre histoire',
                heading: "Nés d'une conviction. Bâtis pour durer.",
                text: [
                    "En 2010, une question simple a tout changé : et si la bourse n'était plus réservée à quelques-uns ?",
                    "C'est cette conviction qui a donné naissance à Coris Bourse. Nous avons ouvert nos portes avec une ambition claire : rendre le marché financier accessible à tout investisseur, quel que soit son profil, où qu'il se trouve.",
                ],
                quote: '« Investir simplement en bourse, en toute confiance, avec Coris Bourse. »',
            },
            {
                kicker: 'Nos valeurs',
                heading: 'Ce qui nous anime au quotidien',
                values: [
                    { title: 'Excellence', text: 'Amélioration continue.' },
                    { title: 'Accessibilité', text: 'La bourse simple pour tous.' },
                    { title: 'Confiance', text: 'Solidité institutionnelle, transparence.' },
                    { title: 'Innovation', text: 'Solutions modernes et efficientes.' },
                    { title: 'Intégrité', text: 'Respect réglementaire, équipes engagées.' },
                    { title: 'Proximité', text: "À l'écoute, partout où vous êtes." },
                ],
                text: [
                    "Nous sommes votre porte d'entrée sur le marché financier. Derrière chaque investissement, il y a un projet de vie. Derrière chaque levée de fonds, il y a une ambition de développement. Notre rôle est d'être le pont entre ceux qui ont des ressources à faire fructifier et ceux qui ont des projets à financer.",
                ],
            },
            {
                kicker: 'Compte-titres',
                heading: 'Le compte-titres : votre passeport pour le marché financier',
                text: [
                    "Le Compte Titres est la porte d'entrée obligatoire sur le marché financier régional. C'est dans ce compte que vous logez et gérez l'ensemble de vos instruments financiers. Un seul compte pour accéder à tous les marchés de la zone UEMOA.",
                ],
                bullets: [
                    'Actions',
                    'Obligations',
                    'Bons du Trésor',
                    'Obligation Assimilable du Trésor',
                    'OPCVM',
                ],
            },
            {
                kicker: 'Nos bureaux',
                heading: 'Présents là où vous êtes',
                offices: true,
            },
            {
                kicker: 'Partenaires',
                heading: 'Un écosystème de confiance',
                chips: ['BRVM', 'DC/BR', 'AMF-UMOA', 'Groupe Coris', 'Coris Bank'],
            },
            {
                kicker: 'Témoignages',
                heading: 'Ils nous font confiance',
                values: [
                    {
                        title: 'Boukary O. · Diaspora · France',
                        text: "« J'ai pu souscrire à une obligation d'État depuis Paris, sans me déplacer. »",
                    },
                    {
                        title: 'Ramata O. · Particulier · Burkina Faso',
                        text: "« L'ouverture de compte en ligne est d'une simplicité remarquable. Le simulateur m'a aidée à choisir mon profil. »",
                    },
                    {
                        title: 'Agro-Tech SARL · Personne morale · Côte d’Ivoire',
                        text: "« Un accompagnement professionnel et réactif. Notre entreprise gère désormais sa trésorerie en obligations via Coris Bourse. »",
                    },
                ],
            },
        ],
        cta: {
            heading: 'Prêt à investir avec un partenaire de confiance ?',
            text: 'Ouvrez votre compte ou souscrivez à une obligation en quelques minutes, où que vous soyez.',
            actions: [
                ['Devenir client', '/devenir-client', 'red'],
                ['Nous contacter', '/contact', 'ghost'],
            ],
        },
    },

    historique: {
        title: 'Historique',
        active: '/historique',
        crumb: ['Coris Bourse', 'Historique'],
        kicker: 'Coris Bourse',
        heading: 'Historique',
        lead: "Depuis 2010, une croissance continue au service des investisseurs de l'UEMOA.",
        sections: [
            {
                kicker: 'Nos jalons',
                heading: 'Quinze ans de croissance continue',
                text: [
                    "De notre création en 2010 à nos distinctions les plus récentes, chaque étape a renforcé notre ancrage régional et notre exigence de qualité.",
                ],
                timeline: [
                    {
                        year: '2010',
                        text: "Création de Coris Bourse à l'initiative du Groupe Coris. Obtention de l'agrément AMF-UMOA (n° SGI/2010-02) le 3 septembre. Démarrage des activités le 26 octobre.",
                    },
                    {
                        year: '2013',
                        text: "Première SGI de l'UEMOA certifiée ISO 9001:2008 — une étape fondatrice qui ancre l'excellence comme valeur cardinale de Coris Bourse.",
                    },
                    {
                        year: '2014',
                        text: "Ouverture du premier bureau de liaison à Abidjan, Côte d'Ivoire. Début de l'expansion régionale.",
                    },
                    {
                        year: '2015',
                        text: "Ouverture du bureau de Bamako, Mali. Distinction parmi les 100 entreprises les plus dynamiques de l'économie burkinabè.",
                    },
                    {
                        year: '2016',
                        text: "Ouverture du bureau de Lomé, Togo. Coris Bourse est désormais présente dans 3 pays hors Burkina Faso.",
                    },
                    {
                        year: '2016',
                        text: 'Arrangeur et chef de file de l’OPV de Coris Bank International BF.',
                    },
                    {
                        year: '2017',
                        text: "Ouverture de l'agence de Bobo-Dioulasso. Coris Bourse renforce sa présence locale au Burkina Faso.",
                    },
                    {
                        year: '2018',
                        text: "Renouvellement de la certification ISO à la norme 9001:2015, une première dans la zone UEMOA. Prix d'encouragement du Ministère de l'Économie de Côte d'Ivoire. Lauréat du prix d'excellence de l'ABNORM.",
                    },
                    {
                        year: '2022',
                        text: "Désignée Meilleure SGI de l'année aux BRVM Awards. Une reconnaissance de l'ensemble de la profession.",
                    },
                    {
                        year: '2023',
                        text: "Emménagement dans le nouveau siège social, Immeuble Coris Bourse, Avenue Loudun, Rue 05, Ouagadougou. 2ème Prix du Meilleur Contribuable du Réel Normal d'Imposition, catégorie grandes entreprises.",
                    },
                    {
                        year: '2025',
                        text: "Renouvellement de la certification ISO 9001:2015. Coris Bourse confirme son engagement durable envers la qualité de service.",
                    },
                ],
            },
        ],
        cta: {
            heading: 'Prêt à investir avec un partenaire de confiance ?',
            text: 'Ouvrez votre compte ou souscrivez à une opération en quelques minutes, où que vous soyez.',
            actions: [
                ['Devenir client', '/devenir-client', 'red'],
                ['Voir les opérations', '/operations', 'ghost'],
            ],
        },
    },

    'presence-geographique': {
        title: 'Présence géographique',
        active: '/presence-geographique',
        crumb: ['Coris Bourse', 'Présence géographique'],
        kicker: 'Coris Bourse',
        heading: 'Présence géographique',
        lead: 'Nos équipes sont présentes dans cinq villes de la zone UEMOA pour vous accompagner au plus près.',
        sections: [
            {
                kicker: 'Nos bureaux',
                heading: 'Présents là où vous êtes',
                offices: true,
            },
        ],
        cta: {
            heading: 'Prêt à investir avec un partenaire de confiance ?',
            text: 'Ouvrez votre compte ou souscrivez à une opération en quelques minutes, où que vous soyez.',
            actions: [
                ['Devenir client', '/devenir-client', 'red'],
                ['Nous contacter', '/contact', 'ghost'],
            ],
        },
    },

    offres: {
        title: 'Nos offres',
        active: '/offres',
        crumb: ['Nos offres'],
        headerLabel: 'Coris Bourse · SGI agréée AMF-UMOA',
        kicker: 'Nos offres',
        heading: 'Nos offres',
        lead: "Une gamme complète pour les investisseurs particuliers et institutionnels de la zone UEMOA, ainsi que pour les émetteurs qui veulent lever des fonds.",
        stats: [
            { value: '2', label: 'Types de compte titres' },
            { value: '4', label: "Profils d'investissement" },
            { value: '6', label: 'Solutions pour émetteurs' },
        ],
        sections: [
            {
                kicker: 'Nos offres',
                heading: 'Nos principales offres se concentrent sur quatre domaines essentiels',
                text: [
                    "Le Compte Titres est la porte d'entrée obligatoire sur le marché financier régional. Ordinaire ou KIDSBourse, en gestion libre ou sous mandat, il donne accès à toutes les classes d'actifs de la zone UEMOA (actions BRVM, obligations, BAT, OAT et OPCVM) dès 50 000 FCFA.",
                    "Pour les institutionnels et les entreprises, nous conjuguons courtage, conservation d'actifs et gestion de portefeuille avec le niveau d'exigence qu'impose votre gouvernance : allocation stratégique, maîtrise du risque et reporting destiné à vos organes de contrôle et à vos régulateurs.",
                    "En ingénierie financière, nous accompagnons les émetteurs de la structuration au placement : emprunts obligataires, introductions en bourse, augmentations de capital. Nous portons le dossier réglementaire jusqu'au visa AMF-UEMOA, animons le roadshow et assurons le suivi post-émission.",
                    "Enfin, nos outils digitaux mettent le marché dans votre poche. My Coris Bourse pour suivre votre portefeuille et passer vos ordres, BOC by Coris Bourse pour les analyses et le calendrier des émissions, et un chargé de compte dédié joignable sur WhatsApp.",
                ],
                cards: [
                    {
                        kicker: 'Domaine 01',
                        title: 'Investisseurs particuliers',
                        text: 'Ouvrez un Compte Titres et investissez à votre rythme, seul ou accompagné par nos experts.',
                        items: [
                            'Compte Titres Ordinaire (CTO)',
                            'KIDSBourse, compte mineur 0 à 17 ans',
                            'Gestion libre',
                            'Gestion sous mandat (4 profils)',
                            'Approvisionnement Mobile Money',
                        ],
                        href: '/offres/particuliers',
                        link: 'En savoir plus',
                    },
                    {
                        kicker: 'Domaine 02',
                        title: 'Institutionnels & entreprises',
                        text: 'Un accompagnement conforme AMF-UMOA pour vos placements, votre trésorerie et votre reporting.',
                        items: [
                            'Courtage institutionnel',
                            "Conservation d'actifs",
                            'Reporting professionnel',
                            'Research & analyses',
                            'Gestion de portefeuille',
                            'Allocation stratégique',
                        ],
                        href: '/offres/institutionnels',
                        link: 'En savoir plus',
                    },
                    {
                        kicker: 'Domaine 03',
                        title: 'Émetteurs & levée de fonds',
                        text: 'De la structuration au placement, Coris Bourse mobilise les marchés pour vos ambitions.',
                        items: [
                            'Emprunts obligataires',
                            'Introduction en bourse (IPO)',
                            'Augmentation de capital',
                            'Structuration financière',
                            'Roadshow investisseurs',
                            'Communication financière',
                        ],
                        href: '/offres/emetteurs',
                        link: 'En savoir plus',
                    },
                    {
                        kicker: 'Domaine 04',
                        title: 'Services digitaux & supports',
                        text: 'Votre portefeuille, vos marchés, dans votre poche, et un conseiller joignable à tout moment.',
                        items: [
                            'My Coris Bourse, appli mobile',
                            'BOC by Coris Bourse, bulletin d’information',
                            'Chargé de compte dédié',
                            'Assistance rapide via WhatsApp',
                        ],
                        href: '/offres/digital',
                        link: 'Découvrir nos outils',
                    },
                ],
            },
        ],
        cta: {
            heading: 'Prêt à investir avec un partenaire de confiance ?',
            text: 'Ouvrez votre compte ou souscrivez à une opération en quelques minutes, où que vous soyez.',
            actions: [
                ['Devenir client', '/devenir-client', 'red'],
                ['Voir les opérations', '/operations', 'ghost'],
            ],
        },
    },

    'offres-particuliers': {
        title: 'Investisseurs particuliers',
        active: '/offres-particuliers',
        crumb: ['Nos offres', 'Investisseurs particuliers'],
        headerLabel: 'Nos offres · Segment 1',
        kicker: 'Nos offres',
        heading: 'Investisseurs particuliers',
        lead: "La bourse appartient à tous. Que vous souhaitiez faire fructifier votre épargne, préparer l'avenir de votre famille ou investir dans l'économie de l'UEMOA — Coris Bourse vous accompagne à chaque étape.",
        sections: [
            {
                kicker: '1 · Le Compte Titres Coris Bourse',
                heading: 'Votre passeport vers le marché financier de l’UEMOA',
                text: [
                    "Le Compte Titres est la porte d'entrée obligatoire sur le marché financier régional. Un seul compte pour accéder à toutes les classes d'actifs de la zone UEMOA.",
                ],
                chips: [
                    'Actions BRVM',
                    'Obligations',
                    'BAT',
                    'Bons du Trésor',
                    'OAT',
                    'OPCVM',
                ],
                cards: [
                    {
                        title: 'Compte Titres Ordinaire (CTO)',
                        subtitle: 'Tout investisseur majeur, quelle que soit sa nationalité',
                        text: 'Ouvrez un CTO auprès de Coris Bourse et accédez immédiatement aux marchés financiers de la zone UEMOA.',
                        items: [
                            'Diversification — Actions BRVM et titres de créance des États UEMOA',
                            'Patrimoine — Conservation et transmission à vos ayants droits',
                            'Rendement — Dividendes, intérêts et plus-values potentielles',
                            'Liquidité — Profiter de la liquidité du marché BRVM',
                            'Fiscalité — Régime fiscal avantageux pour les investisseurs UEMOA',
                            'Dynamisme — Économie à forte potentialité de croissance',
                        ],
                        note: 'Documents à fournir : 2 photos d’identité récentes de même tirage · Pièce d’identité valide en cours de validité · Justificatif de résidence.',
                    },
                    {
                        title: 'KIDSBourse — Compte Mineur',
                        subtitle: 'Dédié aux enfants de 0 à 17 ans',
                        text: "Ouvert et géré par le représentant légal, remis à l'enfant à ses 18 ans avec l'accompagnement de Coris Bourse.",
                        meta: [
                            ['Âge', '0–17 ans'],
                            ['Transfert', 'à 18 ans'],
                            ['Minimum', '50 000 FCFA'],
                            ['Pays', '8 pays UEMOA'],
                        ],
                        items: [
                            'Capital progressif — Versements réguliers ou ponctuels : le capital grandit avec l’enfant',
                            'Objectif concret — Études, premier projet de vie : chaque versement sert un but précis',
                            'Cadeau durable — Baptême, anniversaire : offrir des titres, c’est offrir un patrimoine',
                            'Sécurité totale — Compte conservé par Coris Bourse, agréée AMF-UEMOA',
                            'Éducation financière — Initier l’enfant à l’investissement et à la valeur de l’épargne',
                            'Transfert à 18 ans — Le compte devient sa propriété avec l’accompagnement de Coris Bourse',
                        ],
                        note: 'Documents à fournir — Représentant légal : 2 photos d’identité récentes, pièce d’identité valide, justificatif de résidence. Mineur titulaire : acte de naissance ou livret de famille, 2 photos d’identité du mineur.',
                    },
                ],
            },
            {
                kicker: '2 · Mode de gestion',
                heading: 'Gérez vous-même ou confiez votre portefeuille à nos experts',
                cards: [
                    {
                        kicker: 'Gestion libre',
                        title: 'Je gère moi-même',
                        quote: '« Votre premier investissement, depuis votre téléphone, en quelques clics. »',
                        text: 'Vous choisissez vos titres, passez vos ordres, suivez votre portefeuille. Coris Bourse exécute, conserve, et reste à vos côtés si besoin.',
                        subtitle: 'Actions BRVM · Obligations · BAT · OAT · OPCVM',
                        itemsTitle: 'Ce que vous obtenez',
                        items: [
                            'Réception et exécution de vos ordres d’achat et de vente',
                            'Conservation sécurisée de vos titres',
                            'Suivi en temps réel via My Coris Bourse',
                            "Conseil ponctuel d'un chargé de compte dédié",
                        ],
                        note: 'Fait pour vous si… Vous êtes passionné de la bourse, d’analyse financière, de chiffre · Vous êtes expert des marchés financiers · Vous souhaitez apprendre en investissant à votre rythme · Vous suivez le marché et voulez décider vous-même.',
                    },
                    {
                        kicker: 'Gestion sous mandat',
                        title: 'Je confie à un expert',
                        quote: "« L'excellence au service du rendement. Nos experts gèrent votre portefeuille avec rigueur et transparence. »",
                        text: "Nos experts gèrent votre portefeuille selon votre profil et vos objectifs. Vous restez informé, sans suivre le marché au quotidien.",
                        subtitle: 'Actions BRVM · Obligations · BAT · OAT · OPCVM',
                        itemsTitle: 'Ce que vous obtenez',
                        items: [
                            'Gestion par nos experts selon votre profil',
                            "Allocation d'actifs et maîtrise du risque",
                            'Reporting régulier et suivi transparent',
                            'Conseiller dédié à vos côtés',
                        ],
                        note: 'Fait pour vous si… Vous souhaitez déléguer à des professionnels · Vous n’avez pas le temps de suivre le marché · Vous voulez optimiser votre patrimoine long terme.',
                    },
                ],
            },
            {
                kicker: 'Profils investisseurs · Gestion sous mandat',
                heading: 'Choisissez le profil qui correspond à vos objectifs et à votre tolérance au risque.',
                cards: [
                    {
                        kicker: 'Profil 1',
                        title: 'Sécuritaire',
                        text: 'Préserver mon capital en toute sérénité.',
                        subtitle: '100% Obligations — BAT · Bons du Trésor · OAT · Obligations d’État · OPCVM monétaires',
                        meta: [
                            ['Risque', 'Très faible · 1/10'],
                            ['Rendement', 'Stable · 2/10'],
                            ['Horizon', '1 à 2 ans'],
                        ],
                    },
                    {
                        kicker: 'Profil 2',
                        title: 'Prudent',
                        text: 'Sécuriser avec légère prise de rendement.',
                        subtitle: '20% Actions / 80% Obligations — BAT · OAT · Obligations d’État · Actions stables BRVM · OPCVM mixtes',
                        meta: [
                            ['Risque', 'Faible · 3/10'],
                            ['Rendement', 'Modéré · 3,5/10'],
                            ['Horizon', '2 à 3 ans'],
                        ],
                    },
                    {
                        kicker: 'Profil 3',
                        title: 'Équilibré',
                        text: 'Rendement et sécurité à parts égales.',
                        subtitle: '50% Actions / 50% Obligations — Actions BRVM · Obligations d’entreprises · OPCVM diversifiés',
                        meta: [
                            ['Risque', 'Modéré · 5/10'],
                            ['Rendement', 'Moyen-haut · 6/10'],
                            ['Horizon', '3 à 5 ans'],
                        ],
                    },
                    {
                        kicker: 'Profil 4',
                        title: 'Dynamique',
                        text: 'Maximiser la croissance de mon capital.',
                        subtitle: '70% Actions / 30% Obligations — Actions croissance BRVM · OPCVM actions · IPO',
                        meta: [
                            ['Risque', 'Élevé · 8/10'],
                            ['Rendement', 'Élevé · 8/10'],
                            ['Horizon', '5 ans et plus'],
                        ],
                    },
                ],
            },
            {
                kicker: '3 · Approvisionnement',
                heading: 'Choisissez la méthode qui vous convient',
                text: [
                    'Une fois votre compte ouvert, approvisionnez-le à tout moment — minimum 50 000 FCFA — selon la méthode qui vous convient.',
                ],
                cards: [
                    {
                        kicker: 'My Coris Bourse',
                        title: 'Application mobile',
                        text: "L'application My Coris Bourse est votre outil central pour approvisionner et gérer votre compte depuis votre smartphone.",
                        itemsTitle: 'Modes de paiement',
                        items: ['Mobile Money — Orange Money, Moov Money, Wave… 24h/24', 'Virement bancaire'],
                    },
                    {
                        kicker: 'Virement direct',
                        title: 'Virement bancaire',
                        text: "Effectuez directement un virement bancaire depuis votre agence ou votre espace en ligne, sans passer par l'application, vers le compte de Coris Bourse.",
                        itemsTitle: 'Toutes banques UEMOA',
                        items: ['Ouvrir mon compte', 'Simuler mon rendement'],
                    },
                ],
            },
        ],
        cta: {
            heading: 'Prêt à investir avec un partenaire de confiance ?',
            text: 'Ouvrez votre compte ou souscrivez à une opération en quelques minutes, où que vous soyez.',
            actions: [
                ['Devenir client', '/devenir-client', 'red'],
                ['Voir les opérations', '/operations', 'ghost'],
            ],
        },
    },

    'offres-institutionnels': {
        title: 'Institutionnels & entreprises',
        active: '/offres-institutionnels',
        crumb: ['Nos offres', 'Institutionnels & entreprises'],
        headerLabel: 'Nos offres · Segment 2',
        kicker: 'Nos offres',
        heading: 'Institutionnels & entreprises',
        lead: "Votre partenaire de référence sur le marché financier régional. Coris Bourse accompagne les investisseurs institutionnels dans la gestion et l'optimisation de leurs placements avec le niveau d'exigence, la conformité réglementaire et le reporting que votre structure requiert.",
        chips: [
            'Banques & microfinance',
            "Compagnies d'assurance",
            'Caisses de retraite',
            'OPCVM & fonds',
            'Holdings & grandes entreprises',
        ],
        sections: [
            {
                kicker: 'Gestion institutionnelle',
                heading: 'Deux approches selon votre organisation',
                text: [
                    "Que votre équipe pilote les investissements en interne ou que vous souhaitiez déléguer à nos experts, Coris Bourse s'adapte à votre gouvernance et vos obligations réglementaires.",
                ],
                cards: [
                    {
                        kicker: 'Gestion libre',
                        title: 'CT Institutionnel — Pilotage interne',
                        quote: '« Votre structure pilote, Coris Bourse exécute. »',
                        text: "Votre équipe passe les ordres et définit l'allocation. Coris Bourse garantit l'exécution, la conservation et la conformité réglementaire.",
                        subtitle: 'Actions BRVM · Obligations · BAT · OAT · OPCVM',
                        itemsTitle: 'Ce que vous obtenez',
                        items: [
                            "Exécution professionnelle de vos ordres d'achat et de vente",
                            'Conservation sécurisée et ségrégée de vos titres',
                            'Reporting digital des positions et des performances',
                            'Chargé de compte institutionnel dédié',
                        ],
                        note: 'Idéal si… Votre structure dispose d’une équipe de gestion en interne · Vous souhaitez conserver la pleine maîtrise de l’allocation.',
                    },
                    {
                        kicker: 'Gestion sous mandat',
                        title: 'CT Institutionnel — Mandat confié',
                        quote: "« L'expertise Coris Bourse au service de vos objectifs institutionnels. »",
                        text: 'Coris Bourse gère lintégralité de vos actifs selon vos objectifs de rendement, vos contraintes réglementaires et votre appétit au risque.',
                        subtitle: 'Actions BRVM · Obligations · BAT · OAT · OPCVM',
                        itemsTitle: 'Ce que vous obtenez',
                        items: [
                            'Allocation stratégique selon votre politique de placement',
                            'Maîtrise du risque et diversification pilotée par nos experts',
                            'Reporting trimestriel pour vos organes de contrôle',
                            'Conseiller de référence et réunions de suivi régulières',
                        ],
                        note: 'Idéal si… Vous souhaitez déléguer à des professionnels agréés AMF-UEMOA · Vous devez justifier vos placements auprès de régulateurs UEMOA.',
                    },
                ],
            },
            {
                kicker: 'Offre institutionnelle',
                heading: 'Des services pensés pour les professionnels',
                text: ["Un accompagnement complet de l'exécution à la stratégie, avec le niveau d'exigence que requiert votre structure."],
                cards: [
                    {
                        title: 'Courtage institutionnel',
                        text: 'Exécution professionnelle de vos opérations de marché sur la BRVM et le marché primaire UEMOA',
                    },
                    {
                        title: "Conservation d'actifs",
                        text: 'Tenue de compte-conservation sécurisée et ségrégée de vos titres, conforme AMF-UEMOA',
                    },
                    {
                        title: 'Reporting professionnel',
                        text: 'Tableaux de bord digitaux des positions, performances et mouvements pour vos organes de gouvernance',
                    },
                    {
                        title: 'Research & analyses',
                        text: 'Veille marché, notes de recherche et informations financières dédiées à votre structure',
                    },
                    {
                        title: 'Gestion de portefeuille',
                        text: 'Allocation d’actifs adaptée à vos objectifs et contraintes réglementaires (mode mandat)',
                    },
                    {
                        title: 'Allocation stratégique',
                        text: 'Optimisation des placements, maîtrise du risque et diversification multi-actifs (mode mandat)',
                    },
                ],
            },
            {
                kicker: 'Pourquoi investir via Coris Bourse ?',
                heading: 'Les avantages de la bourse pour votre structure',
                text: [
                    "Des placements performants, conformes et transparents — adaptés aux contraintes spécifiques des investisseurs institutionnels de l'espace UEMOA.",
                ],
                cards: [
                    { kicker: '1', title: 'Optimisation du rendement', text: 'Rendements plus attractifs que les dépôts bancaires' },
                    { kicker: '2', title: 'Diversification', text: 'Répartition sur plusieurs classes d’actifs pour réduire l’exposition au risque global' },
                    { kicker: '3', title: 'Conformité réglementaire', text: 'Placements éligibles aux exigences UEMOA pour assurances, caisses de retraite et banques' },
                    { kicker: '4', title: 'Gestion de trésorerie', text: 'Placer les excédents sur des BAT tout en maintenant la liquidité nécessaire' },
                    { kicker: '5', title: 'Valorisation des réserves', text: 'Faire travailler les réserves statutaires sur des supports régulés et performants' },
                    { kicker: '6', title: 'Reporting & gouvernance', text: 'Tableaux de bord et état des positions pour vos organes de contrôle' },
                ],
            },
            {
                kicker: 'Coris Bourse · Institutionnels',
                heading: "Une expertise reconnue dans l'espace UEMOA",
                bullets: [
                    'Agréée AMF-UEMOA — placements éligibles aux contraintes réglementaires (assurances, retraites, caisses)',
                    'Présence dans 8 pays de la zone UEMOA pour une couverture régionale complète',
                    'Reporting sur mesure pour vos organes de gouvernance et vos régulateurs',
                    'Accès aux marchés primaire et secondaire : BRVM, obligations d’État et BAT',
                ],
                stats: [
                    { value: '8', label: 'pays UEMOA' },
                    { value: '100%', label: 'Conforme AMF' },
                    { value: '3', label: 'modes reporting' },
                ],
            },
            {
                kicker: 'Ouverture de compte institutionnel',
                heading: 'Documents requis à l’ouverture',
                text: [
                    'Préparez ces éléments avant de contacter notre équipe. Votre conseiller institutionnel dédié vous accompagnera à chaque étape de l’ouverture.',
                ],
                cards: [
                    {
                        title: 'Entreprise individuelle',
                        items: [
                            "Pièce d'identification valide du titulaire",
                            'Copie du RCCM de l’entreprise (extrait si > 3 mois)',
                            "Copie du N° IFU",
                            "Justificatif d'adresse au nom du titulaire",
                            "2 photos d'identité du titulaire",
                            'Convention de compte + Spécimen de signatures',
                        ],
                    },
                    {
                        title: 'Société (SARL, SA, etc.)',
                        items: [
                            'Pièce d’identification valide du (des) signataire(s)',
                            'Copie du RCCM de la société (extrait si > 3 mois)',
                            'Copie du N° IFU de la société',
                            'Copie des statuts de la société',
                            '2 photos d’identité de chaque signataire habilité',
                            "Justificatif d'adresse au nom de la société",
                            'Lettre de pouvoir de signature au gérant, DG ou tout tiers',
                            'Convention de compte + Spécimen de signatures',
                        ],
                    },
                ],
            },
        ],
        cta: {
            heading: 'Prêt à investir avec un partenaire de confiance ?',
            text: 'Ouvrez votre compte ou souscrivez à une opération en quelques minutes, où que vous soyez.',
            actions: [
                ['Contacter un conseiller institutionnel', '/contact', 'red'],
                ['Simuler un rendement', '/devenir-client', 'ghost'],
            ],
        },
    },

    'offres-emetteurs': {
        title: 'Émetteurs & levée de fonds',
        active: '/offres-emetteurs',
        crumb: ['Nos offres', 'Émetteurs & levée de fonds'],
        headerLabel: 'Nos offres · Segment 3',
        kicker: 'Nos offres',
        heading: 'Émetteurs & levée de fonds',
        lead: 'De la structuration au placement : Coris Bourse mobilise les marchés pour vos ambitions. Nous vous accompagnons à chaque étape, de la structuration à la commercialisation des titres auprès des investisseurs de la zone UEMOA.',
        sections: [
            {
                kicker: 'Notre processus',
                heading: '6 étapes pour réussir votre levée de fonds',
                text: ["Un accompagnement complet, de l'analyse initiale au suivi post-émission."],
                cards: [
                    { kicker: 'Étape 1', title: 'Analyse du projet & diagnostic financier', text: 'Évaluation de la faisabilité et identification du meilleur instrument (obligation, action, sukuk…).' },
                    { kicker: 'Étape 2', title: "Structuration de l'opération", text: 'Définition des conditions : montant, taux, maturité, garanties. Rédaction des documents légaux.' },
                    { kicker: 'Étape 3', title: 'Obtention des agréments & visas AMF-UEMOA', text: 'Dépôt et suivi du dossier réglementaire. Coris Bourse assure la conformité à chaque étape.' },
                    { kicker: 'Étape 4', title: 'Roadshow & placement auprès des investisseurs', text: "Organisation des rencontres, book building et promotion sur l'ensemble de la zone UEMOA." },
                    { kicker: 'Étape 5', title: 'Clôture & remise des fonds', text: 'Collecte des souscriptions, allocation des titres, remise des fonds et publication des résultats.' },
                    { kicker: 'Étape 6', title: 'Suivi post-émission & communication financière', text: 'Service aux porteurs, tenue des registres et communication régulière auprès du marché.' },
                ],
            },
            {
                kicker: 'Pourquoi Coris Bourse ?',
                heading: 'Un partenaire de confiance pour votre levée de fonds',
                bullets: [
                    'Agréée AMF-UEMOA, garant de la conformité réglementaire',
                    "Réseau d'investisseurs institutionnels et particuliers dans toute la zone UEMOA",
                    'Expertise reconnue en structuration obligataire et en IPO',
                    'Accompagnement de bout en bout : structuration, visa, placement et suivi',
                ],
                action: ['Déposer un projet', '/contact'],
            },
            {
                kicker: 'Nos solutions',
                heading: "L'offre d'instruments adaptés à votre projet",
                cards: [
                    { title: 'Emprunts obligataires', subtitle: 'Mobilisation de ressources sur le marché de la dette', text: 'Obligations classiques, diaspora, sukuk ijara. Durée 2 à 10 ans, taux fixe ou variable.' },
                    { title: 'Introduction en bourse (IPO)', subtitle: 'Ouverture de votre capital au marché BRVM', text: "Financement pérenne, valorisation de l'entreprise et notoriété régionale." },
                    { title: 'Augmentation de capital', subtitle: 'Renforcement de vos fonds propres', text: "DPS, appel public à l'épargne ou placement privé auprès d'investisseurs qualifiés." },
                    { title: 'Structuration financière', subtitle: 'Ingénierie financière et conseil stratégique', text: 'Montage des opérations complexes, optimisation de la structure de capital.' },
                    { title: 'Roadshow investisseurs', subtitle: 'Promotion et placement de vos émissions', text: 'Book building, animation des rencontres, syndication avec les SGI UEMOA.' },
                    { title: 'Communication financière', subtitle: "Valorisation de l'opération auprès du marché", text: 'Mémorandum, supports de présentation, relations investisseurs et couverture médiatique.' },
                ],
            },
        ],
        cta: {
            heading: 'Prêt à investir avec un partenaire de confiance ?',
            text: 'Ouvrez votre compte ou souscrivez à une opération en quelques minutes, où que vous soyez.',
            actions: [
                ['Devenir client', '/devenir-client', 'red'],
                ['Voir les opérations', '/operations', 'ghost'],
            ],
        },
    },

    'offres-digital': {
        title: 'Services digitaux & supports',
        active: '/offres-digital',
        crumb: ['Nos offres', 'Services digitaux & supports'],
        headerLabel: 'Nos offres · Segment 4',
        kicker: 'Nos offres',
        heading: 'Services digitaux & supports',
        lead: 'Votre portefeuille, vos marchés, dans votre poche. Au-delà du Compte Titres, Coris Bourse met à votre disposition des outils digitaux et un service client disponible pour investir avec toujours plus de simplicité et de confiance.',
        sections: [
            {
                kicker: 'Outils digitaux',
                heading: 'Vos outils pour investir partout, à tout moment',
                cards: [
                    {
                        kicker: 'My Coris Bourse',
                        title: 'Votre portail investisseur',
                        text: 'Consultez votre portefeuille, passez vos ordres et approvisionnez votre compte depuis votre téléphone, à tout moment.',
                        items: [
                            'Suivi de portefeuille en temps réel',
                            "Passage d'ordres simplifié",
                            'Approvisionnement Mobile Money',
                            'Historique et relevés de compte',
                        ],
                        action: ['Télécharger l’application', '/devenir-client'],
                    },
                    {
                        kicker: 'BOC by Coris Bourse',
                        title: 'Votre bulletin dinformation',
                        text: 'Analyses de marché, flash actualités et newsletter pour investir informé. Coris Bourse vous tient au courant des mouvements de la BRVM et de la zone UEMOA.',
                        items: [
                            'Analyses de marché hebdomadaires',
                            'Flash actualités en temps réel',
                            'Newsletter investisseurs',
                            'Calendrier des émissions UEMOA',
                        ],
                        action: ['Voir les actualités', '/actualites'],
                    },
                ],
            },
            {
                kicker: 'Service client',
                heading: 'Un accompagnement humain à chaque étape',
                cards: [
                    {
                        title: 'Chargé de compte dédié',
                        text: 'Un conseiller à votre écoute et à vos côtés, qui vous accompagne personnellement à chaque étape de votre parcours d’investissement.',
                    },
                    {
                        title: 'Assistance rapide via WhatsApp',
                        text: 'Posez vos questions, suivez vos opérations et obtenez une réponse rapide directement sur WhatsApp, sans attente.',
                    },
                ],
            },
        ],
        cta: {
            heading: 'Prêt à investir avec un partenaire de confiance ?',
            text: 'Ouvrez votre compte ou souscrivez à une opération en quelques minutes, où que vous soyez.',
            actions: [
                ['Devenir client', '/devenir-client', 'red'],
                ['Voir les opérations', '/operations', 'ghost'],
            ],
        },
    },

    'mentions-legales': {
        title: 'Mentions légales',
        active: '/mentions-legales',
        crumb: ['Mentions légales'],
        headerLabel: 'Informations légales',
        kicker: 'Informations légales',
        heading: 'Mentions légales',
        lead: "Informations sur l'éditeur et l'hébergeur du site coris-bourse.com.",
        updated: '30 octobre 2026',
        sections: [
            {
                kicker: 'Article 1',
                heading: 'Éditeur du site',
                fields: [
                    ['Dénomination', 'Coris Bourse S.A.'],
                    ['Forme juridique et capital', "Société Anonyme avec Conseil d'Administration au capital social de 2 000 000 000 F CFA"],
                    ['Immatriculation', 'RCCM : BF-OUA-01-2023-M-15458 · IFU N° 00024749 E'],
                    ['Agrément', "Société de gestion et d'intermédiation agréée par l'AMF-UMOA (anciennement CREPMF) sous le n° SGI/2010-02"],
                    ['Siège social', 'Immeuble Coris Bourse S.A., Avenue Loudun, Rue 05, Secteur 04, 01 BP 6585 Ouagadougou 01, Burkina Faso'],
                    ['Contact', 'Tél. : +226 25 33 14 85 · Email : corisbourse@coris-bourse.com'],
                ],
            },
            {
                kicker: 'Article 2',
                heading: 'Directeur de la publication',
                fields: [
                    ['Nom et fonction', 'Monsieur Fancho Hermann TRAORE, Directeur Général'],
                ],
            },
            {
                kicker: 'Article 3',
                heading: 'Hébergement',
                fields: [
                    ['Hébergeur', 'Services Informatiques de Coris Bourse'],
                    ['Adresse et contact', 'Tél. : +226 25 33 14 85 · Email : corisbourse@coris-bourse.com'],
                ],
            },
            {
                kicker: 'Article 4',
                heading: 'Propriété intellectuelle',
                text: [
                    "Les textes, images, logos, vidéos et autres éléments de ce site sont protégés par le droit de la propriété intellectuelle et appartiennent à Coris Bourse ou à des tiers qui l'ont autorisée à les utiliser. Toute reproduction ou réutilisation, totale ou partielle, sans autorisation écrite préalable est interdite.",
                ],
            },
            {
                kicker: 'Article 5',
                heading: 'Informations financières et risques',
                text: [
                    'Les informations publiées sur ce site, notamment les cours, les simulations et les analyses, sont fournies à titre indicatif. Elles ne constituent ni un conseil en investissement ni une recommandation personnalisée.',
                    "Tout investissement en valeurs mobilières comporte des risques, y compris celui d'une perte en capital. Les performances passées ne préjugent pas des performances futures.",
                ],
            },
            {
                kicker: 'Article 6',
                heading: 'Responsabilité et liens externes',
                text: [
                    "Coris Bourse s'efforce de maintenir ce site exact et accessible, sans pouvoir garantir l'absence d'erreur ou d'interruption. Elle n'est pas responsable du contenu des sites tiers vers lesquels ce site renvoie.",
                ],
            },
            {
                kicker: 'Article 7',
                heading: 'Données personnelles et cookies',
                text: [
                    'Le traitement de vos données personnelles, vos droits et les traceurs utilisés sont décrits dans la politique de confidentialité, accessible depuis le pied de page de ce site.',
                ],
                action: ['Lire la politique de confidentialité', '/confidentialite'],
            },
            {
                kicker: 'Article 8',
                heading: 'Droit applicable',
                text: ['Les présentes mentions légales sont soumises au droit burkinabè.'],
            },
        ],
    },

    confidentialite: {
        title: 'Politique de confidentialité',
        active: '/confidentialite',
        crumb: ['Politique de confidentialité'],
        headerLabel: 'Informations légales',
        kicker: 'Informations légales',
        heading: 'Politique de confidentialité',
        lead: 'Comment Coris Bourse collecte, utilise et protège les données personnelles de ses visiteurs, prospects et clients.',
        updated: '24 octobre 2026',
        sections: [
            {
                kicker: 'Sommaire',
                heading: 'Les 13 sections de cette politique',
                bullets: [
                    'Qui sommes-nous ?',
                    'Cadre juridique',
                    'Données que nous collectons',
                    'Pourquoi utilisons-nous vos données ?',
                    'Qui peut accéder à vos données ?',
                    'Où sont traitées vos données ?',
                    "Mesure d'audience et stockage dans votre navigateur",
                    'Combien de temps conservons-nous vos données ?',
                    'Comment protégeons-nous vos données ?',
                    'Comptes ouverts pour un enfant mineur',
                    'Vos droits',
                    'Nous contacter',
                    'Modifications de cette politique',
                ],
            },
            {
                kicker: 'Section 1',
                heading: 'Qui sommes-nous ?',
                text: [
                    "Le responsable du traitement de vos données personnelles est Coris Bourse, société de gestion et d'intermédiation (SGI) agréée par l'Autorité des Marchés Financiers de l'UMOA (AMF-UMOA) sous le n° SGI/2010-02, dont le siège est situé Avenue Loudun, Rue 05, Immeuble Coris Bourse, 01 BP 6585 Ouagadougou 01, Burkina Faso.",
                    "Cette politique s'applique au site coris-bourse.com, à l'espace client et aux démarches réalisées en ligne (ouverture de compte, souscriptions, ordres, demandes de service, contact et réclamations).",
                ],
            },
            {
                kicker: 'Section 2',
                heading: 'Cadre juridique',
                text: [
                    "Nous traitons vos données dans le respect de la loi n° 001-2021/AN du 30 mars 2021 portant protection des personnes à l'égard du traitement des données à caractère personnel au Burkina Faso, sous le contrôle de la Commission de l'Informatique et des Libertés (CIL), ainsi que des législations équivalentes des autres pays de l'UEMOA où nous intervenons.",
                    "En tant qu'intermédiaire financier, nous sommes également soumis à la réglementation du marché financier régional de l'UMOA et à la législation relative à la lutte contre le blanchiment de capitaux et le financement du terrorisme (LBC/FT), qui nous imposent de vérifier l'identité de nos clients et de conserver certaines informations.",
                ],
            },
            {
                kicker: 'Section 3',
                heading: 'Données que nous collectons',
                text: ['Nous ne collectons que les données nécessaires à chaque démarche :'],
                fields: [
                    ['Ouverture de compte (KYC)', "Identité, filiation, coordonnées, pièce d'identité, photo d'identité et selfie, spécimen de signature, situation professionnelle, revenus et origine des fonds, statut de personne politiquement exposée, parties liées ; le cas échéant, données du représentant légal (compte mineur), du mandataire, et pour une personne morale, des dirigeants et bénéficiaires effectifs."],
                    ['Souscriptions (actions, obligations)', 'Identité, numéro de compte-titres, catégorie d’investisseur, montants et quantités, justificatifs de paiement, signature du bulletin.'],
                    ['Espace client et opérations', 'Adresse email et numéro de téléphone de connexion, codes de vérification à usage unique, ordres de bourse, demandes de service, approvisionnements et documents associés, journal des connexions.'],
                    ['Contact et réclamations', 'Nom, coordonnées, numéro de compte si vous l’indiquez, contenu de votre message et pièces jointes.'],
                    ['Navigation sur le site', "Statistiques de fréquentation sans cookie, avec une empreinte anonyme renouvelée chaque mois ; l'adresse IP n'est pas enregistrée (voir la section « Mesure d'audience et stockage dans votre navigateur »)."],
                ],
            },
            {
                kicker: 'Section 4',
                heading: 'Pourquoi utilisons-nous vos données ?',
                fields: [
                    ['Exécuter nos services', 'Ouvrir et tenir votre compte-titres, traiter vos souscriptions, ordres et demandes, vous informer de leur avancement. Base légale : exécution du contrat ou de mesures précontractuelles.'],
                    ['Respecter nos obligations', 'Vérifier votre identité (KYC), lutter contre le blanchiment de capitaux et le financement du terrorisme, répondre aux autorités de régulation, de contrôle et fiscales. Base légale : obligation légale.'],
                    ['Sécuriser et améliorer le site', 'Prévenir la fraude et les abus, protéger les accès, mesurer la fréquentation de façon anonyme pour améliorer nos parcours. Base légale : intérêt légitime de Coris Bourse.'],
                    ['Vous informer', "Vous adresser nos lettres d'information et actualités si vous vous y êtes inscrit. Base légale : votre consentement, que vous pouvez retirer à tout moment."],
                ],
            },
            {
                kicker: 'Section 5',
                heading: 'Qui peut accéder à vos données ?',
                text: ['Vos données sont accessibles uniquement aux personnes qui en ont besoin pour traiter votre dossier :'],
                bullets: [
                    "les collaborateurs habilités de Coris Bourse, selon leur fonction et avec des droits d'accès individuels ;",
                    "les acteurs du marché financier régional intervenant dans l'exécution de vos opérations (bourse régionale, dépositaire central, émetteurs et arrangeurs pour les souscriptions) ;",
                    'les autorités de régulation, de contrôle, judiciaires ou fiscales, lorsque la loi l’exige ;',
                    "nos prestataires techniques (hébergement, envoi d'emails et de SMS), liés par contrat et tenus à la confidentialité.",
                ],
                quote: 'Nous ne vendons jamais vos données.',
            },
            {
                kicker: 'Section 6',
                heading: 'Où sont traitées vos données ?',
                text: [
                    "Vos données sont hébergées sur des serveurs contrôlés par Coris Bourse. Elles peuvent être consultées par nos bureaux situés dans d'autres pays de l'UEMOA (Côte d'Ivoire, Mali, Togo) lorsque votre dossier y est suivi, dans le respect des mêmes règles de confidentialité et de sécurité.",
                ],
            },
            {
                kicker: 'Section 7',
                heading: "Mesure d'audience et stockage dans votre navigateur",
                text: [
                    "Pour comprendre la fréquentation du site et améliorer nos parcours en ligne, nous mesurons l'audience avec Umami, un outil hébergé sur les serveurs de Coris Bourse. Aucune donnée de mesure n'est transmise à un tiers.",
                    "Cette mesure ne dépose aucun cookie et n'enregistre rien dans votre navigateur. Votre adresse IP n'est jamais enregistrée : elle sert seulement à estimer votre pays et votre ville, puis à calculer une empreinte anonyme de visite, renouvelée chaque mois, qui permet de compter les visiteurs sans les identifier. Nous mesurons les pages consultées, la provenance des visites (moteur de recherche, réseau social, lien), le type d'appareil, la langue et les étapes franchies dans les formulaires en ligne.",
                ],
                bullets: [
                    'votre espace client et vos opérations ne sont jamais mesurés ;',
                    "le contenu de ce que vous saisissez dans les formulaires (identité, montants, numéro de compte-titres, coordonnées, messages) n'est jamais transmis ;",
                    'les références de dossier et les liens personnels que nous vous envoyons sont retirés avant toute mesure ;',
                    'les données de visite sont supprimées automatiquement après 13 mois ; rien n’est conservé au-delà.',
                ],
                textAfter: [
                    "Le site ne dépose aucun cookie. Il utilise le stockage de session de votre navigateur, effacé à la fermeture de l'onglet, uniquement pour maintenir votre connexion à l'espace client, reprendre un formulaire d'ouverture de compte en cours ou rattacher une souscription à votre compte. Le stockage local n'est utilisé que pour mémoriser votre opposition à la mesure d'audience, si vous l'exprimez.",
                    'Le réglage « Ne pas suivre » (Do Not Track) de votre navigateur est également respecté.',
                ],
            },
            {
                kicker: 'Section 8',
                heading: 'Combien de temps conservons-nous vos données ?',
                fields: [
                    ['Dossier client et opérations', "Pendant toute la relation, puis 10 ans après sa fin ou après l'exécution de l'opération, conformément aux obligations de lutte contre le blanchiment."],
                    ["Demande d'ouverture de compte non aboutie", 'Le temps nécessaire au traitement de la demande, puis la durée imposée par nos obligations légales.'],
                    ['Contact et réclamations', 'Le temps du traitement de votre demande, puis la durée nécessaire au suivi des réclamations et à la défense de nos droits.'],
                    ['Codes de vérification', "Quelques minutes, jusqu'à leur expiration."],
                    ["Mesure d'audience", '13 mois, puis suppression automatique.'],
                ],
            },
            {
                kicker: 'Section 9',
                heading: 'Comment protégeons-nous vos données ?',
                bullets: [
                    'échanges chiffrés entre votre navigateur et nos serveurs ;',
                    'chiffrement des données les plus sensibles dans nos bases ;',
                    'documents stockés dans un espace privé, consultables uniquement par des liens temporaires, et analysés contre les virus dès leur dépôt ;',
                    "connexion à l'espace client par code à usage unique, sans mot de passe stocké ;",
                    'accès des collaborateurs limité selon leur fonction, protégé par une double authentification et tracé dans un journal d’audit.',
                ],
            },
            {
                kicker: 'Section 10',
                heading: 'Comptes ouverts pour un enfant mineur',
                text: [
                    "Le compte d'un enfant mineur est ouvert et géré par son représentant légal, qui fournit les informations et pièces nécessaires et exerce les droits décrits ci-dessous pour le compte de l'enfant.",
                ],
            },
            {
                kicker: 'Section 11',
                heading: 'Vos droits',
                text: ['Vous disposez des droits suivants sur vos données :'],
                bullets: [
                    "droit d'accès : savoir quelles données nous détenons sur vous ;",
                    'droit de rectification : faire corriger des données inexactes ou incomplètes ;',
                    "droit d'opposition : vous opposer à certains traitements, notamment la mesure d'audience et l'envoi de lettres d'information ;",
                    "droit à l'effacement : demander la suppression de vos données lorsqu'aucune obligation légale ne nous impose de les conserver.",
                ],
                textAfter: [
                    'Pour les exercer, écrivez-nous à l’adresse indiquée ci-dessous en joignant une copie de votre pièce d’identité. Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir la Commission de l’Informatique et des Libertés (CIL) du Burkina Faso ou l’autorité de protection des données de votre pays.',
                ],
            },
            {
                kicker: 'Section 12',
                heading: 'Nous contacter',
                text: [
                    'Pour toute question sur cette politique ou sur vos données : corisbourse@coris-bourse.com (objet « Données personnelles »), ou par courrier à Coris Bourse, Avenue Loudun, Rue 05, Immeuble Coris Bourse, 01 BP 6585 Ouagadougou 01, Burkina Faso. Téléphone : +226 25 33 14 85.',
                ],
                action: ['Nous contacter', '/contact'],
            },
            {
                kicker: 'Section 13',
                heading: 'Modifications de cette politique',
                text: [
                    "Nous pouvons faire évoluer cette politique, notamment en cas de nouveau service ou d'évolution de la réglementation. La date de dernière mise à jour figure en haut de cette page.",
                ],
            },
        ],
    },
};
