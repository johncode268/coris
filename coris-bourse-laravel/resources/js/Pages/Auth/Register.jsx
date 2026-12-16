import { useForm } from '@inertiajs/react';
import AuthLayout, { AuthFooterLink } from '../../Layouts/AuthLayout';
import { AlertTriangle, ShieldCheck } from '../../Components/Icons';

const COUNTRIES = [
    ['BJ', 'Bénin'],
    ['BF', 'Burkina Faso'],
    ['CI', 'Côte d’Ivoire'],
    ['GW', 'Guinée-Bissau'],
    ['ML', 'Mali'],
    ['NE', 'Niger'],
    ['SN', 'Sénégal'],
    ['TG', 'Togo'],
];

const CHANNELS = [
    ['email', 'E-mail'],
    ['sms', 'SMS'],
    ['whatsapp', 'WhatsApp'],
];

export default function Register({ countries = COUNTRIES, channels = CHANNELS, status }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        full_name: '',
        email: '',
        phone: '',
        country_code: 'CI',
        channel: channels[0]?.[0] ?? 'email',
        locale: 'fr',
        password: '',
        password_confirmation: '',
        terms_accepted: false,
    });

    const submit = (event) => {
        event.preventDefault();
        post('/register', {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout
            headTitle="Ouvrir un compte — CORIS BOURSE"
            step="Inscription"
            title="Ouvrez votre compte-titres"
            lead="Quelques informations suffisent pour démarrer. La vérification KYC est réalisée dans votre espace après activation."
            status={status}
            footer={
                <AuthFooterLink
                    prompt="Déjà client ?"
                    label="Se connecter"
                    href="/login"
                />
            }
        >
            <form onSubmit={submit} noValidate className="flex flex-col gap-4">
                <div className="flex flex-col">
                    <label htmlFor="full_name" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Nom complet</label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="full_name"
                        name="full_name"
                        autoComplete="name"
                        placeholder="Prénom et nom"
                        value={data.full_name}
                        onChange={(e) => setData('full_name', e.target.value)}
                        aria-invalid={!!errors.full_name}
                        required
                    />
                    {errors.full_name && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.full_name}</span>}
                </div>

                <div className="flex flex-col">
                    <label htmlFor="email" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Adresse e-mail</label>
                    <input
                        className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                        id="email"
                        name="email"
                        type="email"
                        autoComplete="email"
                        autoCapitalize="none"
                        placeholder="vous@exemple.com"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        aria-invalid={!!errors.email}
                        required
                    />
                    {errors.email && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.email}</span>}
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="flex flex-col">
                        <label htmlFor="country_code" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Pays</label>
                        <select
                            id="country_code"
                            name="country_code"
                            className="block w-full appearance-none rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10"
                            value={data.country_code}
                            onChange={(e) => setData('country_code', e.target.value)}
                        >
                            {countries.map((country) => (
                                <option key={country.code ?? country[0]} value={country.code ?? country[0]}>
                                    {country.name ?? country[1]}
                                </option>
                            ))}
                        </select>
                        {errors.country_code && (
                            <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.country_code}</span>
                        )}
                    </div>

                    <div className="flex flex-col">
                        <label htmlFor="phone" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Téléphone</label>
                        <input
                            className="block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg"
                            id="phone"
                            name="phone"
                            type="tel"
                            autoComplete="tel"
                            placeholder="+2250700000000"
                            value={data.phone}
                            onChange={(e) => setData('phone', e.target.value)}
                            aria-invalid={!!errors.phone}
                            required
                        />
                        {errors.phone && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.phone}</span>}
                    </div>
                </div>

                <div className="flex flex-col">
                    <label htmlFor="channel" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Recevoir les codes par</label>
                    <select
                        id="channel"
                        name="channel"
                        className="block w-full appearance-none rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10"
                        value={data.channel}
                        onChange={(e) => setData('channel', e.target.value)}
                    >
                        {channels.map((channel) => {
                            const [value, label] = Array.isArray(channel)
                                ? channel
                                : [channel.value, channel.label];

                            return (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            );
                        })}
                    </select>
                    {errors.channel && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.channel}</span>}
                    <span className="mt-1.5 block text-[12.5px] leading-snug text-coris-muted">
                        Ce canal servira à vérifier votre contact et à sécuriser vos opérations.
                    </span>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="flex flex-col">
                        <label htmlFor="password" className="mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink">Mot de passe</label>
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
                </div>
                <span className="-mt-2 block text-[12.5px] leading-snug text-coris-muted">
                    Au moins 12 caractères, avec majuscules, minuscules, chiffres et caractères
                    spéciaux.
                </span>

                <label className="mt-2 flex cursor-pointer items-start gap-3 text-[14px] leading-relaxed text-coris-ink">
                    <input
                        type="checkbox"
                        className="mt-1 h-4 w-4 shrink-0 rounded border-coris-line text-coris-blue focus:ring-coris-blue"
                        checked={data.terms_accepted}
                        onChange={(e) => setData('terms_accepted', e.target.checked)}
                        required
                    />
                    <span>
                        J’accepte les{' '}
                        <a href="/mentions-legales" className="font-semibold text-coris-blue">
                            conditions générales
                        </a>
                        , la{' '}
                        <a href="/confidentialite" className="font-semibold text-coris-blue">
                            politique de confidentialité
                        </a>{' '}
                        et le cadre réglementaire du marché financier de l’UEMOA.
                    </span>
                </label>
                {errors.terms_accepted && <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">{errors.terms_accepted}</span>}

                <button
                    type="submit"
                    className="mt-2 inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60"
                    disabled={processing}
                >
                    {processing ? (
                        <>
                            <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" /> Création…
                        </>
                    ) : (
                        'Créer mon compte'
                    )}
                </button>

                {Object.keys(errors).length > 0 && (
                    <div className="flex items-start gap-3 rounded-xl border border-coris-red/25 bg-[#fdeaec] px-4 py-3 text-[14px] leading-relaxed text-[#8f1220]">
                        <AlertTriangle size={18} />
                        <div>
                            <h4 className="font-head text-[14.5px] font-bold">
                                Inscription non finalisée
                            </h4>
                            <p>Corrigez les champs signalés puis réessayez.</p>
                        </div>
                    </div>
                )}

                <div className="mt-1 flex items-center justify-center gap-1.5 text-center text-[12.5px] text-coris-muted-2">
                    <ShieldCheck size={14} />
                    Vos données sont protégées et ne sont jamais revendues.
                </div>
            </form>
        </AuthLayout>
    );
}
