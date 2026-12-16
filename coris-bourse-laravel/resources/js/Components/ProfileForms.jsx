import { useState } from 'react';
import { api } from '../bootstrap';
import Alert from './Alert';

const INPUT =
    'block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[14.5px] text-coris-ink shadow-coris-sm transition focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10';
const LABEL = 'mb-1.5 block text-[12.5px] font-bold text-coris-ink';
const BTN =
    'inline-flex cursor-pointer items-center gap-2 rounded-lg bg-coris-blue px-4 py-2.5 text-[13.5px] font-bold text-white transition hover:bg-coris-blue-d disabled:cursor-not-allowed disabled:opacity-50';
const CARD = 'rounded-2xl border border-coris-line bg-white p-6 shadow-coris-sm';

function Feedback({ error, done }) {
    if (error) {
        return (
            <Alert tone="err" title="Opération impossible">
                {error}
            </Alert>
        );
    }

    if (done) {
        return (
            <Alert tone="success" title="Enregistré">
                {done}
            </Alert>
        );
    }

    return null;
}

export function ProfileForm({ row, onDone }) {
    const [form, setForm] = useState({
        full_name: row?.full_name ?? '',
        preferred_language: row?.preferred_language ?? 'fr',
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
            const payload = await api('/api/v1/investor/profile', {
                method: 'POST',
                body: form,
            });
            setDone(payload?.message ?? 'Profil mis à jour.');
            onDone?.();
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <form className={CARD} onSubmit={submit}>
            <h2 className="font-head text-[18px] font-bold text-coris-ink">Identité</h2>
            <p className="mt-1 text-[14px] text-coris-muted">
                Le nom et la langue peuvent être modifiés librement.
            </p>

            <div className="mt-5 grid gap-4 sm:grid-cols-2">
                <div className="sm:col-span-2">
                    <label className={LABEL} htmlFor="profile-name">
                        Nom complet
                    </label>
                    <input
                        id="profile-name"
                        className={INPUT}
                        value={form.full_name}
                        maxLength={160}
                        required
                        onChange={(event) =>
                            setForm((current) => ({ ...current, full_name: event.target.value }))
                        }
                    />
                </div>
                <div>
                    <label className={LABEL} htmlFor="profile-language">
                        Langue préférée
                    </label>
                    <select
                        id="profile-language"
                        className={INPUT}
                        value={form.preferred_language}
                        onChange={(event) =>
                            setForm((current) => ({
                                ...current,
                                preferred_language: event.target.value,
                            }))
                        }
                    >
                        <option value="fr">Français</option>
                        <option value="en">English</option>
                    </select>
                </div>
            </div>

            <div className="mt-5">
                <Feedback error={error} done={done} />
            </div>

            <button type="submit" className={`${BTN} mt-5`} disabled={busy}>
                Enregistrer le profil
            </button>
        </form>
    );
}

export function PasswordForm() {
    const [form, setForm] = useState({
        current_password: '',
        password: '',
        password_confirmation: '',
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
            const payload = await api('/api/v1/investor/change-password', {
                method: 'POST',
                body: form,
            });
            setDone(payload?.message ?? 'Mot de passe modifié.');
            setForm({ current_password: '', password: '', password_confirmation: '' });
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <form className={CARD} onSubmit={submit}>
            <h2 className="font-head text-[18px] font-bold text-coris-ink">Mot de passe</h2>
            <p className="mt-1 text-[14px] text-coris-muted">
                12 caractères minimum. Les autres sessions sont révoquées.
            </p>

            <div className="mt-5 grid gap-4">
                <div>
                    <label className={LABEL} htmlFor="current-password">
                        Mot de passe actuel
                    </label>
                    <input
                        id="current-password"
                        type="password"
                        autoComplete="current-password"
                        className={INPUT}
                        value={form.current_password}
                        required
                        onChange={(event) =>
                            setForm((current) => ({
                                ...current,
                                current_password: event.target.value,
                            }))
                        }
                    />
                </div>
                <div>
                    <label className={LABEL} htmlFor="new-password">
                        Nouveau mot de passe
                    </label>
                    <input
                        id="new-password"
                        type="password"
                        autoComplete="new-password"
                        className={INPUT}
                        value={form.password}
                        required
                        onChange={(event) =>
                            setForm((current) => ({ ...current, password: event.target.value }))
                        }
                    />
                </div>
                <div>
                    <label className={LABEL} htmlFor="confirm-password">
                        Confirmation
                    </label>
                    <input
                        id="confirm-password"
                        type="password"
                        autoComplete="new-password"
                        className={INPUT}
                        value={form.password_confirmation}
                        required
                        onChange={(event) =>
                            setForm((current) => ({
                                ...current,
                                password_confirmation: event.target.value,
                            }))
                        }
                    />
                </div>
            </div>

            <div className="mt-5">
                <Feedback error={error} done={done} />
            </div>

            <button type="submit" className={`${BTN} mt-5`} disabled={busy}>
                Changer le mot de passe
            </button>
        </form>
    );
}

export function PhoneForm({ row }) {
    const [step, setStep] = useState('request');
    const [phone, setPhone] = useState(row?.phone_e164 ?? '');
    const [code, setCode] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);
    const [done, setDone] = useState(null);

    const requestCode = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setDone(null);

        try {
            const payload = await api('/api/v1/investor/profile-phone', {
                method: 'POST',
                body: { phone_e164: phone },
            });
            setDone(payload?.message ?? 'Un code a été envoyé.');
            setStep('confirm');
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    const confirm = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);

        try {
            const payload = await api('/api/v1/investor/profile-phone-confirm', {
                method: 'POST',
                body: { phone_e164: phone, code },
            });
            setDone(payload?.message ?? 'Numéro mis à jour.');
            setCode('');
            setStep('request');
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <form className={CARD} onSubmit={step === 'request' ? requestCode : confirm}>
            <h2 className="font-head text-[18px] font-bold text-coris-ink">
                Numéro de téléphone
            </h2>
            <p className="mt-1 text-[14px] text-coris-muted">
                Le numéro actuel : <b className="text-coris-ink">{row?.phone_e164 ?? '—'}</b>.
                Un code de vérification est envoyé au nouveau numéro.
            </p>

            <div className="mt-5 grid gap-4">
                <div>
                    <label className={LABEL} htmlFor="phone-e164">
                        Nouveau numéro (format international)
                    </label>
                    <input
                        id="phone-e164"
                        type="tel"
                        placeholder="+226..."
                        className={INPUT}
                        value={phone}
                        required
                        onChange={(event) => setPhone(event.target.value)}
                    />
                </div>

                {step === 'confirm' && (
                    <div>
                        <label className={LABEL} htmlFor="phone-code">
                            Code reçu
                        </label>
                        <input
                            id="phone-code"
                            inputMode="numeric"
                            maxLength={6}
                            className={INPUT}
                            value={code}
                            required
                            onChange={(event) => setCode(event.target.value.replace(/\D/g, ''))}
                        />
                    </div>
                )}
            </div>

            <div className="mt-5">
                <Feedback error={error} done={done} />
            </div>

            <button type="submit" className={`${BTN} mt-5`} disabled={busy}>
                {step === 'request' ? 'Envoyer le code' : 'Confirmer le numéro'}
            </button>
        </form>
    );
}
