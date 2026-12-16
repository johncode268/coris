import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import PortalLayout from '../../Layouts/PortalLayout';
import DataTable, { formatValue, humanLabel } from '../../Components/DataTable';
import KpiGrid from '../../Components/KpiGrid';
import KycForm from '../../Components/KycForm';
import OrderTicket from '../../Components/OrderTicket';
import DepositForm from '../../Components/DepositForm';
import AdminFinancialForm from '../../Components/AdminFinancialForm';
import WithdrawalBookingForm from '../../Components/WithdrawalBookingForm';
import ActivationPaymentPanel from '../../Components/ActivationPaymentPanel';
import { PasswordForm, PhoneForm, ProfileForm } from '../../Components/ProfileForms';
import {
    AdminContactActions,
    AdminKycActions,
    AdminOrderActions,
    AdminWithdrawalActions,
    PermissionGrantPanel,
    PermissionRowActions,
    SettingsEditor,
    StaffCreatePanel,
    StaffRowActions,
} from '../../Components/AdminActions';
import Alert from '../../Components/Alert';
import { api } from '../../bootstrap';
import { AlertTriangle, Refresh, ShieldCheck } from '../../Components/Icons';

const VIEWS = {
    'investor.dashboard': 'investor.summary',
    'investor.kyc': 'investor.kyc',
    'investor.market': 'market',
    'investor.instrument': 'market',
    'investor.orders': 'investor.orders',
    'investor.portfolio': 'investor.portfolio',
    'investor.deposits': 'investor.deposits',
    'investor.withdrawals': 'investor.withdrawals',
    'investor.ledger': 'investor.ledger',
    'investor.settings': 'investor.settings',
    'admin.dashboard': 'admin.summary',
    'admin.kyc': 'admin.kyc',
    'admin.users': 'admin.users',
    'admin.instruments': 'admin.instruments',
    'admin.orders': 'admin.orders',
    'admin.deposits': 'admin.deposits',
    'admin.withdrawals': 'admin.withdrawals',
    'admin.requests': 'admin.requests',
    'admin.ledger': 'admin.ledger',
    'admin.audit': 'admin.audit',
    'admin.settings': 'admin.settings',
    'admin.staff': 'admin.staff',
    'admin.transactions': 'admin.financial_operations',
    'super_admin.dashboard': 'super_admin.summary',
    'super_admin.users': 'super_admin.users',
    'super_admin.staff': 'super_admin.staff',
    'super_admin.permissions': 'super_admin.permissions',
    'super_admin.transactions': 'super_admin.transactions',
    'super_admin.audit': 'super_admin.audit',
    'super_admin.settings': 'super_admin.settings',
    notifications: 'notifications',
};

const DESCRIPTIONS = {
    'investor.dashboard':
        'Synthèse de votre situation : solde interne, dépôts vérifiés et état de votre compte.',
    'investor.kyc':
        'Vérifiez votre identité pour débloquer les dépôts et les ordres sur la BRVM.',
    'investor.market': 'Cours et volumes des valeurs cotées sur la BRVM.',
    'investor.orders': 'Suivi des ordres transmis et de leur état d’exécution.',
    'investor.portfolio': 'Valorisation et composition de votre portefeuille-titres.',
    'investor.deposits': 'Dépôts initiés, confirmés ou en attente de vérification prestataire.',
    'investor.withdrawals': 'Demandes de retrait et leur avancement dans le circuit d’approbation.',
    'investor.ledger': 'Écritures comptables rattachées à votre compte.',
    'investor.settings': 'Informations de votre compte et préférences de contact.',
    'admin.dashboard':
        'Indicateurs opérationnels du jour et files d’attente à traiter.',
    'admin.kyc': 'Dossiers d’identité transmis par les investisseurs.',
    'admin.users': 'Comptes investisseurs et personnel de la plateforme.',
    'admin.instruments': 'Référentiel des instruments suivis sur la BRVM.',
    'admin.orders': 'Ordres reçus et leur état.',
    'admin.deposits': 'Dépôts et rapprochement avec les prestataires de paiement.',
    'admin.withdrawals': 'Demandes de retrait à instruire.',
    'admin.requests': 'Demandes de contact et réclamations reçues depuis le site.',
    'admin.ledger': 'Grand livre comptable de la plateforme.',
    'admin.audit': 'Journal d’audit chaîné des actions sensibles.',
    'admin.settings': 'Paramètres opérationnels (lecture seule).',
    'admin.staff': 'Comptes du personnel et état de leur double authentification.',
    'admin.transactions': 'Opérations financières internes sur les comptes investisseurs.',
    'super_admin.dashboard': 'Vue consolidée de la plateforme et des risques.',
    'super_admin.users': 'Ensemble des comptes clients.',
    'super_admin.staff': 'Comptes du personnel, rôles et TOTP.',
    'super_admin.permissions': 'Délégations de permissions accordées aux administrateurs.',
    'super_admin.transactions': 'Opérations financières administrées.',
    'super_admin.audit': 'Journal d’audit global.',
    'super_admin.settings': 'Paramètres globaux et historique des modifications.',
    notifications: 'Messages et alertes qui vous ont été adressés.',
};

export default function PortalIndex({ pageKey, title, section, sectionKey }) {
    const view = VIEWS[pageKey] ?? null;
    const [state, setState] = useState({ loading: true, error: null, payload: null });
    const [page, setPage] = useState(1);
    const [reloadKey, setReloadKey] = useState(0);

    useEffect(() => {
        if (!view) {
            setState({ loading: false, error: 'Vue inconnue.', payload: null });
            return;
        }

        let active = true;
        setState((current) => ({ ...current, loading: true, error: null }));

        api(`/api/v1/data?view=${encodeURIComponent(view)}&page=${page}`)
            .then((payload) => {
                if (active) setState({ loading: false, error: null, payload });
            })
            .catch((error) => {
                if (active) setState({ loading: false, error, payload: null });
            });

        return () => {
            active = false;
        };
    }, [view, page, reloadKey]);

    const reload = () => {
        setPage(1);
        setReloadKey((key) => key + 1);
    };

    const rows = state.payload?.rows ?? [];
    const metrics = state.payload?.metrics ?? [];
    const total = state.payload?.total ?? 0;
    const isSummary = /(dashboard)$/.test(pageKey);
    const isInvestorSettings = pageKey === 'investor.settings';
    const isKyc = pageKey === 'investor.kyc';
    const isOrders = pageKey === 'investor.orders';
    const isDeposits = pageKey === 'investor.deposits';
    const isAdminWithdrawals = pageKey === 'admin.withdrawals';
    const isAdminTransactions =
        pageKey === 'admin.transactions' || pageKey === 'super_admin.transactions';

    const rowActions =
        pageKey === 'admin.kyc'
            ? (row) => <AdminKycActions row={row} onDone={reload} />
            : pageKey === 'admin.withdrawals'
              ? (row) => <AdminWithdrawalActions row={row} onDone={reload} />
              : pageKey === 'admin.requests'
                ? (row) => <AdminContactActions row={row} onDone={reload} />
                : pageKey === 'investor.market'
                  ? (row) => (
                        <Link
                            className="rounded-md border border-coris-line bg-white px-2.5 py-1.5 text-[12.5px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue"
                            href={`/marche/${encodeURIComponent(row.symbol)}`}
                        >
                            Fiche
                        </Link>
                    )
                : pageKey === 'admin.orders'
                ? (row) => <AdminOrderActions row={row} onDone={reload} />
                : pageKey === 'super_admin.staff'
                ? (row) => <StaffRowActions row={row} onDone={reload} />
                : pageKey === 'super_admin.permissions'
                  ? (row) => <PermissionRowActions row={row} onDone={reload} />
                  : undefined;

    const refreshButton = (
        <button type="button" className="inline-flex cursor-pointer items-center gap-2 rounded-lg border-[1.5px] border-coris-blue/25 bg-white px-3.5 py-2 text-[13px] font-bold text-coris-blue transition hover:border-coris-blue hover:bg-coris-blue hover:text-white" onClick={reload}>
            <Refresh size={15} /> Actualiser
        </button>
    );

    return (
        <PortalLayout
            section={sectionKey}
            sectionLabel={section}
            page={pageKey.split('.').pop()}
            title={title}
            eyebrow={section}
            description={DESCRIPTIONS[pageKey]}
            actions={refreshButton}
            headTitle={`${title} — ${section}`}
        >
            {state.error && (
                <Alert tone="err" icon={AlertTriangle} title="Chargement impossible">
                    {state.error.code === 'mfa_required'
                        ? 'Vérifiez un code TOTP récent pour consulter les données d’administration.'
                        : state.error.payload?.message ??
                          state.error.message ??
                          'Une erreur est survenue.'}
                </Alert>
            )}

            {state.error?.code === 'mfa_required' && (
                <p className="mt-2">
                    <Link
                        className="inline-flex items-center gap-2 rounded-lg bg-coris-blue px-3.5 py-2 text-[13px] font-bold text-white transition hover:bg-coris-blue-d"
                        href={`/mfa-verify?redirect=${encodeURIComponent(
                            `/${sectionKey}/${pageKey.split('.').pop()}`,
                        )}`}
                    >
                        Vérifier mon code TOTP
                    </Link>
                </p>
            )}

            {state.loading && (
                <div className="flex items-center gap-3 rounded-xl border border-coris-line bg-white px-4 py-5 text-[14px] text-coris-muted shadow-coris-sm">
                    <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-coris-blue border-t-transparent" />{' '}
                    Chargement des données…
                </div>
            )}

            {!state.loading && !state.error && (
                <>
                    {(isKyc || pageKey === 'investor.dashboard') && (
                        <div className="mb-5">
                            <ActivationPaymentPanel onVerified={reload} />
                        </div>
                    )}

                    {isKyc && (
                        <div className="mb-5">
                            <KycForm status={rows[0]?.status} />
                        </div>
                    )}

                    {isOrders && (
                        <div className="mb-5">
                            <OrderTicket onSubmitted={reload} />
                        </div>
                    )}

                    {isDeposits && (
                        <div className="mb-5">
                            <DepositForm onStarted={reload} />
                        </div>
                    )}

                    {isAdminWithdrawals && (
                        <div className="mb-5">
                            <WithdrawalBookingForm onBooked={reload} />
                        </div>
                    )}

                    {isAdminTransactions && (
                        <div className="mb-5">
                            <AdminFinancialForm onExecuted={reload} />
                        </div>
                    )}

                    {pageKey === 'super_admin.settings' && (
                        <SettingsEditor onDone={reload} />
                    )}

                    {pageKey === 'super_admin.staff' && (
                        <StaffCreatePanel onDone={reload} />
                    )}

                    {pageKey === 'super_admin.permissions' && (
                        <PermissionGrantPanel onDone={reload} />
                    )}

                    <div className={isKyc ? 'mt-4' : ''}>
                        <KpiGrid metrics={metrics} />
                    </div>

                    {isInvestorSettings ? (
                        <SettingsPanel row={rows[0]} onDone={reload} />
                    ) : rows.length > 0 ? (
                        <DataTable
                            rows={rows}
                            total={total}
                            page={page}
                            onPage={setPage}
                            searchable={!isSummary}
                            actions={rowActions}
                        />
                    ) : (
                        !isKyc &&
                        !isSummary && (
                            <div className="flex flex-col items-center gap-3 rounded-2xl border border-coris-line bg-white px-6 py-14 text-center shadow-coris-sm">
                                <ShieldCheck size={40} />
                                <h3 className="font-head text-[18px] font-bold text-coris-ink">
                                    Aucune donnée à afficher
                                </h3>
                                <p className="text-[14.5px] text-coris-muted">
                                    Cette liste est vide pour le moment.
                                </p>
                            </div>
                        )
                    )}
                </>
            )}
        </PortalLayout>
    );
}

function SettingsPanel({ row, onDone }) {
    if (!row) {
        return (
            <div className="flex flex-col items-center gap-3 rounded-2xl border border-coris-line bg-white px-6 py-14 text-center shadow-coris-sm">
                <ShieldCheck size={40} />
                <h3 className="font-head text-[18px] font-bold text-coris-ink">
                    Compte introuvable
                </h3>
                <p className="text-[14.5px] text-coris-muted">
                    Reconnectez-vous pour actualiser votre profil.
                </p>
            </div>
        );
    }

    return (
        <div className="space-y-5">
            <div className="overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm">
                <div className="border-b border-coris-line bg-coris-bg px-6 py-5">
                    <h2 className="font-head text-[18px] font-bold text-coris-ink">
                        Informations du compte
                    </h2>
                    <p className="mt-1 text-[14px] text-coris-muted">
                        Ces informations sont utilisées pour la vérification d’identité et les
                        communications réglementaires.
                    </p>
                </div>
                <div className="p-6">
                    <div className="grid gap-4 sm:grid-cols-2">
                        {Object.entries(row).map(([key, value]) => (
                            <div
                                className="rounded-xl border border-coris-line px-4 py-3"
                                key={key}
                            >
                                <span className="block text-[12.5px] text-coris-muted">
                                    {humanLabel(key)}
                                </span>
                                <b className="font-head text-[15px] text-coris-ink">
                                    {formatValue(key, value)}
                                </b>
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            <div className="grid gap-5 lg:grid-cols-2">
                <ProfileForm row={row} onDone={onDone} />
                <PhoneForm row={row} />
            </div>

            <PasswordForm />
        </div>
    );
}
