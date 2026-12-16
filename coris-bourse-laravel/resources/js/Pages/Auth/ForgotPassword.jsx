import { useForm } from '@inertiajs/react';
import AuthLayout, { AuthFooterLink } from '../../Layouts/AuthLayout';
import { Mail, ShieldCheck } from '../../Components/Icons';

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    const submit = (event) => {
        event.preventDefault();
        post('/forgot-password');
    };

    return (
        <AuthLayout
            headTitle="Mot de passe oublié — CORIS BOURSE"
            step="Réinitialisation"
            title="Mot de passe oublié"
            lead="Indiquez l’adresse e-mail de votre compte. Nous vous enverrons un lien pour choisir un nouveau mot de passe."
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
                <div className="flex flex-col">
                    <label htmlFor="email" className="mb-1.5 block text-[13px] font-bold text-coris-ink">
                        Adresse e-mail
                    </label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="email"
                        name="email"
                        type="email"
                        autoComplete="email"
                        placeholder="vous@exemple.com"
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        aria-invalid={!!errors.email}
                        required
                    />
                    {errors.email && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.email}</span>}
                    <span className="mt-1.5 block text-[12.5px] leading-snug text-coris-muted">
                        Un lien sera envoyé si l’adresse correspond à un compte.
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
                        <>
                            <Mail size={16} />
                            Recevoir le lien
                        </>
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
