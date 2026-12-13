/*
 * Blocs de classes Tailwind réutilisés (aucune feuille CSS maison : tout le
 * style vit dans les utilitaires Tailwind).
 */

export const wrap = 'mx-auto w-full max-w-wrap px-5 sm:px-6 lg:px-10';

export const btnBase =
    'inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg border-[1.5px] border-transparent px-5 py-[11px] text-[14.5px] font-bold leading-none transition duration-150 disabled:cursor-not-allowed disabled:opacity-60';

export const btnPrimary = `${btnBase} bg-coris-blue text-white hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue`;

export const btnRed = `${btnBase} bg-coris-red text-white hover:-translate-y-px hover:bg-[#b3121f] hover:shadow-coris-red`;

export const btnGhost = `${btnBase} border-coris-blue/25 bg-white text-coris-blue hover:border-coris-blue hover:bg-coris-blue hover:text-white`;

export const btnGhostDark = `${btnBase} border-white/30 bg-white/10 text-white hover:bg-white/20`;

export const btnWhite = `${btnBase} bg-white text-coris-blue hover:-translate-y-px hover:shadow-coris-md`;

export const btnLg = 'px-7 py-[15px] text-[16px]';
export const btnSm = 'px-3.5 py-2 text-[13px]';
export const btnBlock = 'w-full';

export const input =
    'block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition placeholder:text-coris-muted-2 focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10 disabled:bg-coris-bg';

export const select = `${input} appearance-none bg-[length:14px] bg-[right_14px_center] bg-no-repeat pr-9`;

export const label = 'mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink';

export const errorText = 'mt-1.5 block text-[12.5px] font-semibold text-coris-red';

export const hintText = 'mt-1.5 block text-[12.5px] leading-snug text-coris-muted';

export const checkboxLine =
    'inline-flex cursor-pointer items-center gap-2.5 text-[14px] text-coris-ink select-none';

export const toggle = 'mb-5 inline-flex rounded-lg border border-coris-line bg-coris-bg p-1';

export const toggleBtn =
    'inline-flex cursor-pointer items-center gap-2 rounded-md border-0 bg-transparent px-4 py-2 text-[13.5px] font-semibold text-coris-muted transition';

export const toggleBtnOn = 'bg-white text-coris-blue shadow-coris-sm';

export const spinner =
    'inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent';

export const secureLine =
    'mt-5 flex items-center justify-center gap-1.5 text-center text-[12.5px] text-coris-muted-2';

export const privacy = 'mt-4 text-center text-[12.5px] leading-relaxed text-coris-muted-2';

export const section = 'mt-5 flex flex-col gap-4';

export const card =
    'rounded-2xl border border-coris-line bg-white shadow-coris-sm';

export const kicker =
    'mb-3.5 inline-flex items-center gap-2.5 text-[13px] font-bold uppercase tracking-[0.1em] text-coris-blue before:h-2 before:w-2 before:rounded-full before:bg-coris-red before:content-[""]';

export const title = 'font-head text-[28px] font-bold leading-[1.15] text-coris-ink md:text-[34px]';

export const sub = 'mt-3.5 max-w-2xl text-[16.5px] leading-relaxed text-coris-muted';

export const linkArrow =
    'inline-flex shrink-0 items-center gap-2.5 text-[14.5px] font-bold text-coris-blue transition hover:gap-3.5 hover:text-coris-blue-d';

export const upDown = (value) => {
    const change = Number(value ?? 0);
    return change > 0
        ? 'text-coris-green'
        : change < 0
          ? 'text-coris-red'
          : 'text-coris-muted-2';
};

export const formatNumber = (value, digits = 0) => {
    if (value === null || value === undefined || value === '') return '—';
    const amount = Number(value);
    if (!Number.isFinite(amount)) return String(value);
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    }).format(amount);
};

export const formatChange = (value) => {
    const change = Number(value ?? 0);
    return `${change > 0 ? '+' : change < 0 ? '−' : ''}${Math.abs(change).toFixed(2)} %`;
};
