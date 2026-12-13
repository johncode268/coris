import { Mail, Phone, User, WhatsApp } from './Icons';

const SEP = <span className="h-4 w-px shrink-0 bg-white/[0.18]" />;

export default function UtilityBar() {
    return (
        <div className="hidden bg-coris-blue-dd text-[13px] text-coris-nav md:block">
            <div
                className={`mx-auto flex h-10 w-full max-w-site items-center gap-6 px-10 max-lg:px-6`}
            >
                <a
                    href="tel:+22625331485"
                    className="inline-flex items-center gap-[7px] transition hover:text-white"
                >
                    <Phone className="h-4 w-4" />
                    +226 25 33 14 85
                </a>
                {SEP}
                <a
                    href="mailto:corisbourse@coris-bourse.com"
                    className="inline-flex items-center gap-[7px] transition hover:text-white"
                >
                    <Mail className="h-4 w-4" />
                    corisbourse@coris-bourse.com
                </a>

                <div className="ml-auto flex items-center gap-5">
                    <a
                        href="https://wa.me/22658083030"
                        target="_blank"
                        rel="noreferrer noopener"
                        className="inline-flex items-center gap-[7px] transition hover:text-white"
                    >
                        <WhatsApp className="h-4 w-4" />
                        WhatsApp
                    </a>
                    {SEP}
                    <a
                        href="https://client.coris-bourse.net/"
                        target="_blank"
                        rel="noreferrer noopener"
                        className="inline-flex items-center gap-[7px] transition hover:text-white"
                    >
                        <User className="h-4 w-4" />
                        My Coris Bourse
                    </a>
                    {SEP}
                    <a
                        href="/contact"
                        className="inline-flex items-center gap-[7px] transition hover:text-white"
                    >
                        <User className="h-4 w-4" />
                        Service client
                    </a>
                    {SEP}
                    <span className="inline-flex items-center gap-1">
                        <b>FR</b>
                        <span className="opacity-40">/</span>
                        <span className="opacity-60">EN</span>
                    </span>
                </div>
            </div>
        </div>
    );
}
