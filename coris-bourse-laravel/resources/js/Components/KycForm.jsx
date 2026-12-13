import { useState } from 'react';
import { api } from '../bootstrap';
import Alert from './Alert';
import { Check, ShieldCheck } from './Icons';

const DOCUMENTS = [
    ['cni', 'Carte nationale d’identité'],
    ['passport', 'Passeport'],
    ['driving_license', 'Permis de conduire'],
    ['consular_card', 'Carte consulaire'],
];

export default function KycForm({ status }) {
    const [form, setForm] = useState({
        legal_full_name: '',
        date_of_birth: '',
        country_code: 'CI',
        document_type: 'cni',
        document_number: '',
        document: null,
    });
    const [busy, setBusy] = useState(false);
    const [result, setResult] = useState(null);
    const [error, setError] = useState(null);

    const update = (key, value) => setForm((current) => ({ ...current, [key]: value }));

    const submit = async (event) => {
        event.preventDefault();
        setBusy(true);
        setError(null);
        setResult(null);

        const body = new FormData();
        Object.entries(form).forEach(([key, value]) => {
            if (value !== null) body.append(key, value);
        });

        try {
            const payload = await api('/api/v1/investor/kyc-submit', {
                method: 'POST',
                body,
            });
            setResult(payload?.message ?? 'Votre dossier KYC a été transmis.');
        } catch (requestError) {
            setError(requestError.payload?.message ?? requestError.message);
        } finally {
            setBusy(false);
        }
    };

    const FIELD = 'flex flex-col';
    const FIELD_LABEL = 'mb-1.5 block text-[13px] font-bold tracking-[0.01em] text-coris-ink';
    const FIELD_INPUT =
        'block w-full rounded-lg border border-coris-line bg-white px-3.5 py-2.5 text-[15px] text-coris-ink shadow-coris-sm transition focus:border-coris-blue focus:outline-none focus:ring-4 focus:ring-coris-blue/10';
    const FIELD_FULL = 'sm:col-span-2';

    return (
        <div className="overflow-hidden rounded-2xl border border-coris-line bg-white shadow-coris-sm">
            <div className="border-b border-coris-line bg-coris-bg px-6 py-5">
                <h2 className="font-head text-[18px] font-bold text-coris-ink">
                    Transmettre mon dossier
                </h2>
                <p className="mt-1 text-[14px] text-coris-muted">
                    Les informations doivent correspondre à votre pièce d’identité. Le document
                    est conservé de manière chiffrée et examiné par un administrateur.
                </p>
            </div>

            <form className="flex flex-col gap-4 p-6" onSubmit={submit}>
                {status && status !== 'not_submitted' && (
                    <Alert tone="info" icon={ShieldCheck}>
                        Statut actuel du dossier : {String(status).replaceAll('_', ' ')}.
                    </Alert>
                )}

                <div className="grid gap-4 sm:grid-cols-2">
                    <label className={`${FIELD} ${FIELD_FULL}`}>
                        <span className={FIELD_LABEL}>Nom légal complet</span>
                        <input
                            className={FIELD_INPUT}
                            value={form.legal_full_name}
                            onChange={(e) => update('legal_full_name', e.target.value)}
                            required
                            minLength={3}
                        />
                    </label>

                    <label className={FIELD}>
                        <span className={FIELD_LABEL}>Date de naissance</span>
                        <input
                            className={FIELD_INPUT}
                            type="date"
                            value={form.date_of_birth}
                            onChange={(e) => update('date_of_birth', e.target.value)}
                            required
                        />
                    </label>

                    <label className={FIELD}>
                        <span className={FIELD_LABEL}>Pays de délivrance</span>
                        <select
                            className={`${FIELD_INPUT} appearance-none`}
                            value={form.country_code}
                            onChange={(e) => update('country_code', e.target.value)}
                        >
                            {['BJ', 'BF', 'CI', 'GW', 'ML', 'NE', 'SN', 'TG'].map((code) => (
                                <option key={code} value={code}>
                                    {code}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className={FIELD}>
                        <span className={FIELD_LABEL}>Type de document</span>
                        <select
                            className={`${FIELD_INPUT} appearance-none`}
                            value={form.document_type}
                            onChange={(e) => update('document_type', e.target.value)}
                        >
                            {DOCUMENTS.map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className={FIELD}>
                        <span className={FIELD_LABEL}>Numéro du document</span>
                        <input
                            className={FIELD_INPUT}
                            value={form.document_number}
                            onChange={(e) => update('document_number', e.target.value)}
                            required
                            minLength={4}
                        />
                    </label>

                    <label className={`${FIELD} ${FIELD_FULL}`}>
                        <span className={FIELD_LABEL}>
                            Justificatif (PDF ou image, 10 Mo max.)
                        </span>
                        <input
                            className="block w-full cursor-pointer rounded-lg border border-dashed border-coris-line bg-coris-bg px-3.5 py-3 text-[14px] text-coris-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border-[1.5px] file:border-coris-line file:bg-white file:px-4 file:py-2 file:text-[13.5px] file:font-bold file:text-coris-ink"
                            type="file"
                            accept="image/*,application/pdf"
                            onChange={(e) => update('document', e.target.files?.[0] ?? null)}
                            required
                        />
                    </label>
                </div>

                {error && <Alert tone="err">{error}</Alert>}
                {result && (
                    <Alert tone="success" icon={Check}>
                        {result}
                    </Alert>
                )}

                <button
                    type="submit"
                    className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-coris-blue px-7 py-[15px] text-[16px] font-bold text-white transition hover:-translate-y-px hover:bg-coris-blue-d hover:shadow-coris-blue disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                    disabled={busy}
                >
                    {busy ? (
                        <>
                            <span className="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" />{' '}
                            Envoi…
                        </>
                    ) : (
                        'Transmettre pour vérification'
                    )}
                </button>
            </form>
        </div>
    );
}
