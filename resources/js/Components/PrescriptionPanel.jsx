import axios from 'axios';
import { useCallback, useEffect, useState } from 'react';
import PrescriptionCard from './PrescriptionCard';

const blankItem = {
    medication_id: '',
    quantity: '',
    dosage_instruction: '',
    frequency: '',
    duration_days: '',
    notes: '',
};

function FieldError({ errors, field }) {
    return errors[field]?.[0]
        ? <p className="mt-1 text-sm text-red-700">{errors[field][0]}</p>
        : null;
}

export default function PrescriptionPanel({ encounterId, canCreate }) {
    const [prescriptions, setPrescriptions] = useState([]);
    const [medications, setMedications] = useState([]);
    const [medicationSearch, setMedicationSearch] = useState('');
    const [items, setItems] = useState([{ ...blankItem }]);
    const [notes, setNotes] = useState('');
    const [editingId, setEditingId] = useState(null);
    const [errors, setErrors] = useState({});
    const [loadError, setLoadError] = useState('');
    const [formError, setFormError] = useState('');
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [busyId, setBusyId] = useState(null);
    const [saved, setSaved] = useState(false);
    const [refreshKey, setRefreshKey] = useState(0);

    const loadPrescriptions = useCallback(async (signal) => {
        const response = await axios.get('/api/v1/prescriptions', {
            params: { encounter_id: encounterId, per_page: 50 },
            signal,
        });
        setPrescriptions(response.data.data);
    }, [encounterId]);

    useEffect(() => {
        const controller = new AbortController();
        setLoading(true);
        setLoadError('');
        loadPrescriptions(controller.signal)
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setLoadError(requestError.response?.data?.message ?? 'Riwayat resep gagal dimuat.');
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [loadPrescriptions, refreshKey]);

    useEffect(() => {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            axios.get('/api/v1/medications', {
                params: { search: medicationSearch || undefined, active: 'true', per_page: 20 },
                signal: controller.signal,
            })
                .then((response) => setMedications(response.data.data))
                .catch((requestError) => {
                    if (!axios.isCancel(requestError)) {
                        setFormError(requestError.response?.data?.message ?? 'Daftar obat aktif gagal dimuat.');
                    }
                });
        }, 200);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [medicationSearch]);

    function updateItem(index, key, value) {
        setItems((current) => current.map((item, itemIndex) => (
            itemIndex === index ? { ...item, [key]: value } : item
        )));
        setErrors((current) => ({ ...current, [`items.${index}.${key}`]: undefined }));
    }

    function editDraft(prescription) {
        setEditingId(prescription.id);
        setNotes(prescription.notes ?? '');
        setItems(prescription.items.map((item) => ({
            medication_id: String(item.medication.id),
            quantity: item.quantity,
            dosage_instruction: item.dosage_instruction ?? '',
            frequency: item.frequency ?? '',
            duration_days: item.duration_days ?? '',
            notes: item.notes ?? '',
        })));
        setMedicationSearch('');
        setErrors({});
        setFormError('');
        setSaved(false);
        document.getElementById('prescription-editor')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function resetEditor() {
        setEditingId(null);
        setNotes('');
        setItems([{ ...blankItem }]);
        setErrors({});
    }

    async function saveDraft(event) {
        event.preventDefault();
        setSaving(true);
        setErrors({});
        setFormError('');
        setSaved(false);

        const payload = {
            notes: notes || null,
            items: items.map((item) => ({
                ...item,
                medication_id: Number(item.medication_id),
                duration_days: item.duration_days === '' ? null : Number(item.duration_days),
            })),
        };

        try {
            if (editingId) {
                await axios.patch(`/api/v1/prescriptions/${editingId}`, payload);
            } else {
                await axios.post(`/api/v1/encounters/${encounterId}/prescriptions`, payload);
            }
            resetEditor();
            setSaved(true);
            setRefreshKey((current) => current + 1);
        } catch (requestError) {
            if (requestError.response?.status === 422) {
                setErrors(requestError.response.data.errors ?? {});
            } else {
                setFormError(requestError.response?.data?.message ?? 'Draft resep gagal disimpan.');
            }
        } finally {
            setSaving(false);
        }
    }

    async function prescriptionAction(action, id, payload) {
        setBusyId(id);
        setFormError('');

        try {
            if (action === 'finalize') {
                await axios.post(`/api/v1/prescriptions/${id}/finalize`);
            } else {
                await axios.post(`/api/v1/prescriptions/${id}/cancel`, payload);
            }
            setRefreshKey((current) => current + 1);
        } finally {
            setBusyId(null);
        }
    }

    async function finalizePrescription(id) {
        try {
            await prescriptionAction('finalize', id);
        } catch (requestError) {
            setFormError(requestError.response?.data?.message ?? 'Resep gagal difinalisasi.');
        }
    }

    return (
        <section className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
            <h2 className="text-base font-semibold text-slate-900">Resep</h2>
            <p className="mt-1 text-sm text-slate-600">Draft dapat diperbarui sebelum difinalisasi. Resep finalized dapat dibatalkan dengan alasan.</p>
            {loadError && <p className="mt-4 border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{loadError}</p>}
            {formError && <p className="mt-4 border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{formError}</p>}
            {saved && <p className="mt-4 text-sm text-teal-800" role="status">Draft resep berhasil disimpan.</p>}

            {canCreate && (
                <form className="mt-5 space-y-4 border-t border-slate-200 pt-4" id="prescription-editor" onSubmit={saveDraft}>
                    <h3 className="font-medium text-slate-900">{editingId ? 'Ubah draft resep' : 'Buat draft resep'}</h3>
                    <div>
                        <label className="block text-sm font-medium text-slate-700" htmlFor="prescription-medication-search">Cari obat aktif</label>
                        <input
                            className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                            id="prescription-medication-search"
                            onChange={(event) => setMedicationSearch(event.target.value)}
                            placeholder="Nama atau kode obat"
                            value={medicationSearch}
                        />
                    </div>
                    {items.map((item, index) => (
                        <fieldset className="space-y-4 border border-slate-200 p-4" key={index}>
                            <legend className="px-2 text-sm font-medium text-slate-700">Obat {index + 1}</legend>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor={`prescription-medication-${index}`}>Obat</label>
                                <select
                                    aria-invalid={Boolean(errors[`items.${index}.medication_id`])}
                                    className="mt-2 min-h-11 w-full border border-slate-300 bg-white px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                    id={`prescription-medication-${index}`}
                                    onChange={(event) => updateItem(index, 'medication_id', event.target.value)}
                                    required
                                    value={item.medication_id}
                                >
                                    <option value="">Pilih obat</option>
                                    {medications.map((medication) => (
                                        <option
                                            disabled={items.some((otherItem, otherIndex) => (
                                                otherIndex !== index && String(otherItem.medication_id) === String(medication.id)
                                            ))}
                                            key={medication.id}
                                            value={medication.id}
                                        >
                                            {medication.code} · {medication.name} ({medication.unit})
                                        </option>
                                    ))}
                                    {item.medication_id && !medications.some((medication) => String(medication.id) === String(item.medication_id)) && (
                                        <option value={item.medication_id}>Obat pada draft</option>
                                    )}
                                </select>
                                <FieldError errors={errors} field={`items.${index}.medication_id`} />
                                {medications.length === 0 && (
                                    <p className="mt-1 text-sm text-slate-600">Belum ada obat aktif yang cocok. Tambahkan obat melalui katalog.</p>
                                )}
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label className="block text-sm font-medium text-slate-700" htmlFor={`prescription-quantity-${index}`}>Jumlah</label>
                                    <input aria-invalid={Boolean(errors[`items.${index}.quantity`])} className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm tabular-nums focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20" id={`prescription-quantity-${index}`} min="0.01" onChange={(event) => updateItem(index, 'quantity', event.target.value)} required step="0.01" type="number" value={item.quantity} />
                                    <FieldError errors={errors} field={`items.${index}.quantity`} />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-slate-700" htmlFor={`prescription-instruction-${index}`}>Aturan pakai</label>
                                    <input className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20" id={`prescription-instruction-${index}`} maxLength="255" onChange={(event) => updateItem(index, 'dosage_instruction', event.target.value)} value={item.dosage_instruction} />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-slate-700" htmlFor={`prescription-frequency-${index}`}>Frekuensi</label>
                                    <input className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20" id={`prescription-frequency-${index}`} maxLength="100" onChange={(event) => updateItem(index, 'frequency', event.target.value)} value={item.frequency} />
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-slate-700" htmlFor={`prescription-duration-${index}`}>Durasi (hari)</label>
                                    <input className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20" id={`prescription-duration-${index}`} max="3650" min="1" onChange={(event) => updateItem(index, 'duration_days', event.target.value)} type="number" value={item.duration_days} />
                                </div>
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor={`prescription-item-notes-${index}`}>Catatan item obat</label>
                                <textarea className="mt-2 min-h-20 w-full border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20" id={`prescription-item-notes-${index}`} maxLength="5000" onChange={(event) => updateItem(index, 'notes', event.target.value)} rows="2" value={item.notes} />
                            </div>
                            {items.length > 1 && (
                                <button
                                    className="min-h-9 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50"
                                    onClick={() => setItems((current) => current.filter((_, itemIndex) => itemIndex !== index))}
                                    type="button"
                                >
                                    Hapus obat ini
                                </button>
                            )}
                        </fieldset>
                    ))}
                    <FieldError errors={errors} field="items" />
                    <button
                        className="min-h-9 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                        disabled={items.length >= 100}
                        onClick={() => setItems((current) => [...current, { ...blankItem }])}
                        type="button"
                    >
                        Tambah obat
                    </button>
                    <div>
                        <label className="block text-sm font-medium text-slate-700" htmlFor="prescription-notes">Catatan resep</label>
                        <textarea className="mt-2 min-h-20 w-full border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20" id="prescription-notes" maxLength="5000" onChange={(event) => setNotes(event.target.value)} rows="2" value={notes} />
                        <FieldError errors={errors} field="notes" />
                    </div>
                    <div className="flex flex-wrap gap-3">
                        <button className="min-h-11 bg-teal-800 px-5 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60" disabled={saving} type="submit">
                            {saving ? 'Menyimpan draft' : 'Simpan draft resep'}
                        </button>
                        {editingId && <button className="min-h-11 border border-slate-300 px-4 text-sm text-slate-700 hover:bg-slate-50" onClick={resetEditor} type="button">Batal mengubah</button>}
                    </div>
                </form>
            )}

            <div className="mt-5 space-y-3 border-t border-slate-200 pt-4">
                <h3 className="font-medium text-slate-900">Riwayat resep encounter</h3>
                {loading && <p className="text-sm text-slate-600" role="status">Memuat resep</p>}
                {!loading && prescriptions.length === 0 && <p className="text-sm text-slate-600">Belum ada resep untuk encounter ini.</p>}
                {prescriptions.map((prescription) => (
                    <div className="space-y-3" key={prescription.id}>
                        <PrescriptionCard
                            busy={busyId === prescription.id}
                            isPharmacist={false}
                            onAction={prescriptionAction}
                            onEdit={canCreate ? editDraft : null}
                            prescription={prescription}
                        />
                        {canCreate && prescription.status === 'DRAFT' && (
                            <button
                                className="min-h-10 bg-teal-800 px-4 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                                disabled={busyId === prescription.id}
                                onClick={() => finalizePrescription(prescription.id)}
                                type="button"
                            >
                                Finalisasi resep
                            </button>
                        )}
                    </div>
                ))}
            </div>
        </section>
    );
}
