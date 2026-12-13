import { Chart, Download, ShieldCheck, TrendingUp, Users, Wallet } from './Icons';

const ICONS = [Wallet, Download, TrendingUp, Users, ShieldCheck, Chart];

const TONES = [
    'bg-[#eaf1fc] text-coris-blue',
    'bg-[#e8f6ef] text-coris-green',
    'bg-[#fdf5e3] text-coris-amber',
    'bg-[#efe9fb] text-coris-purple',
    'bg-[#fdeaec] text-coris-red',
    'bg-[#e6f5f6] text-coris-teal',
];

export default function KpiGrid({ metrics = [] }) {
    if (!metrics.length) return null;

    return (
        <div className="mb-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            {metrics.map(([label, value], index) => {
                const Icon = ICONS[index % ICONS.length];
                const tone = TONES[index % TONES.length];

                return (
                    <div
                        key={`${label}-${index}`}
                        className="rounded-2xl border border-coris-line bg-white p-5 shadow-coris-sm transition hover:-translate-y-0.5 hover:shadow-coris-md"
                    >
                        <div className="flex justify-end">
                            <span
                                className={`flex h-11 w-11 items-center justify-center rounded-xl ${tone}`}
                            >
                                <Icon size={20} />
                            </span>
                        </div>
                        <div className="mt-1 font-head text-[24px] font-bold leading-none text-coris-ink">
                            {value}
                        </div>
                        <div className="mt-2 text-[13.5px] font-semibold text-coris-muted">
                            {label}
                        </div>
                    </div>
                );
            })}
        </div>
    );
}
