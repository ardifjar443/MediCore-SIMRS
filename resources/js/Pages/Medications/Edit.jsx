import { Head } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import MedicationForm from '../../Components/MedicationForm';

export default function EditMedication({ medication }) {
    return (
        <>
            <Head title={`Ubah ${medication.name}`} />
            <AppLayout>
                <div className="max-w-3xl">
                    <PageHeader backHref="/medications" backLabel="Kembali ke katalog obat" title="Ubah data obat" />
                    <MedicationForm medication={medication} />
                </div>
            </AppLayout>
        </>
    );
}
