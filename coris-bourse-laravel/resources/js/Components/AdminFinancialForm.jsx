import { useEffect, useState } from 'react';
import { api, newIdempotencyKey } from '../bootstrap';
import Alert from './Alert';
import { Check } from './Icons';

const INPUT =
    'block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10';
const LABEL = 'mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink';
const FIELD = 'flex flex-col';

export default function AdminFinancialForm({ onExecuted }) {
    const [users, setUsers] = useState([]);
    const [loadError, setLoadError] = useState(null);
    const [form, setForm] = useState({
        operation_type: 'deposit',
        user_id: '',
        amount_xof: '',
        reason: '',
        external_reference: '',
    });
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState(null);
    const [error, setError] = useState(null);

    useEffect(() => {
        let active = true;

        api('/api/v1/data?view=admin.financial_users&page=1')
            .then((payload) => {
                if (!active) return;
                const rows = payload?.rows ?? [];
                setUsers(rows);
                setForm((current) => ({
                    ...current,
                    user_id: current.user_id || String(rows[0]?.id ?? ''),
                }));
            })
            .catch((requestError) => {
                if (active) setLoadError(requestError.message);
            });

        return () => {
            active = false;
        };
    }, []);

    const update = (key, value) => setForm((current) => ({ ...current, [key]: value }));

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setResult(null);

        try {
            const payload = await api('/api/v1/admin/financial-operation', {
                method: 'POST',
                body: {
                    operation_type: form.operation_type,
                    user_id: Number(form.user_id),
                    amount_xof: Number(form.amount_xof),
                    reason: form.reason,
                    external_reference: form.external_reference || undefined,
                    idempotency_key: newIdempotencyKey(),
                },
            });

            setResult(
                `${payload?.message ?? 'Opération enregistrée.'} Référence : ${
                    payload?.operation?.public_reference ?? '—'
                }.`,
            );
            setForm((current) => ({
                ...current,
                amount_xof: '',
                reason: '',
                external_reference: '',
            }));
            onExecuted?.();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <div className="overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm">
            <div className="border-b border-coris-line bg-coris-bg px-6 py-5">
                <h2 className="font-head text-[18px] font-bold text-coris-ink">
                    Opération financière administrée
                </h2>
                <p className="mt-1 text-[14px] text-coris-muted">
                    Écriture interne en partie double sur le portefeuille d’un investisseur.
                    Elle ne remplace pas une preuve de paiement prestataire. Les plafonds et
                    échéances de la délégation financière sont vérifiés côté serveur.
                </p>
            </div>

            <form className="flex flex-col gap-4 p-6" onSubmit={submit}>
                {loadError && <Alert tone="err">{loadError}</Alert>}

                <div className="grid gap-4 sm:grid-cols-2">
                    <label className={FIELD}>
                        <span className={LABEL}>Type d’opération</span>
                        <select
                            className={`${INPUT} appearance-none`}
                            value={form.operation_type}
                            onChange={(event) =>
                                update('operation_type', event.target.value)
                            }
                        >
                            <option value="deposit">Dépôt</option>
                            <option value="withdrawal">Retrait</option>
                        </select>
                    </label>

                    <label className={FIELD}>
                        <span className={LABEL}>Compte investisseur</span>
                        <select
                            className={`${INPUT} appearance-none`}
                            value={form.user_id}
                            onChange={(event) => update('user_id', event.target.value)}
                            required
                        >
                            {users.length === 0 && <option value="">Aucun client</option>}
                            {users.map((user) => (
                                <option key={user.id} value={user.id}>
                                    {user.full_name} — {user.email}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className={FIELD}>
                        <span className={LABEL}>Montant (XOF)</span>
                        <input
                            className={INPUT}
                            type="number"
                            min="1"
                            step="1"
                            value={form.amount_xof}
                            onChange={(event) =>
                                update('amount_xof', event.target.value)
                            }
                            required
                        />
                    </label>

                    <label className={FIELD}>
                        <span className={LABEL}>Référence externe (facultative)</span>
                        <input
                            className={INPUT}
                            value={form.external_reference}
                            onChange={(event) =>
                                update('external_reference', event.target.value)
                            }
                            maxLength={160}
                        />
                    </label>

                    <label className={`${FIELD} sm:col-span-2`}>
                        <span className={LABEL}>Motif (8 caractères minimum)</span>
                        <textarea
                            className={`${INPUT} min-h-[92px]`}
                            value={form.reason}
                            onChange={(event) => update('reason', event.target.value)}
                            minLength={8}
                            maxLength={1000}
                            required
                        />
                    </label>
                </div>

                {error && <Alert tone="err">{error}</Alert>}
                {result && (
                    <Alert tone="success" icon={Check}>
                        {result}
                    </Alert>
                )}

                <button
                    type="submit"
                    className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                    disabled={busy || users.length === 0}
                >
                    {busy ? 'Enregistrement…' : 'Enregistrer l’opération'}
                </button>
            </form>
        </div>
    );
}
