import { useForm } from '@inertiajs/react';
import AuthLayout from '../../Layouts/AuthLayout';
import { ShieldCheck } from '../../Components/Icons';

export default function MfaSetup({ qrCode, secret, factorId, status }) {
    const { data, setData, post, processing, errors } = useForm({
        code: '',
        factor_id: factorId ?? '',
    });

    const submit = (event) => {
        event.preventDefault();
        post('/mfa-setup');
    };

    return (
        <AuthLayout
            headTitle="Double authentification — CORIS BOURSE"
            step="Sécurité du personnel"
            title="Activez la double authentification"
            lead="Scannez le QR code avec une application d’authentification (Google Authenticator, Microsoft Authenticator, 1Password…), puis saisissez le code généré."
            status={status}
            footer={
                <div className="mt-5 border-t border-coris-line pt-5 text-center text-[14px] text-coris-muted">
                    Une question ? Contactez le super-administrateur de la plateforme.
                </div>
            }
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                <div className="mb-5 flex items-center justify-center rounded-xl border border-coris-line bg-coris-bg p-5">
                    {qrCode ? (
                        <img
                            src={qrCode}
                            alt="QR code d’activation TOTP"
                            className="h-44 w-44 rounded-lg bg-white p-2"
                        />
                    ) : (
                        <span className="text-[14px] text-coris-muted">QR code indisponible</span>
                    )}
                </div>

                <p className="mb-2 text-[13.5px] text-coris-muted">
                    Impossible de scanner ? Saisissez cette clé manuellement :
                </p>
                <div className="mb-5 rounded-lg border border-dashed border-coris-blue/30 bg-[#eaf1fc] px-4 py-3 text-center font-mono text-[15px] font-semibold tracking-[0.14em] text-coris-blue-dd">
                    {secret}
                </div>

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
                            <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" /> Activation…
                        </>
                    ) : (
                        'Activer la double authentification'
                    )}
                </button>

                <div className="mt-5 flex items-center justify-center gap-1.5 text-center text-[12.5px] text-coris-muted-2">
                    <ShieldCheck size={14} />
                    Conservez cette clé en lieu sûr : elle ne sera plus affichée.
                </div>
            </form>
        </AuthLayout>
    );
}
