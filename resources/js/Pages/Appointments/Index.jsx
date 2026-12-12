import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import StatusBadge from '../../Components/StatusBadge';

const appointmentStatuses = [
    { value: '', label: 'Semua status' },
    { value: 'PLANNED', label: 'Terencana' },
    { value: 'CONFIRMED', label: 'Terkonfirmasi' },
    { value: 'CHECKED_IN', label: 'Sudah check-in' },
    { value: 'CANCELLED', label: 'Dibatalkan' },
    { value: 'NO_SHOW', label: 'Tidak hadir' },
];

const fieldClass = 'min-h-10 border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20';

export default function AppointmentIndex({ today, canCreate, canUpdate }) {
    const [filters, setFilters] = useState({ appointment_date: today, status: '' });
    const [appliedFilters, setAppliedFilters] = useState({ appointment_date: today, status: '' });
    const [page, setPage] = useState(1);
    const [result, setResult] = useState(null);
    const [error, setError] = useState('');
    const [actionError, setActionError] = useState('');
    const [loading, setLoading] = useState(true);
    const [processingId, setProcessingId] = useState(null);
    const [checkInId, setCheckInId] = useState(null);
    const [paymentCategory, setPaymentCategory] = useState('');
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError('');

        axios.get('/api/v1/appointments', {
            params: {
                ...appliedFilters,
                appointment_date: appliedFilters.appointment_date || undefined,
                status: appliedFilters.status || undefined,
                page,
            },
            signal: controller.signal,
        })
            .then((response) => setResult(response.data))
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setError(requestError.response?.data?.message ?? 'Daftar appointment gagal dimuat.');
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
        setCheckInId(null);
        setActionError('');
    }

    async function runAction(appointment, action, payload = {}) {
        setProcessingId(appointment.id);
        setActionError('');
        try {
            await axios.post(`/api/v1/appointments/${appointment.id}/${action}`, payload);
            setCheckInId(null);
            setPaymentCategory('');
            setRetry((value) => value + 1);
        } catch (requestError) {
            setActionError(requestError.response?.data?.message ?? 'Tindakan gagal dilakukan. Data appointment mungkin sudah berubah.');
        } finally {
            setProcessingId(null);
        }
    }

    function toggleCheckIn(appointmentId) {
        setCheckInId((current) => current === appointmentId ? null : appointmentId);
        setPaymentCategory('');
    }

    function cancelAppointment(appointment) {
        if (window.confirm(`Batalkan appointment ${appointment.appointment_number} untuk ${appointment.patient.full_name}?`)) {
            runAction(appointment, 'cancel');
        }
    }

    return (
        <>
            <Head title="Appointment" />
            <AppLayout>
                <PageHeader
                    action={canCreate && (
                        <Link className="inline-flex min-h-11 items-center bg-teal-800 px-4 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" href="/appointments/create">
                            Buat appointment
                        </Link>
                    )}
                    description="Cari jadwal kunjungan dan lanjutkan proses konfirmasi atau check-in."
                    title="Appointment"
                />

                <form className="mt-6 flex flex-wrap items-end gap-3 border border-slate-200 bg-white p-4" onSubmit={submitFilters}>
                    <div className="flex flex-col gap-2">
                        <label className="text-sm font-medium text-slate-700" htmlFor="appointment-filter-date">Tanggal</label>
                        <input
                            className={fieldClass}
                            id="appointment-filter-date"
                            onChange={(event) => setFilters((current) => ({ ...current, appointment_date: event.target.value }))}
                            type="date"
                            value={filters.appointment_date}
                        />
                    </div>
                    <div className="flex flex-col gap-2">
                        <label className="text-sm font-medium text-slate-700" htmlFor="appointment-filter-status">Status</label>
                        <select
                            className={fieldClass}
                            id="appointment-filter-status"
                            onChange={(event) => setFilters((current) => ({ ...current, status: event.target.value }))}
                            value={filters.status}
                        >
                            {appointmentStatuses.map((status) => <option key={status.value} value={status.value}>{status.label}</option>)}
                        </select>
                    </div>
                    <button className="min-h-10 bg-slate-900 px-4 text-sm font-medium text-white hover:bg-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" type="submit">
                        Terapkan filter
                    </button>
                </form>

                {actionError && <p className="mt-4 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{actionError}</p>}
                {error && (
                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <span>{error}</span>
                        <button className="font-medium underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700" onClick={() => setRetry((value) => value + 1)} type="button">Coba lagi</button>
                    </div>
                )}
                {loading && <p className="mt-5 text-sm text-slate-600" role="status">Memuat appointment</p>}
                {result && !error && (
                    <section aria-busy={loading} className="mt-6">
                        <div aria-live="polite" className="mb-3 text-sm text-slate-600">{result.meta.total} appointment</div>
                        {result.data.length === 0 ? (
                            <div className="border border-slate-200 bg-white px-5 py-10 text-center">
                                <h2 className="font-medium text-slate-900">Tidak ada appointment pada filter ini</h2>
                                <p className="mt-2 text-sm text-slate-600">Ubah tanggal atau status, atau buat appointment baru.</p>
                                {canCreate && (
                                    <Link className="mt-4 inline-flex min-h-10 items-center text-sm font-medium text-teal-800 underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700" href="/appointments/create">
                                        Buat appointment
                                    </Link>
                                )}
                            </div>
                        ) : (
                            <div className="overflow-x-auto border border-slate-200 bg-white">
                                <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
                                    <thead className="bg-slate-100 text-slate-700">
                                        <tr>
                                            <th className="px-4 py-3 font-medium" scope="col">Appointment</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Pasien</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Jadwal</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Klinik</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Status</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {result.data.map((appointment) => (
                                            <tr className="align-top hover:bg-slate-50" key={appointment.id}>
                                                <td className="whitespace-nowrap px-4 py-4 font-medium tabular-nums text-slate-900">{appointment.appointment_number}</td>
                                                <td className="min-w-52 px-4 py-4">
                                                    <p className="font-medium text-slate-900">{appointment.patient.full_name}</p>
                                                    <p className="mt-1 text-xs tabular-nums text-slate-600">{appointment.patient.medical_record_number}</p>
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-4 tabular-nums text-slate-700">
                                                    <p>{appointment.appointment_date}</p>
                                                    <p className="mt-1 text-xs text-slate-600">{appointment.appointment_time?.slice(0, 5) || 'Waktu belum ditentukan'}</p>
                                                </td>
                                                <td className="min-w-36 px-4 py-4 text-slate-700">{appointment.clinic.name}</td>
                                                <td className="whitespace-nowrap px-4 py-4"><StatusBadge status={appointment.status} /></td>
                                                <td className="min-w-48 px-4 py-4">
                                                    {canUpdate && (
                                                        <div className="flex flex-wrap gap-2">
                                                            {appointment.status === 'PLANNED' && (
                                                                <>
                                                                    <button
                                                                        className="min-h-9 border border-teal-700 px-3 text-xs font-medium text-teal-900 hover:bg-teal-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:opacity-50"
                                                                        disabled={processingId === appointment.id}
                                                                        onClick={() => runAction(appointment, 'confirm')}
                                                                        type="button"
                                                                    >
                                                                        Konfirmasi
                                                                    </button>
                                                                    <button
                                                                        className="min-h-9 border border-slate-300 px-3 text-xs font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:opacity-50"
                                                                        disabled={processingId === appointment.id}
                                                                        onClick={() => cancelAppointment(appointment)}
                                                                        type="button"
                                                                    >
                                                                        Batalkan
                                                                    </button>
                                                                </>
                                                            )}
                                                            {appointment.status === 'CONFIRMED' && (
                                                                <>
                                                                    <button
                                                                        className="min-h-9 bg-teal-800 px-3 text-xs font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:opacity-50"
                                                                        disabled={processingId === appointment.id}
                                                                        onClick={() => toggleCheckIn(appointment.id)}
                                                                        type="button"
                                                                    >
                                                                        Check-in
                                                                    </button>
                                                                    <button
                                                                        className="min-h-9 border border-slate-300 px-3 text-xs font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:opacity-50"
                                                                        disabled={processingId === appointment.id}
                                                                        onClick={() => cancelAppointment(appointment)}
                                                                        type="button"
                                                                    >
                                                                        Batalkan
                                                                    </button>
                                                                </>
                                                            )}
                                                        </div>
                                                    )}
                                                    {checkInId === appointment.id && (
                                                        <div className="mt-3 border border-slate-200 bg-slate-50 p-3">
                                                            <label className="block text-xs font-medium text-slate-700" htmlFor={`payment-category-${appointment.id}`}>
                                                                Kategori pembayaran
                                                            </label>
                                                            <select
                                                                className="mt-2 min-h-9 w-full border border-slate-300 bg-white px-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                                                id={`payment-category-${appointment.id}`}
                                                                onChange={(event) => setPaymentCategory(event.target.value)}
                                                                value={paymentCategory}
                                                            >
                                                                <option value="">Pilih kategori</option>
                                                                <option value="GENERAL">Umum</option>
                                                                <option value="BPJS_SIMULATION">BPJS (simulasi)</option>
                                                            </select>
                                                            <div className="mt-3 flex gap-2">
                                                                <button
                                                                    className="min-h-9 bg-teal-800 px-3 text-xs font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                                                                    disabled={!paymentCategory || processingId === appointment.id}
                                                                    onClick={() => runAction(appointment, 'check-in', { payment_category: paymentCategory })}
                                                                    type="button"
                                                                >
                                                                    {processingId === appointment.id ? 'Memproses' : 'Selesaikan check-in'}
                                                                </button>
                                                                <button
                                                                    className="min-h-9 border border-slate-300 px-3 text-xs text-slate-700 hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                                                                    onClick={() => setCheckInId(null)}
                                                                    type="button"
                                                                >
                                                                    Tutup
                                                                </button>
                                                            </div>
                                                        </div>
                                                    )}
                                                    {!canUpdate && <span className="text-xs text-slate-500">Hanya dapat dilihat</span>}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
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
