import { useForm } from '@inertiajs/react';
import AuthLayout, { AuthFooterLink } from '../../Layouts/AuthLayout';
import { ShieldCheck } from '../../Components/Icons';

export default function ResetPassword({ token, email = '', status }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit = (event) => {
        event.preventDefault();
        post('/reset-password', { onFinish: () => reset('password', 'password_confirmation') });
    };

    return (
        <AuthLayout
            headTitle="Nouveau mot de passe — CORIS BOURSE"
            step="Réinitialisation"
            title="Choisissez un nouveau mot de passe"
            lead="Saisissez le nouveau mot de passe de votre compte."
            status={status}
            footer={
                <AuthFooterLink
                    prompt="Lien expiré ou invalide ?"
                    label="Recommencer"
                    href="/forgot-password"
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
                        type="email"
                        autoComplete="email"
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        aria-invalid={!!errors.email}
                        required
                    />
                    {errors.email && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.email}</span>}
                </div>

                <div className="flex flex-col">
                    <label htmlFor="password" className="mb-1.5 block text-[13px] font-bold text-coris-ink">Nouveau mot de passe</label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="password"
                        type="password"
                        autoComplete="new-password"
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        aria-invalid={!!errors.password}
                        required
                    />
                    {errors.password && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.password}</span>}
                    <span className="mt-1.5 block text-[12.5px] leading-snug text-coris-muted">
                        Au moins 12 caractères et un mot de passe non courant.
                    </span>
                </div>

                <div className="flex flex-col">
                    <label htmlFor="password_confirmation" className="mb-1.5 block text-[13px] font-bold text-coris-ink">Confirmation</label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="password_confirmation"
                        type="password"
                        autoComplete="new-password"
                        value={data.password_confirmation}
                        onChange={(event) => setData('password_confirmation', event.target.value)}
                        required
                    />
                    {errors.password_confirmation && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.password_confirmation}</span>}
                </div>

                <button
                    type="submit"
                    className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60"
                    disabled={processing}
                >
                    {processing ? (
                        <>
                            <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" /> Enregistrement…
                        </>
                    ) : (
                        'Modifier mon mot de passe'
                    )}
                </button>

                <div className="mt-5 flex items-center justify-center gap-1.5 text-center text-[12.5px] text-coris-muted-2">
                    <ShieldCheck size={14} />
                    Toutes vos sessions actives seront révoquées après la modification.
                </div>
            </form>
        </AuthLayout>
    );
}
