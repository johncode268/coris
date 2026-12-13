import { useEffect, useState } from 'react';
import { api, money, newIdempotencyKey } from '../bootstrap';
import Alert from './Alert';
import { Check } from './Icons';

const INPUT =
    'block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10';
const LABEL = 'mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink';
const FIELD = 'flex flex-col';

export default function OrderTicket({ onSubmitted }) {
    const [instruments, setInstruments] = useState([]);
    const [loadError, setLoadError] = useState(null);
    const [form, setForm] = useState({
        symbol: '',
        side: 'buy',
        order_type: 'market',
        quantity: '',
        limit_price_xof: '',
    });
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState(null);
    const [error, setError] = useState(null);

    useEffect(() => {
        let active = true;

        api('/api/v1/data?view=market&page=1')
            .then((payload) => {
                if (!active) return;
                setInstruments(payload?.rows ?? []);
                setForm((current) => ({
                    ...current,
                    symbol: current.symbol || payload?.rows?.[0]?.symbol || '',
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

    const selected = instruments.find((row) => row.symbol === form.symbol);
    const referencePrice = Number(selected?.price_xof ?? 0);
    const quantity = Number(form.quantity || 0);
    const estimate =
        referencePrice > 0 && quantity > 0 ? referencePrice * quantity : null;

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setResult(null);

        try {
            const payload = await api('/api/v1/investor/orders', {
                method: 'POST',
                body: {
                    symbol: form.symbol,
                    side: form.side,
                    order_type: form.order_type,
                    quantity: Number(form.quantity),
                    limit_price_xof:
                        form.order_type === 'limit'
                            ? Number(form.limit_price_xof)
                            : undefined,
                    idempotency_key: newIdempotencyKey(),
                },
            });

            setResult(
                `${payload?.message ?? 'Ordre enregistré.'} Référence : ${
                    payload?.order?.public_reference ?? '—'
                }.`,
            );
            setForm((current) => ({ ...current, quantity: '', limit_price_xof: '' }));
            onSubmitted?.();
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
                    Transmettre un ordre
                </h2>
                <p className="mt-1 text-[14px] text-coris-muted">
                    L’ordre est enregistré pour transmission à l’intermédiaire. Aucun prix
                    d’exécution n’est garanti tant que le courtier n’a pas confirmé.
                </p>
            </div>

            <form className="flex flex-col gap-4 p-6" onSubmit={submit}>
                {loadError && <Alert tone="err">{loadError}</Alert>}

                <div className="grid gap-4 sm:grid-cols-2">
                    <label className={FIELD}>
                        <span className={LABEL}>Valeur</span>
                        <select
                            className={`${INPUT} appearance-none`}
                            value={form.symbol}
                            onChange={(event) => update('symbol', event.target.value)}
                            required
                        >
                            {instruments.length === 0 && (
                                <option value="">Chargement des cours…</option>
                            )}
                            {instruments.map((row) => (
                                <option key={row.symbol} value={row.symbol}>
                                    {row.symbol} — {row.name}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className={FIELD}>
                        <span className={LABEL}>Sens</span>
                        <select
                            className={`${INPUT} appearance-none`}
                            value={form.side}
                            onChange={(event) => update('side', event.target.value)}
                        >
                            <option value="buy">Achat</option>
                            <option value="sell">Vente</option>
                        </select>
                    </label>

                    <label className={FIELD}>
                        <span className={LABEL}>Type d’ordre</span>
                        <select
                            className={`${INPUT} appearance-none`}
                            value={form.order_type}
                            onChange={(event) => update('order_type', event.target.value)}
                        >
                            <option value="market">Au marché</option>
                            <option value="limit">À cours limité</option>
                        </select>
                    </label>

                    <label className={FIELD}>
                        <span className={LABEL}>Quantité</span>
                        <input
                            className={INPUT}
                            type="number"
                            min="1"
                            step="1"
                            value={form.quantity}
                            onChange={(event) => update('quantity', event.target.value)}
                            required
                        />
                    </label>

                    {form.order_type === 'limit' && (
                        <label className={FIELD}>
                            <span className={LABEL}>Prix limite (XOF)</span>
                            <input
                                className={INPUT}
                                type="number"
                                min="1"
                                step="1"
                                value={form.limit_price_xof}
                                onChange={(event) =>
                                    update('limit_price_xof', event.target.value)
                                }
                                required
                            />
                        </label>
                    )}
                </div>

                <p className="text-[13px] text-coris-muted">
                    Cours de référence :{' '}
                    <b className="text-coris-ink">
                        {referencePrice > 0 ? money(referencePrice) : 'indisponible'}
                    </b>
                    {estimate !== null && (
                        <>
                            {' '}
                            · Montant estimé :{' '}
                            <b className="text-coris-ink">{money(estimate)}</b> hors frais
                        </>
                    )}
                </p>

                {error && <Alert tone="err">{error}</Alert>}
                {result && (
                    <Alert tone="success" icon={Check}>
                        {result}
                    </Alert>
                )}

                <button
                    type="submit"
                    className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                    disabled={busy || instruments.length === 0}
                >
                    {busy ? 'Enregistrement…' : 'Enregistrer l’ordre'}
                </button>
            </form>
        </div>
    );
}
