import { Head } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import MedicationForm from '../../Components/MedicationForm';

export default function CreateMedication() {
    return (
        <>
            <Head title="Tambah obat" />
            <AppLayout>
                <div className="max-w-3xl">
                    <PageHeader backHref="/medications" backLabel="Kembali ke katalog obat" title="Tambah obat" />
                    <MedicationForm />
                </div>
            </AppLayout>
        </>
    );
}
