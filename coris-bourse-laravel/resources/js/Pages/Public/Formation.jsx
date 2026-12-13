import { useMemo, useState } from 'react';
import PublicLayout from '../../Layouts/PublicLayout';
import { ArrowRight, Search } from '../../Components/Icons';
import { GLOSSARY } from '../../lib/glossary';
import { kicker, linkArrow, sub, title as titleCls, wrap } from '../../lib/ui';

const FILTERS = [
    ['Tout', '4'],
    ['Tutoriels vidéo', '2'],
    ['Webinaires', '0'],
    ['Spots', '1'],
    ['Guides PDF', '1'],
];

const HIGHLIGHT = [
    {
        tag: 'Spot',
        title: 'Spot: Coris Bourse',
        text: 'Notre spot institutionnel de Coris Bourse',
        meta: 'Coris Bourse',
        href: '/assets/videos/spot-coris-bourse.mp4',
        cta: 'Voir la vidéo',
    },
    {
        tag: 'Tutoriel vidéo',
        title: 'Tutoriel: Application mobile Coris Bourse',
        text: 'Apprenez à utiliser l’application My Coris Bourse, pas à pas.',
        meta: 'Coris Bourse',
        href: '/assets/videos/tutoriel-app-mobile.mp4',
        cta: 'Voir la vidéo',
    },
    {
        tag: 'Tutoriel vidéo',
        title: 'Tutoriel: Application web Coris Bourse',
        text: 'Prise en main de l’espace client web de Coris Bourse.',
        meta: 'Coris Bourse',
        href: null,
        cta: 'Bientôt disponible',
    },
    {
        tag: 'Guide PDF',
        title: 'Manuel utilisateur paiement mobile',
        text: 'Guide de paiement mobile (Mobile Money) de Coris Bourse.',
        meta: 'Mobile money',
        href: null,
        cta: 'Bientôt disponible',
    },
];

const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('');

/*
 * « Comprendre la Bourse » : contenus pédagogiques + glossaire complet
 * (152 termes) de coris-bourse.com/centre-de-formation.
 */
export default function Formation({ market = {} }) {
    const [query, setQuery] = useState('');

    const sections = useMemo(() => {
        const needle = query.trim().toLowerCase();

        if (!needle) {
            return GLOSSARY.sections;
        }

        return GLOSSARY.sections
            .map((section) => ({
                letter: section.letter,
                items: section.items.filter(
                    (item) =>
                        item.t.toLowerCase().includes(needle) ||
                        item.d.toLowerCase().includes(needle),
                ),
            }))
            .filter((section) => section.items.length > 0);
    }, [query]);

    const total = sections.reduce((sum, section) => sum + section.items.length, 0);
    const availableLetters = new Set(GLOSSARY.sections.map((section) => section.letter));

    return (
        <PublicLayout title="Comprendre la Bourse — Coris Bourse" active="/formation" market={market}>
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
                            <span className="text-white/70">Comprendre la Bourse</span>
                        </span>
                    </nav>

                    <span className={`${kicker} mt-6 inline-block text-[#9ec3f4]`}>
                        Centre de formation
                    </span>
                    <h1 className="mt-3 font-head text-[32px] font-bold leading-[1.1] sm:text-[44px]">
                        Comprendre la Bourse
                    </h1>
                    <p className="mt-4 max-w-3xl text-[16.5px] leading-relaxed text-[#bcd0ec]">
                        Explorez nos contenus pédagogiques pour comprendre les marchés
                        financiers, développer vos connaissances et prendre des décisions
                        d’investissement éclairées.
                    </p>

                    <a
                        href="#glossaire"
                        className="mt-7 inline-flex items-center gap-2 rounded-lg bg-coris-red px-5 py-2.5 text-[14.5px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f]"
                    >
                        Aller au glossaire
                        <ArrowRight className="h-4 w-4" />
                    </a>

                    <div className="mt-8 flex flex-wrap gap-2.5">
                        {FILTERS.map(([label, count]) => (
                            <span
                                key={label}
                                className="cursor-default rounded-full border border-white/25 bg-white/10 px-3.5 py-1.5 text-[13.5px] font-semibold text-white"
                            >
                                {label} <span className="text-[#9ec3f4]">{count}</span>
                            </span>
                        ))}
                    </div>
                    <p className="mt-3 text-[13.5px] text-[#bcd0ec]">
                        Filtrez par thème ci-dessus, ou recherchez directement un terme dans le
                        glossaire.
                    </p>
                </div>
            </section>

            {/* --------------------------------------------------- Ressources */}
            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <span className={kicker}>À la une</span>
                    <h2 className={titleCls}>Ressources pédagogiques</h2>
                    <p className={sub}>
                        Spots, tutoriels vidéo et guides pratiques pour investir en toute
                        confiance.
                    </p>

                    <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        {HIGHLIGHT.map((item) => {
                            const inner = (
                                <>
                                    <div className="text-[12px] font-bold uppercase tracking-[0.05em] text-coris-red">
                                        {item.tag}
                                    </div>
                                    <h3 className="mt-2.5 font-head text-[17.5px] font-bold leading-snug text-coris-ink">
                                        {item.title}
                                    </h3>
                                    <p className="mt-2 text-[14.5px] leading-relaxed text-coris-muted">
                                        {item.text}
                                    </p>
                                    <span className="mt-4 inline-block text-[13.5px] font-semibold text-coris-muted-2">
                                        {item.meta}
                                    </span>
                                    <span
                                        className={`mt-4 inline-block text-[14px] font-bold ${
                                            item.href
                                                ? 'text-coris-blue'
                                                : 'text-coris-muted-2'
                                        }`}
                                    >
                                        {item.cta} →
                                    </span>
                                </>
                            );

                            return item.href ? (
                                <a
                                    key={item.title}
                                    href={item.href}
                                    target="_blank"
                                    rel="noreferrer noopener"
                                    className="flex flex-col rounded-2xl border border-coris-line bg-white p-6 shadow-coris-sm transition hover:-translate-y-1 hover:shadow-coris-md"
                                >
                                    {inner}
                                </a>
                            ) : (
                                <div
                                    key={item.title}
                                    className="flex flex-col rounded-2xl border border-coris-line bg-coris-bg p-6"
                                >
                                    {inner}
                                </div>
                            );
                        })}
                    </div>

                    <div className="mt-8 flex items-center justify-between">
                        <h3 className="font-head text-[20px] font-bold text-coris-ink">
                            Toutes les ressources{' '}
                            <span className="text-coris-muted-2">4</span>
                        </h3>
                        <span className="text-[13.5px] text-coris-muted">
                            Trier : plus récents
                        </span>
                    </div>
                </div>
            </section>

            {/* ---------------------------------------------------- Glossaire */}
            <section id="glossaire" className="border-t border-coris-line bg-coris-bg py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <span className={kicker}>Glossaire 152 termes</span>
                            <h2 className={titleCls}>Glossaire de l’investisseur</h2>
                            <p className={sub}>
                                Tous les termes de la bourse régionale, expliqués simplement.
                            </p>
                        </div>
                        <label className="relative w-full max-w-sm">
                            <span className="sr-only">Rechercher un terme</span>
                            <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-coris-muted-2" />
                            <input
                                type="search"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder="Rechercher un terme du glossaire…"
                                className="w-full rounded-lg border-[1.5px] border-coris-line bg-white py-2.5 pl-10 pr-4 text-[14.5px] text-coris-ink outline-none transition focus:border-coris-blue"
                            />
                        </label>
                    </div>

                    <div className="mt-6 flex flex-wrap gap-1.5">
                        {LETTERS.map((letter) => (
                            <a
                                key={letter}
                                href={`#gloss-${letter}`}
                                className={`flex h-8 w-8 items-center justify-center rounded-md border text-[13.5px] font-bold transition ${
                                    availableLetters.has(letter) && !query
                                        ? 'border-coris-line bg-white text-coris-ink hover:border-coris-blue hover:text-coris-blue'
                                        : 'border-coris-line bg-white/60 text-coris-muted-2'
                                }`}
                            >
                                {letter}
                            </a>
                        ))}
                    </div>

                    <p className="mt-4 text-[13.5px] font-semibold text-coris-muted">
                        {total} terme{total > 1 ? 's' : ''} disponible{total > 1 ? 's' : ''}
                    </p>

                    <div className="mt-6 space-y-8">
                        {sections.map((section) => (
                            <div key={section.letter} id={`gloss-${section.letter}`}>
                                <div className="mb-3 flex h-11 w-11 items-center justify-center rounded-xl bg-coris-blue-dd font-head text-[20px] font-bold text-white">
                                    {section.letter}
                                </div>
                                <dl className="grid gap-3 md:grid-cols-2">
                                    {section.items.map((item) => (
                                        <div
                                            key={item.t}
                                            className="rounded-xl border border-coris-line bg-white p-5 shadow-coris-sm"
                                        >
                                            <dt className="font-head text-[15px] font-bold uppercase tracking-[0.02em] text-coris-blue">
                                                {item.t}
                                            </dt>
                                            <dd className="mt-2 text-[14.5px] leading-relaxed text-coris-muted">
                                                {item.d}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>
                        ))}

                        {sections.length === 0 && (
                            <p className="rounded-xl border border-coris-line bg-white p-8 text-center text-[15px] text-coris-muted">
                                Aucun terme ne correspond à « {query} ».
                            </p>
                        )}
                    </div>

                    <p className="mt-8 text-[13px] text-coris-muted-2">
                        152 termes disponibles · Source : glossaire Coris Bourse
                    </p>
                </div>
            </section>

            <section className="bg-white py-14">
                <div className={wrap}>
                    <a href="/contact" className={linkArrow}>
                        Une question sur la bourse ? Contactez-nous
                        <ArrowRight className="h-4 w-4" />
                    </a>
                </div>
            </section>
        </PublicLayout>
    );
}
