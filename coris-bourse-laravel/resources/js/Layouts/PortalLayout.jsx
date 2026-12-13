import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Audit,
    Building,
    Chart,
    Dashboard,
    Document,
    Download,
    Key,
    LogOut,
    Mail,
    Orders,
    Settings,
    ShieldCheck,
    TrendingUp,
    Users,
    Wallet,
} from '../Components/Icons';
import UtilityBar from '../Components/UtilityBar';
import SiteHeader from '../Components/SiteHeader';

const NAV = {
    investor: [
        ['dashboard', 'Tableau de bord', Dashboard],
        ['market', 'Marché BRVM', Chart],
        ['orders', 'Mes ordres', Orders],
        ['portfolio', 'Portefeuille', TrendingUp],
        ['deposits', 'Dépôts', Download],
        ['withdrawals', 'Retraits', Wallet],
        ['ledger', 'Grand livre', Document],
        ['kyc', 'Vérification KYC', ShieldCheck],
        ['settings', 'Mon compte', Settings],
        ['notifications', 'Notifications', Mail],
    ],
    admin: [
        ['dashboard', 'Vue d’ensemble', Dashboard],
        ['kyc', 'Dossiers KYC', ShieldCheck],
        ['users', 'Utilisateurs', Users],
        ['instruments', 'Instruments', Chart],
        ['orders', 'Ordres', Orders],
        ['deposits', 'Dépôts', Download],
        ['withdrawals', 'Retraits', Wallet],
        ['transactions', 'Opérations financières', Wallet],
        ['ledger', 'Grand livre', Document],
        ['audit', 'Journal d’audit', Audit],
        ['settings', 'Paramètres', Settings],
        ['staff', 'Personnel', Building],
        ['notifications', 'Notifications', Mail],
    ],
    'super-admin': [
        ['dashboard', 'Vue globale', Dashboard],
        ['users', 'Utilisateurs', Users],
        ['staff', 'Personnel', Building],
        ['permissions', 'Permissions', Key],
        ['transactions', 'Opérations', Wallet],
        ['audit', 'Journal d’audit', Audit],
        ['settings', 'Paramètres globaux', Settings],
        ['notifications', 'Notifications', Mail],
    ],
};

export function initials(name = '') {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
}

export default function PortalLayout({
    section = 'investor',
    sectionLabel,
    page,
    title,
    eyebrow,
    description,
    actions,
    children,
    headTitle,
}) {
    const { auth, flash } = usePage().props;
    const user = auth?.user;
    const entries = NAV[section] ?? NAV.investor;

    return (
        <>
            <Head title={headTitle ?? title} />
            <UtilityBar />
            <SiteHeader />

            <div className="min-h-screen bg-coris-bg pb-14">
                <div className="mx-auto w-full max-w-site px-5 sm:px-6 lg:px-10">
                    <div className="grid gap-7 pt-7 lg:grid-cols-[252px_1fr]">
                        <aside className="rounded-2xl border border-coris-line bg-white p-4 shadow-coris-sm lg:sticky lg:top-24 lg:self-start">
                            <div className="flex items-center gap-3 rounded-xl bg-coris-bg px-3 py-3">
                                <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-coris-blue font-head text-[15px] font-bold text-white">
                                    {initials(user?.full_name)}
                                </span>
                                <div className="min-w-0">
                                    <div className="truncate font-head text-[14.5px] font-bold text-coris-ink">
                                        {user?.full_name}
                                    </div>
                                    <div className="text-[12.5px] text-coris-muted">
                                        {sectionLabel ?? section}
                                    </div>
                                </div>
                            </div>

                            <nav aria-label="Navigation du portail" className="mt-4 flex flex-col gap-1">
                                {entries.map(([key, label, Icon]) => (
                                    <Link
                                        key={key}
                                        href={`/${section}/${key}`}
                                        className={`flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-[14px] font-semibold transition ${
                                            page === key
                                                ? 'bg-coris-blue text-white shadow-coris-sm'
                                                : 'text-coris-ink hover:bg-coris-bg hover:text-coris-blue'
                                        }`}
                                    >
                                        <Icon size={17} />
                                        {label}
                                    </Link>
                                ))}
                            </nav>

                            <div className="mt-4 border-t border-coris-line pt-4">
                                <button
                                    type="button"
                                    onClick={() => router.post('/logout')}
                                    className="flex w-full cursor-pointer items-center gap-2.5 rounded-lg border-0 bg-transparent px-3 py-2.5 text-[14px] font-semibold text-coris-muted transition hover:bg-coris-bg hover:text-coris-red"
                                >
                                    <LogOut size={16} />
                                    Se déconnecter
                                </button>
                            </div>
                        </aside>

                        <div className="min-w-0">
                            <div className="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                                <div>
                                    {eyebrow && (
                                        <span className="mb-2.5 inline-flex items-center gap-2.5 text-[13px] font-bold uppercase tracking-[0.1em] text-coris-blue before:h-2 before:w-2 before:rounded-full before:bg-coris-red before:content-['']">
                                            {eyebrow}
                                        </span>
                                    )}
                                    <h1 className="font-head text-[26px] font-bold leading-tight text-coris-ink">
                                        {title}
                                    </h1>
                                    {description && (
                                        <p className="mt-2 max-w-2xl text-[15px] leading-relaxed text-coris-muted">
                                            {description}
                                        </p>
                                    )}
                                </div>
                                {actions && (
                                    <div className="flex shrink-0 flex-wrap gap-3">{actions}</div>
                                )}
                            </div>

                            <div className="mb-5 flex flex-col gap-3">
                                {flash?.error && (
                                    <div
                                        role="alert"
                                        className="rounded-xl border border-coris-red/25 bg-[#fdeaec] px-4 py-3 text-[14px] text-[#8f1220]"
                                    >
                                        <b className="font-head">Action impossible</b>
                                        <p className="mt-0.5">{flash.error}</p>
                                    </div>
                                )}
                                {flash?.status && (
                                    <div
                                        role="status"
                                        className="rounded-xl border border-coris-green/25 bg-[#e8f6ef] px-4 py-3 text-[14px] text-[#14603c]"
                                    >
                                        <b className="font-head">Information</b>
                                        <p className="mt-0.5">{flash.status}</p>
                                    </div>
                                )}
                            </div>

                            {children}
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
