import { useForm } from '@inertiajs/react';
import AuthLayout, { AuthFooterLink } from '../../Layouts/AuthLayout';
import Alert from '../../Components/Alert';
import { AlertTriangle, ShieldCheck } from '../../Components/Icons';
import {
    btnPrimary,
    checkboxLine,
    errorText,
    label,
    privacy,
    secureLine,
    spinner,
} from '../../lib/ui';

function GoogleIcon({ size = 18 }) {
    return (
        <svg width={size} height={size} viewBox="0 0 48 48" aria-hidden="true">
            <path
                fill="#EA4335"
                d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"
            />
            <path
                fill="#4285F4"
                d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"
            />
            <path
                fill="#FBBC05"
                d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"
            />
            <path
                fill="#34A853"
                d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"
            />
        </svg>
    );
}

export default function Login({ status, googleEnabled = false }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        identifier: '',
        password: '',
        remember: false,
    });

    const submit = (event) => {
        event.preventDefault();
        post('/login', {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => reset('password'),
        });
    };

    return (
        <AuthLayout
            headTitle="Connexion — Espace client"
            step="Espace client"
            title="Connexion à votre espace"
            lead="Accédez à vos ordres, votre portefeuille et vos documents en toute sécurité."
            status={status}
            footer={
                <AuthFooterLink
                    prompt="Pas encore de compte ?"
                    label="Ouvrir un compte"
                    href="/register"
                />
            }
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                <div className="flex flex-col">
                    <label htmlFor="identifier" className={label}>
                        Adresse e-mail ou identifiant
                    </label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="identifier"
                        name="identifier"
                        type="text"
                        autoComplete="username"
                        autoCapitalize="none"
                        placeholder="vous@exemple.com"
                        value={data.identifier}
                        onChange={(e) => setData('identifier', e.target.value)}
                        aria-invalid={!!errors.identifier}
                        required
                    />
                    {errors.identifier && <span className={errorText}>{errors.identifier}</span>}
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

                <button
                    type="submit"
                    className={`${btnPrimary} w-full px-7 py-[15px] text-[16px]`}
                    disabled={processing}
                >
                    {processing ? (
                        <>
                            <span className={spinner} /> Connexion…
                        </>
                    ) : (
                        'Se connecter'
                    )}
                </button>

                {googleEnabled && (
                    <>
                        <div className="flex items-center gap-3 text-[12.5px] font-semibold uppercase tracking-[0.08em] text-coris-muted-2">
                            <span className="h-px flex-1 bg-coris-line" />
                            ou
                            <span className="h-px flex-1 bg-coris-line" />
                        </div>

                        <a
                            href="/auth/google/redirect"
                            className="inline-flex w-full items-center justify-center gap-2.5 rounded-lg border-[1.5px] border-coris-line bg-white px-7 py-[13px] text-[15px] font-bold text-coris-ink transition hover:border-coris-blue hover:text-coris-blue"
                        >
                            <GoogleIcon />
                            Continuer avec Google
                        </a>
                    </>
                )}

                {Object.keys(errors).length > 0 && (
                    <Alert tone="err" title="Connexion refusée" icon={AlertTriangle}>
                        Vérifiez vos informations. Après plusieurs tentatives, l’accès est
                        temporairement bloqué.
                    </Alert>
                )}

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

                <div className={secureLine}>
                    <ShieldCheck size={14} />
                    Connexion chiffrée · Sessions tracées et auditables
                </div>
            </form>
        </AuthLayout>
    );
}
