import { Head, Link, usePage } from '@inertiajs/react';
import AuthAside from '../Components/AuthAside';
import Alert from '../Components/Alert';
import { AlertTriangle, Check } from '../Components/Icons';

export default function AuthLayout({
    title,
    lead,
    step,
    status,
    children,
    footer,
    headTitle,
}) {
    const { flash } = usePage().props;

    return (
        <>
            <Head title={headTitle ?? title} />
            <div className="flex min-h-screen bg-coris-bg">
                <AuthAside />

                <main className="flex flex-1 items-center justify-center px-5 py-10 sm:px-8">
                    <div className="w-full max-w-[520px] rounded-2xl border border-coris-line bg-white p-6 shadow-coris-md sm:p-9">
                        {step && (
                            <span className="mb-4 inline-flex items-center gap-2 rounded-full border border-coris-blue/20 bg-[#eaf1fc] px-3 py-1.5 text-[11.5px] font-bold uppercase tracking-[0.06em] text-coris-blue">
                                {step}
                            </span>
                        )}

                        <h1 className="font-head text-[26px] font-bold leading-tight text-coris-ink sm:text-[30px]">
                            {title}
                        </h1>

                        {lead && (
                            <p className="mt-2.5 text-[15px] leading-relaxed text-coris-muted">
                                {lead}
                            </p>
                        )}

                        <div className="mt-5 flex flex-col gap-3">
                            {status && (
                                <Alert tone="success" icon={Check}>
                                    {status}
                                </Alert>
                            )}

                            {flash?.success && (
                                <Alert tone="success" icon={Check}>
                                    {flash.success}
                                </Alert>
                            )}

                            {flash?.error && (
                                <Alert tone="err" icon={AlertTriangle}>
                                    {flash.error}
                                </Alert>
                            )}
                        </div>

                        <div className={status || flash?.success || flash?.error ? 'mt-5' : 'mt-6'}>
                            {children}
                        </div>

                        {footer}
                    </div>
                </main>
            </div>
        </>
    );
}

export function AuthFooterLink({ prompt, label, href }) {
    return (
        <p className="mt-5 border-t border-coris-line pt-5 text-center text-[14px] text-coris-muted">
            {prompt}{' '}
            <Link href={href} className="font-bold text-coris-blue hover:underline">
                {label}
            </Link>
        </p>
    );
}
