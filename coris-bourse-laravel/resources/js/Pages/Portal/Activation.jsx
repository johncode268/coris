import { Link, usePage } from '@inertiajs/react';
import ActivationPaymentPanel from '../../Components/ActivationPaymentPanel';
import AuthLayout from '../../Layouts/AuthLayout';

export default function Activation() {
    const { auth, flash } = usePage().props;
    const name = auth?.user?.full_name?.trim().split(/\s+/)[0] || 'Investisseur';

    return (
        <AuthLayout
            title="Activez votre compte"
            headTitle="Activation du compte"
            step="Dernière étape avant votre espace investisseur"
            lead={`Bonjour ${name}, effectuez le dépôt initial de 100 000 XOF pour confirmer votre compte et accéder au tableau de bord.`}
            status={flash?.status}
            footer={
                <div className="mt-5 border-t border-coris-line pt-5 text-center text-[14px] text-coris-muted">
                    Vous souhaitez quitter ?{' '}
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        className="font-bold text-coris-blue hover:underline"
                    >
                        Se déconnecter
                    </Link>
                </div>
            }
        >
            <ActivationPaymentPanel />
            <p className="mt-4 text-center text-[12px] leading-relaxed text-coris-muted">
                Le tableau de bord et les opérations restent verrouillés jusqu’à la confirmation
                du paiement par Saspay.
            </p>
        </AuthLayout>
    );
}
