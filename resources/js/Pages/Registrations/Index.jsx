import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import StatusBadge from '../../Components/StatusBadge';

const fieldClass = 'min-h-10 border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20';

export default function RegistrationIndex({ today, canCreate }) {
    const [date, setDate] = useState(today);
    const [appliedDate, setAppliedDate] = useState(today);
    const [page, setPage] = useState(1);
    const [result, setResult] = useState(null);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError('');

        axios.get('/api/v1/registrations', {
            params: { registration_date: appliedDate || undefined, page },
            signal: controller.signal,
        })
            .then((response) => setResult(response.data))
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setError(requestError.response?.data?.message ?? 'Daftar registrasi gagal dimuat.');
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [appliedDate, page, retry]);

    function submit(event) {
        event.preventDefault();
        setPage(1);
        setAppliedDate(date);
    }

    return (
        <>
            <Head title="Registrasi rawat jalan" />
            <AppLayout>
                <PageHeader
                    action={canCreate && (
                        <Link className="inline-flex min-h-11 items-center bg-teal-800 px-4 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" href="/registrations/create">
                            Registrasi walk-in
                        </Link>
                    )}
                    description="Daftar kunjungan rawat jalan yang sudah dibuat."
                    title="Registrasi"
                />
                <form className="mt-6 flex flex-wrap items-end gap-3 border border-slate-200 bg-white p-4" onSubmit={submit}>
                    <div className="flex flex-col gap-2">
                        <label className="text-sm font-medium text-slate-700" htmlFor="registration-filter-date">Tanggal registrasi</label>
                        <input
                            className={fieldClass}
                            id="registration-filter-date"
                            onChange={(event) => setDate(event.target.value)}
                            type="date"
                            value={date}
                        />
                    </div>
                    <button className="min-h-10 bg-slate-900 px-4 text-sm font-medium text-white hover:bg-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" type="submit">
                        Terapkan filter
                    </button>
                </form>

                {error && (
                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <span>{error}</span>
                        <button className="font-medium underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700" onClick={() => setRetry((value) => value + 1)} type="button">Coba lagi</button>
                    </div>
                )}
                {loading && <p className="mt-5 text-sm text-slate-600" role="status">Memuat registrasi</p>}
                {result && !error && (
                    <section aria-busy={loading} className="mt-6">
                        <p aria-live="polite" className="mb-3 text-sm text-slate-600">{result.meta.total} kunjungan</p>
                        {result.data.length === 0 ? (
                            <div className="border border-slate-200 bg-white px-5 py-10 text-center">
                                <h2 className="font-medium text-slate-900">Belum ada registrasi pada tanggal ini</h2>
                                <p className="mt-2 text-sm text-slate-600">Pilih tanggal lain atau buat registrasi walk-in.</p>
                                {canCreate && (
                                    <Link className="mt-4 inline-flex min-h-10 items-center text-sm font-medium text-teal-800 underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700" href="/registrations/create">
                                        Registrasi walk-in
                                    </Link>
                                )}
                            </div>
                        ) : (
                            <div className="overflow-x-auto border border-slate-200 bg-white">
                                <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
                                    <thead className="bg-slate-100 text-slate-700">
                                        <tr>
                                            <th className="px-4 py-3 font-medium" scope="col">Registrasi</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Pasien</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Klinik</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Antrean</th>
                                            <th className="px-4 py-3 font-medium" scope="col">Encounter</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {result.data.map((registration) => (
                                            <tr className="align-top hover:bg-slate-50" key={registration.id}>
                                                <td className="whitespace-nowrap px-4 py-4">
                                                    <p className="font-medium tabular-nums text-slate-900">{registration.registration_number}</p>
                                                    <p className="mt-1 text-xs tabular-nums text-slate-600">{registration.registration_date}</p>
                                                </td>
                                                <td className="min-w-52 px-4 py-4">
                                                    <p className="font-medium text-slate-900">{registration.patient.full_name}</p>
                                                    <p className="mt-1 text-xs tabular-nums text-slate-600">{registration.patient.medical_record_number}</p>
                                                </td>
                                                <td className="px-4 py-4 text-slate-700">{registration.clinic.name}</td>
                                                <td className="whitespace-nowrap px-4 py-4">
                                                    <p className="font-mono text-lg font-medium tabular-nums text-slate-900">{registration.queue.queue_number}</p>
                                                    <div className="mt-1"><StatusBadge status={registration.queue.status} /></div>
                                                </td>
                                                <td className="whitespace-nowrap px-4 py-4"><StatusBadge status={registration.encounter.status} /></td>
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
