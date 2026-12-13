import Logo from './Logo';
import { Mail, MapPin, Phone, ShieldCheck } from './Icons';

const COLUMNS = [
    {
        title: 'Nos services',
        links: [
            ['Devenir client', '/devenir-client'],
            ['Nos offres', '/offres'],
            ['Opérations du marché', '/operations'],
            ['Simulateur de rendement', '/offres-particuliers'],
            ['Espace client', '/login'],
        ],
    },
    {
        title: 'Données du marché',
        links: [
            ['Cours BRVM', '/marche'],
            ['Indices & historique', '/marche'],
            ['BOC by Coris Bourse', '/actualites'],
            ['Comprendre la Bourse', '/formation'],
            ['Actualités', '/actualites'],
        ],
    },
    {
        title: 'Coris Bourse',
        links: [
            ['Présentation', '/presentation'],
            ['Historique', '/historique'],
            ['Nos bureaux', '/presence-geographique'],
            ['Contact', '/contact'],
        ],
    },
];

export default function SiteFooter() {
    return (
        <footer
            id="contact"
            className="bg-coris-blue-dd pt-[60px] text-[14.5px] leading-relaxed text-[#aebfda]"
        >
            <div className="mx-auto w-full max-w-site px-5 sm:px-6 lg:px-10">
                <div className="grid gap-10 border-b border-white/10 pb-[46px] md:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
                    <div>
                        <Logo className="h-[42px] w-auto" />
                        <p className="mt-4 max-w-xs text-[14.5px] leading-relaxed text-[#aebfda]">
                            Société de gestion et d’intermédiation agréée, au service des
                            investisseurs de la zone UEMOA et de la diaspora.
                        </p>
                        <div className="mt-5 flex items-center gap-3">
                            {[
                                [
                                    'LinkedIn',
                                    'https://www.linkedin.com/company/coris-bourse/',
                                    'M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2zM4 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4z',
                                ],
                                [
                                    'Facebook',
                                    'https://web.facebook.com/corisbourse',
                                    'M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z',
                                ],
                            ].map(([label, href, path]) => (
                                <a
                                    key={label}
                                    href={href}
                                    target="_blank"
                                    rel="noreferrer noopener"
                                    aria-label={label}
                                    className="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white transition hover:bg-white/20"
                                >
                                    <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor">
                                        <path d={path} />
                                    </svg>
                                </a>
                            ))}
                            <a
                                href="https://whatsapp.com/channel/0029Vakt4TH9xVJiCNPhQ73p"
                                target="_blank"
                                rel="noreferrer noopener"
                                aria-label="WhatsApp"
                                className="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10 text-white transition hover:bg-white/20"
                            >
                                <svg viewBox="0 0 24 24" width="17" height="17" fill="currentColor">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z" />
                                </svg>
                            </a>
                        </div>
                    </div>

                    {COLUMNS.map((column) => (
                        <div key={column.title}>
                            <h5 className="mb-[18px] font-head text-[15px] font-bold tracking-[0.02em] text-white">
                                {column.title}
                            </h5>
                            <ul className="flex flex-col gap-[11px]">
                                {column.links.map(([label, href]) => (
                                    <li key={label}>
                                        <a href={href} className="transition hover:text-white">
                                            {label}
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </div>

                <div className="flex flex-col gap-4 py-5 text-[12.5px] lg:flex-row lg:items-center lg:justify-between">
                    <div className="inline-flex items-center gap-2">
                        <ShieldCheck className="h-4 w-4" />
                        Intermédiaire agréé AMF-UMOA · Marché financier régional de l’UEMOA
                    </div>
                    <div className="flex flex-wrap items-center gap-5">
                        <a href="/mentions-legales" className="transition hover:text-white">
                            Mentions légales
                        </a>
                        <a href="/confidentialite" className="transition hover:text-white">
                            Confidentialité
                        </a>
                        <span>© {new Date().getFullYear()} Coris Bourse</span>
                    </div>
                </div>

                <div className="flex flex-wrap gap-6 pb-8 text-[13px] lg:hidden">
                    <a href="tel:+22625331485" className="inline-flex items-center gap-2">
                        <Phone className="h-4 w-4" /> +226 25 33 14 85
                    </a>
                    <a href="mailto:corisbourse@coris-bourse.com" className="inline-flex items-center gap-2">
                        <Mail className="h-4 w-4" /> corisbourse@coris-bourse.com
                    </a>
                    <span className="inline-flex items-center gap-2">
                        <MapPin className="h-4 w-4" /> Ouagadougou · Abidjan
                    </span>
                </div>
            </div>
        </footer>
    );
}
