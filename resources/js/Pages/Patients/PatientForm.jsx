import axios from 'axios';
import { useState } from 'react';

const emptyValues = {
    full_name: '',
    national_id: '',
    birth_date: '',
    gender: '',
    phone: '',
    address: '',
};

const inputClass = 'mt-2 min-h-11 w-full border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-500 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20';

export default function PatientForm({ patientId, initialValues = emptyValues, onSaved }) {
    const [values, setValues] = useState({ ...emptyValues, ...initialValues });
    const [errors, setErrors] = useState({});
    const [formError, setFormError] = useState('');
    const [processing, setProcessing] = useState(false);

    function update(field, value) {
        setValues((current) => ({ ...current, [field]: value }));
        setErrors((current) => ({ ...current, [field]: undefined }));
    }

    async function submit(event) {
        event.preventDefault();
        setProcessing(true);
        setErrors({});
        setFormError('');

        try {
            const response = patientId
                ? await axios.patch(`/api/v1/patients/${patientId}`, values)
                : await axios.post('/api/v1/patients', values);

            onSaved(response.data.data.id);
        } catch (error) {
            if (error.response?.status === 422) {
                setErrors(error.response.data.errors ?? {});
            } else {
                setFormError(error.response?.data?.message ?? 'Data pasien gagal disimpan. Silakan coba lagi.');
            }
        } finally {
            setProcessing(false);
        }
    }

    return (
        <form className="space-y-5" onSubmit={submit}>
            {formError && <p className="border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{formError}</p>}
            <div>
                <label className="block text-sm font-medium text-slate-700" htmlFor="full_name">Nama lengkap <span className="text-red-700">*</span></label>
                <input
                    aria-describedby={errors.full_name ? 'full_name-error' : undefined}
                    aria-invalid={Boolean(errors.full_name)}
                    className={inputClass}
                    id="full_name"
                    maxLength="150"
                    onChange={(event) => update('full_name', event.target.value)}
                    required
                    value={values.full_name}
                />
                {errors.full_name && <p className="mt-2 text-sm text-red-700" id="full_name-error">{errors.full_name[0]}</p>}
            </div>

            <div className="grid gap-5 sm:grid-cols-2">
                <div>
                    <label className="block text-sm font-medium text-slate-700" htmlFor="birth_date">Tanggal lahir</label>
                    <input
                        aria-invalid={Boolean(errors.birth_date)}
                        className={inputClass}
                        id="birth_date"
                        onChange={(event) => update('birth_date', event.target.value)}
                        type="date"
                        value={values.birth_date ?? ''}
                    />
                    {errors.birth_date && <p className="mt-2 text-sm text-red-700">{errors.birth_date[0]}</p>}
                </div>
                <div>
                    <label className="block text-sm font-medium text-slate-700" htmlFor="gender">Jenis kelamin</label>
                    <input
                        aria-invalid={Boolean(errors.gender)}
                        className={inputClass}
                        id="gender"
                        maxLength="20"
                        onChange={(event) => update('gender', event.target.value)}
                        value={values.gender ?? ''}
                    />
                    {errors.gender && <p className="mt-2 text-sm text-red-700">{errors.gender[0]}</p>}
                </div>
            </div>

            <div>
                <label className="block text-sm font-medium text-slate-700" htmlFor="phone">Nomor telepon</label>
                <input
                    aria-invalid={Boolean(errors.phone)}
                    className={inputClass}
                    id="phone"
                    maxLength="30"
                    onChange={(event) => update('phone', event.target.value)}
                    type="tel"
                    value={values.phone ?? ''}
                />
                {errors.phone && <p className="mt-2 text-sm text-red-700">{errors.phone[0]}</p>}
            </div>

            <div>
                <label className="block text-sm font-medium text-slate-700" htmlFor="address">Alamat</label>
                <textarea
                    aria-invalid={Boolean(errors.address)}
                    className={`${inputClass} min-h-28 py-3`}
                    id="address"
                    maxLength="5000"
                    onChange={(event) => update('address', event.target.value)}
                    rows="3"
                    value={values.address ?? ''}
                />
                {errors.address && <p className="mt-2 text-sm text-red-700">{errors.address[0]}</p>}
            </div>

            <details className="border border-slate-200 bg-slate-50 p-4">
                <summary className="cursor-pointer text-sm font-medium text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700">
                    Nomor identitas demo (opsional)
                </summary>
                <div className="mt-4">
                    <label className="block text-sm font-medium text-slate-700" htmlFor="national_id">Nomor identitas sintetis</label>
                    <input
                        aria-invalid={Boolean(errors.national_id)}
                        className={inputClass}
                        id="national_id"
                        maxLength="100"
                        onChange={(event) => update('national_id', event.target.value)}
                        value={values.national_id ?? ''}
                    />
                    <p className="mt-2 text-sm text-slate-600">Jangan masukkan NIK atau data pasien nyata.</p>
                    {errors.national_id && <p className="mt-2 text-sm text-red-700">{errors.national_id[0]}</p>}
                </div>
            </details>

            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-5">
                <p className="text-sm text-slate-600"><span className="text-red-700">*</span> Wajib diisi</p>
                <button
                    className="min-h-11 bg-teal-800 px-5 text-sm font-medium text-white transition-colors hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                    disabled={processing}
                    type="submit"
                >
                    {processing ? 'Menyimpan data' : 'Simpan pasien'}
                </button>
            </div>
        </form>
    );
}
