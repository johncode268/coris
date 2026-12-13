import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import AuthLayout, { AuthFooterLink } from '../../Layouts/AuthLayout';
import Alert from '../../Components/Alert';
import { AlertTriangle, Lock, Mail, ShieldCheck } from '../../Components/Icons';
import {
    btnPrimary,
    checkboxLine,
    errorText,
    input,
    label,
    privacy,
    secureLine,
    spinner,
    toggle,
    toggleBtn,
    toggleBtnOn,
} from '../../lib/ui';

export default function Login({ status, requiresTotp = false, identifier = '' }) {
    const [mode, setMode] = useState('email');
    const { data, setData, post, processing, errors, reset } = useForm({
        identifier: identifier || '',
        password: '',
        totp_code: '',
        remember: false,
    });

    const submit = (event) => {
        event.preventDefault();
        post('/login', {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => {
                if (!requiresTotp) reset('password', 'totp_code');
            },
        });
    };

    return (
        <AuthLayout
            headTitle="Connexion — Espace client"
            step={requiresTotp ? 'Étape 2 sur 2' : 'Espace client'}
            title={requiresTotp ? 'Vérification renforcée' : 'Connexion à votre espace'}
            lead={
                requiresTotp
                    ? 'Saisissez le code à 6 chiffres généré par votre application d’authentification.'
                    : 'Accédez à vos ordres, votre portefeuille et vos documents en toute sécurité.'
            }
            status={status}
            footer={
                !requiresTotp && (
                    <AuthFooterLink
                        prompt="Pas encore de compte ?"
                        label="Ouvrir un compte"
                        href="/register"
                    />
                )
            }
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                {!requiresTotp && (
                    <div className={toggle} role="tablist" aria-label="Type d’identifiant">
                        <button
                            type="button"
                            className={`${toggleBtn} ${mode === 'email' ? toggleBtnOn : ''}`}
                            onClick={() => setMode('email')}
                            role="tab"
                            aria-selected={mode === 'email'}
                        >
                            <Mail size={15} />
                            E-mail
                        </button>
                        <button
                            type="button"
                            className={`${toggleBtn} ${mode === 'mobile' ? toggleBtnOn : ''}`}
                            onClick={() => setMode('mobile')}
                            role="tab"
                            aria-selected={mode === 'mobile'}
                        >
                            <Lock size={15} />
                            Mobile
                        </button>
                    </div>
                )}

                {requiresTotp && data.identifier && (
                    <div className="flex items-center gap-3.5 rounded-xl border border-coris-line bg-coris-bg px-4 py-3">
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-coris-blue font-head text-[15px] font-bold text-white">
                            {data.identifier.slice(0, 2).toUpperCase()}
                        </span>
                        <div className="min-w-0">
                            <b className="block truncate font-head text-[15px] text-coris-ink">
                                {data.identifier}
                            </b>
                            <span className="text-[12.5px] text-coris-muted">
                                Code de vérification à 6 chiffres
                            </span>
                        </div>
                    </div>
                )}

                {!requiresTotp && (
                    <>
                        <div className="flex flex-col">
                            <label htmlFor="identifier" className={label}>
                                {mode === 'email' ? 'Adresse e-mail' : 'Numéro de mobile'}
                            </label>
                            <input
                                className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                                id="identifier"
                                name="identifier"
                                type={mode === 'email' ? 'email' : 'tel'}
                                autoComplete="username"
                                autoCapitalize="none"
                                placeholder={
                                    mode === 'email' ? 'vous@exemple.com' : '+225 07 00 00 00 00'
                                }
                                value={data.identifier}
                                onChange={(e) => setData('identifier', e.target.value)}
                                aria-invalid={!!errors.identifier}
                                required
                            />
                            {errors.identifier && (
                                <span className={errorText}>{errors.identifier}</span>
                            )}
                        </div>

                        <div className="flex flex-col">
                            <label htmlFor="password" className={label}>
                                Mot de passe
                            </label>
                            <input
                                className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                placeholder="••••••••"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                aria-invalid={!!errors.password}
                                required
                            />
                            {errors.password && <span className={errorText}>{errors.password}</span>}
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <label className={checkboxLine}>
                                <input
                                    type="checkbox"
                                    className="h-4 w-4 rounded border-coris-line text-coris-blue focus:ring-coris-blue"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                />
                                Rester connecté
                            </label>
                            <a
                                className="text-[14px] font-bold text-coris-blue hover:underline"
                                href="/forgot-password"
                            >
                                Mot de passe oublié ?
                            </a>
                        </div>
                    </>
                )}

                {requiresTotp && (
                    <div className="flex flex-col">
                        <label htmlFor="totp_code" className={label}>
                            Code de vérification
                        </label>
                        <input
                            id="totp_code"
                            name="totp_code"
                            className={`${input} text-center font-mono text-[20px] tracking-[0.5em]`}
                            type="text"
                            inputMode="numeric"
                            autoComplete="one-time-code"
                            maxLength={6}
                            placeholder="000000"
                            value={data.totp_code}
                            onChange={(e) =>
                                setData('totp_code', e.target.value.replace(/\D/g, '').slice(0, 6))
                            }
                            aria-invalid={!!errors.totp_code}
                            autoFocus
                            required
                        />
                        {errors.totp_code && <span className={errorText}>{errors.totp_code}</span>}
                    </div>
                )}

                <button
                    type="submit"
                    className={`${btnPrimary} w-full px-7 py-[15px] text-[16px]`}
                    disabled={processing}
                >
                    {processing ? (
                        <>
                            <span className={spinner} /> Vérification…
                        </>
                    ) : requiresTotp ? (
                        'Valider le code'
                    ) : (
                        'Se connecter'
                    )}
                </button>

                {Object.keys(errors).length > 0 && (
                    <Alert tone="err" title="Connexion refusée" icon={AlertTriangle}>
                        Vérifiez vos informations. Après plusieurs tentatives, l’accès est
                        temporairement bloqué.
                    </Alert>
                )}

                {!requiresTotp && (
                    <p className={privacy}>
                        En vous connectant, vous acceptez les{' '}
                        <a href="/mentions-legales" className="font-semibold text-coris-blue">
                            conditions d’utilisation
                        </a>{' '}
                        et la{' '}
                        <a href="/confidentialite" className="font-semibold text-coris-blue">
                            politique de confidentialité
                        </a>{' '}
                        de CORIS BOURSE.
                    </p>
                )}

                <div className={secureLine}>
                    <ShieldCheck size={14} />
                    Connexion chiffrée · Sessions tracées et auditables
                </div>
            </form>
        </AuthLayout>
    );
}
