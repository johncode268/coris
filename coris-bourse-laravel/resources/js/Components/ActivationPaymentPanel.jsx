import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { api, money, newIdempotencyKey } from '../bootstrap';
import Alert from './Alert';
import { Check, ShieldCheck, Wallet } from './Icons';

/**
 * Paiement du dépôt d'activation (Saspay).
 *
 * Le montant et l'état sont fournis par Inertia (`auth.activation`). Aucun
 * paiement n'est considéré comme confirmé avant revérification serveur : le
 * bouton « Vérifier le statut » appelle l'endpoint qui interroge Saspay.
 */
export default function ActivationPaymentPanel() {
    const { auth } = usePage().props;
    const activation = auth?.activation;
    const [busy, setBusy] = useState(false);
    const [checking, setChecking] = useState(false);
    const [savingPhone, setSavingPhone] = useState(false);
    const [error, setError] = useState(null);
    const [message, setMessage] = useState(null);
    const [phone, setPhone] = useState('');
    const [reference, setReference] = useState(activation?.pending_reference ?? null);
    const [checkoutUrl, setCheckoutUrl] = useState(activation?.checkout_url ?? null);

    const verified = Boolean(activation?.verified);

    const check = async (publicReference = reference) => {
        if (!publicReference) return;

        setChecking(true);
        setError(null);

        try {
            const payload = await api(
                `/api/v1/investor/activation-payment-status?reference=${encodeURIComponent(publicReference)}`,
            );
            setReference(payload?.public_reference ?? publicReference);
            setCheckoutUrl(payload?.checkout_url ?? null);

            if (payload?.status === 'confirmed') {
                setMessage('Dépôt d’activation confirmé. Vous pouvez transmettre votre dossier KYC.');
                window.location.reload();
            } else if (['failed', 'cancelled', 'refunded'].includes(payload?.status)) {
                setReference(null);
                setCheckoutUrl(null);
                setMessage('Cette tentative est terminée. Vous pouvez relancer le paiement.');
            } else {
                setMessage('Paiement toujours en attente de confirmation par le prestataire.');
            }
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setChecking(false);
        }
    };

    useEffect(() => {
        if (!verified && reference) {
            check(reference);
        } else if (!verified && activation?.available && !activation.phone_required) {
            start();
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const start = async () => {
        setBusy(true);
        setError(null);
        setMessage(null);

        try {
            const payload = await api('/api/v1/investor/activation-payment', {
                method: 'POST',
                body: { idempotency_key: newIdempotencyKey() },
            });

            setReference(payload?.public_reference ?? null);
            setCheckoutUrl(payload?.checkout_url ?? null);

            if (payload?.checkout_url) {
                window.location.assign(payload.checkout_url);
                return;
            }

            setMessage('Paiement initié. Vérifiez son statut dans un instant.');
        } catch (requestError) {
            if (requestError.code === 'activation_payment_pending' && requestError.payload?.public_reference) {
                setReference(requestError.payload.public_reference);
            }
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    const savePhone = async (event) => {
        event.preventDefault();
        setSavingPhone(true);
        setError(null);
        setMessage(null);

        try {
            await api('/api/v1/investor/phone', {
                method: 'POST',
                body: { phone_e164: phone },
            });
            window.location.reload();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setSavingPhone(false);
        }
    };

    if (!activation) return null;

    if (verified) {
        return (
            <Alert tone="success" icon={Check} title="Dépôt d’activation confirmé">
                Votre dépôt de {money(activation.required_xof)} a été confirmé par le prestataire.
                Vous pouvez maintenant transmettre votre dossier KYC.
            </Alert>
        );
    }

    return (
        <div className="overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm">
            <div className="border-b border-coris-line bg-coris-bg px-6 py-5">
                <h2 className="flex items-center gap-2 font-head text-[18px] font-bold text-coris-ink">
                    <Wallet size={19} /> Dépôt d’activation
                </h2>
                <p className="mt-1 text-[14px] text-coris-muted">
                    Le dépôt initial de {money(activation.required_xof)} est requis avant
                    l’accès à votre tableau de bord. Le paiement est traité par Saspay sur une page
                    sécurisée ; il n’est jamais validé sur simple retour du navigateur.
                </p>
            </div>

            <div className="flex flex-col gap-4 p-6">
                {!activation.available && (
                    <Alert tone="warn" icon={ShieldCheck}>
                        Le paiement en ligne n’est pas encore disponible. Contactez le support
                        CORIS BOURSE pour connaître les modalités de règlement.
                    </Alert>
                )}

                {reference && (
                    <Alert tone="info">
                        Une tentative est en cours ({reference.slice(0, 8)}…). Ne créez pas de
                        nouveau paiement avant d’avoir vérifié son statut.
                    </Alert>
                )}

                {error && <Alert tone="err">{error}</Alert>}
                {message && <Alert tone="info">{message}</Alert>}

                {activation.available && activation.phone_required && (
                    <form className="grid gap-3" onSubmit={savePhone}>
                        <p className="text-[14px] text-coris-ink">
                            Pour continuer, renseignez votre numéro au format international (ex. +225…).
                            Il sera transmis au prestataire et ne pourra plus être modifié depuis le portail.
                            Aucun code de vérification ne sera envoyé.
                        </p>
                        <label className="grid gap-1.5 text-[13px] font-semibold text-coris-ink" htmlFor="activation-phone">
                            Numéro de téléphone
                            <input
                                id="activation-phone"
                                type="tel"
                                autoComplete="tel"
                                inputMode="tel"
                                pattern="^\+[1-9][0-9]{6,14}$"
                                value={phone}
                                onChange={(event) => setPhone(event.target.value)}
                                required
                                className="rounded-lg border border-coris-line px-3 py-2.5 text-[14px] font-normal outline-none focus:border-coris-blue focus:ring-2 focus:ring-coris-blue/15"
                            />
                        </label>
                        <button
                            type="submit"
                            disabled={savingPhone}
                            className="w-fit rounded-lg bg-coris-blue px-5 py-3 text-[14.5px] font-bold text-white transition hover:bg-coris-blue-d disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {savingPhone ? 'Enregistrement…' : 'Enregistrer mon numéro'}
                        </button>
                    </form>
                )}

                <div className="flex flex-wrap gap-3">
                    {checkoutUrl && (
                        <a
                            href={checkoutUrl}
                            className="inline-flex items-center gap-2 rounded-lg bg-coris-blue px-5 py-3 text-[14.5px] font-bold text-white transition hover:bg-coris-blue-d"
                        >
                            Reprendre le paiement
                        </a>
                    )}

                    {!reference && activation.available && !activation.phone_required && (
                        <button
                            type="button"
                            onClick={start}
                            disabled={busy}
                            className="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-coris-blue px-5 py-3 text-[14.5px] font-bold text-white transition hover:bg-coris-blue-d disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {busy ? 'Initialisation…' : 'Payer mon dépôt d’activation'}
                        </button>
                    )}

                    {reference && !checkoutUrl && activation.available && !activation.phone_required && (
                        <button
                            type="button"
                            onClick={start}
                            disabled={busy}
                            className="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-coris-blue px-5 py-3 text-[14.5px] font-bold text-white transition hover:bg-coris-blue-d disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {busy ? 'Initialisation…' : 'Réessayer le paiement'}
                        </button>
                    )}

                    {reference && (
                        <button
                            type="button"
                            onClick={() => check()}
                            disabled={checking}
                            className="inline-flex cursor-pointer items-center gap-2 rounded-lg border-[1.5px] border-coris-blue/30 bg-white px-5 py-3 text-[14.5px] font-bold text-coris-blue transition hover:border-coris-blue hover:bg-coris-blue hover:text-white disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {checking ? 'Vérification…' : 'Vérifier le statut'}
                        </button>
                    )}
                </div>
            </div>
        </div>
    );
}
