import axios from 'axios';
import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import PrescriptionCard from '../../Components/PrescriptionCard';

export default function PrescriptionIndex({ isPharmacist }) {
    const [prescriptions, setPrescriptions] = useState([]);
    const [meta, setMeta] = useState(null);
    const [status, setStatus] = useState('');
    const [page, setPage] = useState(1);
    const [refreshKey, setRefreshKey] = useState(0);
    const [busyId, setBusyId] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setError('');
        axios.get('/api/v1/prescriptions', {
            params: { status: status || undefined, page },
            signal: controller.signal,
        })
            .then((response) => {
                setPrescriptions(response.data.data);
                setMeta(response.data.meta);
            })
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setError(requestError.response?.data?.message ?? 'Daftar resep gagal dimuat.');
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [status, page, refreshKey]);

    async function prescriptionAction(action, id, payload) {
        setBusyId(id);
        setError('');
        setNotice('');

        try {
            await axios.post(
                `/api/v1/prescriptions/${id}/${action}`,
                action === 'cancel' ? payload : undefined,
            );
            setNotice(action === 'dispense'
                ? 'Obat diserahkan dan saldo stok berhasil diperbarui.'
                : 'Resep berhasil dibatalkan.');
            setPage(1);
            setRefreshKey((current) => current + 1);
        } catch (requestError) {
            setError(requestError.response?.data?.message ?? 'Aksi resep gagal diproses.');
            throw requestError;
        } finally {
            setBusyId(null);
        }
    }

    return (
        <>
            <Head title="Resep" />
            <AppLayout>
                <PageHeader
                    title="Resep"
                    description={isPharmacist ? 'Tinjau resep finalized dan catat penyerahan obat' : 'Resep pada encounter yang ditugaskan kepada Anda'}
                />

                <section aria-label="Filter resep" className="mt-6 flex flex-col gap-3 border-b border-slate-200 pb-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <label className="block text-sm font-medium text-slate-700" htmlFor="prescription-status">Status resep</label>
                        <select
                            className="mt-2 min-h-11 w-full border border-slate-300 bg-white px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20 sm:w-64"
                            id="prescription-status"
                            onChange={(event) => {
                                setStatus(event.target.value);
                                setPage(1);
                            }}
                            value={status}
                        >
                            <option value="">Semua resep</option>
                            <option value="FINALIZED">Menunggu dispensing</option>
                            {isPharmacist
                                ? <option value="DISPENSED">Sudah diserahkan</option>
                                : <>
                                    <option value="DRAFT">Draft</option>
                                    <option value="DISPENSED">Sudah diserahkan</option>
                                    <option value="CANCELLED">Dibatalkan</option>
                                </>}
                        </select>
                    </div>
                </section>

                {error && <p className="mt-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{error}</p>}
                {notice && <p className="mt-5 text-sm text-teal-800" role="status">{notice}</p>}
                {loading && <p className="mt-5 text-sm text-slate-600" role="status">Memuat daftar resep</p>}
                {!loading && prescriptions.length === 0 && !error && (
                    <p className="mt-5 border border-slate-200 bg-white p-5 text-sm text-slate-600">Tidak ada resep untuk filter yang dipilih.</p>
                )}
                {!loading && prescriptions.length > 0 && (
                    <section aria-label="Daftar resep" className="mt-5 space-y-3">
                        {prescriptions.map((prescription) => (
                            <PrescriptionCard
                                busy={busyId === prescription.id}
                                isPharmacist={isPharmacist}
                                key={prescription.id}
                                onAction={(action, id, payload) => prescriptionAction(action, id, payload)}
                                canOpenEncounter={!isPharmacist}
                                prescription={prescription}
                            />
                        ))}
                    </section>
                )}
                {meta && meta.last_page > 1 && (
                    <nav aria-label="Navigasi daftar resep" className="mt-5 flex items-center justify-between">
                        <button className="min-h-10 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50" disabled={page <= 1 || loading} onClick={() => setPage((current) => current - 1)} type="button">Sebelumnya</button>
                        <p aria-live="polite" className="text-sm text-slate-600">Halaman {meta.current_page} dari {meta.last_page}</p>
                        <button className="min-h-10 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50" disabled={page >= meta.last_page || loading} onClick={() => setPage((current) => current + 1)} type="button">Berikutnya</button>
                    </nav>
                )}
            </AppLayout>
        </>
    );
}
