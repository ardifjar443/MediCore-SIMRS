import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import PatientPicker from '../../Components/PatientPicker';

const fieldClass = 'mt-2 min-h-11 w-full border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20';

export default function CreateAppointment({ clinics, doctors, today }) {
    const [patient, setPatient] = useState(null);
    const [values, setValues] = useState({
        appointment_date: today,
        appointment_time: '',
        clinic_id: '',
        doctor_id: '',
        notes: '',
    });
    const [errors, setErrors] = useState({});
    const [formError, setFormError] = useState('');
    const [createdAppointment, setCreatedAppointment] = useState(null);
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
            const response = await axios.post('/api/v1/appointments', {
                ...values,
                patient_id: patient?.id,
                clinic_id: Number(values.clinic_id),
                doctor_id: values.doctor_id ? Number(values.doctor_id) : null,
            });
            setCreatedAppointment(response.data.data);
        } catch (requestError) {
            if (requestError.response?.status === 422) {
                setErrors(requestError.response.data.errors ?? {});
            } else {
                setFormError(requestError.response?.data?.message ?? 'Appointment gagal disimpan. Periksa koneksi lalu coba lagi.');
            }
        } finally {
            setProcessing(false);
        }
    }

    if (createdAppointment) {
        return (
            <>
                <Head title="Appointment dibuat" />
                <AppLayout>
                    <div className="max-w-3xl">
                        <PageHeader backHref="/appointments" backLabel="Kembali ke appointment" title="Appointment berhasil dibuat" />
                        <section className="mt-6 border border-slate-200 bg-white p-5 sm:p-6">
                            <p className="text-sm text-slate-600">Nomor appointment</p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums text-teal-800">{createdAppointment.appointment_number}</p>
                            <p className="mt-4 text-sm text-slate-700">
                                Status awal: <span className="font-medium">Terencana</span>. Konfirmasi appointment sebelum proses check-in.
                            </p>
                            <div className="mt-6 flex flex-wrap gap-3">
                                <Link className="inline-flex min-h-11 items-center bg-teal-800 px-4 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2" href="/appointments">
                                    Lihat appointment
                                </Link>
                                <Link className="inline-flex min-h-11 items-center border border-slate-300 px-4 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700" href="/appointments/create">
                                    Buat appointment lain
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
            <Head title="Buat appointment" />
            <AppLayout>
                <div className="max-w-3xl">
                    <PageHeader
                        backHref="/appointments"
                        backLabel="Kembali ke appointment"
                        description="Pilih pasien, klinik, dan jadwal kunjungan. Status awal appointment adalah Terencana."
                        title="Buat appointment"
                    />

                    {formError && <p className="mt-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{formError}</p>}
                    {clinics.length === 0 && (
                        <div className="mt-5 border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="status">
                            <p className="font-medium">Belum ada klinik aktif</p>
                            <p className="mt-1">Master klinik belum tersedia untuk alur appointment. Hubungi administrator untuk menyiapkan data klinik.</p>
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
                                <label className="block text-sm font-medium text-slate-700" htmlFor="appointment_date">Tanggal kunjungan <span className="text-red-700">*</span></label>
                                <input
                                    aria-invalid={Boolean(errors.appointment_date)}
                                    className={fieldClass}
                                    id="appointment_date"
                                    onChange={(event) => update('appointment_date', event.target.value)}
                                    required
                                    type="date"
                                    value={values.appointment_date}
                                />
                                {errors.appointment_date && <p className="mt-2 text-sm text-red-700">{errors.appointment_date[0]}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="appointment_time">Waktu kunjungan</label>
                                <input
                                    aria-invalid={Boolean(errors.appointment_time)}
                                    className={fieldClass}
                                    id="appointment_time"
                                    onChange={(event) => update('appointment_time', event.target.value)}
                                    type="time"
                                    value={values.appointment_time}
                                />
                                {errors.appointment_time && <p className="mt-2 text-sm text-red-700">{errors.appointment_time[0]}</p>}
                            </div>
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-slate-700" htmlFor="notes">Catatan</label>
                            <textarea
                                aria-invalid={Boolean(errors.notes)}
                                className={`${fieldClass} min-h-24 py-3`}
                                id="notes"
                                maxLength="5000"
                                onChange={(event) => update('notes', event.target.value)}
                                rows="3"
                                value={values.notes}
                            />
                            {errors.notes && <p className="mt-2 text-sm text-red-700">{errors.notes[0]}</p>}
                        </div>
                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-5">
                            <p className="text-sm text-slate-600"><span className="text-red-700">*</span> Wajib diisi</p>
                            <button
                                className="min-h-11 bg-teal-800 px-5 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                                disabled={processing || clinics.length === 0 || !patient}
                                type="submit"
                            >
                                {processing ? 'Menyimpan appointment' : 'Simpan appointment'}
                            </button>
                        </div>
                    </form>
                </div>
            </AppLayout>
        </>
    );
}
