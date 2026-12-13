import { Link } from '@inertiajs/react';
import PublicLayout from '../../Layouts/PublicLayout';
import { ArrowRight, Check, Phone } from '../../Components/Icons';
import { OFFICES, PAGES } from '../../lib/content';
import { kicker, linkArrow, sub, title as titleCls, wrap } from '../../lib/ui';

/*
 * Rendu générique des pages de contenu (textes issus de coris-bourse.com).
 * Déclarées dans lib/content.js puis routées par PublicContentController.
 */
export default function ContentPage({ slug }) {
    const page = PAGES[slug] ?? null;

    if (!page) {
        return (
            <PublicLayout title="Page introuvable" active="/">
                <section className="bg-white py-24">
                    <div className={wrap}>
                        <h1 className={titleCls}>Page introuvable</h1>
                        <Link href="/" className={`${linkArrow} mt-5 inline-flex`}>
                            Retour à l’accueil <ArrowRight className="h-4 w-4" />
                        </Link>
                    </div>
                </section>
            </PublicLayout>
        );
    }

    return (
        <PublicLayout title={`${page.title} — Coris Bourse`} active={page.active}>
            {/* ---------------------------------------------------------- Hero */}
            <section className="relative isolate overflow-hidden bg-coris-blue-dd text-white">
                <span className="pointer-events-none absolute -right-[140px] -top-[140px] h-[460px] w-[460px] rounded-full border-[1.5px] border-white/[0.07]" />
                <span className="pointer-events-none absolute -left-[90px] bottom-[-140px] h-[320px] w-[320px] rounded-full border-[1.5px] border-white/[0.06]" />

                <div className={`${wrap} relative z-10 py-12 sm:py-16`}>
                    <nav aria-label="Fil d’Ariane" className="text-[13px] text-[#9ec3f4]">
                        <Link href="/" className="transition hover:text-white">
                            Accueil
                        </Link>
                        {page.crumb?.map((part) => (
                            <span key={part}>
                                {' › '}
                                <span className="text-white/70">{part}</span>
                            </span>
                        ))}
                    </nav>

                    {page.headerLabel && (
                        <div className="mt-6 inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3.5 py-1.5 text-[12.5px] font-bold uppercase tracking-[0.04em] text-white">
                            {page.headerLabel}
                        </div>
                    )}

                    <div className="mt-5 flex flex-wrap items-center gap-3">
                        {page.kicker && (
                            <span className={`${kicker} text-[#9ec3f4]`}>{page.kicker}</span>
                        )}
                        {page.badge && (
                            <span className="rounded-full bg-coris-red px-3 py-1 text-[12px] font-bold text-white">
                                {page.badge}
                            </span>
                        )}
                    </div>

                    <h1 className="mt-3 max-w-4xl font-head text-[30px] font-bold leading-[1.12] sm:text-[42px]">
                        {page.heading}
                    </h1>
                    <p className="mt-4 max-w-3xl text-[16.5px] leading-relaxed text-[#bcd0ec]">
                        {page.lead}
                    </p>

                    {page.updated && (
                        <p className="mt-3 text-[13.5px] font-semibold text-[#9ec3f4]">
                            Dernière mise à jour : {page.updated}
                        </p>
                    )}

                    {page.chips?.length > 0 && <Chips items={page.chips} dark />}

                    {page.stats?.length > 0 && (
                        <div className="mt-9 grid gap-4 sm:grid-cols-3">
                            {page.stats.map((stat) => (
                                <div
                                    key={stat.label}
                                    className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5"
                                >
                                    <div className="font-head text-[32px] font-bold leading-none">
                                        {stat.value}
                                    </div>
                                    <div className="mt-2 text-[13.5px] leading-snug text-[#bcd0ec]">
                                        {stat.label}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            {/* ------------------------------------------------------ Sections */}
            {page.sections?.map((section, index) => (
                <section
                    key={`${section.kicker ?? ''}-${section.heading}`}
                    className={`${index % 2 === 0 ? 'bg-white' : 'bg-coris-bg'} py-[70px] max-md:py-12`}
                >
                    <div className={wrap}>
                        <div className="max-w-4xl">
                            {section.kicker && <span className={kicker}>{section.kicker}</span>}
                            <h2 className={titleCls}>{section.heading}</h2>
                        </div>

                        {section.text?.map((paragraph) => (
                            <p key={paragraph} className={`${sub} max-w-3xl`}>
                                {paragraph}
                            </p>
                        ))}

                        {section.quote && (
                            <blockquote className="mt-7 max-w-3xl border-l-4 border-coris-red pl-5 font-head text-[19px] font-semibold leading-snug text-coris-ink">
                                {section.quote}
                            </blockquote>
                        )}

                        {section.chips?.length > 0 && <Chips items={section.chips} />}

                        {section.fields?.length > 0 && (
                            <dl className="mt-6 max-w-4xl divide-y divide-coris-line overflow-hidden rounded-2xl border border-coris-line bg-white">
                                {section.fields.map(([term, description]) => (
                                    <div
                                        key={term}
                                        className="grid gap-1.5 p-5 sm:grid-cols-[260px_1fr] sm:gap-5"
                                    >
                                        <dt className="text-[14px] font-bold text-coris-ink">
                                            {term}
                                        </dt>
                                        <dd className="text-[15px] leading-relaxed text-coris-muted">
                                            {description}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        )}

                        {section.bullets?.length > 0 && (
                            <ul className="mt-6 grid gap-3 sm:grid-cols-2 lg:max-w-4xl">
                                {section.bullets.map((item) => (
                                    <li
                                        key={item}
                                        className="flex items-start gap-2.5 rounded-xl border border-coris-line bg-white p-4 text-[15px] font-semibold text-coris-ink"
                                    >
                                        <span className="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#eaf1fc] text-coris-blue">
                                            <Check className="h-3.5 w-3.5" />
                                        </span>
                                        {item}
                                    </li>
                                ))}
                            </ul>
                        )}

                        {section.textAfter?.map((paragraph) => (
                            <p key={paragraph} className={`${sub} max-w-3xl`}>
                                {paragraph}
                            </p>
                        ))}

                        {section.values?.length > 0 && (
                            <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {section.values.map((value) => (
                                    <div
                                        key={value.title}
                                        className="rounded-[14px] border border-coris-line bg-white p-6 shadow-coris-sm"
                                    >
                                        <h3 className="font-head text-[17px] font-bold text-coris-ink">
                                            {value.title}
                                        </h3>
                                        <p className="mt-2 text-[14.5px] leading-relaxed text-coris-muted">
                                            {value.text}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        )}

                        {section.cards?.length > 0 && (
                            <div className="mt-8 grid gap-6 md:grid-cols-2">
                                {section.cards.map((card) => (
                                    <Card key={card.title} card={card} />
                                ))}
                            </div>
                        )}

                        {section.timeline?.length > 0 && (
                            <ol className="mt-9 max-w-4xl">
                                {section.timeline.map((step, i) => (
                                    <li
                                        key={`${step.year}-${i}`}
                                        className="group grid gap-4 border-b border-coris-line py-6 sm:grid-cols-[110px_1fr]"
                                    >
                                        <div className="font-head text-[24px] font-bold leading-none text-coris-blue">
                                            {step.year}
                                        </div>
                                        <p className="text-[15.5px] leading-relaxed text-coris-muted">
                                            {step.text}
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        )}

                        {section.stats?.length > 0 && (
                            <div className="mt-8 grid gap-4 sm:grid-cols-3 lg:max-w-2xl">
                                {section.stats.map((stat) => (
                                    <div
                                        key={stat.label}
                                        className="rounded-[14px] border border-coris-line bg-white p-5"
                                    >
                                        <div className="font-head text-[30px] font-bold leading-none text-coris-blue">
                                            {stat.value}
                                        </div>
                                        <div className="mt-2 text-[13.5px] text-coris-muted">
                                            {stat.label}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}

                        {section.offices && (
                            <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {OFFICES.map((office) => (
                                    <div
                                        key={office.city}
                                        className="flex flex-col rounded-[14px] border border-coris-line bg-white p-6 shadow-coris-sm transition hover:-translate-y-0.5 hover:shadow-coris-md"
                                    >
                                        <span className="text-[12.5px] font-bold uppercase tracking-[0.04em] text-coris-red">
                                            {office.country}
                                        </span>
                                        <h3 className="mt-1.5 font-head text-[19px] font-bold text-coris-ink">
                                            {office.city}
                                        </h3>
                                        <div className="mt-3 space-y-1 text-[14.5px] leading-relaxed text-coris-muted">
                                            {office.lines.map((line) => (
                                                <p key={line}>{line}</p>
                                            ))}
                                        </div>
                                        <a
                                            href={`tel:${office.phone.replace(/\s/g, '')}`}
                                            className="mt-4 inline-flex items-center gap-2 text-[14.5px] font-bold text-coris-blue transition hover:text-coris-blue-d"
                                        >
                                            <Phone className="h-4 w-4" />
                                            {office.phone}
                                        </a>
                                    </div>
                                ))}
                            </div>
                        )}

                        {section.action && (
                            <a href={section.action[1]} className={`${linkArrow} mt-7 inline-flex`}>
                                {section.action[0]}
                                <ArrowRight className="h-4 w-4" />
                            </a>
                        )}
                    </div>
                </section>
            ))}

            {/* ----------------------------------------------------------- CTA */}
            {page.cta && (
                <section className="bg-white py-[70px] max-md:py-12">
                    <div className={wrap}>
                        <div className="grid items-center gap-10 rounded-[22px] bg-[radial-gradient(700px_400px_at_15%_120%,rgba(206,27,45,0.22),transparent_60%),linear-gradient(120deg,#143e7c,#1a4f9c)] p-9 text-white sm:p-14 lg:grid-cols-[1.3fr_1fr]">
                            <div>
                                <h2 className="font-head text-[30px] font-bold leading-tight sm:text-[34px]">
                                    {page.cta.heading}
                                </h2>
                                <p className="mt-3.5 max-w-xl text-[16.5px] leading-relaxed text-coris-pale">
                                    {page.cta.text}
                                </p>
                            </div>
                            <div className="flex flex-col gap-3.5">
                                {page.cta.actions.map(([label, href, kind]) =>
                                    kind === 'red' ? (
                                        <Link
                                            key={label}
                                            href={href}
                                            className="inline-flex items-center justify-center gap-2 rounded-lg bg-coris-red px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f] hover:shadow-coris-red"
                                        >
                                            {label}
                                        </Link>
                                    ) : (
                                        <Link
                                            key={label}
                                            href={href}
                                            className="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-7 py-[15px] text-[16px] font-bold text-coris-blue transition hover:-translate-y-px hover:shadow-coris-md"
                                        >
                                            {label}
                                        </Link>
                                    ),
                                )}
                            </div>
                        </div>
                    </div>
                </section>
            )}
        </PublicLayout>
    );
}

function Card({ card }) {
    return (
        <article className="flex flex-col rounded-2xl border border-coris-line bg-white p-6 shadow-coris-sm transition hover:-translate-y-0.5 hover:shadow-coris-md">
            {card.kicker && (
                <span className="text-[12.5px] font-bold uppercase tracking-[0.05em] text-coris-red">
                    {card.kicker}
                </span>
            )}
            <h3 className="mt-2 font-head text-[20px] font-bold leading-tight text-coris-ink">
                {card.title}
            </h3>
            {card.subtitle && (
                <p className="mt-1.5 text-[14px] font-semibold text-coris-blue">{card.subtitle}</p>
            )}
            {card.quote && (
                <p className="mt-3 font-head text-[15.5px] font-semibold text-coris-ink">
                    {card.quote}
                </p>
            )}
            {card.text && (
                <p className="mt-3 text-[15px] leading-relaxed text-coris-muted">{card.text}</p>
            )}

            {card.meta?.length > 0 && (
                <div className="mt-4 grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-coris-line">
                    {card.meta.map(([key, value]) => (
                        <div key={key} className="bg-coris-bg p-3">
                            <div className="text-[11.5px] font-semibold uppercase tracking-[0.04em] text-coris-muted-2">
                                {key}
                            </div>
                            <div className="mt-1 text-[14.5px] font-bold text-coris-ink">
                                {value}
                            </div>
                        </div>
                    ))}
                </div>
            )}

            {card.itemsTitle && (
                <div className="mt-5 text-[12.5px] font-bold uppercase tracking-[0.05em] text-coris-blue">
                    {card.itemsTitle}
                </div>
            )}

            {card.items?.length > 0 && (
                <ul className="mt-3 space-y-2">
                    {card.items.map((item) => (
                        <li
                            key={item}
                            className="flex items-start gap-2.5 text-[14.5px] leading-relaxed text-coris-muted"
                        >
                            <span className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-coris-red" />
                            {item}
                        </li>
                    ))}
                </ul>
            )}

            {card.note && (
                <p className="mt-4 rounded-xl bg-coris-bg p-4 text-[13.5px] leading-relaxed text-coris-muted">
                    {card.note}
                </p>
            )}

            {card.action && (
                <a
                    href={card.action[1]}
                    className="mt-5 inline-flex items-center gap-2 self-start rounded-lg border-[1.5px] border-coris-blue/25 px-4 py-2 text-[14px] font-bold text-coris-blue transition hover:border-coris-blue hover:bg-coris-blue hover:text-white"
                >
                    {card.action[0]}
                    <ArrowRight className="h-4 w-4" />
                </a>
            )}
        </article>
    );
}

function Chips({ items, dark = false }) {
    return (
        <div className="mt-6 flex flex-wrap gap-2.5">
            {items.map((item) => (
                <span
                    key={item}
                    className={`rounded-full px-3.5 py-1.5 text-[13.5px] font-semibold ${
                        dark
                            ? 'border border-white/25 bg-white/10 text-white'
                            : 'border border-coris-line bg-white text-coris-ink'
                    }`}
                >
                    {item}
                </span>
            ))}
        </div>
    );
}
