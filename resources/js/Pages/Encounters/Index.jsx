import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import StatusBadge from '../../Components/StatusBadge';

function encounterDate(value) {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
}

export default function EncounterIndex({ isRegistrationStaff }) {
    const [encounters, setEncounters] = useState([]);
    const [meta, setMeta] = useState(null);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [refreshKey, setRefreshKey] = useState(0);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError('');

        axios.get('/api/v1/encounters', {
            params: { page },
            signal: controller.signal,
        })
            .then((response) => {
                setEncounters(response.data.data);
                setMeta(response.data.meta);
            })
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setError(requestError.response?.data?.message ?? 'Daftar encounter gagal dimuat.');
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [page, refreshKey]);

    return (
        <>
            <Head title="Pelayanan klinis" />
            <AppLayout>
                <PageHeader
                    description={isRegistrationStaff ? 'Daftar kunjungan rawat jalan' : 'Encounter yang ditugaskan kepada Anda'}
                    title="Pelayanan klinis"
                    action={(
                        <button
                            className="min-h-10 border border-slate-300 px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                            onClick={() => setRefreshKey((current) => current + 1)}
                            type="button"
                        >
                            Muat ulang
                        </button>
                    )}
                />

                {error && <p className="mt-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{error}</p>}
                {loading && <p className="mt-6 text-sm text-slate-600" role="status">Memuat encounter</p>}
                {!loading && !error && encounters.length === 0 && (
                    <p className="mt-6 border border-slate-200 bg-white p-5 text-sm text-slate-600">
                        Belum ada encounter yang dapat diakses untuk akun ini.
                    </p>
                )}

                {!loading && encounters.length > 0 && (
                    <section aria-label="Daftar encounter" className="mt-6 space-y-3">
                        {encounters.map((encounter) => (
                            <Link
                                className="block border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 sm:p-5"
                                href={`/encounters/${encounter.id}`}
                                key={encounter.id}
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <p className="font-medium text-slate-900">{encounter.patient.full_name}</p>
                                        <p className="mt-1 text-sm text-slate-600">
                                            {encounter.patient.medical_record_number} · {encounter.registration.clinic.name}
                                        </p>
                                    </div>
                                    <StatusBadge status={encounter.status} />
                                </div>
                                <div className="mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-100 pt-3 text-sm text-slate-600">
                                    <span>Antrean {encounter.registration.queue?.queue_number ?? '—'}</span>
                                    <span>Registrasi {encounter.registration.registration_number}</span>
                                    <span>{encounterDate(encounter.started_at ?? encounter.created_at)}</span>
                                </div>
                            </Link>
                        ))}
                    </section>
                )}

                {meta && meta.last_page > 1 && (
                    <nav aria-label="Navigasi halaman encounter" className="mt-5 flex items-center justify-between">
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
