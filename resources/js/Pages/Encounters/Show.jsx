import axios from 'axios';
import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';
import StatusBadge from '../../Components/StatusBadge';
import PrescriptionPanel from '../../Components/PrescriptionPanel';

const vitalFields = [
    { key: 'systolic_pressure', label: 'Tekanan sistolik', unit: 'mmHg', max: 9999.99 },
    { key: 'diastolic_pressure', label: 'Tekanan diastolik', unit: 'mmHg', max: 9999.99 },
    { key: 'heart_rate', label: 'Denyut jantung', unit: 'kali/menit', max: 9999.99 },
    { key: 'body_temperature', label: 'Suhu tubuh', unit: '°C', max: 999.99 },
    { key: 'respiratory_rate', label: 'Frekuensi napas', unit: 'kali/menit', max: 9999.99 },
    { key: 'oxygen_saturation', label: 'Saturasi oksigen', unit: '%', max: 999.99 },
    { key: 'weight', label: 'Berat badan', unit: 'kg', max: 9999.99 },
    { key: 'height', label: 'Tinggi badan', unit: 'cm', max: 9999.99 },
];

const emptyVitals = Object.fromEntries(vitalFields.map(({ key }) => [key, '']));

function formatDate(value) {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
}

function formatVital(value, unit) {
    return value === null || value === undefined ? '—' : `${value} ${unit}`;
}

function FieldError({ errors, field }) {
    return errors[field]?.[0]
        ? <p className="mt-1 text-sm text-red-700">{errors[field][0]}</p>
        : null;
}

function HistoryPagination({ meta, page, setPage, label }) {
    if (!meta || meta.last_page <= 1) {
        return null;
    }

    return (
        <nav aria-label={`Navigasi ${label}`} className="mt-4 flex items-center justify-between">
            <button
                className="min-h-9 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                disabled={page <= 1}
                onClick={() => setPage((current) => current - 1)}
                type="button"
            >
                Sebelumnya
            </button>
            <p aria-live="polite" className="text-sm text-slate-600">Halaman {meta.current_page} dari {meta.last_page}</p>
            <button
                className="min-h-9 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                disabled={page >= meta.last_page}
                onClick={() => setPage((current) => current + 1)}
                type="button"
            >
                Berikutnya
            </button>
        </nav>
    );
}

export default function EncounterShow({
    encounterId,
    canReadVitals,
    canReadNursingNotes,
    canRecordVitals,
    canRecordNursingNotes,
    canReadPrescriptions,
    canCreatePrescription,
}) {
    const [encounter, setEncounter] = useState(null);
    const [vitals, setVitals] = useState({ data: [], meta: null });
    const [notes, setNotes] = useState({ data: [], meta: null });
    const [vitalPage, setVitalPage] = useState(1);
    const [notePage, setNotePage] = useState(1);
    const [refreshKey, setRefreshKey] = useState(0);
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState('');
    const [vitalValues, setVitalValues] = useState(emptyVitals);
    const [noteValues, setNoteValues] = useState({ chief_complaint: '', nursing_note: '' });
    const [vitalErrors, setVitalErrors] = useState({});
    const [noteErrors, setNoteErrors] = useState({});
    const [vitalError, setVitalError] = useState('');
    const [noteError, setNoteError] = useState('');
    const [vitalSaved, setVitalSaved] = useState(false);
    const [noteSaved, setNoteSaved] = useState(false);
    const [savingVitals, setSavingVitals] = useState(false);
    const [savingNote, setSavingNote] = useState(false);
    const hasVitalValue = Object.values(vitalValues).some((value) => value !== '');

    useEffect(() => {
        const controller = new AbortController();
        const options = { signal: controller.signal };
        setLoading(true);
        setLoadError('');
        setEncounter(null);
        setVitals({ data: [], meta: null });
        setNotes({ data: [], meta: null });

        const requests = [axios.get(`/api/v1/encounters/${encounterId}`, options)];
        if (canReadVitals) {
            requests.push(axios.get(`/api/v1/encounters/${encounterId}/vital-signs`, {
                ...options,
                params: { page: vitalPage },
            }));
        }
        if (canReadNursingNotes) {
            requests.push(axios.get(`/api/v1/encounters/${encounterId}/nursing-notes`, {
                ...options,
                params: { page: notePage },
            }));
        }

        Promise.all(requests)
            .then((responses) => {
                setEncounter(responses[0].data.data);
                let responseIndex = 1;
                if (canReadVitals) {
                    setVitals(responses[responseIndex].data);
                    responseIndex += 1;
                }
                if (canReadNursingNotes) {
                    setNotes(responses[responseIndex].data);
                }
            })
            .catch((requestError) => {
                if (!axios.isCancel(requestError)) {
                    setLoadError(requestError.response?.data?.message ?? 'Data klinis gagal dimuat.');
                }
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            });

        return () => controller.abort();
    }, [encounterId, canReadVitals, canReadNursingNotes, vitalPage, notePage, refreshKey]);

    async function submitVitals(event) {
        event.preventDefault();
        setSavingVitals(true);
        setVitalError('');
        setVitalErrors({});
        setVitalSaved(false);

        try {
            await axios.post(`/api/v1/encounters/${encounterId}/vital-signs`, vitalValues);
            setVitalValues(emptyVitals);
            setVitalPage(1);
            setVitalSaved(true);
            setRefreshKey((current) => current + 1);
        } catch (requestError) {
            if (requestError.response?.status === 422) {
                setVitalErrors(requestError.response.data.errors ?? {});
            } else {
                setVitalError(requestError.response?.data?.message ?? 'Tanda vital gagal disimpan.');
            }
        } finally {
            setSavingVitals(false);
        }
    }

    async function submitNote(event) {
        event.preventDefault();
        setSavingNote(true);
        setNoteError('');
        setNoteErrors({});
        setNoteSaved(false);

        try {
            await axios.post(`/api/v1/encounters/${encounterId}/nursing-notes`, noteValues);
            setNoteValues({ chief_complaint: '', nursing_note: '' });
            setNotePage(1);
            setNoteSaved(true);
            setRefreshKey((current) => current + 1);
        } catch (requestError) {
            if (requestError.response?.status === 422) {
                setNoteErrors(requestError.response.data.errors ?? {});
            } else {
                setNoteError(requestError.response?.data?.message ?? 'Catatan keperawatan gagal disimpan.');
            }
        } finally {
            setSavingNote(false);
        }
    }

    return (
        <>
            <Head title={encounter ? `Encounter ${encounter.patient.full_name}` : 'Detail encounter'} />
            <AppLayout>
                <div className="max-w-5xl">
                    <PageHeader backHref="/encounters" backLabel="Kembali ke pelayanan klinis" title="Detail encounter" />

                    {loadError && <p className="mt-5 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{loadError}</p>}
                    {loading && <p className="mt-5 text-sm text-slate-600" role="status">Memuat data encounter</p>}

                    {!loading && encounter && (
                        <>
                            <section aria-label="Identitas encounter" className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h2 className="text-lg font-semibold text-slate-900">{encounter.patient.full_name}</h2>
                                        <p className="mt-1 text-sm text-slate-600">{encounter.patient.medical_record_number}</p>
                                    </div>
                                    <StatusBadge status={encounter.status} />
                                </div>
                                <dl className="mt-5 grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div>
                                        <dt className="text-sm text-slate-600">Klinik</dt>
                                        <dd className="mt-1 text-sm font-medium text-slate-900">{encounter.registration.clinic.name}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-sm text-slate-600">Nomor antrean</dt>
                                        <dd className="mt-1 text-sm font-medium tabular-nums text-slate-900">{encounter.registration.queue?.queue_number ?? '—'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-sm text-slate-600">Nomor registrasi</dt>
                                        <dd className="mt-1 text-sm font-medium tabular-nums text-slate-900">{encounter.registration.registration_number}</dd>
                                    </div>
                                    {encounter.started_at && (
                                        <div>
                                            <dt className="text-sm text-slate-600">Mulai pemeriksaan</dt>
                                            <dd className="mt-1 text-sm text-slate-900">{formatDate(encounter.started_at)}</dd>
                                        </div>
                                    )}
                                </dl>
                                {!canReadVitals && !canReadNursingNotes && (
                                    <p className="mt-4 border-t border-slate-200 pt-4 text-sm text-slate-600">
                                        Isi klinis hanya tersedia bagi tim perawatan yang ditugaskan.
                                    </p>
                                )}
                            </section>

                            {(canReadPrescriptions || canCreatePrescription) && (
                                <PrescriptionPanel
                                    canCreate={canCreatePrescription}
                                    encounterId={encounterId}
                                />
                            )}

                            {canRecordVitals && <section className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
                                    <h2 className="text-base font-semibold text-slate-900">Tanda vital</h2>
                                    <p className="mt-1 text-sm text-slate-600">Isi minimal satu nilai yang diperiksa. Kolom lain dapat dikosongkan.</p>
                                    {vitalError && <p className="mt-4 border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{vitalError}</p>}
                                    {vitalSaved && <p className="mt-4 text-sm text-teal-800" role="status">Tanda vital berhasil disimpan.</p>}
                                    <form className="mt-4" onSubmit={submitVitals}>
                                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                            {vitalFields.map(({ key, label, unit, max }) => (
                                                <div key={key}>
                                                    <label className="block text-sm font-medium text-slate-700" htmlFor={key}>{label} <span className="font-normal text-slate-500">({unit})</span></label>
                                                    <input
                                                        aria-invalid={Boolean(vitalErrors[key])}
                                                        className="mt-2 min-h-11 w-full border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                                        id={key}
                                                        max={max}
                                                        min="0"
                                                        onChange={(event) => {
                                                            setVitalValues((current) => ({ ...current, [key]: event.target.value }));
                                                            setVitalErrors((current) => ({ ...current, [key]: undefined }));
                                                        }}
                                                        step="0.01"
                                                        type="number"
                                                        value={vitalValues[key]}
                                                    />
                                                    <FieldError errors={vitalErrors} field={key} />
                                                </div>
                                            ))}
                                        </div>
                                        <button
                                            className="mt-5 min-h-11 bg-teal-800 px-5 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                                            disabled={savingVitals || !hasVitalValue}
                                            type="submit"
                                        >
                                            {savingVitals ? 'Menyimpan tanda vital' : 'Simpan tanda vital'}
                                        </button>
                                    </form>
                            </section>}

                            {canRecordNursingNotes && <section className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
                                    <h2 className="text-base font-semibold text-slate-900">Catatan keperawatan</h2>
                                    <p className="mt-1 text-sm text-slate-600">Catatan yang disimpan menjadi bagian dari riwayat encounter.</p>
                                    {noteError && <p className="mt-4 border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{noteError}</p>}
                                    {noteSaved && <p className="mt-4 text-sm text-teal-800" role="status">Catatan keperawatan berhasil disimpan.</p>}
                                    <form className="mt-4 space-y-4" onSubmit={submitNote}>
                                        <div>
                                            <label className="block text-sm font-medium text-slate-700" htmlFor="chief_complaint">Keluhan awal</label>
                                            <textarea
                                                aria-invalid={Boolean(noteErrors.chief_complaint)}
                                                className="mt-2 min-h-24 w-full border border-slate-300 bg-white px-3 py-3 text-sm text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                                id="chief_complaint"
                                                maxLength="5000"
                                                onChange={(event) => {
                                                    setNoteValues((current) => ({ ...current, chief_complaint: event.target.value }));
                                                    setNoteErrors((current) => ({ ...current, chief_complaint: undefined }));
                                                }}
                                                rows="3"
                                                value={noteValues.chief_complaint}
                                            />
                                            <FieldError errors={noteErrors} field="chief_complaint" />
                                        </div>
                                        <div>
                                            <label className="block text-sm font-medium text-slate-700" htmlFor="nursing_note">Catatan keperawatan <span className="text-red-700">*</span></label>
                                            <textarea
                                                aria-invalid={Boolean(noteErrors.nursing_note)}
                                                className="mt-2 min-h-32 w-full border border-slate-300 bg-white px-3 py-3 text-sm text-slate-900 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                                id="nursing_note"
                                                maxLength="10000"
                                                onChange={(event) => {
                                                    setNoteValues((current) => ({ ...current, nursing_note: event.target.value }));
                                                    setNoteErrors((current) => ({ ...current, nursing_note: undefined }));
                                                }}
                                                required
                                                rows="4"
                                                value={noteValues.nursing_note}
                                            />
                                            <FieldError errors={noteErrors} field="nursing_note" />
                                        </div>
                                        <button
                                            className="min-h-11 bg-teal-800 px-5 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                                            disabled={savingNote}
                                            type="submit"
                                        >
                                            {savingNote ? 'Menyimpan catatan' : 'Simpan catatan'}
                                        </button>
                                    </form>
                            </section>}

                            {canReadVitals && <section className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h2 className="text-base font-semibold text-slate-900">Riwayat tanda vital</h2>
                                        <p className="mt-1 text-sm text-slate-600">Catatan terbaru ditampilkan lebih dahulu.</p>
                                    </div>
                                </div>
                                {vitals.data.length === 0 && <p className="mt-4 text-sm text-slate-600">Belum ada tanda vital yang dicatat.</p>}
                                {vitals.data.length > 0 && (
                                    <div className="mt-4 space-y-3">
                                        {vitals.data.map((record) => (
                                            <article className="border border-slate-200 p-4" key={record.id}>
                                                <p className="text-sm text-slate-600">{formatDate(record.recorded_at)} · {record.recorded_by}</p>
                                                <dl className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                                    {vitalFields.map(({ key, label, unit }) => (
                                                        <div key={key}>
                                                            <dt className="text-xs text-slate-500">{label}</dt>
                                                            <dd className="mt-1 text-sm font-medium tabular-nums text-slate-900">{formatVital(record[key], unit)}</dd>
                                                        </div>
                                                    ))}
                                                </dl>
                                            </article>
                                        ))}
                                    </div>
                                )}
                                <HistoryPagination label="riwayat tanda vital" meta={vitals.meta} page={vitalPage} setPage={setVitalPage} />
                            </section>}

                            {canReadNursingNotes && <section className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
                                <h2 className="text-base font-semibold text-slate-900">Riwayat catatan keperawatan</h2>
                                {notes.data.length === 0 && <p className="mt-4 text-sm text-slate-600">Belum ada catatan keperawatan.</p>}
                                {notes.data.length > 0 && (
                                    <div className="mt-4 space-y-3">
                                        {notes.data.map((record) => (
                                            <article className="border border-slate-200 p-4" key={record.id}>
                                                <p className="text-sm text-slate-600">{formatDate(record.recorded_at)} · {record.recorded_by}</p>
                                                {record.chief_complaint && (
                                                    <div className="mt-3">
                                                        <h3 className="text-sm font-medium text-slate-700">Keluhan awal</h3>
                                                        <p className="mt-1 whitespace-pre-wrap text-sm text-slate-800">{record.chief_complaint}</p>
                                                    </div>
                                                )}
                                                <div className="mt-3">
                                                    <h3 className="text-sm font-medium text-slate-700">Catatan keperawatan</h3>
                                                    <p className="mt-1 whitespace-pre-wrap text-sm text-slate-800">{record.nursing_note}</p>
                                                </div>
                                            </article>
                                        ))}
                                    </div>
                                )}
                                <HistoryPagination label="riwayat catatan keperawatan" meta={notes.meta} page={notePage} setPage={setNotePage} />
                            </section>}
                        </>
                    )}
                </div>
            </AppLayout>
        </>
    );
}
