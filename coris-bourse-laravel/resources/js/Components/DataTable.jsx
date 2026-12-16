import { useMemo, useState } from 'react';
import { Search } from './Icons';

const LABELS = {
    symbol: 'Symbole',
    name: 'Libellé',
    sector: 'Secteur',
    currency: 'Devise',
    status: 'Statut',
    price_xof: 'Cours (XOF)',
    change_percent: 'Variation',
    volume: 'Volume',
    global_capitalization_xof: 'Capitalisation',
    observed_at: 'Dernier cours',
    is_tradable: 'Négociable',
    full_name: 'Nom',
    email: 'E-mail',
    username: 'Identifiant',
    country_code: 'Pays',
    role: 'Rôle',
    created_at: 'Créé le',
    last_login_at: 'Dernière connexion',
    amount_xof: 'Montant (XOF)',
    amount_xaf: 'Montant (XAF)',
    public_reference: 'Référence',
    provider: 'Prestataire',
    purpose: 'Objet',
    confirmed_at: 'Confirmé le',
    submitted_at: 'Transmis le',
    document_type: 'Document',
    destination_country: 'Pays destinataire',
    destination_operator: 'Opérateur',
    destination_phone: 'Téléphone',
    fee_bearer: 'Frais',
    requested_at: 'Demandé le',
    decided_at: 'Décidé le',
    credit_amount: 'Crédit',
    debit_amount: 'Débit',
    account_code: 'Compte',
    account_label: 'Libellé du compte',
    entry_at: 'Écriture',
    transaction_reference: 'Transaction',
    actor_role: 'Rôle acteur',
    action: 'Action',
    entity_type: 'Entité',
    entity_id: 'Réf. entité',
    ip_address: 'Adresse IP',
    occurred_at: 'Horodatage',
    previous_hash: 'Hash précédent',
    entry_hash: 'Hash',
    value: 'Valeur',
    key: 'Clé',
    description: 'Description',
    updated_at: 'Modifié le',
    author: 'Auteur',
    permission_code: 'Permission',
    max_amount_xof: 'Plafond (XOF)',
    enabled: 'Activé',
    expires_at: 'Expire le',
    granted_by: 'Accordé par',
    totp_enabled: 'TOTP',
    preferred_language: 'Langue',
    phone_e164: 'Téléphone',
    legal_full_name: 'Nom légal',
    kyc_status: 'Statut KYC',
    category: 'Catégorie',
    subject: 'Objet',
    message: 'Message',
    resolution: 'Résolution',
    handled_by: 'Traité par',
    handled_at: 'Traité le',
};

const MONEY = /(_xof|_xaf)$/;
const DATE = /(_at|_on|^date_|_date)$/;

export function humanLabel(key) {
    if (LABELS[key]) return LABELS[key];

    return key
        .replaceAll('_', ' ')
        .replace(/^./, (letter) => letter.toUpperCase());
}

export function formatValue(key, value) {
    if (value === null || value === undefined || value === '') return '—';

    if (typeof value === 'boolean') return value ? 'Oui' : 'Non';

    if (MONEY.test(key)) {
        const amount = Number(value);
        return Number.isFinite(amount)
            ? new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(amount)
            : String(value);
    }

    if (key === 'change_percent') {
        const change = Number(value);
        return `${change >= 0 ? '+' : '−'}${Math.abs(change).toFixed(2)} %`;
    }

    if (DATE.test(key)) {
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return String(value);
        return new Intl.DateTimeFormat('fr-FR', {
            dateStyle: 'short',
            timeStyle: 'short',
        }).format(date);
    }

    if (typeof value === 'object') return JSON.stringify(value);

    return String(value).replaceAll('_', ' ');
}

export function statusTone(value) {
    const text = String(value ?? '').toLowerCase();

    if (/(active|confirmed|approved|approuv|valid|succès|success|exécut)/.test(text)) return 'green';
    if (/(reject|refus|failed|failed|suspended|suspend|erreur|error|expired|expiré)/.test(text)) return 'red';
    if (/(pending|attente|submitted|transmis|requested|demandé|initiated|reserved|executing)/.test(text)) return 'amber';
    if (/(admin|super|back_office|staff)/.test(text)) return 'purple';
    return 'blue';
}

const BADGE = {
    blue: 'bg-[#eaf1fc] text-coris-blue',
    green: 'bg-[#e8f6ef] text-coris-green',
    amber: 'bg-[#fdf5e3] text-coris-amber',
    purple: 'bg-[#efe9fb] text-coris-purple',
    red: 'bg-[#fdeaec] text-coris-red',
};

const CARD = 'overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm';
const TH =
    'whitespace-nowrap border-b border-coris-line bg-coris-bg px-4 py-3 text-left text-[12.5px] font-bold uppercase tracking-[0.04em] text-coris-muted';
const TD = 'border-b border-coris-line px-4 py-3 text-[14px] text-coris-ink';
const PAGER_BTN =
    'cursor-pointer rounded-lg border-[1.5px] border-coris-line bg-white px-4 py-2 text-[13.5px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue disabled:cursor-not-allowed disabled:opacity-45 disabled:hover:border-coris-line disabled:hover:text-coris-ink';

export default function DataTable({
    rows = [],
    total = 0,
    page = 1,
    pageSize = 50,
    onPage,
    searchable = true,
    actions,
}) {
    const [query, setQuery] = useState('');

    const filtered = useMemo(() => {
        if (!query.trim()) return rows;
        const needle = query.trim().toLowerCase();
        return rows.filter((row) =>
            Object.values(row).some((value) =>
                String(value ?? '').toLowerCase().includes(needle),
            ),
        );
    }, [rows, query]);

    const keys = rows.length ? Object.keys(rows[0]) : [];
    const columnCount = keys.length + (actions ? 1 : 0);
    const pages = Math.max(1, Math.ceil(total / pageSize));

    return (
        <div className={CARD}>
            {searchable && (
                <div className="flex flex-col gap-3 border-b border-coris-line px-5 py-4 md:flex-row md:items-center md:justify-between">
                    <h2 className="flex items-center gap-2 font-head text-[15px] font-bold text-coris-ink">
                        <Search size={16} /> {total} ligne{total > 1 ? 's' : ''}
                    </h2>
                    <div className="w-full max-w-[380px]">
                        <div className="relative">
                            <span className="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-coris-muted-2">
                                <Search size={16} />
                            </span>
                            <input
                                type="search"
                                placeholder="Rechercher…"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                aria-label="Rechercher dans le tableau"
                                className="block w-full rounded-lg border border-coris-line bg-white py-2.5 pl-10 pr-3.5 text-[14px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10"
                            />
                        </div>
                    </div>
                </div>
            )}

            <div className="overflow-x-auto">
                <table className="w-full border-collapse text-left">
                    <thead>
                        <tr>
                            {keys.map((key) => (
                                <th key={key} className={TH}>
                                    {humanLabel(key)}
                                </th>
                            ))}
                            {actions && <th className={TH}>Actions</th>}
                        </tr>
                    </thead>
                    <tbody>
                        {keys.length === 0 && (
                            <tr>
                                <td className={`${TD} text-coris-muted`} colSpan={Math.max(1, columnCount)}>
                                    Aucune donnée disponible.
                                </td>
                            </tr>
                        )}
                        {filtered.map((row, index) => (
                            <tr
                                key={row.id ?? row.public_reference ?? index}
                                className="transition hover:bg-coris-bg/70"
                            >
                                {keys.map((key) => {
                                    const value = row[key];
                                    const isStatus = /status|role|state/.test(key);

                                    return (
                                        <td
                                            key={key}
                                            className={`${TD} ${
                                                MONEY.test(key) ? 'text-right font-mono text-[13px]' : ''
                                            }`}
                                        >
                                            {isStatus ? (
                                                <span
                                                    className={`inline-flex whitespace-nowrap rounded-md px-2 py-1 text-[12px] font-bold ${
                                                        BADGE[statusTone(value)]
                                                    }`}
                                                >
                                                    {formatValue(key, value)}
                                                </span>
                                            ) : key === 'change_percent' ? (
                                                <span
                                                    className={`font-bold ${
                                                        Number(value) >= 0
                                                            ? 'text-coris-green'
                                                            : 'text-coris-red'
                                                    }`}
                                                >
                                                    {formatValue(key, value)}
                                                </span>
                                            ) : (
                                                formatValue(key, value)
                                            )}
                                        </td>
                                    );
                                })}
                                {actions && (
                                    <td className={`${TD} whitespace-nowrap`}>{actions(row)}</td>
                                )}
                            </tr>
                        ))}
                        {keys.length > 0 && filtered.length === 0 && (
                            <tr>
                                <td className={`${TD} text-coris-muted`} colSpan={columnCount}>
                                    Aucun résultat pour cette recherche.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            {total > pageSize && (
                <div className="flex flex-col items-center justify-between gap-3 border-t border-coris-line px-5 py-4 text-[14px] text-coris-muted sm:flex-row">
                    <span>
                        Page {page} sur {pages}
                    </span>
                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            className={PAGER_BTN}
                            disabled={page <= 1}
                            onClick={() => onPage?.(page - 1)}
                        >
                            Précédent
                        </button>
                        <button
                            type="button"
                            className={PAGER_BTN}
                            disabled={page >= pages}
                            onClick={() => onPage?.(page + 1)}
                        >
                            Suivant
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
