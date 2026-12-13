import { useForm } from '@inertiajs/react';
import AuthLayout from '../../Layouts/AuthLayout';
import { ShieldCheck } from '../../Components/Icons';

export default function MfaVerify({ redirect = '' }) {
    const { data, setData, post, processing, errors } = useForm({
        code: '',
        redirect,
    });

    const submit = (event) => {
        event.preventDefault();
        post('/mfa-verify');
    };

    return (
        <AuthLayout
            headTitle="Vérification TOTP — CORIS BOURSE"
            step="Sécurité du personnel"
            title="Confirmez votre identité"
            lead="Les données d’administration exigent une vérification TOTP récente. Saisissez le code à 6 chiffres de votre application d’authentification."
            footer={
                <div className="mt-5 border-t border-coris-line pt-5 text-center text-[14px] text-coris-muted">
                    Cette élévation est valable quelques minutes seulement.
                </div>
            }
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                <div className="flex flex-col">
                    <label htmlFor="code" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Code à 6 chiffres</label>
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
                        autoFocus
                        required
                    />
                    {errors.code && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.code}</span>}
                </div>

                <button
                    type="submit"
                    className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60"
                    disabled={processing || data.code.length !== 6}
                >
                    {processing ? (
                        <>
                            <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" /> Vérification…
                        </>
                    ) : (
                        'Déverrouiller l’accès'
                    )}
                </button>

                <div className="mt-5 flex items-center justify-center gap-1.5 text-center text-[12.5px] text-coris-muted-2">
                    <ShieldCheck size={14} />
                    Toute tentative est journalisée dans la chaîne d’audit.
                </div>
            </form>
        </AuthLayout>
    );
}
