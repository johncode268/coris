import { useState } from 'react';
import { Link } from '@inertiajs/react';
import PublicLayout from '../../Layouts/PublicLayout';
import { ArrowRight, ShieldCheck } from '../../Components/Icons';
import { kicker, linkArrow, sub, title as titleCls, wrap } from '../../lib/ui';

const TABS = [
    ['obligations', 'Obligations en cours', null],
    ['ipo', 'Actions & IPO', '2'],
    ['historique', 'Historique des obligations', '215'],
];

/*
 * « Opérations du marché » : émissions en cours du marché primaire BRVM,
 * sur le modèle de coris-bourse.com/operations-de-marche.
 */
export default function Operations({ market = {}, emissions = [] }) {
    const [tab, setTab] = useState('ipo');

    return (
        <PublicLayout title="Opérations du marché — Coris Bourse" active="/operations" market={market}>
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
                            <span className="text-white/70">Opérations du marché</span>
                        </span>
                    </nav>

                    <span className={`${kicker} mt-6 inline-block text-[#9ec3f4]`}>
                        Marché primaire
                    </span>
                    <h1 className="mt-3 font-head text-[32px] font-bold leading-[1.1] sm:text-[44px]">
                        Opérations du marché
                    </h1>
                    <p className="mt-4 max-w-3xl text-[16.5px] leading-relaxed text-[#bcd0ec]">
                        Souscrivez aux émissions en cours sur le marché primaire de la BRVM :
                        obligations d’État, obligations d’entreprises, introductions en bourse et
                        augmentations de capital.
                    </p>

                    <div className="mt-8 flex flex-col gap-5 rounded-2xl border border-white/15 bg-white/[0.07] p-6 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div className="font-head text-[17px] font-bold text-white">
                                Déjà souscrit ?
                            </div>
                            <p className="mt-1 text-[14.5px] text-[#bcd0ec]">
                                Suivez le statut de votre souscription obligataire avec votre
                                numéro de référence.
                            </p>
                        </div>
                        <a
                            href="/contact"
                            className="inline-flex shrink-0 items-center gap-2 rounded-lg bg-coris-red px-5 py-2.5 text-[14.5px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f]"
                        >
                            Suivre ma souscription
                            <ArrowRight className="h-4 w-4" />
                        </a>
                    </div>
                </div>
            </section>

            {/* -------------------------------------------------- Émissions */}
            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div
                        className="inline-flex rounded-lg border border-coris-line bg-coris-bg p-1"
                        role="tablist"
                    >
                        {TABS.map(([key, label, count]) => (
                            <button
                                key={key}
                                type="button"
                                role="tab"
                                aria-selected={tab === key}
                                onClick={() => setTab(key)}
                                className={`cursor-pointer rounded-md px-4 py-2 text-[14px] font-bold transition ${
                                    tab === key
                                        ? 'bg-white text-coris-blue shadow-coris-sm'
                                        : 'text-coris-muted hover:text-coris-ink'
                                }`}
                            >
                                {label}
                                {count && (
                                    <span className="ml-1.5 rounded-md bg-coris-bg px-1.5 py-0.5 text-[12px] text-coris-muted-2">
                                        {count}
                                    </span>
                                )}
                            </button>
                        ))}
                    </div>

                    {tab === 'ipo' && (
                        <div className="mt-8 grid gap-6 md:grid-cols-2">
                            {emissions.map((emission) => (
                                <article
                                    key={emission.slug}
                                    className="flex flex-col overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm transition hover:-translate-y-1 hover:shadow-coris-lg"
                                >
                                    <div className="relative h-40 overflow-hidden border-b border-dashed border-coris-line">
                                        <img
                                            src={emission.image}
                                            alt=""
                                            className="h-full w-full object-cover"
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
                                        <p className="mt-3 text-[15px] leading-relaxed text-coris-muted">
                                            {emission.lead}
                                        </p>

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
                                            <a
                                                href="/contact"
                                                className="inline-flex items-center gap-2 rounded-lg border-[1.5px] border-coris-line px-5 py-2.5 text-[14px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue"
                                            >
                                                Découvrir l’opération
                                            </a>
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
                    )}

                    {tab === 'obligations' && (
                        <div className="mt-8 rounded-2xl border border-dashed border-coris-line bg-coris-bg p-10 text-center">
                            <p className="text-[16px] font-semibold text-coris-ink">
                                Aucune obligation disponible pour le moment. Revenez prochainement.
                            </p>
                            <a href="/contact" className={`${linkArrow} mt-4 inline-flex`}>
                                Être informé de la prochaine émission
                                <ArrowRight className="h-4 w-4" />
                            </a>
                        </div>
                    )}

                    {tab === 'historique' && (
                        <div className="mt-8 rounded-2xl border border-coris-line bg-coris-bg p-10 text-center">
                            <p className="text-[16px] font-semibold text-coris-ink">
                                215 émissions obligataires depuis la création de Coris Bourse.
                            </p>
                            <p className={`${sub} mx-auto`}>
                                Contactez nos équipes pour consulter l’historique complet des
                                emprunts obligataires de la zone UEMOA.
                            </p>
                            <a href="/contact" className={`${linkArrow} mt-4 inline-flex`}>
                                Contacter Coris Bourse
                                <ArrowRight className="h-4 w-4" />
                            </a>
                        </div>
                    )}
                </div>
            </section>

            {/* ------------------------------------------------------- CTA */}
            <section className="border-t border-coris-line bg-coris-bg py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="max-w-3xl">
                        <span className={kicker}>Marché primaire</span>
                        <h2 className={titleCls}>
                            Une opération en cours correspond à votre projet ?
                        </h2>
                        <p className={sub}>
                            Ouvrez votre compte-titres en ligne et souscrivez en quelques clics,
                            depuis l’UEMOA ou l’étranger.
                        </p>
                    </div>

                    <div className="mt-7 flex flex-wrap gap-3">
                        <Link
                            href="/register"
                            className="inline-flex items-center gap-2 rounded-lg bg-coris-red px-6 py-3 text-[15px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f] hover:shadow-coris-red"
                        >
                            Devenir client
                        </Link>
                        <Link
                            href="/offres/particuliers"
                            className="inline-flex items-center gap-2 rounded-lg border-[1.5px] border-coris-blue/25 bg-white px-6 py-3 text-[15px] font-bold text-coris-blue transition hover:border-coris-blue hover:bg-coris-blue hover:text-white"
                        >
                            Découvrir nos offres
                        </Link>
                    </div>
                </div>
            </section>
        </PublicLayout>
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
