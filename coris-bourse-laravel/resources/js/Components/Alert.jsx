const TONES = {
    info: 'border-coris-blue/25 bg-[#eaf1fc] text-coris-blue-dd',
    success: 'border-coris-green/25 bg-[#e8f6ef] text-[#14603c]',
    err: 'border-coris-red/25 bg-[#fdeaec] text-[#8f1220]',
    warn: 'border-coris-amber/30 bg-[#fdf5e3] text-[#7a5300]',
};

export default function Alert({ tone = 'info', title, children, icon: Icon }) {
    return (
        <div
            role="alert"
            className={`flex items-start gap-3 rounded-xl border px-4 py-3 text-[14px] leading-relaxed ${
                TONES[tone] ?? TONES.info
            }`}
        >
            {Icon && (
                <span className="mt-0.5 shrink-0">
                    <Icon size={18} />
                </span>
            )}
            <div className="min-w-0">
                {title && <h4 className="font-head text-[14.5px] font-bold">{title}</h4>}
                {children && <p>{children}</p>}
            </div>
        </div>
    );
}
