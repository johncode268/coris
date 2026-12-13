import { useState } from 'react';
import { Link } from '@inertiajs/react';
import Logo from './Logo';
import { ArrowRight, Close, Menu } from './Icons';
import { btnGhost, btnRed } from '../lib/ui';

const GROUPS = [
    {
        label: 'Coris Bourse',
        href: '/presentation',
        items: [
            ['Présentation', '/presentation'],
            ['Historique', '/historique'],
            ['Présence géographique', '/presence-geographique'],
        ],
    },
    {
        label: 'Nos Offres',
        href: '/offres',
        items: [
            ['Vue d’ensemble', '/offres'],
            ['Investisseurs particuliers', '/offres-particuliers'],
            ['Institutionnels & entreprises', '/offres-institutionnels'],
            ['Émetteurs & levée de fonds', '/offres-emetteurs'],
            ['Services digitaux & supports', '/offres-digital'],
        ],
    },
];

const LINKS = [
    ['Accueil', '/'],
    ['Actualités', '/actualites'],
    ['Données du marché', '/marche'],
    ['Opérations du marché', '/operations'],
    ['Comprendre la Bourse', '/formation'],
    ['Contact', '/contact'],
];

export default function SiteHeader({ active = '/' }) {
    const [open, setOpen] = useState(false);

    return (
        <header className="sticky top-0 z-50 border-b border-coris-line bg-white shadow-coris-sm">
            <div className="flex h-[68px] w-full items-center gap-3 px-3 sm:px-5 lg:px-7">
                <Link href="/" aria-label="CORIS BOURSE — accueil" className="shrink-0 leading-none">
                    <Logo />
                </Link>

                <nav
                    aria-label="Navigation principale"
                    className="ml-4 hidden items-center gap-1 lg:flex"
                >
                    {LINKS.slice(0, 1).map(([label, href]) => (
                        <NavLink key={label} href={href} active={active} label={label} />
                    ))}

                    {GROUPS.map((group) => (
                        <div key={group.label} className="group relative">
                            <Link
                                href={group.href}
                                className="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-[14.5px] font-semibold text-coris-ink transition hover:bg-coris-bg hover:text-coris-blue"
                            >
                                {group.label}
                                <svg
                                    width="11"
                                    height="11"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2.5"
                                    className="transition group-hover:rotate-180"
                                >
                                    <polyline points="6 9 12 15 18 9" />
                                </svg>
                            </Link>

                            <div className="invisible absolute left-0 top-[calc(100%+4px)] z-20 min-w-[248px] translate-y-1.5 rounded-[10px] border border-coris-blue bg-white p-1.5 opacity-0 shadow-[0_10px_36px_rgba(14,44,87,0.16),0_1px_4px_rgba(14,44,87,0.07)] transition duration-200 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                                {group.items.map(([label, href]) => (
                                    <Link
                                        key={label}
                                        href={href}
                                        className="block rounded-md px-3 py-2 text-[14px] font-semibold text-coris-ink transition hover:bg-coris-bg hover:text-coris-blue"
                                    >
                                        {label}
                                    </Link>
                                ))}
                            </div>
                        </div>
                    ))}

                    {LINKS.slice(1).map(([label, href]) => (
                        <NavLink key={label} href={href} active={active} label={label} />
                    ))}
                </nav>

                <div className="ml-auto hidden items-center gap-3 md:flex">
                    <Link href="/devenir-client" className={`${btnGhost} px-4 py-2 text-[14.5px]`}>
                        Devenir client
                    </Link>
                    <Link href="/login" className={`${btnRed} px-4 py-2 text-[14.5px]`}>
                        Souscrire
                    </Link>
                </div>

                <button
                    type="button"
                    aria-label="Ouvrir le menu"
                    aria-expanded={open}
                    onClick={() => setOpen(true)}
                    className="ml-auto flex h-10 w-10 items-center justify-center rounded-lg border border-coris-line text-coris-ink md:hidden"
                >
                    <Menu className="h-5 w-5" />
                </button>
            </div>

            {/* Tiroir mobile */}
            <div
                className={`fixed inset-0 z-[60] md:hidden ${open ? '' : 'pointer-events-none'}`}
                aria-hidden={!open}
            >
                <div
                    onClick={() => setOpen(false)}
                    className={`absolute inset-0 bg-coris-blue-dd/60 transition-opacity ${open ? 'opacity-100' : 'opacity-0'}`}
                />
                <nav
                    className={`absolute right-0 top-0 flex h-full w-[86%] max-w-sm flex-col overflow-y-auto bg-white shadow-coris-lg transition-transform duration-300 ${open ? 'translate-x-0' : 'translate-x-full'}`}
                >
                    <div className="flex items-center justify-between border-b border-coris-line px-5 py-4">
                        <span className="font-head text-[15px] font-bold text-coris-ink">
                            Navigation
                        </span>
                        <button
                            type="button"
                            aria-label="Fermer le menu"
                            onClick={() => setOpen(false)}
                            className="flex h-9 w-9 items-center justify-center rounded-lg border border-coris-line text-coris-ink"
                        >
                            <Close className="h-5 w-5" />
                        </button>
                    </div>

                    <div className="flex flex-col gap-1 px-5 py-4">
                        {[...LINKS, ...GROUPS.flatMap((g) => g.items)].map(([label, href]) => (
                            <Link
                                key={`${label}-${href}`}
                                href={href}
                                onClick={() => setOpen(false)}
                                className="flex items-center justify-between rounded-lg px-3 py-2.5 text-[15px] font-semibold text-coris-ink transition hover:bg-coris-bg"
                            >
                                {label}
                                <ArrowRight className="h-4 w-4 opacity-35" />
                            </Link>
                        ))}
                    </div>

                    <div className="mt-auto flex flex-col gap-3 border-t border-coris-line px-5 py-5">
                        <Link href="/devenir-client" className={`${btnGhost} w-full`}>
                            Devenir client
                        </Link>
                        <Link href="/login" className={`${btnRed} w-full`}>
                            Souscrire
                        </Link>
                    </div>
                </nav>
            </div>
        </header>
    );
}

function NavLink({ href, label, active }) {
    const isActive = href === active;

    return (
        <Link
            href={href}
            className={`rounded-lg px-3 py-2 text-[14.5px] font-semibold transition hover:bg-coris-bg hover:text-coris-blue ${
                isActive ? 'text-coris-blue' : 'text-coris-ink'
            }`}
        >
            {label}
        </Link>
    );
}
