import { useState } from 'react';
import { Link } from '@inertiajs/react';

const statuses = {
    DRAFT: 'Draft',
    FINALIZED: 'Menunggu dispensing',
    DISPENSED: 'Diserahkan',
    CANCELLED: 'Dibatalkan',
};

function formatDate(value) {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
}

export default function PrescriptionCard({
    prescription,
    isPharmacist,
    busy,
    onAction,
    onEdit,
    canOpenEncounter = false,
}) {
    const [reason, setReason] = useState('');
    const [error, setError] = useState('');
    const [submitting, setSubmitting] = useState(false);

    async function cancelPrescription() {
        setSubmitting(true);
        setError('');

        try {
            await onAction('cancel', prescription.id, { reason });
            setReason('');
        } catch (requestError) {
            setError(requestError.response?.data?.errors?.reason?.[0]
                ?? requestError.response?.data?.message
                ?? 'Resep gagal dibatalkan.');
        } finally {
            setSubmitting(false);
        }
    }

    return (
        <article className="border border-slate-200 bg-white p-4 sm:p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 className="font-medium text-slate-900">{prescription.encounter.patient.full_name}</h3>
                    <p className="mt-1 text-sm text-slate-600">
                        {prescription.prescription_number} · {prescription.encounter.patient.medical_record_number}
                    </p>
                    <p className="mt-1 text-sm text-slate-600">
                        Oleh {prescription.prescribed_by} · {formatDate(prescription.created_at)}
                    </p>
                    {canOpenEncounter && (
                        <Link className="mt-2 inline-flex min-h-8 items-center text-sm font-medium text-teal-900 underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700" href={`/encounters/${prescription.encounter.id}`}>
                            Buka encounter
                        </Link>
                    )}
                </div>
                <span className={`inline-flex min-h-7 items-center border px-2 text-xs font-medium ${
                    prescription.status === 'FINALIZED' ? 'border-amber-300 bg-amber-50 text-amber-950'
                        : prescription.status === 'DISPENSED' ? 'border-teal-300 bg-teal-50 text-teal-900'
                            : 'border-slate-300 bg-slate-50 text-slate-700'
                }`}>
                    {statuses[prescription.status] ?? prescription.status}
                </span>
            </div>
            <ul className="mt-4 space-y-3 border-t border-slate-100 pt-3">
                {prescription.items.map((item) => (
                    <li className="text-sm" key={item.id}>
                        <p className="font-medium text-slate-900">{item.medication.name} <span className="font-normal text-slate-600">({item.medication.code})</span></p>
                        <p className="mt-1 text-slate-700">
                            {item.quantity} {item.medication.unit}
                            {item.dosage_instruction && ` · ${item.dosage_instruction}`}
                            {item.frequency && ` · ${item.frequency}`}
                            {item.duration_days && ` · ${item.duration_days} hari`}
                        </p>
                        {item.notes && <p className="mt-1 whitespace-pre-wrap text-slate-600">{item.notes}</p>}
                    </li>
                ))}
            </ul>
            {prescription.notes && (
                <p className="mt-3 border-t border-slate-100 pt-3 text-sm text-slate-700">{prescription.notes}</p>
            )}
            {prescription.status === 'CANCELLED' && prescription.cancellation_reason && (
                <p className="mt-3 border-t border-slate-100 pt-3 text-sm text-slate-700">
                    Alasan pembatalan: {prescription.cancellation_reason}
                </p>
            )}
            {prescription.status === 'DISPENSED' && prescription.dispensed_at && (
                <p className="mt-3 border-t border-slate-100 pt-3 text-sm text-slate-600">
                    Diserahkan {formatDate(prescription.dispensed_at)}
                </p>
            )}
            {(isPharmacist && prescription.status === 'FINALIZED') && (
                <div className="mt-4 border-t border-slate-100 pt-3">
                    <button
                        className="min-h-10 bg-teal-800 px-4 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        disabled={busy}
                        onClick={() => onAction('dispense', prescription.id)}
                        type="button"
                    >
                        {busy ? 'Memproses dispensing' : 'Serahkan obat'}
                    </button>
                </div>
            )}
            {!isPharmacist && prescription.status === 'DRAFT' && onEdit && (
                <div className="mt-4 border-t border-slate-100 pt-3">
                    <button
                        className="min-h-9 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                        onClick={() => onEdit(prescription)}
                        type="button"
                    >
                        Ubah draft
                    </button>
                </div>
            )}
            {!isPharmacist && prescription.status === 'FINALIZED' && (
                <div className="mt-4 space-y-2 border-t border-slate-100 pt-3">
                    <label className="block text-sm font-medium text-slate-700" htmlFor={`cancel-reason-${prescription.id}`}>
                        Alasan pembatalan
                    </label>
                    <textarea
                        className="min-h-20 w-full border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                        id={`cancel-reason-${prescription.id}`}
                        maxLength="1000"
                        onChange={(event) => setReason(event.target.value)}
                        value={reason}
                    />
                    {error && <p className="text-sm text-red-700" role="alert">{error}</p>}
                    <button
                        className="min-h-9 border border-red-300 px-3 text-sm font-medium text-red-800 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                        disabled={submitting || busy || reason.trim() === ''}
                        onClick={cancelPrescription}
                        type="button"
                    >
                        {submitting ? 'Membatalkan resep' : 'Batalkan resep'}
                    </button>
                </div>
            )}
        </article>
    );
}
