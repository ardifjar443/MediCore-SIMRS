import axios from 'axios';
import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import PatientForm from './PatientForm';

export default function EditPatient({ patientId }) {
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
            <Head title="Ubah data pasien" />
            <AppLayout>
                <div className="max-w-3xl">
                    <PageHeader backHref={`/patients/${patientId}`} backLabel="Kembali ke detail pasien" title="Ubah data pasien" />
                    {error && <p className="mt-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{error}</p>}
                    {!patient && !error && <p className="mt-5 text-sm text-slate-600" role="status">Memuat data pasien</p>}
                    {patient && (
                        <section className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
                            <PatientForm
                                initialValues={patient}
                                onSaved={() => router.visit(`/patients/${patientId}`)}
                                patientId={patientId}
                            />
                        </section>
                    )}
                </div>
            </AppLayout>
        </>
    );
}
