import axios from 'axios';
import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import StatusBadge from '../../Components/StatusBadge';

const queueStatuses = [
    { value: '', label: 'Semua status' },
    { value: 'WAITING', label: 'Menunggu' },
    { value: 'CALLED', label: 'Dipanggil' },
    { value: 'SERVED', label: 'Dilayani' },
    { value: 'SKIPPED', label: 'Dilewati' },
    { value: 'COMPLETED', label: 'Selesai' },
];

const fieldClass = 'min-h-10 border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20';

export default function QueueIndex({ today, canManage }) {
    const [filters, setFilters] = useState({ queue_date: today, status: '' });
    const [appliedFilters, setAppliedFilters] = useState({ queue_date: today, status: '' });
    const [page, setPage] = useState(1);
    const [result, setResult] = useState(null);
    const [error, setError] = useState('');
    const [actionError, setActionError] = useState('');
    const [loading, setLoading] = useState(true);
    const [processingId, setProcessingId] = useState(null);
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError('');

        axios.get('/api/v1/queues', {
            params: {
                ...appliedFilters,
                queue_date: appliedFilters.queue_date || undefined,
                status: appliedFilters.status || undefined,
                page,
            },
            signal: controller.signal,
        })
            .then((response) => setResult(response.data))
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setError(requestError.response?.data?.message ?? 'Daftar antrean gagal dimuat.');
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [appliedFilters, page, retry]);

    function submitFilters(event) {
        event.preventDefault();
        setPage(1);
        setAppliedFilters({ ...filters });
        setActionError('');
    }

    async function runAction(queue, action) {
        if (action === 'skip' && !window.confirm(`Lewati antrean ${queue.queue_number} untuk ${queue.registration.patient.full_name}?`)) {
            return;
        }

        setProcessingId(queue.id);
        setActionError('');
        try {
            await axios.post(`/api/v1/queues/${queue.id}/${action}`);
            setRetry((value) => value + 1);
        } catch (requestError) {
            setActionError(requestError.response?.data?.message ?? 'Status antrean gagal diperbarui. Data mungkin sudah berubah.');
        } finally {
            setProcessingId(null);
        }
    }

    function actionsFor(queue) {
        if (!canManage) {
            return [];
        }
        if (queue.status === 'WAITING') {
            return [['call', 'Panggil', 'primary'], ['skip', 'Lewati', 'secondary']];
        }
        if (queue.status === 'CALLED') {
            return [['serve', 'Mulai layani', 'primary'], ['skip', 'Lewati', 'secondary']];
        }
        if (queue.status === 'SERVED') {
            return [['complete', 'Selesaikan', 'primary']];
        }

        return [];
    }

    return (
        <>
            <Head title="Antrean" />
            <AppLayout>
                <PageHeader
                    description="Pantau urutan layanan dan perbarui status sesuai proses pelayanan."
                    title="Antrean rawat jalan"
                />
                <form className="mt-6 flex flex-wrap items-end gap-3 border border-slate-200 bg-white p-4" onSubmit={submitFilters}>
                    <div className="flex flex-col gap-2">
                        <label className="text-sm font-medium text-slate-700" htmlFor="queue-filter-date">Tanggal</label>
                        <input
                            className={fieldClass}
                            id="queue-filter-date"
                            onChange={(event) => setFilters((current) => ({ ...current, queue_date: event.target.value }))}
                            type="date"
                            value={filters.queue_date}
                        />
                    </div>
                    <div className="flex flex-col gap-2">
                        <label className="text-sm font-medium text-slate-700" htmlFor="queue-filter-status">Status</label>
                        <select
                            className={fieldClass}
                            id="queue-filter-status"
                            onChange={(event) => setFilters((current) => ({ ...current, status: event.target.value }))}
                            value={filters.status}
                        >
                            {queueStatuses.map((status) => <option key={status.value} value={status.value}>{status.label}</option>)}
                        </select>
                    </div>
                    <button className="min-h-10 bg-slate-900 px-4 text-sm font-medium text-white hover:bg-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" type="submit">
                        Terapkan filter
                    </button>
                    <button
                        className="min-h-10 border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-wait disabled:opacity-50"
                        disabled={loading}
                        onClick={() => setRetry((value) => value + 1)}
                        type="button"
                    >
                        {loading ? 'Memuat' : 'Muat ulang'}
                    </button>
                </form>

                {actionError && <p className="mt-4 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{actionError}</p>}
                {error && (
                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <span>{error}</span>
                        <button className="font-medium underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700" onClick={() => setRetry((value) => value + 1)} type="button">Coba lagi</button>
                    </div>
                )}
                {loading && <p className="mt-5 text-sm text-slate-600" role="status">Memuat antrean</p>}
                {result && !error && (
                    <section aria-busy={loading} className="mt-6">
                        <p aria-live="polite" className="mb-3 text-sm text-slate-600">{result.meta.total} antrean</p>
                        {result.data.length === 0 ? (
                            <div className="border border-slate-200 bg-white px-5 py-10 text-center">
                                <h2 className="font-medium text-slate-900">Belum ada antrean pada filter ini</h2>
                                <p className="mt-2 text-sm text-slate-600">Ubah tanggal atau status, atau buat registrasi walk-in.</p>
                            </div>
                        ) : (
                            <ul aria-label="Daftar antrean" className="space-y-3">
                                {result.data.map((queue) => (
                                    <li key={queue.id}>
                                        <article className="border border-slate-200 bg-white p-4 sm:p-5">
                                            <div className="flex flex-col gap-4 sm:flex-row sm:items-start">
                                                <div className="flex min-w-24 items-center justify-center border-r border-slate-200 pr-4 sm:min-h-20">
                                                    <span className="font-mono text-3xl font-medium tabular-nums text-teal-800">{queue.queue_number}</span>
                                                </div>
                                                <div className="min-w-0 flex-1">
                                                    <div className="flex flex-wrap items-center gap-3">
                                                        <h2 className="text-base font-medium text-slate-900">{queue.registration.patient.full_name}</h2>
                                                        <StatusBadge status={queue.status} />
                                                    </div>
                                                    <p className="mt-1 text-sm tabular-nums text-slate-600">{queue.registration.patient.medical_record_number}</p>
                                                    <div className="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-700">
                                                        <span>{queue.clinic.name}</span>
                                                        <span className="tabular-nums">Registrasi {queue.registration.registration_number}</span>
                                                    </div>
                                                    {actionsFor(queue).length > 0 && (
                                                        <div className="mt-4 flex flex-wrap gap-2">
                                                            {actionsFor(queue).map(([action, label, style]) => (
                                                                <button
                                                                    className={style === 'primary'
                                                                        ? 'min-h-10 bg-teal-800 px-4 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-50'
                                                                        : 'min-h-10 border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-wait disabled:opacity-50'}
                                                                    disabled={processingId === queue.id}
                                                                    key={action}
                                                                    onClick={() => runAction(queue, action)}
                                                                    type="button"
                                                                >
                                                                    {processingId === queue.id ? 'Memproses' : label}
                                                                </button>
                                                            ))}
                                                        </div>
                                                    )}
                                                    {!canManage && <p className="mt-3 text-xs text-slate-500">Akses hanya untuk melihat antrean yang ditugaskan.</p>}
                                                </div>
                                            </div>
                                        </article>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {result.data.length > 0 && (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600">
                                <span>Halaman {result.meta.current_page} dari {result.meta.last_page}</span>
                                <div className="flex gap-2">
                                    <button
                                        className="min-h-9 border border-slate-300 bg-white px-3 font-medium hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                                        disabled={page <= 1 || loading}
                                        onClick={() => setPage((current) => current - 1)}
                                        type="button"
                                    >
                                        Sebelumnya
                                    </button>
                                    <button
                                        className="min-h-9 border border-slate-300 bg-white px-3 font-medium hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                                        disabled={page >= result.meta.last_page || loading}
                                        onClick={() => setPage((current) => current + 1)}
                                        type="button"
                                    >
                                        Berikutnya
                                    </button>
                                </div>
                            </div>
                        )}
                    </section>
                )}
            </AppLayout>
        </>
    );
}
