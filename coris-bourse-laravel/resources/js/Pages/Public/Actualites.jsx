import { useState } from 'react';
import PublicLayout from '../../Layouts/PublicLayout';
import { ArrowRight } from '../../Components/Icons';
import { kicker, linkArrow, sub, title as titleCls, wrap } from '../../lib/ui';

const FILTERS = ['Tout', 'Marché', 'Événements', 'Institutionnel', 'Diaspora', 'Formation'];

const FEATURED = {
    tag: 'À la une',
    date: '30 novembre 2026',
    title: 'Devenez actionnaire de Coris Bank International Côte d’Ivoire',
    image: '/assets/img/news-ci.png',
};

const POPULAR = [
    { rank: '1', title: 'Comment souscrire à une obligation depuis l’étranger', meta: 'Diaspora · 3 200 vues' },
    { rank: '2', title: 'BRVM : les valeurs à suivre en 2026', meta: 'Marché · 2 750 vues' },
    { rank: '3', title: 'Gestion libre ou sous mandat : que choisir ?', meta: 'Formation · 1 980 vues' },
];

const SOCIALS = [
    { name: 'LinkedIn', meta: '4 200 abonnés' },
    { name: 'Facebook', meta: '8 900 abonnés' },
    { name: 'WhatsApp', meta: 'Chaîne officielle' },
];

/*
 * « Actualités » : fil d'actualités de coris-bourse.com/actualites (mêmes
 * articles, mêmes filtres, newsletter et articles populaires).
 */
export default function Actualites({ market = {}, news = [] }) {
    const [subscribed, setSubscribed] = useState(false);

    return (
        <PublicLayout title="Actualités — Coris Bourse" active="/actualites" market={market}>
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
                            <span className="text-white/70">Actualités</span>
                        </span>
                    </nav>

                    <span className={`${kicker} mt-6 inline-block text-[#9ec3f4]`}>Actualités</span>
                    <h1 className="mt-3 font-head text-[32px] font-bold leading-[1.1] sm:text-[44px]">
                        Actualités
                    </h1>
                    <p className="mt-4 max-w-3xl text-[16.5px] leading-relaxed text-[#bcd0ec]">
                        Marchés financiers, événements et nouvelles de Coris Bourse.
                    </p>

                    <div className="mt-8 flex flex-wrap gap-2.5">
                        {FILTERS.map((filter, index) => (
                            <span
                                key={filter}
                                className={`cursor-default rounded-full px-3.5 py-1.5 text-[13.5px] font-semibold transition ${
                                    index === 0
                                        ? 'bg-coris-red text-white'
                                        : 'border border-white/25 bg-white/10 text-white hover:bg-white/20'
                                }`}
                            >
                                {filter}
                            </span>
                        ))}
                    </div>
                </div>
            </section>

            {/* --------------------------------------------------- À la une */}
            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="grid items-center gap-8 rounded-2xl border border-coris-line bg-coris-bg p-6 sm:p-8 lg:grid-cols-2">
                        <div className="relative h-[240px] overflow-hidden rounded-xl bg-white">
                            <img
                                src={FEATURED.image}
                                alt=""
                                className="h-full w-full object-cover"
                            />
                            <span className="absolute left-4 top-4 rounded-md bg-coris-red px-2.5 py-1 text-[11.5px] font-bold uppercase tracking-[0.04em] text-white">
                                {FEATURED.tag}
                            </span>
                        </div>
                        <div>
                            <div className="flex items-center gap-3 text-[13px] font-semibold text-coris-muted">
                                <span className="rounded-md bg-[#eaf1fc] px-2 py-1 text-[11.5px] font-bold uppercase tracking-[0.03em] text-coris-blue">
                                    Marché
                                </span>
                                <span>{FEATURED.date}</span>
                            </div>
                            <h2 className="mt-4 font-head text-[26px] font-bold leading-tight text-coris-ink sm:text-[30px]">
                                {FEATURED.title}
                            </h2>
                            <a href="/devenir-client" className={`${linkArrow} mt-5 inline-flex`}>
                                Lire l’article complet
                                <ArrowRight className="h-4 w-4" />
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            {/* ------------------------------------------ Derniers articles */}
            <section className="border-t border-coris-line bg-coris-bg py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="mb-8 flex flex-col items-start justify-between gap-6 md:flex-row md:items-end">
                        <div>
                            <span className={kicker}>Derniers articles</span>
                            <h2 className={titleCls}>Le fil Coris Bourse</h2>
                            <p className={sub}>
                                Les dernières nouvelles de la BRVM et de la zone UEMOA.
                            </p>
                        </div>
                        <a href="/" className={linkArrow}>
                            Voir tout
                            <ArrowRight className="h-4 w-4" />
                        </a>
                    </div>

                    <div className="grid gap-6 md:grid-cols-3">
                        {news.map((article) => (
                            <article
                                key={article.title}
                                className="overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm transition hover:-translate-y-1 hover:shadow-coris-md"
                            >
                                <div className="relative h-[180px] overflow-hidden border-b border-coris-line bg-coris-bg">
                                    <img
                                        src={article.image}
                                        alt=""
                                        className="h-full w-full object-cover"
                                    />
                                    <span className="absolute left-4 top-4 rounded-md bg-white/95 px-2 py-1 text-[11.5px] font-bold uppercase tracking-[0.03em] text-coris-blue">
                                        {article.category}
                                    </span>
                                </div>
                                <div className="p-6">
                                    <div className="flex items-center justify-between text-[12.5px] font-semibold text-coris-muted-2">
                                        <span>Marché</span>
                                        <span>{article.date}</span>
                                    </div>
                                    <h3 className="mt-3 font-head text-[17.5px] font-bold leading-snug text-coris-ink">
                                        {article.title}
                                    </h3>
                                </div>
                            </article>
                        ))}
                    </div>
                </div>
            </section>

            {/* ---------------------------------- Newsletter + réseaux + pop. */}
            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="grid gap-6 lg:grid-cols-3">
                        <div className="rounded-2xl bg-[linear-gradient(120deg,#143e7c,#1a4f9c)] p-7 text-white lg:col-span-2">
                            <h2 className="font-head text-[24px] font-bold leading-tight">
                                Recevez notre newsletter
                            </h2>
                            <p className="mt-3 max-w-xl text-[15.5px] leading-relaxed text-[#bcd0ec]">
                                Cours, analyses et nouvelles émissions, directement dans votre
                                boîte mail chaque semaine.
                            </p>
                            {subscribed ? (
                                <p className="mt-5 rounded-lg border border-white/25 bg-white/10 px-4 py-3 text-[15px] font-semibold text-white">
                                    Merci ! Votre inscription à la newsletter est enregistrée.
                                </p>
                            ) : (
                                <form
                                    className="mt-5 flex flex-col gap-3 sm:flex-row"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        setSubscribed(true);
                                    }}
                                >
                                    <input
                                        type="email"
                                        required
                                        placeholder="Votre adresse email"
                                        aria-label="Votre adresse email"
                                        className="flex-1 rounded-lg border-[1.5px] border-white/25 bg-white/10 px-4 py-3 text-[15px] text-white outline-none transition placeholder:text-[#bcd0ec] focus:border-white"
                                    />
                                    <button
                                        type="submit"
                                        className="cursor-pointer rounded-lg bg-coris-red px-6 py-3 text-[15px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f]"
                                    >
                                        S’abonner gratuitement
                                    </button>
                                </form>
                            )}
                            <p className="mt-3 text-[12.5px] text-[#9fb6d8]">
                                En vous abonnant, vous acceptez de recevoir nos communications.
                                Désabonnement en un clic.
                            </p>
                        </div>

                        <div className="flex flex-col gap-6">
                            <div className="rounded-2xl border border-coris-line bg-coris-bg p-7">
                                <h3 className="font-head text-[19px] font-bold text-coris-ink">
                                    Suivez-nous
                                </h3>
                                <div className="mt-4 space-y-3">
                                    {SOCIALS.map((social) => (
                                        <div
                                            key={social.name}
                                            className="flex items-center justify-between rounded-lg border border-coris-line bg-white px-4 py-3"
                                        >
                                            <span className="text-[15px] font-bold text-coris-ink">
                                                {social.name}
                                            </span>
                                            <span className="text-[13px] text-coris-muted">
                                                {social.meta}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            <div className="rounded-2xl border border-coris-line bg-coris-bg p-7">
                                <h3 className="font-head text-[19px] font-bold text-coris-ink">
                                    Articles populaires
                                </h3>
                                <ol className="mt-4 space-y-3">
                                    {POPULAR.map((item) => (
                                        <li
                                            key={item.rank}
                                            className="flex gap-3 rounded-lg bg-white p-3.5"
                                        >
                                            <span className="font-head text-[20px] font-bold leading-none text-coris-red">
                                                {item.rank}
                                            </span>
                                            <span>
                                                <span className="block text-[14.5px] font-semibold leading-snug text-coris-ink">
                                                    {item.title}
                                                </span>
                                                <span className="mt-1 block text-[12.5px] text-coris-muted-2">
                                                    {item.meta}
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
