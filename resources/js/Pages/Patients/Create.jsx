import { Head, router } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import PatientForm from './PatientForm';

export default function CreatePatient() {
    return (
        <>
            <Head title="Tambah pasien" />
            <AppLayout>
                <div className="max-w-3xl">
                    <PageHeader
                        backHref="/patients"
                        backLabel="Kembali ke data pasien"
                        description="Gunakan data sintetis untuk demonstrasi. Jangan masukkan data pasien nyata."
                        title="Daftarkan pasien"
                    />
                    <section className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
                        <PatientForm onSaved={(id) => router.visit(`/patients/${id}`)} />
                    </section>
                </div>
            </AppLayout>
        </>
    );
}
