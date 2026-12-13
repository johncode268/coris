import { useState } from 'react';

/*
 * Carrousel des deux vidéos (spot institutionnel + tutoriel application).
 *
 * Les deux cartes restent affichées côte à côte : c'est uniquement le
 * fond du carrousel (visuel en arrière-plan) qui alterne entre les deux
 * vidéos. Les flèches et les pastilles ne pilotent donc que l'arrière-plan.
 */
export default function VideoCarousel({ videos = [] }) {
    const [index, setIndex] = useState(0);
    const count = videos.length;

    if (count === 0) return null;

    const active = videos[index];
    const go = (delta) => setIndex((current) => (current + delta + count) % count);

    return (
        <div className="relative overflow-hidden rounded-2xl border border-white/15">
            {/* -------------------- Arrière-plan : seule couche qui change */}
            <div className="absolute inset-0" aria-hidden="true">
                {videos.map((video, position) => (
                    <div
                        key={video.poster || video.src}
                        className="absolute inset-0 bg-cover bg-center transition-opacity duration-700"
                        style={{
                            backgroundImage: `url(${video.poster})`,
                            opacity: position === index ? 1 : 0,
                        }}
                    />
                ))}
                <div className="absolute inset-0 bg-[#071126]/85" />
                <div className="absolute inset-0 bg-gradient-to-br from-coris-blue-dd/95 via-[#0b1f3a]/85 to-coris-blue-d/80" />
            </div>

            {/* --------------------------- Les deux cartes, côte à côte */}
            <div className="relative p-5 sm:p-7">
                <div className="grid gap-5 sm:grid-cols-2">
                    {videos.map((video, position) => {
                        const isActive = position === index;

                        return (
                            <article
                                key={video.src}
                                onClick={() => setIndex(position)}
                                className={`group cursor-pointer overflow-hidden rounded-xl bg-white/[0.07] backdrop-blur transition ${
                                    isActive
                                        ? 'border border-coris-red/70 shadow-[0_10px_30px_rgba(0,0,0,0.35)]'
                                        : 'border border-white/15 hover:border-white/40'
                                }`}
                            >
                                <div className="relative aspect-video bg-[#0b1f3a]">
                                    <video
                                        className="h-full w-full object-cover"
                                        controls
                                        preload="metadata"
                                        poster={video.poster}
                                        src={video.src}
                                        onClick={(event) => event.stopPropagation()}
                                    />

                                    <span className="pointer-events-none absolute left-3 top-3 rounded-md bg-coris-red px-2.5 py-1 text-[11.5px] font-bold uppercase tracking-[0.04em] text-white">
                                        {video.tag}
                                    </span>

                                    {isActive && (
                                        <span className="pointer-events-none absolute right-3 top-3 rounded-md bg-black/65 px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.04em] text-white">
                                            Fond actif
                                        </span>
                                    )}
                                </div>

                                <div className="p-4">
                                    <h4 className="font-head text-[16px] font-bold text-white">
                                        {video.title}
                                    </h4>
                                    <div className="mt-1.5 flex items-center gap-2 text-[13px] text-[#bcd0ec]">
                                        <span>{video.meta}</span>
                                        <span className="h-1 w-1 rounded-full bg-white/40" />
                                        <span>
                                            {position + 1} / {count}
                                        </span>
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </div>

                {/* -------------------------- Navigation du fond uniquement */}
                <div className="mt-5 flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center">
                    <p className="text-[13.5px] text-[#bcd0ec]">
                        Arrière-plan : <span className="font-bold text-white">{active.title}</span>
                    </p>

                    <div className="flex items-center gap-3" role="tablist" aria-label="Arrière-plan du carrousel">
                        <button
                            type="button"
                            aria-label="Arrière-plan précédent"
                            onClick={() => go(-1)}
                            className="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border border-white/30 bg-black/40 text-white transition hover:bg-black/70"
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                                <polyline points="15 18 9 12 15 6" />
                            </svg>
                        </button>

                        {videos.map((video, position) => (
                            <button
                                key={video.src}
                                type="button"
                                role="tab"
                                aria-selected={position === index}
                                aria-label={`Arrière-plan : ${video.title}`}
                                onClick={() => setIndex(position)}
                                className={`h-2.5 cursor-pointer rounded-full transition-all ${
                                    position === index
                                        ? 'w-8 bg-coris-red'
                                        : 'w-2.5 bg-white/30 hover:bg-white/60'
                                }`}
                            />
                        ))}

                        <button
                            type="button"
                            aria-label="Arrière-plan suivant"
                            onClick={() => go(1)}
                            className="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border border-white/30 bg-black/40 text-white transition hover:bg-black/70"
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2">
                                <polyline points="9 18 15 12 9 6" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
