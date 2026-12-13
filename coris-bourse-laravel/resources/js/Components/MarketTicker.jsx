import { formatChange, formatNumber } from '../lib/ui';

/*
 * Bandeau de cotations défilant sous la barre de navigation (comme sur
 * coris-bourse.com) : indices BRVM puis valeurs, actualisés avec le même
 * relevé que la page. Un seul fond bleu, la liste double pour une boucle
 * continue — pause au survol.
 */
export default function MarketTicker({ market = {} }) {
    const indices = market.indices ?? [];
    const quotes = market.quotes ?? [];

    if (indices.length === 0 && quotes.length === 0) {
        return null;
    }

    const items = [
        ...indices.map((indice) => ({
            key: `i-${indice.name}`,
            symbol: indice.name,
            value: indice.value,
            change: indice.change,
        })),
        ...quotes.slice(0, 30).map((quote) => ({
            key: `q-${quote.symbol}`,
            symbol: quote.symbol,
            value: quote.close,
            change: quote.change,
        })),
    ];

    const loop = [...items, ...items];

const trendClass = (value) => {
    const change = Number(value ?? 0);

    return change > 0
        ? 'text-[#6ee7a8]'
        : change < 0
          ? 'text-[#ff9aa4]'
          : 'text-[#bcd0ec]';
};

    return (
        <div className="border-b border-white/10 bg-coris-blue-dd">
            <div className="mx-auto flex w-full max-w-site items-center">
                <div className="z-10 flex shrink-0 items-center gap-2 border-r border-white/15 bg-coris-red px-4 py-2.5 text-[12px] font-bold uppercase tracking-[0.05em] text-white">
                    <span
                        className={`h-2 w-2 rounded-full bg-white ${market.live ? 'animate-pulse' : 'opacity-60'}`}
                    />
                    {market.live ? 'Direct BRVM' : market.source ?? 'BRVM'}
                </div>

                <div className="group relative flex-1 overflow-hidden">
                    <div className="flex w-max animate-marquee items-center gap-7 py-2.5 pl-7 group-hover:[animation-play-state:paused]">
                        {loop.map((item) => (
                            <span
                                key={item.key}
                                className="flex shrink-0 items-center gap-2 text-[13px] leading-none"
                            >
                                <b className="font-head text-white">{item.symbol}</b>
                                <span className="text-[#bcd0ec]">
                                    {item.value == null ? '—' : formatNumber(item.value, 2)}
                                </span>
                                <span className={`font-bold ${trendClass(item.change)}`}>
                                    {item.change == null ? '—' : formatChange(item.change)}
                                </span>
                                <span className="text-white/20">|</span>
                            </span>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}
