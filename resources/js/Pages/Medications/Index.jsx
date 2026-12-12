import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';

const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export default function MedicationIndex({ canManage }) {
    const [medications, setMedications] = useState([]);
    const [meta, setMeta] = useState(null);
    const [search, setSearch] = useState('');
    const [active, setActive] = useState('');
    const [page, setPage] = useState(1);
    const [refreshKey, setRefreshKey] = useState(0);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            setLoading(true);
            setError('');
            axios.get('/api/v1/medications', {
                params: {
                    search: search || undefined,
                    active: canManage && active ? active : undefined,
                    page,
                },
                signal: controller.signal,
            })
                .then((response) => {
                    setMedications(response.data.data);
                    setMeta(response.data.meta);
                })
                .catch((requestError) => {
                    if (!axios.isCancel(requestError)) {
                        setError(requestError.response?.data?.message ?? 'Daftar obat gagal dimuat.');
                    }
                })
                .finally(() => {
                    if (!controller.signal.aborted) {
                        setLoading(false);
                    }
                });
        }, 250);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [canManage, search, active, page, refreshKey]);

    function updateFilter(setter, value) {
        setter(value);
        setPage(1);
    }

    return (
        <>
            <Head title="Katalog obat" />
            <AppLayout>
                <PageHeader
                    title="Katalog obat"
                    description={canManage ? 'Kelola obat dan harga satuan' : 'Daftar obat aktif untuk referensi klinis'}
                    action={canManage ? (
                        <Link className="inline-flex min-h-11 items-center bg-teal-800 px-4 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" href="/medications/create">
                            Tambah obat
                        </Link>
                    ) : null}
                />

                <section aria-label="Filter katalog obat" className="mt-6 grid gap-4 border border-slate-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_200px]">
                    <div>
                        <label className="block text-sm font-medium text-slate-700" htmlFor="medication-search">Cari obat</label>
                        <input
                            className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                            id="medication-search"
                            onChange={(event) => updateFilter(setSearch, event.target.value)}
                            placeholder="Nama atau kode obat"
                            value={search}
                        />
                    </div>
                    {canManage && (
                        <div>
                            <label className="block text-sm font-medium text-slate-700" htmlFor="medication-active">Status</label>
                            <select
                                className="mt-2 min-h-11 w-full border border-slate-300 bg-white px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                id="medication-active"
                                onChange={(event) => updateFilter(setActive, event.target.value)}
                                value={active}
                            >
                                <option value="">Semua status</option>
                                <option value="true">Aktif</option>
                                <option value="false">Nonaktif</option>
                            </select>
                        </div>
                    )}
                </section>

                {error && <p className="mt-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{error}</p>}
                {loading && <p className="mt-5 text-sm text-slate-600" role="status">Memuat katalog obat</p>}
                {!loading && !error && medications.length === 0 && (
                    <p className="mt-5 border border-slate-200 bg-white p-5 text-sm text-slate-600">
                        {search ? 'Tidak ada obat yang cocok dengan pencarian.' : 'Belum ada obat di katalog.'}
                    </p>
                )}

                {!loading && medications.length > 0 && (
                    <section aria-label="Daftar obat" className="mt-5 space-y-3">
                        {medications.map((medication) => (
                            <article className="border border-slate-200 bg-white p-4 sm:p-5" key={medication.id}>
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <h2 className="font-medium text-slate-900">{medication.name}</h2>
                                        <p className="mt-1 text-sm text-slate-600">{medication.code} · {medication.dosage_form || 'Bentuk sediaan tidak dicantumkan'} · {medication.unit}</p>
                                    </div>
                                    <span className={`inline-flex min-h-7 items-center border px-2 text-xs font-medium ${medication.is_active ? 'border-teal-300 bg-teal-50 text-teal-900' : 'border-slate-300 bg-slate-100 text-slate-700'}`}>
                                        {medication.is_active ? 'Aktif' : 'Nonaktif'}
                                    </span>
                                </div>
                                <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                                    {canManage && <p className="text-sm font-medium tabular-nums text-slate-800">{currency.format(medication.unit_price)}</p>}
                                    {canManage && (
                                        <Link
                                            className="min-h-9 border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                                            href={`/medications/${medication.id}/edit`}
                                        >
                                            Ubah data obat
                                        </Link>
                                    )}
                                </div>
                            </article>
                        ))}
                    </section>
                )}

                {meta && meta.last_page > 1 && (
                    <nav aria-label="Navigasi halaman katalog obat" className="mt-5 flex items-center justify-between">
                        <button
                            className="min-h-10 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                            disabled={page <= 1 || loading}
                            onClick={() => setPage((current) => current - 1)}
                            type="button"
                        >
                            Sebelumnya
                        </button>
                        <p aria-live="polite" className="text-sm text-slate-600">Halaman {meta.current_page} dari {meta.last_page}</p>
                        <button
                            className="min-h-10 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                            disabled={page >= meta.last_page || loading}
                            onClick={() => setPage((current) => current + 1)}
                            type="button"
                        >
                            Berikutnya
                        </button>
                    </nav>
                )}
            </AppLayout>
        </>
    );
}
