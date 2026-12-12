import axios from 'axios';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function MedicationForm({ medication = null }) {
    const [values, setValues] = useState({
        code: medication?.code ?? '',
        name: medication?.name ?? '',
        dosage_form: medication?.dosage_form ?? '',
        unit: medication?.unit ?? '',
        unit_price: medication?.unit_price ?? 0,
        is_active: medication?.is_active ?? true,
    });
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
            if (medication) {
                await axios.patch(`/api/v1/medications/${medication.id}`, values);
            } else {
                await axios.post('/api/v1/medications', values);
            }
            router.visit('/medications');
        } catch (requestError) {
            if (requestError.response?.status === 422) {
                setErrors(requestError.response.data.errors ?? {});
            } else {
                setFormError(requestError.response?.data?.message ?? 'Data obat gagal disimpan.');
            }
        } finally {
            setProcessing(false);
        }
    }

    return (
        <form className="mt-6 space-y-5 border border-slate-200 bg-white p-4 sm:p-6" onSubmit={submit}>
            {formError && <p className="border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{formError}</p>}
            <div>
                <label className="block text-sm font-medium text-slate-700" htmlFor="code">Kode obat <span className="text-red-700">*</span></label>
                <input
                    aria-invalid={Boolean(errors.code)}
                    className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                    id="code"
                    maxLength="50"
                    onChange={(event) => update('code', event.target.value)}
                    required
                    value={values.code}
                />
                {errors.code && <p className="mt-1 text-sm text-red-700">{errors.code[0]}</p>}
            </div>
            <div>
                <label className="block text-sm font-medium text-slate-700" htmlFor="name">Nama obat <span className="text-red-700">*</span></label>
                <input
                    aria-invalid={Boolean(errors.name)}
                    className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                    id="name"
                    maxLength="150"
                    onChange={(event) => update('name', event.target.value)}
                    required
                    value={values.name}
                />
                {errors.name && <p className="mt-1 text-sm text-red-700">{errors.name[0]}</p>}
            </div>
            <div className="grid gap-5 sm:grid-cols-2">
                <div>
                    <label className="block text-sm font-medium text-slate-700" htmlFor="dosage_form">Bentuk sediaan</label>
                    <input
                        aria-invalid={Boolean(errors.dosage_form)}
                        className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                        id="dosage_form"
                        maxLength="50"
                        onChange={(event) => update('dosage_form', event.target.value)}
                        value={values.dosage_form}
                    />
                    {errors.dosage_form && <p className="mt-1 text-sm text-red-700">{errors.dosage_form[0]}</p>}
                </div>
                <div>
                    <label className="block text-sm font-medium text-slate-700" htmlFor="unit">Satuan <span className="text-red-700">*</span></label>
                    <input
                        aria-invalid={Boolean(errors.unit)}
                        className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                        id="unit"
                        maxLength="30"
                        onChange={(event) => update('unit', event.target.value)}
                        required
                        value={values.unit}
                    />
                    {errors.unit && <p className="mt-1 text-sm text-red-700">{errors.unit[0]}</p>}
                </div>
            </div>
            <div>
                <label className="block text-sm font-medium text-slate-700" htmlFor="unit_price">Harga satuan (IDR)</label>
                <input
                    aria-invalid={Boolean(errors.unit_price)}
                    className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm tabular-nums focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                    id="unit_price"
                    min="0"
                    onChange={(event) => update('unit_price', event.target.value)}
                    step="1"
                    type="number"
                    value={values.unit_price}
                />
                {errors.unit_price && <p className="mt-1 text-sm text-red-700">{errors.unit_price[0]}</p>}
            </div>
            {medication && (
                <label className="flex min-h-10 items-center gap-3 text-sm text-slate-700">
                    <input
                        checked={values.is_active}
                        className="h-4 w-4 accent-teal-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                        onChange={(event) => update('is_active', event.target.checked)}
                        type="checkbox"
                    />
                    Obat aktif
                </label>
            )}
            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-5">
                <p className="text-sm text-slate-600"><span className="text-red-700">*</span> Wajib diisi</p>
                <div className="flex flex-wrap gap-3">
                    <Link className="inline-flex min-h-11 items-center border border-slate-300 px-4 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700" href="/medications">
                        Batal
                    </Link>
                    <button
                        className="min-h-11 bg-teal-800 px-5 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        disabled={processing}
                        type="submit"
                    >
                        {processing ? 'Menyimpan obat' : medication ? 'Simpan perubahan' : 'Simpan obat'}
                    </button>
                </div>
            </div>
        </form>
    );
}
