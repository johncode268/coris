import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import AuthLayout, { AuthFooterLink } from '../../Layouts/AuthLayout';
import { Mail, ShieldCheck } from '../../Components/Icons';

export default function ForgotPassword({ status }) {
    const [mode, setMode] = useState('email');
    const { data, setData, post, processing, errors } = useForm({
        identifier: '',
        channel: 'email',
    });

    const changeMode = (next) => {
        setMode(next);
        setData('channel', next);
    };

    const submit = (event) => {
        event.preventDefault();
        post('/forgot-password');
    };

    return (
        <AuthLayout
            headTitle="Mot de passe oublié — CORIS BOURSE"
            step="Réinitialisation"
            title="Mot de passe oublié"
            lead="Indiquez votre e-mail ou votre mobile : nous vous enverrons un code de vérification pour choisir un nouveau mot de passe."
            status={status}
            footer={
                <AuthFooterLink
                    prompt="Vous vous en souvenez ?"
                    label="Se connecter"
                    href="/login"
                />
            }
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                <div className="mb-5 inline-flex rounded-lg border border-coris-line bg-coris-bg p-1" role="tablist" aria-label="Canal de réinitialisation">
                    <button
                        type="button"
                        className={'inline-flex cursor-pointer items-center gap-2 rounded-md border-0 bg-transparent px-4 py-2 text-[13.5px] font-semibold transition ' + (mode === 'email' ? 'bg-white text-coris-blue shadow-coris-sm' : 'text-coris-muted')}
                        onClick={() => changeMode('email')}
                        role="tab"
                        aria-selected={mode === 'email'}
                    >
                        <Mail size={15} />
                        E-mail
                    </button>
                    <button
                        type="button"
                        className={'inline-flex cursor-pointer items-center gap-2 rounded-md border-0 bg-transparent px-4 py-2 text-[13.5px] font-semibold transition ' + (mode === 'sms' ? 'bg-white text-coris-blue shadow-coris-sm' : 'text-coris-muted')}
                        onClick={() => changeMode('sms')}
                        role="tab"
                        aria-selected={mode === 'sms'}
                    >
                        Mobile
                    </button>
                </div>

                <div className="flex flex-col">
                    <label htmlFor="identifier" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">
                        {mode === 'email' ? 'Adresse e-mail' : 'Numéro de mobile'}
                    </label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="identifier"
                        name="identifier"
                        type={mode === 'email' ? 'email' : 'tel'}
                        autoComplete={mode === 'email' ? 'email' : 'tel'}
                        placeholder={mode === 'email' ? 'vous@exemple.com' : '+225 07 00 00 00 00'}
                        value={data.identifier}
                        onChange={(e) => setData('identifier', e.target.value)}
                        aria-invalid={!!errors.identifier}
                        required
                    />
                    {errors.identifier && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.identifier}</span>}
                    <span className="mt-1.5 block text-[12.5px] leading-snug text-coris-muted">
                        Un code à 6 chiffres sera envoyé par le canal choisi.
                    </span>
                </div>

                <button
                    type="submit"
                    className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60"
                    disabled={processing}
                >
                    {processing ? (
                        <>
                            <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" /> Envoi…
                        </>
                    ) : (
                        'Recevoir mon code'
                    )}
                </button>

                <div className="mt-5 flex items-center justify-center gap-1.5 text-center text-[12.5px] text-coris-muted-2">
                    <ShieldCheck size={14} />
                    Pour votre sécurité, nous ne confirmons jamais l’existence d’un compte.
                </div>
            </form>
        </AuthLayout>
    );
}
