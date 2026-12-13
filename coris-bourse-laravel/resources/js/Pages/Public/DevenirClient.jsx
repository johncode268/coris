import { Link } from '@inertiajs/react';
import PublicLayout from '../../Layouts/PublicLayout';
import { ArrowRight, Check, ShieldCheck } from '../../Components/Icons';
import { kicker, linkArrow, sub, title as titleCls, wrap } from '../../lib/ui';

const STEPS = [
    {
        step: '1',
        title: 'Créez votre compte en ligne',
        text: 'Renseignez vos informations personnelles et choisissez votre profil d’investisseur. L’ouverture se fait entièrement en ligne, où que vous soyez.',
    },
    {
        step: '2',
        title: 'Transmettez vos documents',
        text: "2 photos d'identité récentes de même tirage, pièce d'identité valide et justificatif de résidence. Un conseiller vérifie votre dossier.",
    },
    {
        step: '3',
        title: 'Activez et approvisionnez',
        text: 'Activez votre compte puis approvisionnez-le dès 50 000 FCFA par Mobile Money ou virement bancaire, depuis l’UEMOA ou l’étranger.',
    },
    {
        step: '4',
        title: 'Investissez sur la BRVM',
        text: 'Actions BRVM, obligations, BAT, OAT et OPCVM : souscrivez à une opération en cours ou constituez votre portefeuille en quelques clics.',
    },
];

const DOCUMENTS = [
    '2 photos d’identité récentes de même tirage',
    'Pièce d’identité valide en cours de validité',
    'Justificatif de résidence',
];

/*
 * « Devenir client » : parcours d’ouverture de compte-titres (formulaire
 * d’ouverture fourni par coris-bourse.com/produits-services/devenir-client,
 * ici prolongé par l’inscription React existante).
 */
export default function DevenirClient({ market = {} }) {
    return (
        <PublicLayout title="Devenir client — Coris Bourse" active="/devenir-client" market={market}>
            {/* -------------------------------------------------------- Hero */}
            <section className="relative isolate overflow-hidden bg-coris-blue-dd text-white">
                <span className="pointer-events-none absolute -right-[130px] -top-[130px] h-[440px] w-[440px] rounded-full border-[1.5px] border-white/[0.07]" />

                <div className={`${wrap} relative z-10 py-12 sm:py-16`}>
                    <nav aria-label="Fil d’Ariane" className="text-[13px] text-[#9ec3f4]">
                        <a href="/" className="transition hover:text-white">
                            Accueil
                        </a>
                        <span>
                            {' › '}
                            <span className="text-white/70">Devenir client</span>
                        </span>
                    </nav>

                    <span className={`${kicker} mt-6 inline-block text-[#9ec3f4]`}>
                        Ouverture de compte
                    </span>
                    <h1 className="mt-3 font-head text-[32px] font-bold leading-[1.1] sm:text-[44px]">
                        Devenir client de Coris Bourse
                    </h1>
                    <p className="mt-4 max-w-3xl text-[16.5px] leading-relaxed text-[#bcd0ec]">
                        Ouvrez votre compte-titres en ligne et accédez au marché financier
                        régional de l’UEMOA : actions BRVM, obligations, BAT, OAT et OPCVM, dès
                        50 000 FCFA.
                    </p>

                    <div className="mt-8 flex flex-wrap gap-3">
                        <Link
                            href="/register"
                            className="inline-flex items-center gap-2 rounded-lg bg-coris-red px-6 py-3 text-[15.5px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f] hover:shadow-coris-red"
                        >
                            Commencer mon inscription
                            <ArrowRight className="h-4 w-4" />
                        </Link>
                        <Link
                            href="/contact"
                            className="inline-flex items-center gap-2 rounded-lg bg-white px-6 py-3 text-[15.5px] font-bold text-coris-blue transition hover:-translate-y-px hover:shadow-coris-md"
                        >
                            Parler à un conseiller
                        </Link>
                    </div>

                    <div className="mt-8 flex flex-wrap items-center gap-5 text-[13.5px] text-[#bcd0ec]">
                        <span className="inline-flex items-center gap-2">
                            <ShieldCheck className="h-4 w-4" />
                            SGI agréée AMF-UMOA
                        </span>
                        <span className="inline-flex items-center gap-2">
                            <Check className="h-4 w-4" />
                            Ouverture 100% en ligne
                        </span>
                        <span className="inline-flex items-center gap-2">
                            <Check className="h-4 w-4" />
                            8 pays UEMOA couverts
                        </span>
                    </div>
                </div>
            </section>

            {/* ------------------------------------------------------- Étapes */}
            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="max-w-3xl">
                        <span className={kicker}>Parcours client</span>
                        <h2 className={titleCls}>Votre compte-titres en 4 étapes</h2>
                        <p className={sub}>
                            Un accompagnement humain à chaque étape : vos conseillers vous
                            répondent depuis Ouagadougou, Bobo-Dioulasso, Abidjan, Lomé et Bamako.
                        </p>
                    </div>

                    <div className="mt-9 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        {STEPS.map((item) => (
                            <div
                                key={item.step}
                                className="rounded-2xl border border-coris-line bg-white p-6 shadow-coris-sm transition hover:-translate-y-0.5 hover:shadow-coris-md"
                            >
                                <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-coris-red font-head text-[18px] font-bold text-white">
                                    {item.step}
                                </div>
                                <h3 className="mt-4 font-head text-[17.5px] font-bold leading-snug text-coris-ink">
                                    {item.title}
                                </h3>
                                <p className="mt-2 text-[14.5px] leading-relaxed text-coris-muted">
                                    {item.text}
                                </p>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {/* ---------------------------------------------------- Documents */}
            <section className="border-y border-coris-line bg-coris-bg py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="grid gap-8 lg:grid-cols-2">
                        <div className="rounded-2xl border border-coris-line bg-white p-7 shadow-coris-sm">
                            <span className={kicker}>Documents à fournir</span>
                            <h3 className="mt-2 font-head text-[22px] font-bold text-coris-ink">
                                Compte Titres Ordinaire (CTO)
                            </h3>
                            <ul className="mt-5 space-y-3">
                                {DOCUMENTS.map((document) => (
                                    <li
                                        key={document}
                                        className="flex items-start gap-2.5 text-[15px] leading-relaxed text-coris-muted"
                                    >
                                        <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#eaf1fc] text-coris-blue">
                                            <Check className="h-3.5 w-3.5" />
                                        </span>
                                        {document}
                                    </li>
                                ))}
                            </ul>
                            <a href="/offres/particuliers" className={`${linkArrow} mt-6 inline-flex`}>
                                Voir le Compte Titres Ordinaire
                                <ArrowRight className="h-4 w-4" />
                            </a>
                        </div>

                        <div className="rounded-2xl border border-coris-line bg-white p-7 shadow-coris-sm">
                            <span className={kicker}>Vous êtes un professionnel ?</span>
                            <h3 className="mt-2 font-head text-[22px] font-bold text-coris-ink">
                                Institutionnels, émetteurs & diaspora
                            </h3>
                            <p className="mt-3 text-[15px] leading-relaxed text-coris-muted">
                                Ouverture de compte institutionnel, ingénierie financière et
                                souscription à distance : nos équipes vous accompagnent avec le
                                niveau d’exigence de votre gouvernance.
                            </p>
                            <div className="mt-5 flex flex-col gap-3">
                                <a
                                    href="/offres/institutionnels"
                                    className="inline-flex items-center justify-between rounded-lg border border-coris-line px-5 py-3 text-[15px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue"
                                >
                                    Offre institutionnelle
                                    <ArrowRight className="h-4 w-4" />
                                </a>
                                <a
                                    href="/offres/emetteurs"
                                    className="inline-flex items-center justify-between rounded-lg border border-coris-line px-5 py-3 text-[15px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue"
                                >
                                    Émetteurs & levée de fonds
                                    <ArrowRight className="h-4 w-4" />
                                </a>
                                <a
                                    href="/contact"
                                    className="inline-flex items-center justify-between rounded-lg border border-coris-line px-5 py-3 text-[15px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue"
                                >
                                    Question diaspora
                                    <ArrowRight className="h-4 w-4" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* -------------------------------------------------------- CTA */}
            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="grid items-center gap-10 rounded-[22px] bg-[radial-gradient(700px_400px_at_15%_120%,rgba(206,27,45,0.22),transparent_60%),linear-gradient(120deg,#143e7c,#1a4f9c)] p-9 text-white sm:p-14 lg:grid-cols-[1.3fr_1fr]">
                        <div>
                            <h2 className="font-head text-[30px] font-bold leading-tight sm:text-[34px]">
                                Prêt à investir avec un partenaire de confiance ?
                            </h2>
                            <p className="mt-3.5 max-w-xl text-[16.5px] leading-relaxed text-coris-pale">
                                Ouvrez votre compte ou souscrivez à une opération en quelques
                                minutes, où que vous soyez.
                            </p>
                        </div>
                        <div className="flex flex-col gap-3.5">
                            <Link
                                href="/register"
                                className="inline-flex items-center justify-center gap-2 rounded-lg bg-coris-red px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f] hover:shadow-coris-red"
                            >
                                Créer mon compte
                            </Link>
                            <Link
                                href="/contact"
                                className="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-7 py-[15px] text-[16px] font-bold text-coris-blue transition hover:-translate-y-px hover:shadow-coris-md"
                            >
                                Nous contacter
                            </Link>
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
