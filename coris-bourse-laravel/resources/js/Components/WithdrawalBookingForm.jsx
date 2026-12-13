import { useEffect, useState } from 'react';
import { api, money, newIdempotencyKey } from '../bootstrap';
import Alert from './Alert';
import { Check } from './Icons';

const INPUT =
    'block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10';
const LABEL = 'mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink';
const FIELD = 'flex flex-col';

export default function WithdrawalBookingForm({ onBooked }) {
    const [users, setUsers] = useState([]);
    const [loadError, setLoadError] = useState(null);
    const [form, setForm] = useState({
        user_id: '',
        amount_xof: '',
        destination_operator: '',
        destination_phone: '+237',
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
            const payload = await api('/api/v1/admin/withdrawal-request', {
                method: 'POST',
                body: {
                    user_id: Number(form.user_id),
                    amount_xof: Number(form.amount_xof),
                    destination_operator: form.destination_operator,
                    destination_phone: form.destination_phone,
                    idempotency_key: newIdempotencyKey(),
                },
            });

            setResult(
                `${payload?.message ?? 'Demande enregistrée.'} Référence : ${
                    payload?.public_reference ?? '—'
                }.`,
            );
            setForm((current) => ({
                ...current,
                amount_xof: '',
                destination_operator: '',
                destination_phone: '+237',
            }));
            onBooked?.();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    const amount = Number(form.amount_xof || 0);

    return (
        <div className="overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm">
            <div className="border-b border-coris-line bg-coris-bg px-6 py-5">
                <h2 className="font-head text-[18px] font-bold text-coris-ink">
                    Initier un retrait pour un client
                </h2>
                <p className="mt-1 text-[14px] text-coris-muted">
                    Réservé au personnel habilité avec MFA récente. La demande est instruite
                    selon l’éligibilité du compte (KYC, seuil de dépôts, délai). Aucun fonds
                    n’est débité ni payé à ce stade.
                </p>
            </div>

            <form className="flex flex-col gap-4 p-6" onSubmit={submit}>
                {loadError && <Alert tone="err">{loadError}</Alert>}

                <div className="grid gap-4 sm:grid-cols-2">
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
                        <span className={LABEL}>Montant (XOF, min. 20 000)</span>
                        <input
                            className={INPUT}
                            type="number"
                            min="20000"
                            step="1"
                            value={form.amount_xof}
                            onChange={(event) =>
                                update('amount_xof', event.target.value)
                            }
                            required
                        />
                        <span className="mt-1.5 text-[12.5px] text-coris-muted">
                            {amount > 0
                                ? `Montant demandé : ${money(amount)}`
                                : 'Le délai et le seuil de dépôts cumulés sont vérifiés.'}
                        </span>
                    </label>

                    <label className={FIELD}>
                        <span className={LABEL}>Opérateur mobile money</span>
                        <input
                            className={INPUT}
                            value={form.destination_operator}
                            onChange={(event) =>
                                update('destination_operator', event.target.value)
                            }
                            maxLength={80}
                            required
                        />
                    </label>

                    <label className={FIELD}>
                        <span className={LABEL}>Téléphone camerounais (+237…)</span>
                        <input
                            className={INPUT}
                            value={form.destination_phone}
                            onChange={(event) =>
                                update('destination_phone', event.target.value)
                            }
                            pattern="^\+237[0-9]{9}$"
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
                    disabled={busy || users.length === 0 || amount < 20000}
                >
                    {busy ? 'Enregistrement…' : 'Enregistrer la demande'}
                </button>
            </form>
        </div>
    );
}
