import { Link } from '@inertiajs/react';
import PublicLayout from '../Layouts/PublicLayout';
import HeroCarousel from '../Components/HeroCarousel';
import VideoCarousel from '../Components/VideoCarousel';
import {
    ArrowRight,
    Document,
    ShieldCheck,
    TrendingUp,
    Users,
    Wallet,
} from '../Components/Icons';
import {
    formatChange,
    formatNumber,
    kicker,
    linkArrow,
    sub,
    title,
    upDown,
    wrap,
} from '../lib/ui';

const WHY_ITEMS = [
    {
        icon: TrendingUp,
        title: 'Expertise des marchés financiers',
        text: 'Plus de quinze années d’expérience dans l’accompagnement des investisseurs et des opérations de marché sur la BRVM et dans l’UEMOA.',
    },
    {
        icon: Users,
        title: 'Accompagnement personnalisé',
        text: 'Des solutions d’investissement adaptées à votre profil, vos objectifs et votre horizon de placement.',
    },
    {
        icon: Document,
        title: 'Expérience digitale',
        text: 'Gérez votre portefeuille en toute simplicité grâce à l’application My Coris Bourse et bénéficiez d’un accès sécurisé à vos investissements.',
    },
];

export default function Welcome({ market = {}, emissions = [], news = [], videos = [] }) {
    const indices = market.indices ?? [];
    const volume = market.volume_xof ?? null;
    const volumePrevious = market.volume_previous_xof ?? null;
    const volumeChange =
        volume != null && volumePrevious != null && volumePrevious > 0
            ? ((volume - volumePrevious) / volumePrevious) * 100
            : null;

    const findIndex = (needle) =>
        indices.find((indice) => String(indice.name ?? '').toUpperCase().includes(needle)) ?? null;

    const brvm30 = findIndex('30');
    const composite = findIndex('COMPOSITE');

    const snapshot = [
        {
            name: 'BRVM-30',
            value: brvm30?.value,
            change: brvm30?.change ?? null,
            note: 'Les 30 valeurs les plus liquides',
        },
        {
            name: 'BRVM-COMPOSITE',
            value: composite?.value,
            change: composite?.change ?? null,
            note: 'Indice composite de la cote',
        },
        {
            name: 'VOLUME DU JOUR',
            value: volume,
            change: volumeChange,
            suffix: 'FCFA',
            note: 'Depuis le dernier relevé',
        },
    ];

    return (
        <PublicLayout
            title="Coris Bourse — Investir sur la BRVM en toute confiance"
            active="/"
            market={market}
        >
            {/* ---------------------------------------------------------------- Hero */}
            <section className="relative isolate overflow-hidden bg-coris-blue-dd text-white">
                <img
                    src="/assets/img/poster-default.jpg"
                    alt=""
                    aria-hidden="true"
                    className="absolute inset-0 -z-10 h-full w-full object-cover opacity-30"
                />
                <span className="pointer-events-none absolute -right-[120px] -top-[120px] h-[520px] w-[520px] rounded-full border-[1.5px] border-white/[0.07]" />
                <span className="pointer-events-none absolute right-10 top-16 h-[340px] w-[340px] rounded-full border-[1.5px] border-white/[0.06]" />

                <h1 className="sr-only">Investir sur la BRVM, en toute confiance.</h1>

                <div className={`${wrap} relative z-10 py-14 sm:py-20`}>
                    <HeroCarousel slides={emissions} />
                </div>

                <img
                    src="/assets/img/iso-badge.png"
                    alt="Certification ISO 9001-2015 · BSI · N° FS601960"
                    width="108"
                    height="108"
                    className="absolute right-7 top-6 z-20 hidden h-[108px] w-[108px] object-contain drop-shadow-[0_3px_14px_rgba(0,0,0,0.35)] md:block"
                />
            </section>

            {/* ------------------------------------------------- Marché en direct */}
            <section id="marche" className="bg-white py-[78px] max-md:py-12">
                <div className={wrap}>
                    <div className="mb-10 flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
                        <div>
                            <span className={kicker}>Informations financières</span>
                            <h2 className={title}>Le marché en un coup d’œil</h2>
                            <p className={sub}>
                                Cours BRVM, bulletins officiels de cote et calendrier des opérations
                                de l’Union, mis à jour en continu.
                            </p>
                        </div>
                        <Link href="/marche" className={linkArrow}>
                            Voir la cote en direct
                            <ArrowRight className="h-4 w-4" />
                        </Link>
                    </div>

                    <div className="grid gap-5 md:grid-cols-3">
                        {snapshot.map((item) => (
                            <div
                                key={item.name}
                                className="rounded-[14px] border border-coris-line bg-white p-6 shadow-coris-sm transition hover:-translate-y-0.5 hover:shadow-coris-md"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="text-[13.5px] font-bold uppercase tracking-[0.02em] text-coris-muted">
                                        {item.name}
                                    </div>
                                    <span className="inline-flex items-center gap-1.5 rounded-md bg-coris-bg px-2 py-1 text-[11px] font-semibold text-coris-muted">
                                        <span
                                            className={`h-1.5 w-1.5 rounded-full ${
                                                market.live ? 'bg-coris-green' : 'bg-coris-amber'
                                            }`}
                                        />
                                        {market.live ? 'Direct BRVM' : market.source}
                                    </span>
                                </div>
                                <div className="mt-2 font-head text-[30px] font-bold leading-none text-coris-ink">
                                    {item.value == null ? '—' : formatNumber(item.value, 2)}
                                    {item.suffix && (
                                        <span className="ml-1.5 text-[14px] font-semibold text-coris-muted-2">
                                            {item.suffix}
                                        </span>
                                    )}
                                </div>
                                <div className="mt-4 flex items-end justify-between gap-4">
                                    <div>
                                        <span
                                            className={`text-[14px] font-bold ${upDown(item.change)}`}
                                        >
                                            {item.change == null
                                                ? 'Séance du jour'
                                                : formatChange(item.change)}
                                        </span>
                                        <div className="mt-1 text-[11.5px] leading-snug text-coris-muted-2">
                                            {item.note}
                                        </div>
                                    </div>
                                    <Sparkline change={item.change} />
                                </div>
                            </div>
                        ))}
                    </div>

                    <p className="mt-5 text-[13px] text-coris-muted-2">
                        Indices et volume du jour · Source :{' '}
                        <b className="text-coris-muted">{market.source ?? 'BRVM'}</b>
                        {market.fetched_at && <> · Dernière mise à jour : {market.fetched_at}</>}
                    </p>
                </div>
            </section>

            {/* --------------------------------------------------- Opérations */}
            <section
                id="operations"
                className="border-y border-coris-line bg-gradient-to-b from-white to-[#eef3fb] py-[78px] max-md:py-12"
            >
                <div className={wrap}>
                    <div className="mb-10 flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
                        <div>
                            <span className={kicker}>Marché primaire</span>
                            <h2 className={title}>Émissions en cours</h2>
                            <p className={sub}>
                                Souscrivez en quelques minutes. Découvrez les opportunités du moment
                                et souscrivez directement.
                            </p>
                        </div>
                        <Link href="/operations" className={linkArrow}>
                            Toutes les émissions
                            <ArrowRight className="h-4 w-4" />
                        </Link>
                    </div>

                    <div className="grid gap-6 md:grid-cols-2">
                        {emissions.map((emission) => (
                            <article
                                key={emission.slug}
                                className="group flex flex-col overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm transition hover:-translate-y-1 hover:shadow-coris-lg"
                            >
                                <div className="relative h-40 overflow-hidden border-b border-dashed border-coris-line">
                                    <img
                                        src={emission.image}
                                        alt=""
                                        className="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                                    />
                                    <span
                                        className={`absolute right-6 top-5 rounded-full px-3 py-1.5 text-[11.5px] font-bold uppercase tracking-[0.03em] text-white ${
                                            emission.state === 'open'
                                                ? 'bg-coris-green'
                                                : 'bg-coris-muted-2'
                                        }`}
                                    >
                                        {emission.status}
                                    </span>
                                </div>

                                <div className="flex flex-1 flex-col p-6">
                                    <div className="text-[13px] font-semibold text-coris-muted">
                                        {emission.issuer}
                                    </div>
                                    <h3 className="mt-2 font-head text-[20px] font-bold leading-tight text-coris-ink">
                                        {emission.title}
                                    </h3>

                                    <div className="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-coris-line">
                                        <Cell label="Prix de l’action" value={`${emission.price} FCFA`} accent />
                                        <Cell label="Montant" value={`${emission.amount} FCFA`} />
                                        <Cell label="Minimum" value={emission.minimum} />
                                        <Cell label="Statut" value={emission.status} />
                                    </div>

                                    <div className="mt-5 flex flex-wrap gap-3">
                                        <Link
                                            href="/register"
                                            className={`inline-flex items-center gap-2 rounded-lg bg-coris-red px-5 py-2.5 text-[14px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f] ${
                                                emission.state === 'closed'
                                                    ? 'pointer-events-none opacity-50'
                                                    : ''
                                            }`}
                                        >
                                            Souscrire en ligne →
                                        </Link>
                                        <Link
                                            href="/contact"
                                            className="inline-flex items-center gap-2 rounded-lg border-[1.5px] border-coris-line px-5 py-2.5 text-[14px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue"
                                        >
                                            Découvrir l’opération
                                        </Link>
                                    </div>

                                    <div className="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-coris-line pt-4 text-[13px] text-coris-muted">
                                        <span>{emission.closing}</span>
                                        <span className="inline-flex items-center gap-1.5">
                                            <ShieldCheck className="h-4 w-4" />
                                            {emission.visa}
                                        </span>
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                </div>
            </section>

            {/* ------------------------------------------------- Présentation */}
            <section id="offre" className="bg-white py-[78px] max-md:py-12">
                <div className={wrap}>
                    <div className="grid items-center gap-14 lg:grid-cols-2">
                        <div className="relative">
                            <div className="h-[420px] overflow-hidden rounded-2xl bg-coris-bg">
                                <img
                                    src="/assets/img/why-office.png"
                                    alt="Les équipes Coris Bourse"
                                    className="h-full w-full object-cover"
                                />
                            </div>
                            <div className="absolute -bottom-6 left-4 flex items-center gap-4 rounded-[14px] bg-white p-5 shadow-coris-lg sm:-left-6">
                                <div className="font-head text-[34px] font-bold leading-none text-coris-blue">
                                    SGI
                                </div>
                                <div className="max-w-[190px] text-[13px] leading-snug text-coris-muted">
                                    Agréée par le AMF-UMOA sur le marché financier régional
                                </div>
                            </div>
                        </div>

                        <div>
                            <span className={kicker}>Coris Bourse</span>
                            <h2 className={title}>
                                Un intermédiaire financier de référence,
                            </h2>
                            <p className={sub}>
                                Coris Bourse accompagne les investisseurs particuliers,
                                institutionnels et les émetteurs dans leurs projets d’investissement
                                et de financement sur le Marché Financier Régional de l’UEMOA.
                                Notre ambition est de rendre la bourse plus accessible grâce à une
                                expertise reconnue, un accompagnement personnalisé et des solutions
                                innovantes.
                            </p>

                            <div className="mt-7 flex flex-col gap-2">
                                {WHY_ITEMS.map((item) => (
                                    <div
                                        key={item.title}
                                        className="flex gap-[18px] rounded-xl p-[18px] transition hover:bg-coris-bg"
                                    >
                                        <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-[11px] bg-[#eaf1fc] text-coris-blue">
                                            <item.icon size={22} />
                                        </span>
                                        <div>
                                            <h4 className="font-head text-[17px] font-bold text-coris-ink">
                                                {item.title}
                                            </h4>
                                            <p className="mt-1 text-[14.5px] leading-relaxed text-coris-muted">
                                                {item.text}
                                            </p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* ------------------------------------ Formation + carrousel vidéo */}
            <section
                id="formation"
                className="bg-gradient-to-br from-coris-blue-dd to-coris-blue-d py-[78px] text-white max-md:py-12"
            >
                <div className={wrap}>
                    <div className="mb-10 flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
                        <div>
                            <span className={`${kicker} text-[#9ec3f4]`}>Comprendre la Bourse</span>
                            <h2 className={`${title} text-white`}>
                                Comprendre la bourse, pas à pas
                            </h2>
                            <p className={`${sub} text-[#bcd0ec]`}>
                                Explorez nos contenus pédagogiques pour comprendre les marchés
                                financiers, développer vos connaissances et prendre des décisions
                                d’investissement éclairées.
                            </p>
                        </div>
                        <Link href="/formation" className="inline-flex shrink-0 items-center gap-2.5 text-[14.5px] font-bold text-[#9ec3f4] transition hover:gap-3.5">
                            Explorer le centre
                            <ArrowRight className="h-4 w-4" />
                        </Link>
                    </div>

                    <VideoCarousel videos={videos} />
                </div>
            </section>

            {/* ------------------------------------------------------ Actualités */}
            <section id="actualites" className="bg-white py-[78px] max-md:py-12">
                <div className={wrap}>
                    <div className="mb-10 flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
                        <div>
                            <span className={kicker}>Actualités</span>
                            <h2 className={title}>Le fil Coris Bourse</h2>
                        </div>
                        <Link href="/actualites" className={linkArrow}>
                            Toutes les actualités
                            <ArrowRight className="h-4 w-4" />
                        </Link>
                    </div>

                    <div className="grid gap-6 md:grid-cols-3">
                        {news.map((article) => (
                            <Link
                                key={article.title}
                                href="/actualites"
                                className="block overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm transition hover:-translate-y-1 hover:shadow-coris-md"
                            >
                                <div className="relative h-[180px] overflow-hidden border-b border-coris-line bg-coris-bg">
                                    <img
                                        src={article.image}
                                        alt=""
                                        className="h-full w-full object-cover transition duration-500 hover:scale-105"
                                    />
                                </div>
                                <div className="p-6">
                                    <div className="flex items-center justify-between">
                                        <span className="rounded-md bg-[#eaf1fc] px-2 py-1 text-[11.5px] font-bold uppercase tracking-[0.03em] text-coris-blue">
                                            {article.category}
                                        </span>
                                        <span className="text-[12px] font-semibold text-coris-muted-2">
                                            {article.date}
                                        </span>
                                    </div>
                                    <h3 className="mt-3 font-head text-[17.5px] font-bold leading-snug text-coris-ink">
                                        {article.title}
                                    </h3>
                                    <span className="mt-4 inline-block text-[14px] font-bold text-coris-blue">
                                        Lire l’article →
                                    </span>
                                </div>
                            </Link>
                        ))}
                    </div>
                </div>
            </section>

            {/* -------------------------------------------------------- Conversion */}
            <section className="pb-[78px] max-md:pb-12">
                <div className={wrap}>
                    <div className="grid items-center gap-10 rounded-[22px] bg-[radial-gradient(700px_400px_at_15%_120%,rgba(206,27,45,0.22),transparent_60%),linear-gradient(120deg,#143e7c,#1a4f9c)] p-9 text-white sm:p-14 lg:grid-cols-[1.3fr_1fr]">
                        <div>
                            <h2 className="font-head text-[30px] font-bold leading-tight sm:text-[34px]">
                                Prêt à investir avec Coris Bourse ?
                            </h2>
                            <p className="mt-3.5 max-w-xl text-[16.5px] leading-relaxed text-coris-pale">
                                Accédez simplement au Marché Financier Régional de l’UEMOA. Ouvrez
                                votre compte-titres en ligne ou participez à une opération de marché
                                en quelques clics, en toute sécurité.
                            </p>
                        </div>
                        <div className="flex flex-col gap-3.5">
                            <Link
                                href="/register"
                                className="inline-flex items-center justify-center gap-2 rounded-lg bg-coris-red px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f] hover:shadow-coris-red"
                            >
                                Devenir client
                            </Link>
                            <Link
                                href="/login"
                                className="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-7 py-[15px] text-[16px] font-bold text-coris-blue transition hover:-translate-y-px hover:shadow-coris-md"
                            >
                                Souscrire à une opération
                            </Link>
                            <span className="text-center text-[13px] text-coris-soft">
                                Suivi de souscription possible sans compte, par numéro de référence.
                            </span>
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}

function Sparkline({ change }) {
    const value = Number(change ?? 0);

    const tone =
        value > 0
            ? 'text-coris-green'
            : value < 0
              ? 'text-coris-red'
              : 'text-coris-muted-2';

    const path =
        value > 0
            ? 'M2 29 C 24 29 38 24 56 18 S 94 8 118 5'
            : value < 0
              ? 'M2 5 C 24 5 38 10 56 16 S 94 26 118 29'
              : 'M2 17 C 32 17 62 17 118 17';

    const label =
        value > 0
            ? 'Tendance à la hausse'
            : value < 0
              ? 'Tendance à la baisse'
              : 'Pas de variation disponible';

    return (
        <svg
            viewBox="0 0 120 34"
            width="110"
            height="34"
            role="img"
            aria-label={label}
            className={`shrink-0 ${tone}`}
        >
            <path
                d={path}
                fill="none"
                stroke="currentColor"
                strokeWidth="2.4"
                strokeLinecap="round"
            />
            <circle
                cx="118"
                cy={value > 0 ? 5 : value < 0 ? 29 : 17}
                r="2.6"
                fill="currentColor"
            />
        </svg>
    );
}

function Cell({ label, value, accent = false }) {
    return (
        <div className="bg-white p-4">
            <div className="text-[12px] font-semibold uppercase tracking-[0.04em] text-coris-muted-2">
                {label}
            </div>
            <div
                className={`mt-1 font-head text-[16px] font-bold ${
                    accent ? 'text-coris-red' : 'text-coris-ink'
                }`}
            >
                {value}
            </div>
        </div>
    );
}
