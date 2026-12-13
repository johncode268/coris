import { ShieldCheck, TrendingUp, Lock } from './Icons';

const POINTS = [
    [TrendingUp, 'Cours et volumes de la BRVM en temps réel'],
    [ShieldCheck, 'Identité vérifiée et opérations tracées'],
    [Lock, 'Double authentification pour le personnel'],
];

export default function AuthAside() {
    return (
        <aside className="relative hidden overflow-hidden bg-[radial-gradient(900px_520px_at_10%_0%,rgba(26,79,156,0.55),transparent_60%),linear-gradient(150deg,#0e2c57,#143e7c_55%,#1a4f9c)] px-10 py-10 text-white lg:flex lg:w-[46%] lg:flex-col xl:px-14">
            <span className="pointer-events-none absolute -right-40 -top-40 h-[520px] w-[520px] rounded-full border-[1.5px] border-white/[0.08]" />
            <span className="pointer-events-none absolute -bottom-32 -left-24 h-[380px] w-[380px] rounded-full border-[1.5px] border-white/[0.06]" />

            <a
                href="/"
                aria-label="Retour à l’accueil CORIS BOURSE"
                className="inline-flex w-fit items-center rounded-xl bg-white/10 px-3 py-2 backdrop-blur"
            >
                <img src="/assets/brand/logo-coris.png" alt="CORIS BOURSE" className="h-11 w-auto" />
            </a>

            <div className="relative mt-auto max-w-[520px] pb-12">
                <h2 className="font-head text-[30px] font-bold leading-[1.15] xl:text-[36px]">
                    Investissez sur le marché financier de l’UEMOA.
                </h2>
                <p className="mt-4 max-w-lg text-[15.5px] leading-relaxed text-[#bcd0ec]">
                    Accédez à la BRVM, suivez vos ordres et pilotez votre portefeuille depuis un
                    espace sécurisé, conforme aux exigences de l’AMF-UMOA.
                </p>

                <div className="mt-8 flex flex-col gap-3.5">
                    {POINTS.map(([Icon, text]) => (
                        <div
                            key={text}
                            className="flex items-center gap-4 rounded-xl border border-white/10 bg-white/[0.07] px-4 py-3.5 backdrop-blur"
                        >
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-coris-red text-white">
                                <Icon size={19} />
                            </span>
                            <span className="text-[14.5px] leading-snug text-white">{text}</span>
                        </div>
                    ))}
                </div>
            </div>

            <div className="flex items-center gap-2.5 border-t border-white/10 pt-5 text-[13px] leading-snug text-[#aebfda]">
                <ShieldCheck className="h-4 w-4 shrink-0" />
                <span>
                    Établissement agréé — Marché financier de l’Union économique et monétaire
                    ouest-africaine
                </span>
            </div>
        </aside>
    );
}
