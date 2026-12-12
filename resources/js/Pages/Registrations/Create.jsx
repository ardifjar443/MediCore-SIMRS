import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import PatientPicker from '../../Components/PatientPicker';

const fieldClass = 'mt-2 min-h-11 w-full border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20';

export default function CreateRegistration({ clinics, doctors, nurses }) {
    const [patient, setPatient] = useState(null);
    const [values, setValues] = useState({
        clinic_id: '',
        doctor_id: '',
        nurse_id: '',
        payment_category: '',
    });
    const [errors, setErrors] = useState({});
    const [formError, setFormError] = useState('');
    const [createdRegistration, setCreatedRegistration] = useState(null);
    const [processing, setProcessing] = useState(false);

    function update(field, value) {
        setValues((current) => ({ ...current, [field]: value }));
        setErrors((current) => ({ ...current, [field]: undefined }));
    }

    function selectPatient(value) {
        setPatient(value);
        setErrors((current) => ({ ...current, patient_id: undefined }));
    }

    async function submit(event) {
        event.preventDefault();
        setProcessing(true);
        setErrors({});
        setFormError('');

        try {
            const response = await axios.post('/api/v1/registrations', {
                ...values,
                patient_id: patient?.id,
                clinic_id: Number(values.clinic_id),
                doctor_id: values.doctor_id ? Number(values.doctor_id) : null,
                nurse_id: values.nurse_id ? Number(values.nurse_id) : null,
            });
            setCreatedRegistration(response.data.data);
        } catch (requestError) {
            if (requestError.response?.status === 422) {
                setErrors(requestError.response.data.errors ?? {});
            } else {
                setFormError(requestError.response?.data?.message ?? 'Registrasi gagal disimpan. Periksa koneksi lalu coba lagi.');
            }
        } finally {
            setProcessing(false);
        }
    }

    if (createdRegistration) {
        return (
            <>
                <Head title="Registrasi berhasil" />
                <AppLayout>
                    <div className="max-w-3xl">
                        <PageHeader backHref="/registrations" backLabel="Kembali ke registrasi" title="Kunjungan berhasil didaftarkan" />
                        <section className="mt-6 border border-slate-200 bg-white p-5 sm:p-6">
                            <p className="text-sm text-slate-600">Nomor antrean</p>
                            <p className="mt-1 text-4xl font-semibold tabular-nums text-teal-800">{createdRegistration.queue.queue_number}</p>
                            <dl className="mt-5 grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-2">
                                <div>
                                    <dt className="text-sm text-slate-600">Nomor registrasi</dt>
                                    <dd className="mt-1 text-sm font-medium tabular-nums text-slate-900">{createdRegistration.registration_number}</dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-slate-600">Status antrean</dt>
                                    <dd className="mt-1 text-sm font-medium text-slate-900">Menunggu</dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-slate-600">Pasien</dt>
                                    <dd className="mt-1 text-sm text-slate-900">{createdRegistration.patient.full_name}</dd>
                                </div>
                                <div>
                                    <dt className="text-sm text-slate-600">Klinik</dt>
                                    <dd className="mt-1 text-sm text-slate-900">{createdRegistration.clinic.name}</dd>
                                </div>
                            </dl>
                            <div className="mt-6 flex flex-wrap gap-3">
                                <Link className="inline-flex min-h-11 items-center bg-teal-800 px-4 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" href="/queues">
                                    Buka antrean
                                </Link>
                                <Link className="inline-flex min-h-11 items-center border border-slate-300 px-4 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700" href="/registrations/create">
                                    Registrasi berikutnya
                                </Link>
                            </div>
                        </section>
                    </div>
                </AppLayout>
            </>
        );
    }

    return (
        <>
            <Head title="Registrasi walk-in" />
            <AppLayout>
                <div className="max-w-3xl">
                    <PageHeader
                        backHref="/registrations"
                        backLabel="Kembali ke registrasi"
                        description="Registrasi walk-in membuat nomor antrean dan Encounter secara otomatis."
                        title="Registrasi walk-in"
                    />
                    {formError && <p className="mt-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{formError}</p>}
                    {clinics.length === 0 && (
                        <div className="mt-5 border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="status">
                            <p className="font-medium">Belum ada klinik aktif</p>
                            <p className="mt-1">Master klinik belum tersedia untuk alur registrasi. Hubungi administrator untuk menyiapkan data klinik.</p>
                        </div>
                    )}
                    <form className="mt-6 space-y-6 border border-slate-200 bg-white p-4 sm:p-6" onSubmit={submit}>
                        <PatientPicker error={errors.patient_id?.[0]} onSelect={selectPatient} selected={patient} />
                        <div className="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="clinic_id">Klinik <span className="text-red-700">*</span></label>
                                <select
                                    aria-invalid={Boolean(errors.clinic_id)}
                                    className={fieldClass}
                                    id="clinic_id"
                                    onChange={(event) => update('clinic_id', event.target.value)}
                                    required
                                    value={values.clinic_id}
                                >
                                    <option value="">Pilih klinik</option>
                                    {clinics.map((clinic) => (
                                        <option key={clinic.id} value={clinic.id}>{clinic.name} ({clinic.code})</option>
                                    ))}
                                </select>
                                {errors.clinic_id && <p className="mt-2 text-sm text-red-700">{errors.clinic_id[0]}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="payment_category">Kategori pembayaran <span className="text-red-700">*</span></label>
                                <select
                                    aria-invalid={Boolean(errors.payment_category)}
                                    className={fieldClass}
                                    id="payment_category"
                                    onChange={(event) => update('payment_category', event.target.value)}
                                    required
                                    value={values.payment_category}
                                >
                                    <option value="">Pilih kategori</option>
                                    <option value="GENERAL">Umum</option>
                                    <option value="BPJS_SIMULATION">BPJS (simulasi)</option>
                                </select>
                                {errors.payment_category && <p className="mt-2 text-sm text-red-700">{errors.payment_category[0]}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="doctor_id">Dokter <span className="font-normal text-slate-500">(opsional)</span></label>
                                <select
                                    aria-invalid={Boolean(errors.doctor_id)}
                                    className={fieldClass}
                                    id="doctor_id"
                                    onChange={(event) => update('doctor_id', event.target.value)}
                                    value={values.doctor_id}
                                >
                                    <option value="">Belum ditentukan</option>
                                    {doctors.map((doctor) => (
                                        <option key={doctor.id} value={doctor.id}>{doctor.name}</option>
                                    ))}
                                </select>
                                {errors.doctor_id && <p className="mt-2 text-sm text-red-700">{errors.doctor_id[0]}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="nurse_id">Perawat <span className="font-normal text-slate-500">(opsional)</span></label>
                                <select
                                    aria-invalid={Boolean(errors.nurse_id)}
                                    className={fieldClass}
                                    id="nurse_id"
                                    onChange={(event) => update('nurse_id', event.target.value)}
                                    value={values.nurse_id}
                                >
                                    <option value="">Belum ditentukan</option>
                                    {nurses.map((nurse) => (
                                        <option key={nurse.id} value={nurse.id}>{nurse.name}</option>
                                    ))}
                                </select>
                                {errors.nurse_id && <p className="mt-2 text-sm text-red-700">{errors.nurse_id[0]}</p>}
                            </div>
                        </div>
                        <div className="border-t border-slate-200 pt-5">
                            <button
                                className="min-h-11 w-full bg-teal-800 px-5 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
                                disabled={processing || clinics.length === 0 || !patient}
                                type="submit"
                            >
                                {processing ? 'Menyimpan registrasi' : 'Daftarkan kunjungan'}
                            </button>
                        </div>
                    </form>
                </div>
            </AppLayout>
        </>
    );
}
