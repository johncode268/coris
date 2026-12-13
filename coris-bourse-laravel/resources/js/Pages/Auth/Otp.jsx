import { useForm } from '@inertiajs/react';
import { useRef } from 'react';
import AuthLayout from '../../Layouts/AuthLayout';
import { Mail, Phone, ShieldCheck, WhatsApp } from '../../Components/Icons';

const CHANNEL_LABEL = {
    email: ['E-mail', Mail],
    sms: ['SMS', Phone],
    whatsapp: ['WhatsApp', WhatsApp],
};

export default function Otp({ channel = 'email', status }) {
    const [label, Icon] = CHANNEL_LABEL[channel] ?? CHANNEL_LABEL.email;
    const inputs = useRef([]);
    const { data, setData, post, processing, errors, transform } = useForm({ code: '' });

    const setDigit = (index, value) => {
        const digit = value.replace(/\D/g, '').slice(-1);
        const digits = (data.code.padEnd(6, ' ').split(''));
        digits[index] = digit || ' ';
        const next = digits.join('').replace(/\s+$/g, '');
        setData('code', next);

        if (digit && index < 5) {
            inputs.current[index + 1]?.focus();
        }
    };

    const onKeyDown = (index, event) => {
        if (event.key === 'Backspace' && !data.code[index] && index > 0) {
            inputs.current[index - 1]?.focus();
        }
    };

    const onPaste = (event) => {
        const text = event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
        if (text) {
            event.preventDefault();
            setData('code', text);
            inputs.current[Math.min(text.length, 5)]?.focus();
        }
    };

    const submit = (event) => {
        event.preventDefault();
        transform((values) => ({ ...values, code: values.code.replace(/\s+/g, '') }));
        post('/otp');
    };

    return (
        <AuthLayout
            headTitle="Vérification du contact — CORIS BOURSE"
            step="Étape 2 sur 2"
            title="Vérifiez votre contact"
            lead={`Un code à 6 chiffres vient d’être envoyé par ${label.toLowerCase()}. Il expire après quelques minutes.`}
            status={status}
            footer={
                <div className="mt-5 border-t border-coris-line pt-5 text-center text-[14px] text-coris-muted">
                    Vous n’avez rien reçu ?{' '}
                    <button
                        type="button"
                        onClick={() => post('/otp/resend')}
                        disabled={processing}
                        className="cursor-pointer border-0 bg-transparent p-0 font-bold text-coris-blue hover:underline disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Renvoyer le code
                    </button>
                </div>
            }
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                <div className="flex items-center gap-3.5 rounded-xl border border-coris-line bg-coris-bg px-4 py-3">
                    <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-coris-blue text-white">
                        <Icon size={18} />
                    </span>
                    <div className="min-w-0">
                        <b className="block font-head text-[15px] text-coris-ink">
                            Code envoyé par {label}
                        </b>
                        <span className="text-[12.5px] text-coris-muted">
                            Vérifiez également vos courriers indésirables.
                        </span>
                    </div>
                </div>

                <div className="flex flex-col">
                    <label
                        htmlFor="code-0"
                        className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink"
                    >
                        Code de vérification
                    </label>
                    <div className="flex gap-2 sm:gap-3" onPaste={onPaste}>
                        {Array.from({ length: 6 }).map((_, index) => (
                            <input
                                key={index}
                                id={`code-${index}`}
                                ref={(el) => (inputs.current[index] = el)}
                                type="text"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                maxLength={1}
                                className="h-14 w-full min-w-0 rounded-lg border border-coris-line bg-white text-center font-mono text-[24px] font-bold text-coris-ink shadow-coris-sm transition focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10"
                                value={(data.code[index] ?? '').trim()}
                                onChange={(e) => setDigit(index, e.target.value)}
                                onKeyDown={(e) => onKeyDown(index, e)}
                                aria-label={`Chiffre ${index + 1}`}
                                autoFocus={index === 0}
                            />
                        ))}
                    </div>
                    {errors.code && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.code}</span>}
                </div>

                <button
                    type="submit"
                    className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60"
                    disabled={processing || data.code.replace(/\s/g, '').length !== 6}
                >
                    {processing ? (
                        <>
                            <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" /> Vérification…
                        </>
                    ) : (
                        'Valider mon compte'
                    )}
                </button>

                <div className="mt-5 flex items-center justify-center gap-1.5 text-center text-[12.5px] text-coris-muted-2">
                    <ShieldCheck size={14} />
                    Ne partagez jamais ce code avec un tiers.
                </div>
            </form>
        </AuthLayout>
    );
}
