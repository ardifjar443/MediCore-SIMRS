const statusDetails = {
    PLANNED: { label: 'Terencana', className: 'border-slate-300 bg-slate-50 text-slate-700' },
    CONFIRMED: { label: 'Terkonfirmasi', className: 'border-teal-300 bg-teal-50 text-teal-900' },
    CHECKED_IN: { label: 'Sudah check-in', className: 'border-teal-300 bg-teal-50 text-teal-900' },
    CANCELLED: { label: 'Dibatalkan', className: 'border-slate-300 bg-slate-100 text-slate-700' },
    NO_SHOW: { label: 'Tidak hadir', className: 'border-red-300 bg-red-50 text-red-800' },
    REGISTERED: { label: 'Terdaftar', className: 'border-slate-300 bg-slate-50 text-slate-700' },
    EXAMINING: { label: 'Dalam pemeriksaan', className: 'border-teal-300 bg-teal-50 text-teal-900' },
    DIAGNOSED: { label: 'Diagnosis tercatat', className: 'border-teal-300 bg-teal-50 text-teal-900' },
    WAITING: { label: 'Menunggu', className: 'border-amber-300 bg-amber-50 text-amber-950' },
    CALLED: { label: 'Dipanggil', className: 'border-teal-300 bg-teal-50 text-teal-900' },
    SERVED: { label: 'Dilayani', className: 'border-teal-300 bg-teal-50 text-teal-900' },
    SKIPPED: { label: 'Dilewati', className: 'border-slate-300 bg-slate-100 text-slate-700' },
    COMPLETED: { label: 'Selesai', className: 'border-slate-300 bg-slate-100 text-slate-700' },
};

export default function StatusBadge({ status }) {
    const detail = statusDetails[status] ?? { label: status, className: 'border-slate-300 bg-slate-50 text-slate-700' };

    return (
        <span className={`inline-flex min-h-7 items-center border px-2 text-xs font-medium ${detail.className}`}>
            {detail.label}
        </span>
    );
}
