import { useEffect, useState } from 'react';

/*
 * Carrousel d'opérations du marché (2 émissions), fidèle à coris-bourse.com :
 * les deux cartes d'émission restent affichées côte à côte, seule la photo
 * d'arrière-plan alterne (autoplay 7 s, flèches et barres de progression).
 */
export default function HeroCarousel({ slides = [] }) {
    const [index, setIndex] = useState(0);
    const [paused, setPaused] = useState(false);

    const count = slides.length;

    useEffect(() => {
        if (count < 2 || paused) return undefined;

        const timer = window.setInterval(() => {
            setIndex((current) => (current + 1) % count);
        }, 7000);

        return () => window.clearInterval(timer);
    }, [count, index, paused]);

    if (count === 0) return null;

    const go = (delta) => setIndex((current) => (current + delta + count) % count);

    return (
        <div
            className="relative"
            onMouseEnter={() => setPaused(true)}
            onMouseLeave={() => setPaused(false)}
        >
            {/* ---------- Arrière-plan photo : seule couche qui change ---------- */}
            <div className="absolute inset-0 overflow-hidden" aria-hidden="true">
                {slides.map((slide, position) => (
                    <img
                        key={slide.slug}
                        src={slide.image}
                        alt=""
                        aria-hidden="true"
                        className={`absolute inset-0 h-full w-full object-cover transition-opacity duration-700 ${
                            position === index ? 'opacity-100' : 'opacity-0'
                        }`}
                    />
                ))}
                <div className="absolute inset-0 bg-[#08142c]/45" />
            </div>

            <div className="relative z-10">
                <div className="mb-5 inline-flex items-center gap-2.5 rounded-full border border-white/25 bg-white/10 px-4 py-1.5 text-[12.5px] font-bold uppercase tracking-[0.06em] text-white backdrop-blur">
                    <span className="relative flex h-2 w-2">
                        <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-coris-wa opacity-70" />
                        <span className="relative inline-flex h-2 w-2 rounded-full bg-coris-wa" />
                    </span>
                    {slides[index].state === 'open'
                        ? 'Souscription ouverte'
                        : 'Introduction en bourse · BRVM'}
                </div>

                {/* ---------- Les deux cartes d'émission, côte à côte ---------- */}
                <div className="grid gap-5 md:grid-cols-2">
                    {slides.map((slide, position) => (
                        <div
                            key={slide.slug}
                            onClick={() => setIndex(position)}
                            className="cursor-pointer transition"
                        >
                            <IpoSlide slide={slide} />
                        </div>
                    ))}
                </div>

                {/* ---------- Navigation : pilote le fond uniquement ---------- */}
                <div className="mt-7 flex items-center gap-3">
                    <ArrowButton label="Émission précédente" onClick={() => go(-1)} direction="left" />

                    <div className="flex flex-1 items-center gap-3" role="tablist" aria-label="Arrière-plan du carrousel">
                        {slides.map((slide, position) => (
                            <button
                                key={slide.slug}
                                type="button"
                                role="tab"
                                aria-selected={position === index}
                                aria-label={`${slide.issuer} (${position + 1}/${count})`}
                                onClick={() => setIndex(position)}
                                className="group h-6 min-w-0 flex-1 cursor-pointer bg-transparent p-0"
                            >
                                <span className="block h-[3px] w-full overflow-hidden rounded-full bg-white/25">
                                    <span
                                        key={`${slide.slug}-${position === index ? index : 'idle'}`}
                                        className={`block h-full rounded-full bg-white ${
                                            position === index && !paused
                                                ? 'animate-progress'
                                                : position === index
                                                  ? 'w-full'
                                                  : 'w-0'
                                        }`}
                                    />
                                </span>
                            </button>
                        ))}
                    </div>

                    <ArrowButton label="Émission suivante" onClick={() => go(1)} direction="right" />
                </div>
            </div>
        </div>
    );
}

function ArrowButton({ label, onClick, direction }) {
    return (
        <button
            type="button"
            aria-label={label}
            onClick={onClick}
            className="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-white/10 text-white transition hover:bg-white/20"
        >
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                {direction === 'left' ? (
                    <polyline points="15 18 9 12 15 6" />
                ) : (
                    <polyline points="9 18 15 12 9 6" />
                )}
            </svg>
        </button>
    );
}

function IpoSlide({ slide }) {
    const frame =
        'relative h-full rounded-2xl border border-white/20 bg-[#071126]/70 p-5 backdrop-blur-xl transition sm:p-6';

    if (slide.state === 'closed') {
        return (
            <article className={frame}>
                <div className="flex items-start justify-between gap-3">
                    <div className="inline-flex flex-col gap-1 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5">
                        <span className="text-[11px] font-bold uppercase tracking-[0.08em] text-white">
                            Souscriptions clôturées
                        </span>
                        <span className="font-head text-[15.5px] font-bold text-white">
                            {slide.opening === 'Introduction en bourse' ? '30.11.2026' : slide.opening}
                        </span>
                        <span className="text-[12px] text-coris-soft">{slide.closing}</span>
                    </div>
                </div>

                <h2 className="mt-4 font-head text-[20px] font-bold leading-tight text-white sm:text-[23px]">
                    {slide.title}
                </h2>

                <div className="mt-3 flex flex-wrap gap-x-6 gap-y-1.5 text-[14px] text-coris-pale">
                    <span>
                        Prix de l’action <b className="font-head text-white">{slide.price}</b> FCFA
                    </span>
                    <span>
                        Montant <b className="font-head text-white">{slide.amount}</b> FCFA
                    </span>
                </div>

                <div className="mt-4 rounded-xl bg-white/10 p-3.5">
                    <div className="font-head text-[14.5px] font-bold text-white">
                        Merci pour votre confiance
                    </div>
                    <p className="mt-1 text-[13.5px] leading-relaxed text-coris-pale">{slide.lead}</p>
                </div>

                <div className="mt-5 flex flex-wrap gap-2.5">
                    <a
                        href="#operations"
                        className="inline-flex items-center gap-2 rounded-lg border-[1.5px] border-white/35 px-4 py-2.5 text-[14px] font-bold text-white transition hover:bg-white/10"
                    >
                        Suivre ma souscription →
                    </a>
                    <a
                        href="#operations"
                        className="inline-flex items-center gap-2 rounded-lg border-[1.5px] border-white/35 px-4 py-2.5 text-[14px] font-bold text-white transition hover:bg-white/10"
                    >
                        Voir l’opération
                    </a>
                </div>

                <div className="mt-4 flex flex-wrap items-center justify-between gap-3 text-[12.5px] text-coris-soft">
                    <span>
                        Pas encore client ?{' '}
                        <a href="#offre" className="font-bold text-white underline">
                            Ouvrir un compte-titres
                        </a>
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                        <ShieldIcon /> {slide.visa}
                    </span>
                </div>
            </article>
        );
    }

    return (
        <article className={frame}>
            <div className="flex items-center justify-between gap-3">
                <div className="font-head text-[14.5px] font-semibold text-[#8fb8ee]">{slide.issuer}</div>
            </div>

            <h2 className="mt-2.5 font-head text-[20px] font-bold leading-tight text-white sm:text-[23px]">
                {slide.title}
            </h2>
            <p className="mt-2 text-[14px] leading-relaxed text-coris-pale">{slide.lead}</p>

            <div className="mt-4 grid grid-cols-3 gap-2.5">
                <Stat label="Prix de l’action" value={slide.price} unit="FCFA" primary />
                <Stat label="Montant" value={slide.amount} unit="FCFA" />
                <Stat label="Dès" value={slide.minimum} />
            </div>

            <div className="mt-4">
                <div className="flex items-center justify-between text-[12.5px] font-semibold text-coris-pale">
                    <span>{slide.opening}</span>
                    <span>{slide.closing}</span>
                </div>
                <div className="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-white/20">
                    <div className="h-full w-1/3 rounded-full bg-white" />
                </div>
            </div>

            {slide.early && (
                <div className="mt-3 inline-flex items-center gap-2 rounded-lg bg-white/10 px-3 py-2 text-[12.5px] font-semibold text-white">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.4">
                        <path d="M6 2h12M6 22h12M7 2v4a5 5 0 0 0 10 0V2M7 22v-4a5 5 0 0 0-10 0v4" />
                    </svg>
                    {slide.early}
                </div>
            )}

            <div className="mt-5 flex flex-wrap gap-2.5">
                <a
                    href="#operations"
                    className="inline-flex items-center gap-2 rounded-lg bg-coris-red px-4 py-2.5 text-[14px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f] hover:shadow-coris-red"
                >
                    Souscrire en ligne →
                </a>
                <a
                    href="#operations"
                    className="inline-flex items-center gap-2 rounded-lg border-[1.5px] border-white/35 px-4 py-2.5 text-[14px] font-bold text-white transition hover:bg-white/10"
                >
                    Découvrir l’opération
                </a>
            </div>

            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 text-[12.5px] text-coris-soft">
                <span>
                    Déjà souscrit ?{' '}
                    <a href="#operations" className="font-bold text-white underline">
                        Suivre ma souscription
                    </a>
                </span>
                <span className="inline-flex items-center gap-1.5">
                    <ShieldIcon /> {slide.visa}
                </span>
            </div>
        </article>
    );
}

function Stat({ label, value, unit, primary = false }) {
    return (
        <div
            className={`rounded-xl border p-3 ${
                primary ? 'border-white/30 bg-white/15' : 'border-white/10 bg-white/5'
            }`}
        >
            <div className="text-[11px] font-semibold uppercase tracking-[0.04em] text-coris-soft">
                {label}
            </div>
            <div
                className={`mt-1 font-head font-bold leading-none text-white ${
                    primary ? 'text-[20px]' : 'text-[15px]'
                }`}
            >
                {value}
                {unit && <span className="ml-1 text-[11px] font-semibold text-coris-pale">{unit}</span>}
            </div>
        </div>
    );
}

function ShieldIcon() {
    return (
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" strokeWidth="2">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
        </svg>
    );
}
