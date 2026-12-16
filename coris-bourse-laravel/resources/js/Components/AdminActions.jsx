import { useState } from 'react';
import { api } from '../bootstrap';
import Alert from './Alert';

const BTN =
    'cursor-pointer rounded-md border border-coris-line bg-white px-2.5 py-1.5 text-[12.5px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue disabled:cursor-not-allowed disabled:opacity-50';
const BTN_DANGER =
    'cursor-pointer rounded-md border border-coris-red/30 bg-white px-2.5 py-1.5 text-[12.5px] font-bold text-coris-red transition hover:bg-coris-red hover:text-white disabled:cursor-not-allowed disabled:opacity-50';
const INPUT =
    'block w-full rounded-lg border border-coris-line bg-white px-3 py-2 text-[14px] text-coris-ink shadow-coris-sm transition focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10';
const LABEL = 'mb-1 block text-[12.5px] font-bold text-coris-ink';

function useAction(onDone) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    const run = async (callback) => {
        setBusy(true);
        setError(null);

        try {
            await callback();
            onDone?.();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return { busy, error, run };
}

export function AdminKycActions({ row, onDone }) {
    const { busy, error, run } = useAction(onDone);
    const submitted = row.status === 'submitted';

    return (
        <div className="flex flex-col gap-1.5">
            <div className="flex flex-wrap gap-1.5">
                <a
                    className={BTN}
                    href={`/api/v1/admin/kyc-document?id=${encodeURIComponent(row.id)}`}
                    target="_blank"
                    rel="noreferrer"
                >
                    Document
                </a>
                {submitted && (
                    <>
                        <button
                            type="button"
                            className={BTN}
                            disabled={busy}
                            onClick={() =>
                                run(() =>
                                    api('/api/v1/admin/kyc-decision', {
                                        method: 'POST',
                                        body: { submission_id: row.id, decision: 'approve' },
                                    }),
                                )
                            }
                        >
                            Approuver
                        </button>
                        <button
                            type="button"
                            className={BTN_DANGER}
                            disabled={busy}
                            onClick={() => {
                                const reason = window.prompt('Motif du rejet (8 caractères minimum)');
                                if (!reason) return;
                                run(() =>
                                    api('/api/v1/admin/kyc-decision', {
                                        method: 'POST',
                                        body: { submission_id: row.id, decision: 'reject', reason },
                                    }),
                                );
                            }}
                        >
                            Rejeter
                        </button>
                    </>
                )}
            </div>
            {error && <span className="text-[12px] text-coris-red">{error}</span>}
        </div>
    );
}

export function AdminOrderActions({ row, onDone }) {
    const { busy, error, run } = useAction(onDone);
    const open = ['pending', 'submitted', 'partially_filled'].includes(row.status);
    const remaining = Math.max(0, Number(row.quantity ?? 0) - Number(row.filled_quantity ?? 0));

    if (!open) {
        return <span className="text-[12px] text-coris-muted">—</span>;
    }

    const execute = () => {
        if (remaining < 1) return;

        const fillReference = window.prompt('Référence d’exécution transmise par le courtier');
        if (!fillReference) return;

        const quantity = window.prompt(`Quantité exécutée (reliquat : ${remaining})`, String(remaining));
        if (!quantity) return;

        const price = window.prompt(
            'Prix d’exécution en XOF',
            String(row.limit_price_xof ?? row.reference_price_xof ?? ''),
        );
        if (!price) return;

        const fee = window.prompt('Frais d’exécution en XOF', '0');
        if (fee === null) return;

        run(() =>
            api('/api/v1/admin/order-execution', {
                method: 'POST',
                body: {
                    order_reference: row.public_reference,
                    fill_reference: fillReference,
                    quantity: Number(quantity),
                    price_xof: Number(price),
                    fee_xof: Number(fee || 0),
                    executed_at: new Date().toISOString(),
                },
            }),
        );
    };

    const cancel = () => {
        const reason = window.prompt('Motif de l’annulation (8 caractères minimum)');
        if (!reason) return;
        run(() =>
            api('/api/v1/admin/order-cancellation', {
                method: 'POST',
                body: { order_reference: row.public_reference, reason },
            }),
        );
    };

    return (
        <div className="flex flex-col gap-1.5">
            <div className="flex flex-wrap gap-1.5">
                <button type="button" className={BTN} disabled={busy || remaining < 1} onClick={execute}>
                    Exécuter
                </button>
                <button type="button" className={BTN_DANGER} disabled={busy} onClick={cancel}>
                    Annuler
                </button>
            </div>
            {remaining < 1 && (
                <span className="text-[12px] text-coris-muted">Ordre intégralement exécuté.</span>
            )}
            {error && <span className="text-[12px] text-coris-red">{error}</span>}
        </div>
    );
}

export function AdminWithdrawalActions({ row, onDone }) {
    const { busy, error, run } = useAction(onDone);

    if (row.operation_kind !== 'client_withdrawal') {
        return <span className="text-[12px] text-coris-muted">—</span>;
    }

    const open = ['requested', 'reserved', 'approved', 'executing'].includes(row.status);

    const reveal = () =>
        run(async () => {
            const payload = await api('/api/v1/admin/withdrawal-destination', {
                method: 'POST',
                body: { public_reference: row.public_reference },
            });
            window.alert(`${payload.country} • ${payload.operator} • ${payload.phone}`);
        });

    const reject = () => {
        const reason = window.prompt('Motif du refus (8 caractères minimum)');
        if (!reason) return;
        run(() =>
            api('/api/v1/admin/withdrawal-decision', {
                method: 'POST',
                body: { public_reference: row.public_reference, reason },
            }),
        );
    };

    return (
        <div className="flex flex-col gap-1.5">
            <div className="flex flex-wrap gap-1.5">
                <button type="button" className={BTN} disabled={busy} onClick={reveal}>
                    Destination
                </button>
                {open && (
                    <button type="button" className={BTN_DANGER} disabled={busy} onClick={reject}>
                        Refuser
                    </button>
                )}
            </div>
            {error && <span className="text-[12px] text-coris-red">{error}</span>}
        </div>
    );
}

export function AdminContactActions({ row, onDone }) {
    const { busy, error, run } = useAction(onDone);
    const open = row.status !== 'resolved';

    if (!open) {
        return <span className="text-[12px] text-coris-muted">—</span>;
    }

    const update = (status) => {
        const resolution =
            status === 'resolved'
                ? window.prompt('Résolution apportée (facultatif)') ?? ''
                : '';

        run(() =>
            api('/api/v1/admin/contact-status', {
                method: 'POST',
                body: {
                    reference: row.public_reference,
                    status,
                    resolution: resolution || null,
                },
            }),
        );
    };

    return (
        <div className="flex flex-col gap-1.5">
            <div className="flex flex-wrap gap-1.5">
                {row.status === 'new' && (
                    <button type="button" className={BTN} disabled={busy} onClick={() => update('acknowledged')}>
                        Prendre en charge
                    </button>
                )}
                <button type="button" className={BTN} disabled={busy} onClick={() => update('resolved')}>
                    Résoudre
                </button>
            </div>
            {error && <span className="text-[12px] text-coris-red">{error}</span>}
        </div>
    );
}

export function StaffRowActions({ row, onDone }) {
    const { busy, error, run } = useAction(onDone);
    const suspended = row.status === 'suspended';

    const change = (action, extra = {}) =>
        run(() =>
            api('/api/v1/super-admin/staff', {
                method: 'POST',
                body: { action, user_id: row.id, ...extra },
            }),
        );

    return (
        <div className="flex flex-col gap-1.5">
            <div className="flex flex-wrap gap-1.5">
                <button
                    type="button"
                    className={BTN}
                    disabled={busy}
                    onClick={() => change(suspended ? 'activate' : 'suspend')}
                >
                    {suspended ? 'Réactiver' : 'Suspendre'}
                </button>
                <button
                    type="button"
                    className={BTN}
                    disabled={busy}
                    onClick={() => {
                        const role = window.prompt('Nouveau rôle : admin ou back_office', row.role);
                        if (!role || !['admin', 'back_office'].includes(role)) return;
                        change('update_role', { role });
                    }}
                >
                    Rôle
                </button>
            </div>
            {error && <span className="text-[12px] text-coris-red">{error}</span>}
        </div>
    );
}

export function PermissionRowActions({ row, onDone }) {
    const { busy, error, run } = useAction(onDone);

    return (
        <div className="flex flex-col gap-1.5">
            <button
                type="button"
                className={row.enabled ? BTN_DANGER : BTN}
                disabled={busy}
                onClick={() => {
                    const reason = window.prompt('Motif de la modification (8 caractères minimum)');
                    if (!reason) return;
                    run(() =>
                        api('/api/v1/super-admin/permissions', {
                            method: 'POST',
                            body: {
                                admin_user_id: row.admin_user_id ?? row.id,
                                permission_code: row.permission_code,
                                max_amount_xof: row.max_amount_xof,
                                enabled: !row.enabled,
                                reason,
                            },
                        }),
                    );
                }}
            >
                {row.enabled ? 'Désactiver' : 'Activer'}
            </button>
            {error && <span className="text-[12px] text-coris-red">{error}</span>}
        </div>
    );
}

export function SettingsEditor({ onDone }) {
    const [form, setForm] = useState({
        setting_key: 'activation_deposit_xof',
        setting_value: '',
        reason: '',
    });
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);
    const [done, setDone] = useState(null);

    const keys = [
        'activation_deposit_xof',
        'withdrawal_deposit_cumulative_xof',
        'withdrawal_wait_days',
        'deposit_min_xof',
        'deposit_max_xof',
        'withdrawal_min_xof',
        'trading_fee_bps',
        'xof_xaf_rate',
    ];

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setDone(null);

        try {
            const payload = await api('/api/v1/super-admin/settings', {
                method: 'POST',
                body: form,
            });
            setDone(payload?.message ?? 'Réglage enregistré.');
            setForm((current) => ({ ...current, setting_value: '', reason: '' }));
            onDone?.();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <form className="mb-5 rounded-2xl border border-coris-line bg-white p-5 shadow-coris-sm" onSubmit={submit}>
            <h2 className="font-head text-[16px] font-bold text-coris-ink">Modifier un réglage</h2>
            <p className="mt-1 text-[13.5px] text-coris-muted">
                Chaque modification est historisée et journalisée. Un motif est obligatoire.
            </p>

            <div className="mt-4 grid gap-3 sm:grid-cols-3">
                <label>
                    <span className={LABEL}>Réglage</span>
                    <select
                        className={INPUT}
                        value={form.setting_key}
                        onChange={(e) => setForm({ ...form, setting_key: e.target.value })}
                    >
                        {keys.map((key) => (
                            <option key={key} value={key}>
                                {key}
                            </option>
                        ))}
                    </select>
                </label>
                <label>
                    <span className={LABEL}>Nouvelle valeur</span>
                    <input
                        className={INPUT}
                        value={form.setting_value}
                        onChange={(e) => setForm({ ...form, setting_value: e.target.value })}
                        required
                    />
                </label>
                <label>
                    <span className={LABEL}>Motif</span>
                    <input
                        className={INPUT}
                        value={form.reason}
                        onChange={(e) => setForm({ ...form, reason: e.target.value })}
                        minLength={8}
                        required
                    />
                </label>
            </div>

            <div className="mt-3 flex flex-col gap-2">
                {error && <Alert tone="err">{error}</Alert>}
                {done && <Alert tone="success">{done}</Alert>}
                <button type="submit" className={`${BTN} w-fit px-4 py-2`} disabled={busy}>
                    {busy ? 'Enregistrement…' : 'Enregistrer le réglage'}
                </button>
            </div>
        </form>
    );
}

export function StaffCreatePanel({ onDone }) {
    const [form, setForm] = useState({
        full_name: '',
        email: '',
        username: '',
        country_code: 'CI',
        role: 'back_office',
    });
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);
    const [created, setCreated] = useState(null);

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setCreated(null);

        try {
            const payload = await api('/api/v1/super-admin/staff', {
                method: 'POST',
                body: { action: 'create', ...form },
            });
            setCreated(payload);
            onDone?.();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <form className="mb-5 rounded-2xl border border-coris-line bg-white p-5 shadow-coris-sm" onSubmit={submit}>
            <h2 className="font-head text-[16px] font-bold text-coris-ink">Créer un compte personnel</h2>
            <p className="mt-1 text-[13.5px] text-coris-muted">
                Le mot de passe temporaire et le secret TOTP ne sont affichés qu’une seule fois.
            </p>

            <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                {[
                    ['full_name', 'Nom complet'],
                    ['email', 'E-mail'],
                    ['username', 'Identifiant'],
                ].map(([key, label]) => (
                    <label key={key}>
                        <span className={LABEL}>{label}</span>
                        <input
                            className={INPUT}
                            value={form[key]}
                            onChange={(e) => setForm({ ...form, [key]: e.target.value })}
                            required
                        />
                    </label>
                ))}
                <label>
                    <span className={LABEL}>Pays</span>
                    <input
                        className={INPUT}
                        value={form.country_code}
                        maxLength={2}
                        onChange={(e) => setForm({ ...form, country_code: e.target.value.toUpperCase() })}
                        required
                    />
                </label>
                <label>
                    <span className={LABEL}>Rôle</span>
                    <select
                        className={INPUT}
                        value={form.role}
                        onChange={(e) => setForm({ ...form, role: e.target.value })}
                    >
                        <option value="back_office">back_office</option>
                        <option value="admin">admin</option>
                    </select>
                </label>
            </div>

            <div className="mt-3 flex flex-col gap-2">
                {error && <Alert tone="err">{error}</Alert>}
                {created && (
                    <Alert tone="success" title="Compte créé — identifiants à usage unique">
                        Identifiant : {created.staff?.username} · Mot de passe : {created.initial_password} ·
                        Secret TOTP : {created.totp_secret}
                    </Alert>
                )}
                <button type="submit" className={`${BTN} w-fit px-4 py-2`} disabled={busy}>
                    {busy ? 'Création…' : 'Créer le compte'}
                </button>
            </div>
        </form>
    );
}

export function PermissionGrantPanel({ onDone }) {
    const [form, setForm] = useState({
        admin_user_id: '',
        permission_code: 'admin.financial.deposit',
        max_amount_xof: '',
        expires_at: '',
        enabled: true,
        reason: '',
    });
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);
    const [done, setDone] = useState(null);

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setDone(null);

        try {
            const payload = await api('/api/v1/super-admin/permissions', {
                method: 'POST',
                body: {
                    ...form,
                    admin_user_id: Number(form.admin_user_id),
                    max_amount_xof: Number(form.max_amount_xof),
                    expires_at: form.expires_at || null,
                },
            });
            setDone(payload?.message ?? 'Permission enregistrée.');
            onDone?.();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <form className="mb-5 rounded-2xl border border-coris-line bg-white p-5 shadow-coris-sm" onSubmit={submit}>
            <h2 className="font-head text-[16px] font-bold text-coris-ink">Accorder une permission financière</h2>
            <p className="mt-1 text-[13.5px] text-coris-muted">
                Réservé aux comptes ADMIN. Le plafond et l’échéance sont contrôlés à chaque opération.
            </p>

            <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <label>
                    <span className={LABEL}>ID administrateur</span>
                    <input
                        className={INPUT}
                        type="number"
                        min={1}
                        value={form.admin_user_id}
                        onChange={(e) => setForm({ ...form, admin_user_id: e.target.value })}
                        required
                    />
                </label>
                <label>
                    <span className={LABEL}>Permission</span>
                    <select
                        className={INPUT}
                        value={form.permission_code}
                        onChange={(e) => setForm({ ...form, permission_code: e.target.value })}
                    >
                        <option value="admin.financial.deposit">admin.financial.deposit</option>
                        <option value="admin.financial.withdrawal">admin.financial.withdrawal</option>
                    </select>
                </label>
                <label>
                    <span className={LABEL}>Plafond (XOF)</span>
                    <input
                        className={INPUT}
                        type="number"
                        min={1}
                        value={form.max_amount_xof}
                        onChange={(e) => setForm({ ...form, max_amount_xof: e.target.value })}
                        required
                    />
                </label>
                <label>
                    <span className={LABEL}>Expire le (optionnel)</span>
                    <input
                        className={INPUT}
                        type="date"
                        value={form.expires_at}
                        onChange={(e) => setForm({ ...form, expires_at: e.target.value })}
                    />
                </label>
                <label>
                    <span className={LABEL}>Motif</span>
                    <input
                        className={INPUT}
                        value={form.reason}
                        onChange={(e) => setForm({ ...form, reason: e.target.value })}
                        minLength={8}
                        required
                    />
                </label>
                <label className="flex items-end gap-2 pb-2">
                    <input
                        type="checkbox"
                        checked={form.enabled}
                        onChange={(e) => setForm({ ...form, enabled: e.target.checked })}
                    />
                    <span className="text-[13.5px] font-semibold text-coris-ink">Permission active</span>
                </label>
            </div>

            <div className="mt-3 flex flex-col gap-2">
                {error && <Alert tone="err">{error}</Alert>}
                {done && <Alert tone="success">{done}</Alert>}
                <button type="submit" className={`${BTN} w-fit px-4 py-2`} disabled={busy}>
                    {busy ? 'Enregistrement…' : 'Accorder la permission'}
                </button>
            </div>
        </form>
    );
}
