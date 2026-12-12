import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';

export default function PatientIndex({ canCreate }) {
    const [query, setQuery] = useState('');
    const [appliedQuery, setAppliedQuery] = useState('');
    const [page, setPage] = useState(1);
    const [result, setResult] = useState(null);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(true);
    const [retry, setRetry] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);

        axios.get('/api/v1/patients', {
            params: { search: appliedQuery || undefined, page },
            signal: controller.signal,
        })
            .then((response) => {
                setResult(response.data);
                setError('');
            })
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setError(requestError.response?.data?.message ?? 'Daftar pasien gagal dimuat.');
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [appliedQuery, page, retry]);

    function search(event) {
        event.preventDefault();
        setPage(1);
        setAppliedQuery(query.trim());
    }

    return (
        <>
            <Head title="Data pasien" />
            <AppLayout>
                <PageHeader
                    action={canCreate && (
                        <Link className="inline-flex min-h-11 items-center justify-center bg-teal-800 px-4 text-sm font-medium text-white transition-colors hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" href="/patients/create">
                            Daftarkan pasien
                        </Link>
                    )}
                    description="Cari pasien menggunakan nama atau nomor rekam medis."
                    title="Data pasien"
                />

                <form className="mt-6 flex max-w-2xl flex-col gap-3 sm:flex-row" onSubmit={search}>
                    <label className="sr-only" htmlFor="patient-search">Cari nama atau nomor rekam medis</label>
                    <input
                        className="min-h-11 w-full border border-slate-300 bg-white px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                        id="patient-search"
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Nama atau nomor rekam medis"
                        type="search"
                        value={query}
                    />
                    <div className="flex gap-2">
                        <button className="min-h-11 bg-slate-900 px-5 text-sm font-medium text-white transition-colors hover:bg-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" type="submit">
                            Cari
                        </button>
                        {appliedQuery && (
                            <button
                                className="min-h-11 border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                                onClick={() => {
                                    setQuery('');
                                    setAppliedQuery('');
                                    setPage(1);
                                }}
                                type="button"
                            >
                                Hapus pencarian
                            </button>
                        )}
                    </div>
                </form>

                {error && (
                    <div className="mt-5 flex flex-wrap items-center justify-between gap-3 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <span>{error}</span>
                        <button className="font-medium underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-700" onClick={() => setRetry((value) => value + 1)} type="button">
                            Coba lagi
                        </button>
                    </div>
                )}
                {loading && <p className="mt-5 text-sm text-slate-600" role="status">Memuat daftar pasien</p>}
                {result && !error && (
                    <section aria-busy={loading} className="mt-6">
                        <div className="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600" aria-live="polite">
                            <p>{result.meta.total} pasien</p>
                            {appliedQuery && <p>Hasil untuk “{appliedQuery}”</p>}
                        </div>
                        <div className="overflow-x-auto border border-slate-200 bg-white">
                            <table className="min-w-full divide-y divide-slate-200 text-left text-sm">
                                <thead className="bg-slate-100 text-slate-700">
                                    <tr>
                                        <th className="whitespace-nowrap px-4 py-3 font-medium" scope="col">No. rekam medis</th>
                                        <th className="px-4 py-3 font-medium" scope="col">Nama</th>
                                        <th className="whitespace-nowrap px-4 py-3 font-medium" scope="col">Tanggal lahir</th>
                                        <th className="px-4 py-3 font-medium" scope="col"><span className="sr-only">Aksi</span></th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {result.data.map((patient) => (
                                        <tr className="hover:bg-slate-50" key={patient.id}>
                                            <td className="whitespace-nowrap px-4 py-3 font-medium tabular-nums text-slate-900">{patient.medical_record_number}</td>
                                            <td className="min-w-48 px-4 py-3 text-slate-700">{patient.full_name}</td>
                                            <td className="whitespace-nowrap px-4 py-3 tabular-nums text-slate-700">{patient.birth_date || '—'}</td>
                                            <td className="whitespace-nowrap px-4 py-3 text-right">
                                                <Link className="font-medium text-teal-800 underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700" href={`/patients/${patient.id}`}>
                                                    Lihat detail
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                    {result.data.length === 0 && (
                                        <tr>
                                            <td className="px-4 py-10 text-center" colSpan="4">
                                                <p className="font-medium text-slate-900">{appliedQuery ? 'Pasien tidak ditemukan' : 'Belum ada data pasien'}</p>
                                                <p className="mt-1 text-sm text-slate-600">{appliedQuery ? 'Coba nama atau nomor rekam medis lain.' : 'Daftarkan pasien untuk memulai.'}</p>
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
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
                    </section>
                )}
            </AppLayout>
        </>
    );
}
