import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';

export default function ShowPatient({ patientId }) {
    const [patient, setPatient] = useState(null);
    const [error, setError] = useState('');

    useEffect(() => {
        const controller = new AbortController();

        axios.get(`/api/v1/patients/${patientId}`, { signal: controller.signal })
            .then((response) => setPatient(response.data.data))
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setError(requestError.response?.data?.message ?? 'Data pasien gagal dimuat.');
                }
            });

        return () => controller.abort();
    }, [patientId]);

    return (
        <>
            <Head title="Detail pasien" />
            <AppLayout>
                <div className="max-w-4xl">
                    <PageHeader backHref="/patients" backLabel="Kembali ke data pasien" title="Detail pasien" />
                    {error && <p className="mt-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{error}</p>}
                    {!patient && !error && <p className="mt-5 text-sm text-slate-600" role="status">Memuat data pasien</p>}
                    {patient && (
                        <>
                            <section className="mt-6 flex flex-wrap items-start justify-between gap-4 border border-slate-200 bg-white p-5 sm:p-6">
                                <div>
                                    <p className="text-sm font-medium tabular-nums text-teal-800">{patient.medical_record_number}</p>
                                    <h2 className="mt-2 text-xl font-medium text-slate-900">{patient.full_name}</h2>
                                    <p className="mt-1 text-sm text-slate-600">Data administrasi pasien</p>
                                </div>
                                <Link
                                    className="inline-flex min-h-10 items-center border border-slate-300 px-4 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                                    href={`/patients/${patientId}/edit`}
                                >
                                    Ubah data
                                </Link>
                            </section>
                            <section aria-labelledby="patient-details-title" className="mt-6 border border-slate-200 bg-white p-5 sm:p-6">
                                <h2 className="text-base font-medium text-slate-900" id="patient-details-title">Informasi pasien</h2>
                                <dl className="mt-4 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                                    <div><dt className="text-sm text-slate-600">Tanggal lahir</dt><dd className="mt-1 text-sm text-slate-900">{patient.birth_date || 'Belum diisi'}</dd></div>
                                    <div><dt className="text-sm text-slate-600">Jenis kelamin</dt><dd className="mt-1 text-sm text-slate-900">{patient.gender || 'Belum diisi'}</dd></div>
                                    <div><dt className="text-sm text-slate-600">Nomor telepon</dt><dd className="mt-1 text-sm text-slate-900">{patient.phone || 'Belum diisi'}</dd></div>
                                    <div><dt className="text-sm text-slate-600">Alamat</dt><dd className="mt-1 whitespace-pre-line text-sm text-slate-900">{patient.address || 'Belum diisi'}</dd></div>
                                </dl>
                            </section>
                        </>
                    )}
                </div>
            </AppLayout>
        </>
    );
}
