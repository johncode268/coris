import { useState } from 'react';
import { api, money, newIdempotencyKey } from '../bootstrap';
import Alert from './Alert';
import { Check } from './Icons';

const INPUT =
    'block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10';
const LABEL = 'mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink';

export default function DepositForm({ onStarted }) {
    const [amount, setAmount] = useState('');
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState(null);
    const [error, setError] = useState(null);

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setResult(null);

        try {
            const payload = await api('/api/v1/investor/deposits', {
                method: 'POST',
                body: {
                    amount_xof: Number(amount),
                    idempotency_key: newIdempotencyKey(),
                },
            });

            setResult(
                `${payload?.message ?? 'Demande enregistrée.'} Statut actuel : ${
                    payload?.status ?? 'initiated'
                }.`,
            );
            setAmount('');
            onStarted?.();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    const numericAmount = Number(amount || 0);

    return (
        <div className="overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm">
            <div className="border-b border-coris-line bg-coris-bg px-6 py-5">
                <h2 className="font-head text-[18px] font-bold text-coris-ink">
                    Initier un dépôt
                </h2>
                <p className="mt-1 text-[14px] text-coris-muted">
                    Le dépôt ne sera crédité qu’après confirmation vérifiée du prestataire.
                    Tant que le paiement en ligne n’est pas activé, la demande est refusée
                    sans mouvement de fonds.
                </p>
            </div>

            <form className="flex flex-col gap-4 p-6" onSubmit={submit}>
                <label className="flex max-w-sm flex-col">
                    <span className={LABEL}>Montant (XOF)</span>
                    <input
                        className={INPUT}
                        type="number"
                        min="10000"
                        step="1"
                        value={amount}
                        onChange={(event) => setAmount(event.target.value)}
                        required
                    />
                    <span className="mt-1.5 text-[12.5px] text-coris-muted">
                        {numericAmount > 0
                            ? `Montant demandé : ${money(numericAmount)}`
                            : 'Montant minimum : 10 000 XOF.'}
                    </span>
                </label>

                {error && <Alert tone="err">{error}</Alert>}
                {result && (
                    <Alert tone="success" icon={Check}>
                        {result}
                    </Alert>
                )}

                <button
                    type="submit"
                    className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                    disabled={busy || numericAmount < 10000}
                >
                    {busy ? 'Enregistrement…' : 'Demander le dépôt'}
                </button>
            </form>
        </div>
    );
}
