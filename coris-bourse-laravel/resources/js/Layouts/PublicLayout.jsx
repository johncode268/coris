import { Head } from '@inertiajs/react';
import UtilityBar from '../Components/UtilityBar';
import SiteHeader from '../Components/SiteHeader';
import MarketTicker from '../Components/MarketTicker';
import SiteFooter from '../Components/SiteFooter';

export default function PublicLayout({ title, active, market, children }) {
    return (
        <>
            <Head title={title} />
            <UtilityBar />
            <SiteHeader active={active} />
            <MarketTicker market={market} />
            <main>{children}</main>
            <SiteFooter />
        </>
    );
}
