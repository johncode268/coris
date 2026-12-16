import PublicLayout from '../../Layouts/PublicLayout';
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
 * Fiche d'une valeur BRVM : identité, dernier cours, variation, historique des
 * cotations, lot, négociabilité et frais estimés. Les valeurs absentes sont
 * affichées « — » : aucune estimation n'est inventée.
 */
export default function Instrument({ instrument, history = [] }) {
    return (
        <PublicLayout
            title={`${instrument.symbol} — ${instrument.name}`}
            active="/marche"
        >
            <section className="relative isolate overflow-hidden bg-coris-blue-dd text-white">
                <span className="pointer-events-none absolute -right-[130px] -top-[130px] h-[440px] w-[440px] rounded-full border-[1.5px] border-white/[0.07]" />

                <div className={`${wrap} relative z-10 py-12 sm:py-16`}>
                    <nav aria-label="Fil d’Ariane" className="text-[13px] text-[#9ec3f4]">
                        <a href="/" className="transition hover:text-white">
                            Accueil
                        </a>
                        <span>
                            {' › '}
                            <a href="/marche" className="transition hover:text-white">
                                Cours BRVM
                            </a>
                        </span>
                        <span>
                            {' › '}
                            <span className="text-white/70">{instrument.symbol}</span>
                        </span>
                    </nav>

                    <div className="mt-6 flex flex-wrap items-center gap-3">
                        <span className={`${kicker} text-[#9ec3f4]`}>Fiche instrument</span>
                        <span className="rounded-full bg-white/10 px-2.5 py-1 text-[11.5px] font-bold uppercase tracking-[0.03em]">
                            {instrument.status === 'active' ? 'Coté' : 'Suspendu'}
                        </span>
                        {instrument.live && (
                            <span className="rounded-full bg-coris-green px-2.5 py-1 text-[11.5px] font-bold uppercase tracking-[0.03em]">
                                Direct BRVM
                            </span>
                        )}
                    </div>

                    <h1 className="mt-3 font-head text-[32px] font-bold leading-[1.1] sm:text-[44px]">
                        {instrument.name}
                    </h1>
                    <p className="mt-2 text-[13px] text-[#bcd0ec]">
                        {instrument.symbol} · {instrument.sector ?? 'Secteur non renseigné'} ·{' '}
                        {instrument.currency}
                    </p>

                    <div className="mt-8 grid gap-4 sm:grid-cols-3">
                        <div className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5">
                            <div className="text-[13px] font-bold uppercase tracking-[0.03em] text-[#bcd0ec]">
                                Dernier cours
                            </div>
                            <div className="mt-2 font-head text-[30px] font-bold leading-none">
                                {instrument.price_xof == null
                                    ? '—'
                                    : formatNumber(instrument.price_xof, 2)}
                            </div>
                        </div>
                        <div className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5">
                            <div className="text-[13px] font-bold uppercase tracking-[0.03em] text-[#bcd0ec]">
                                Variation
                            </div>
                            <div
                                className={`mt-2 font-head text-[30px] font-bold leading-none ${
                                    Number(instrument.change_percent) > 0
                                        ? 'text-[#6ee7a8]'
                                        : Number(instrument.change_percent) < 0
                                          ? 'text-[#ff9aa4]'
                                          : ''
                                }`}
                            >
                                {instrument.change_percent == null
                                    ? '—'
                                    : formatChange(instrument.change_percent)}
                            </div>
                        </div>
                        <div className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5">
                            <div className="text-[13px] font-bold uppercase tracking-[0.03em] text-[#bcd0ec]">
                                Lot de négociation
                            </div>
                            <div className="mt-2 font-head text-[30px] font-bold leading-none">
                                {instrument.lot_size}
                            </div>
                        </div>
                    </div>

                    <p className="mt-4 text-[13px] text-[#bcd0ec]">
                        {instrument.observed_at
                            ? `Dernière cotation : ${instrument.observed_at}`
                            : 'Aucune cotation disponible'}
                    </p>
                </div>
            </section>

            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="grid gap-8 lg:grid-cols-[1.4fr_1fr]">
                        <div>
                            <span className={kicker}>Historique</span>
                            <h2 className={titleCls}>Dernières cotations</h2>
                            <div className="mt-6 overflow-x-auto rounded-2xl border border-coris-line shadow-coris-sm">
                                <table className="w-full min-w-[520px] border-collapse text-left">
                                    <thead>
                                        <tr className="bg-coris-blue-dd text-[12.5px] uppercase tracking-[0.04em] text-white">
                                            <th className="px-5 py-3.5 font-bold">Date</th>
                                            <th className="px-5 py-3.5 text-right font-bold">Cours</th>
                                            <th className="px-5 py-3.5 text-right font-bold">Variation</th>
                                            <th className="px-5 py-3.5 text-right font-bold">Volume</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {history.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan="4"
                                                    className="px-5 py-10 text-center text-[15px] text-coris-muted"
                                                >
                                                    Aucun historique local disponible.
                                                </td>
                                            </tr>
                                        )}
                                        {history.map((row) => (
                                            <tr
                                                key={`${row.observed_at}-${row.price_xof}`}
                                                className="border-t border-coris-line"
                                            >
                                                <td className="px-5 py-3.5 text-[14px] text-coris-muted">
                                                    {row.observed_at}
                                                </td>
                                                <td className="px-5 py-3.5 text-right font-head text-[15px] font-bold text-coris-ink">
                                                    {formatNumber(row.price_xof, 2)}
                                                </td>
                                                <td
                                                    className={`px-5 py-3.5 text-right text-[14px] font-bold ${upDown(row.change_percent)}`}
                                                >
                                                    {row.change_percent == null
                                                        ? '—'
                                                        : formatChange(row.change_percent)}
                                                </td>
                                                <td className="px-5 py-3.5 text-right text-[14px] text-coris-muted">
                                                    {row.volume == null
                                                        ? '—'
                                                        : formatNumber(row.volume)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div>
                            <span className={kicker}>Conditions</span>
                            <h2 className={titleCls}>Négociation</h2>
                            <div className="mt-6 space-y-4">
                                <div className="rounded-2xl border border-coris-line bg-coris-bg p-6">
                                    <h3 className="font-head text-[17px] font-bold text-coris-ink">
                                        Négociabilité
                                    </h3>
                                    <p className="mt-2 text-[14.5px] text-coris-muted">
                                        {instrument.is_tradable
                                            ? 'Valeur ouverte à la négociation via CORIS BOURSE.'
                                            : 'Valeur non négociable actuellement.'}
                                    </p>
                                </div>
                                <div className="rounded-2xl border border-coris-line bg-coris-bg p-6">
                                    <h3 className="font-head text-[17px] font-bold text-coris-ink">
                                        Frais estimés
                                    </h3>
                                    <p className="mt-2 text-[14.5px] text-coris-muted">
                                        Commission de {instrument.fee_bps} points de base, soit{' '}
                                        <b className="text-coris-ink">
                                            {instrument.estimated_fee_xof == null
                                                ? '—'
                                                : `${formatNumber(instrument.estimated_fee_xof)} FCFA`}
                                        </b>{' '}
                                        pour un lot au dernier cours (estimation, hors taxes et
                                        frais de marché).
                                    </p>
                                </div>
                                <div className="rounded-2xl border border-coris-line bg-white p-6">
                                    <h3 className="font-head text-[17px] font-bold text-coris-ink">
                                        Avertissement
                                    </h3>
                                    <p className="mt-2 text-[14.5px] leading-relaxed text-coris-muted">
                                        Investir en bourse comporte un risque de perte en capital.
                                        Les cours affichés sont différés et ne constituent pas un
                                        conseil en investissement.
                                    </p>
                                </div>
                            </div>

                            <a href="/marche" className={`${linkArrow} mt-6 inline-flex`}>
                                Revenir à la cote
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
