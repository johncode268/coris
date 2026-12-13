import { useForm } from '@inertiajs/react';
import AuthLayout, { AuthFooterLink } from '../../Layouts/AuthLayout';
import { ShieldCheck } from '../../Components/Icons';

export default function ResetPassword({ destination = 'votre compte', channel = 'email', status }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        code: '',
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
            lead={`Saisissez le code envoyé à ${destination} par ${channel === 'email' ? 'e-mail' : 'SMS'}, puis votre nouveau mot de passe.`}
            status={status}
            footer={
                <AuthFooterLink
                    prompt="Code non reçu ?"
                    label="Recommencer"
                    href="/forgot-password"
                />
            }
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                <div className="flex flex-col">
                    <label htmlFor="code" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Code de vérification</label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="code"
                        name="code"
                        type="text"
                        inputMode="numeric"
                        autoComplete="one-time-code"
                        maxLength={6}
                        placeholder="000000"
                        value={data.code}
                        onChange={(e) =>
                            setData('code', e.target.value.replace(/\D/g, '').slice(0, 6))
                        }
                        aria-invalid={!!errors.code}
                        required
                    />
                    {errors.code && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.code}</span>}
                </div>

                <div className="flex flex-col">
                    <label htmlFor="password" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Nouveau mot de passe</label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="password"
                        name="password"
                        type="password"
                        autoComplete="new-password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        aria-invalid={!!errors.password}
                        required
                    />
                    {errors.password && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.password}</span>}
                    <span className="mt-1.5 block text-[12.5px] leading-snug text-coris-muted">
                        Au moins 12 caractères, avec majuscules, minuscules, chiffres et caractères
                        spéciaux.
                    </span>
                </div>

                <div className="flex flex-col">
                    <label htmlFor="password_confirmation" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Confirmation</label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autoComplete="new-password"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        required
                    />
                    {errors.password_confirmation && (
                        <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.password_confirmation}</span>
                    )}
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
