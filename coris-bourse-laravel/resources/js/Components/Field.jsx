import { input, label as labelClass } from '../lib/ui';

export default function Field({
    label,
    name,
    error,
    hint,
    children,
    className = '',
    ...props
}) {
    return (
        <div className={`flex flex-col ${className}`}>
            {label && (
                <label htmlFor={name} className={labelClass}>
                    {label}
                </label>
            )}
            {children ?? <input id={name} name={name} className={input} aria-invalid={!!error} {...props} />}
            {hint && !error && (
                <span className="mt-1.5 block text-[12.5px] leading-snug text-coris-muted">
                    {hint}
                </span>
            )}
            {error && (
                <span className="mt-1.5 block text-[12.5px] font-semibold text-coris-red">
                    {error}
                </span>
            )}
        </div>
    );
}
