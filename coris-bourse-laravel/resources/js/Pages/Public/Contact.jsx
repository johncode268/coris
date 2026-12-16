import { useState } from 'react';
import PublicLayout from '../../Layouts/PublicLayout';
import { Mail, MapPin, Phone, WhatsApp } from '../../Components/Icons';
import { OFFICES } from '../../lib/content';
import { api } from '../../bootstrap';
import { kicker, label as labelCls, select as selectCls, sub, title as titleCls, wrap } from '../../lib/ui';

const TOPICS = [
    'Ouverture de compte',
    'Souscription obligataire',
    'Question diaspora',
    'Données personnelles',
    'Autre',
    'Plainte / Réclamation',
];

const COUNTRIES = [
    'Burkina Faso',
    "Côte d'Ivoire",
    'Mali',
    'Togo',
    'Sénégal',
    'France (diaspora)',
    'Autre',
];

const TABS = ['Ouaga', 'Abidjan', 'Lomé', 'Bobo', 'Bamako'];
const TAB_OFFICE = {
    Ouaga: 'Ouagadougou',
    Abidjan: 'Abidjan',
    Lomé: 'Lomé',
    Bobo: 'Bobo-Dioulasso',
    Bamako: 'Bamako',
};

const CATEGORY_BY_TOPIC = {
    'Ouverture de compte': 'information',
    'Souscription obligataire': 'information',
    'Question diaspora': 'information',
    'Données personnelles': 'autre',
    Autre: 'autre',
    'Plainte / Réclamation': 'reclamation',
};

/*
 * « Contact » : coordonnées, bureaux et formulaire de coris-bourse.com/contact.
 * La demande est enregistrée côté serveur (aucune donnée n'est envoyée par un
 * lien mailto) puis traitée par le personnel habilité.
 */
export default function Contact({ market = {} }) {
    const [office, setOffice] = useState('Ouaga');
    const [busy, setBusy] = useState(false);
    const [sent, setSent] = useState(null);
    const [error, setError] = useState(null);

    const current = OFFICES.find((item) => item.city === TAB_OFFICE[office]) ?? OFFICES[1];

    const submit = async (event) => {
        event.preventDefault();
        const form = event.currentTarget;
        const data = new FormData(form);
        const topic = String(data.get('topic') ?? 'Autre');

        setBusy(true);
        setError(null);
        setSent(null);

        try {
            const payload = await api('/api/v1/public/contact', {
                method: 'POST',
                body: {
                    full_name: String(data.get('name') ?? ''),
                    email: String(data.get('email') ?? ''),
                    phone_e164: data.get('phone') ? String(data.get('phone')) : null,
                    category: CATEGORY_BY_TOPIC[topic] ?? 'autre',
                    subject: topic,
                    message: `Pays : ${data.get('country') ?? ''}\n\n${data.get('message') ?? ''}`,
                    locale: 'fr',
                },
            });

            setSent(payload?.reference ?? 'ok');
            form.reset();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <PublicLayout title="Contact — Coris Bourse" active="/contact" market={market}>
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
                            <span className="text-white/70">Contact</span>
                        </span>
                    </nav>

                    <span className={`${kicker} mt-6 inline-block text-[#9ec3f4]`}>Contact</span>
                    <h1 className="mt-3 font-head text-[32px] font-bold leading-[1.1] sm:text-[44px]">
                        Parlons de votre projet d’investissement
                    </h1>
                    <p className="mt-4 max-w-3xl text-[16.5px] leading-relaxed text-[#bcd0ec]">
                        Une question, un accompagnement, une ouverture de compte ? Nos équipes vous
                        répondent depuis Ouagadougou, Bobo-Dioulasso, Abidjan, Lomé et Bamako.
                    </p>

                    <div className="mt-8 grid gap-4 sm:grid-cols-3">
                        <a
                            href="mailto:corisbourse@coris-bourse.com"
                            className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5 transition hover:bg-white/[0.12]"
                        >
                            <Mail className="h-5 w-5 text-[#9ec3f4]" />
                            <div className="mt-3 text-[13px] font-bold uppercase tracking-[0.04em] text-[#9ec3f4]">
                                Par email
                            </div>
                            <div className="mt-1 break-all font-head text-[16px] font-bold">
                                corisbourse@coris-bourse.com
                            </div>
                            <div className="mt-1 text-[13px] text-[#bcd0ec]">
                                Réponse sous 24h ouvrées
                            </div>
                        </a>

                        <a
                            href="tel:+22625331485"
                            className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5 transition hover:bg-white/[0.12]"
                        >
                            <Phone className="h-5 w-5 text-[#9ec3f4]" />
                            <div className="mt-3 text-[13px] font-bold uppercase tracking-[0.04em] text-[#9ec3f4]">
                                Par téléphone
                            </div>
                            <div className="mt-1 font-head text-[16px] font-bold">
                                +226 25 33 14 85
                            </div>
                            <div className="mt-1 text-[13px] text-[#bcd0ec]">
                                Lun–Ven · 8h–17h GMT
                            </div>
                        </a>

                        <a
                            href="https://wa.me/22658083030"
                            target="_blank"
                            rel="noreferrer noopener"
                            className="rounded-[14px] border border-white/15 bg-white/[0.07] p-5 transition hover:bg-white/[0.12]"
                        >
                            <WhatsApp className="h-5 w-5 text-coris-wa" />
                            <div className="mt-3 text-[13px] font-bold uppercase tracking-[0.04em] text-[#9ec3f4]">
                                Par WhatsApp
                            </div>
                            <div className="mt-1 font-head text-[16px] font-bold">
                                +226 58 08 30 30
                            </div>
                            <div className="mt-1 text-[13px] text-[#bcd0ec]">
                                Idéal pour la diaspora
                            </div>
                        </a>
                    </div>
                </div>
            </section>

            {/* --------------------------------------------------- Nos bureaux */}
            <section className="bg-white py-[70px] max-md:py-12">
                <div className={wrap}>
                    <span className={kicker}>Nos bureaux</span>
                    <h2 className={titleCls}>Présents là où vous êtes</h2>

                    <div className="mt-6 flex flex-wrap gap-2">
                        {TABS.map((tab) => (
                            <button
                                key={tab}
                                type="button"
                                onClick={() => setOffice(tab)}
                                className={`cursor-pointer rounded-lg border-[1.5px] px-4 py-2 text-[14px] font-bold transition ${
                                    office === tab
                                        ? 'border-coris-blue bg-coris-blue text-white'
                                        : 'border-coris-line bg-white text-coris-ink hover:border-coris-blue hover:text-coris-blue'
                                }`}
                            >
                                {tab}
                            </button>
                        ))}
                    </div>

                    <div className="mt-6 grid gap-6 rounded-2xl border border-coris-line bg-coris-bg p-7 md:grid-cols-[1.2fr_1fr]">
                        <div>
                            <div className="text-[13px] font-bold uppercase tracking-[0.04em] text-coris-red">
                                {current.country}
                            </div>
                            <h3 className="mt-1.5 font-head text-[24px] font-bold text-coris-ink">
                                {current.city}
                            </h3>
                            <div className="mt-4 space-y-1.5 text-[15.5px] leading-relaxed text-coris-muted">
                                {current.lines.map((line) => (
                                    <p key={line}>{line}</p>
                                ))}
                            </div>
                            <a
                                href={`tel:${current.phone.replace(/\s/g, '')}`}
                                className="mt-4 inline-flex items-center gap-2 text-[15px] font-bold text-coris-blue transition hover:text-coris-blue-d"
                            >
                                <Phone className="h-4 w-4" />
                                {current.phone}
                            </a>
                        </div>

                        <div className="flex items-center justify-center rounded-xl border border-coris-line bg-white p-6">
                            <div className="text-center text-coris-muted-2">
                                <MapPin className="mx-auto h-8 w-8" />
                                <p className="mt-3 text-[14px]">
                                    Bureau Coris Bourse — {current.city}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* ------------------------------------------------------- Formulaire */}
            <section className="border-t border-coris-line bg-coris-bg py-[70px] max-md:py-12">
                <div className={wrap}>
                    <div className="grid gap-8 lg:grid-cols-[1fr_1.3fr]">
                        <div>
                            <span className={kicker}>Écrivez-nous</span>
                            <h2 className={titleCls}>Écrivez-nous</h2>
                            <p className={sub}>
                                Une question, une demande ou une réclamation : remplissez le
                                formulaire, nous revenons vers vous rapidement.
                            </p>

                            <div className="mt-7 space-y-4">
                                {OFFICES.slice(1).map((item) => (
                                    <div
                                        key={item.city}
                                        className="rounded-xl border border-coris-line bg-white p-5"
                                    >
                                        <div className="text-[12.5px] font-bold uppercase tracking-[0.04em] text-coris-red">
                                            {item.country}
                                        </div>
                                        <div className="mt-1 font-head text-[17px] font-bold text-coris-ink">
                                            {item.city}
                                        </div>
                                        <div className="mt-2 text-[14px] leading-relaxed text-coris-muted">
                                            {item.lines.join(' · ')}
                                        </div>
                                        <div className="mt-1.5 text-[14px] font-semibold text-coris-blue">
                                            {item.phone}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <form
                            onSubmit={submit}
                            className="rounded-2xl border border-coris-line bg-white p-7 shadow-coris-sm"
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="sm:col-span-2">
                                    <label className={labelCls} htmlFor="topic">
                                        Votre demande concerne *
                                    </label>
                                    <select
                                        id="topic"
                                        name="topic"
                                        required
                                        defaultValue={TOPICS[0]}
                                        className={selectCls}
                                    >
                                        {TOPICS.map((topic) => (
                                            <option key={topic} value={topic}>
                                                {topic}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className={labelCls} htmlFor="name">
                                        Nom complet *
                                    </label>
                                    <input
                                        id="name"
                                        name="name"
                                        required
                                        autoComplete="name"
                                        className="w-full rounded-lg border-[1.5px] border-coris-line bg-white px-4 py-2.5 text-[15px] text-coris-ink outline-none transition focus:border-coris-blue"
                                    />
                                </div>

                                <div>
                                    <label className={labelCls} htmlFor="country">
                                        Pays de résidence *
                                    </label>
                                    <select
                                        id="country"
                                        name="country"
                                        required
                                        defaultValue={COUNTRIES[0]}
                                        className={selectCls}
                                    >
                                        <option value="" disabled>
                                            Choisissez un pays…
                                        </option>
                                        {COUNTRIES.map((country) => (
                                            <option key={country} value={country}>
                                                {country}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label className={labelCls} htmlFor="email">
                                        Email *
                                    </label>
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        required
                                        autoComplete="email"
                                        className="w-full rounded-lg border-[1.5px] border-coris-line bg-white px-4 py-2.5 text-[15px] text-coris-ink outline-none transition focus:border-coris-blue"
                                    />
                                </div>

                                <div>
                                    <label className={labelCls} htmlFor="phone">
                                        Téléphone
                                    </label>
                                    <input
                                        id="phone"
                                        name="phone"
                                        type="tel"
                                        autoComplete="tel"
                                        className="w-full rounded-lg border-[1.5px] border-coris-line bg-white px-4 py-2.5 text-[15px] text-coris-ink outline-none transition focus:border-coris-blue"
                                    />
                                </div>

                                <div className="sm:col-span-2">
                                    <label className={labelCls} htmlFor="message">
                                        Votre message *
                                    </label>
                                    <textarea
                                        id="message"
                                        name="message"
                                        required
                                        rows="5"
                                        className="w-full resize-y rounded-lg border-[1.5px] border-coris-line bg-white px-4 py-2.5 text-[15px] text-coris-ink outline-none transition focus:border-coris-blue"
                                    />
                                </div>
                            </div>

                            <p className="mt-4 text-[12.5px] leading-relaxed text-coris-muted-2">
                                Vos données sont utilisées uniquement pour répondre à votre
                                demande, par les services de Coris Bourse concernés. Pour exercer
                                vos droits, choisissez le motif « Données personnelles »
                                ci-dessus. Durées de conservation et détails : politique de
                                confidentialité.
                            </p>

                            <button
                                type="submit"
                                disabled={busy}
                                className="mt-5 w-full cursor-pointer rounded-lg bg-coris-red px-6 py-3 text-[15.5px] font-bold text-white transition hover:-translate-y-px hover:bg-[#b3121f] hover:shadow-coris-red disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                {busy ? 'Envoi…' : 'Envoyer le message'}
                            </button>

                            {error && (
                                <p className="mt-4 rounded-lg bg-[#fdeaec] px-4 py-3 text-[14px] font-semibold text-[#8f1220]">
                                    {error}
                                </p>
                            )}

                            {sent && (
                                <p className="mt-4 rounded-lg bg-[#e8f6ef] px-4 py-3 text-[14px] font-semibold text-[#14603c]">
                                    Votre demande a été enregistrée. Référence :{' '}
                                    <b>{sent === 'ok' ? 'transmise' : sent}</b>. Nos équipes vous
                                    répondront sur l’adresse indiquée.
                                </p>
                            )}
                        </form>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
