import { useState } from 'react';
import { router } from '@inertiajs/react';
import PublicLayout from '../../Layouts/PublicLayout';
import { ArrowRight, Refresh, Search } from '../../Components/Icons';
import {
    formatChange,
    formatNumber,
    kicker,
    linkArrow,
    sub,
    title as titleCls,
    upDown,
    wrap,
} from '../../lib/ui';

/*
 * « Données du marché » : cote BRVM en direct (source brvm.org, cours différés
 * de 15 minutes) — indices, synthèse de séance et cote complète des actions et
 * obligations, sur le modèle de coris-bourse.com/informations-financieres/cours-brvm.
 */
export default function Marche({ market = {} }) {
    const [query, setQuery] = useState('');

    const indices = market.indices ?? [];
    const quotes = market.quotes ?? [];
    const filtered = query.trim()
        ? quotes.filter((quote) =>
              `${quote.symbol} ${quote.name}`.toLowerCase().includes(query.trim().toLowerCase()),
          )
        : quotes;

    return (
        <PublicLayout title="Cours BRVM — Données du marché" active="/marche">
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
                            <span className="text-white/70">Données du marché</span>
                        </span>
                    </nav>

                    <div className="mt-6 flex items-center gap-3">
                        <span className={`${kicker} text-[#9ec3f4]`}>Données du marché</span>
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11.5px] font-bold uppercase tracking-[0.03em] text-white ${
                                market.live ? 'bg-coris-green' : 'bg-coris-amber'
                            }`}
                        >
                            <span className="h-1.5 w-1.5 rounded-full bg-white" />
                            {market.live ? 'Direct BRVM' : market.source ?? 'Indisponible'}
                        </span>
                    </div>

                    <p className="mt-2 text-[13px] text-[#bcd0ec]">
                        Bourse Régionale des Valeurs Mobilières
                    </p>
                    <h1 className="mt-1.5 font-head text-[32px] font-bold leading-[1.1] sm:text-[44px]">
                        Cours BRVM
                    </h1>
                    <p className="mt-4 max-w-3xl text-[16.5px] leading-relaxed text-[#bcd0ec]">
                        Cours des actions et obligations cotées sur la BRVM, mis à jour en
                        continu.
                    </p>

                    <div className="mt-8 flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            onClick={() => router.reload({ only: ['market'] })}
                            className="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-coris-red px-5 py-2.5 text-[14.5px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f]"
                        >
                            <Refresh className="h-4 w-4" />
                            Actualiser la cote
                        </button>
                        <span className="text-[13px] text-[#bcd0ec]">
                            {market.fetched_at
                                ? `Dernière mise à jour : ${market.fetched_at}`
                                : 'Cours différés de 15 minutes'}
                        </span>
                    </div>

                    {/* Indices */}
                    <div className="mt-9 grid gap-4 sm:grid-cols-3">
                        {indices.length > 0 ? (
                            indices.map((indice) => (
                                <div
                                    key={indice.name}
                                    className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5"
                                >
                                    <div className="text-[13px] font-bold uppercase tracking-[0.03em] text-[#bcd0ec]">
                                        {indice.name}
                                    </div>
                                    <div className="mt-2 flex items-end justify-between gap-3">
                                        <span className="font-head text-[30px] font-bold leading-none">
                                            {indice.value == null
                                                ? '—'
                                                : formatNumber(indice.value, 2)}
                                        </span>
                                        <span
                                            className={`text-[14.5px] font-bold ${
                                                Number(indice.change) > 0
                                                    ? 'text-[#6ee7a8]'
                                                    : Number(indice.change) < 0
                                                      ? 'text-[#ff9aa4]'
                                                      : 'text-white/70'
                                            }`}
                                        >
                                            {indice.change == null
                                                ? '—'
                                                : formatChange(indice.change)}
                                        </span>
                                    </div>
                                </div>
                            ))
                        ) : (
                            <div className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5 text-[14.5px] text-[#bcd0ec] sm:col-span-3">
                                Indices indisponibles — le référentiel local s’affiche dès la
                                prochaine lecture.
                            </div>
                        )}
                    </div>

                    {/* Synthèse de séance */}
                    <div className="mt-4 grid gap-4 sm:grid-cols-3">
                        <div className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5">
                            <div className="text-[13px] font-bold uppercase tracking-[0.03em] text-[#bcd0ec]">
                                Volume du jour
                            </div>
                            <div className="mt-2 font-head text-[24px] font-bold leading-none">
                                {market.volume_xof == null
                                    ? '—'
                                    : `${formatNumber(market.volume_xof)} FCFA`}
                            </div>
                        </div>
                        <div className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5">
                            <div className="text-[13px] font-bold uppercase tracking-[0.03em] text-[#bcd0ec]">
                                Capitalisation actions
                            </div>
                            <div className="mt-2 font-head text-[24px] font-bold leading-none">
                                {market.capitalization_xof == null
                                    ? '—'
                                    : `${formatNumber(market.capitalization_xof)} FCFA`}
                            </div>
                        </div>
                        <div className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5">
                            <div className="text-[13px] font-bold uppercase tracking-[0.03em] text-[#bcd0ec]">
                                Valeurs cotées
                            </div>
                            <div className="mt-2 font-head text-[24px] font-bold leading-none">
                                {quotes.length || '—'}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* -------------------------------------------------------- Cote */}
            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="mb-8 flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
                        <div>
                            <span className={kicker}>Cote en direct</span>
                            <h2 className={titleCls}>Cote des actions</h2>
                            <p className={sub}>
                                Actions & obligations cotées sur la BRVM, mises à jour en continu.
                            </p>
                        </div>

                        <label className="relative w-full max-w-xs">
                            <span className="sr-only">Rechercher une valeur</span>
                            <Search className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-coris-muted-2" />
                            <input
                                type="search"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder="Rechercher une valeur…"
                                className="w-full rounded-lg border-[1.5px] border-coris-line bg-white py-2.5 pl-10 pr-4 text-[14.5px] text-coris-ink outline-none transition focus:border-coris-blue"
                            />
                        </label>
                    </div>

                    <div className="overflow-x-auto rounded-2xl border border-coris-line shadow-coris-sm">
                        <table className="w-full min-w-[720px] border-collapse text-left">
                            <thead>
                                <tr className="bg-coris-blue-dd text-[12.5px] uppercase tracking-[0.04em] text-white">
                                    <th className="px-5 py-3.5 font-bold">Valeur</th>
                                    <th className="px-5 py-3.5 text-right font-bold">Cours</th>
                                    <th className="px-5 py-3.5 text-right font-bold">Variation</th>
                                    <th className="px-5 py-3.5 text-right font-bold">Ouv.</th>
                                    <th className="px-5 py-3.5 text-right font-bold">Préc.</th>
                                    <th className="px-5 py-3.5 text-right font-bold">Volume</th>
                                    <th className="px-5 py-3.5 text-center font-bold">Tendance</th>
                                </tr>
                            </thead>
                            <tbody>
                                {filtered.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan="7"
                                            className="px-5 py-10 text-center text-[15px] text-coris-muted"
                                        >
                                            Aucune valeur trouvée.
                                        </td>
                                    </tr>
                                )}
                                {filtered.map((quote) => (
                                    <tr
                                        key={quote.symbol}
                                        className="border-t border-coris-line transition hover:bg-coris-bg"
                                    >
                                        <td className="px-5 py-3.5">
                                            <a
                                                href={`/marche/${encodeURIComponent(quote.symbol)}`}
                                                className="font-head text-[15px] font-bold text-coris-blue transition hover:text-coris-blue-d"
                                            >
                                                {quote.symbol}
                                            </a>
                                            <div className="max-w-[280px] truncate text-[13px] text-coris-muted">
                                                {quote.name}
                                            </div>
                                        </td>
                                        <td className="px-5 py-3.5 text-right font-head text-[15.5px] font-bold text-coris-ink">
                                            {quote.close == null
                                                ? '—'
                                                : formatNumber(quote.close, 2)}
                                        </td>
                                        <td
                                            className={`px-5 py-3.5 text-right text-[14.5px] font-bold ${upDown(quote.change)}`}
                                        >
                                            {quote.change == null ? '—' : formatChange(quote.change)}
                                        </td>
                                        <td className="px-5 py-3.5 text-right text-[14.5px] text-coris-muted">
                                            {quote.open == null
                                                ? '—'
                                                : formatNumber(quote.open, 2)}
                                        </td>
                                        <td className="px-5 py-3.5 text-right text-[14.5px] text-coris-muted">
                                            {quote.previous == null
                                                ? '—'
                                                : formatNumber(quote.previous, 2)}
                                        </td>
                                        <td className="px-5 py-3.5 text-right text-[14.5px] text-coris-muted">
                                            {quote.volume == null
                                                ? '—'
                                                : formatNumber(quote.volume)}
                                        </td>
                                        <td className="px-5 py-3.5 text-center">
                                            <Trend value={quote.change} />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <p className="mt-4 text-[13px] text-coris-muted-2">
                        Cours différés de 15 minutes · Source :{' '}
                        <b className="text-coris-muted">{market.source ?? 'BRVM'}</b>
                        {market.fetched_at && <> · Dernière mise à jour : {market.fetched_at}</>}
                    </p>

                    <div className="mt-8 grid gap-5 md:grid-cols-2">
                        <div className="rounded-2xl border border-coris-line bg-coris-bg p-6">
                            <h3 className="font-head text-[18px] font-bold text-coris-ink">
                                Indices BRVM
                            </h3>
                            <p className="mt-2 text-[14.5px] leading-relaxed text-coris-muted">
                                BRVM Composite, BRVM 30, BRVM Prestige — niveaux et variations de
                                la séance en cours.
                            </p>
                        </div>
                        <div className="rounded-2xl border border-coris-line bg-coris-bg p-6">
                            <h3 className="font-head text-[18px] font-bold text-coris-ink">
                                Historique des cours
                            </h3>
                            <p className="mt-2 text-[14.5px] leading-relaxed text-coris-muted">
                                Données historiques par valeur et par période.
                            </p>
                        </div>
                    </div>

                    <a href="/operations" className={`${linkArrow} mt-8 inline-flex`}>
                        Opérations du marché
                        <ArrowRight className="h-4 w-4" />
                    </a>
                </div>
            </section>
        </PublicLayout>
    );
}

function Trend({ value }) {
    const change = Number(value ?? 0);

    if (change > 0) {
        return (
            <span className="inline-flex h-7 w-7 items-center justify-center rounded-full bg-coris-green/10 text-coris-green">
                ↑
            </span>
        );
    }

    if (change < 0) {
        return (
            <span className="inline-flex h-7 w-7 items-center justify-center rounded-full bg-coris-red/10 text-coris-red">
                ↓
            </span>
        );
    }

    return (
        <span className="inline-flex h-7 w-7 items-center justify-center rounded-full bg-coris-bg text-coris-muted-2">
            –
        </span>
    );
}
