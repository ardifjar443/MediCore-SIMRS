import axios from 'axios';
import { useEffect, useState } from 'react';

export default function PatientPicker({ selected, onSelect, error }) {
    const [query, setQuery] = useState('');
    const [patients, setPatients] = useState([]);
    const [loading, setLoading] = useState(false);
    const [searchError, setSearchError] = useState('');

    useEffect(() => {
        const search = query.trim();
        if (search.length < 2) {
            setPatients([]);
            setSearchError('');
            setLoading(false);
            return undefined;
        }

        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            setLoading(true);
            setSearchError('');
            axios.get('/api/v1/patients', {
                params: { search },
                signal: controller.signal,
            })
                .then((response) => setPatients(response.data.data))
                .catch((requestError) => {
                    if (!axios.isCancel(requestError)) {
                        setSearchError(requestError.response?.data?.message ?? 'Pencarian pasien gagal dimuat.');
                    }
                })
                .finally(() => {
                    if (!controller.signal.aborted) {
                        setLoading(false);
                    }
                });
        }, 250);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [query]);

    if (selected) {
        return (
            <div>
                <p className="mb-2 text-sm font-medium text-slate-700">Pasien</p>
                <div className="flex flex-wrap items-center justify-between gap-3 border border-slate-200 bg-slate-50 p-4">
                    <div>
                        <p className="font-medium text-slate-900">{selected.full_name}</p>
                        <p className="mt-1 text-sm text-slate-600">{selected.medical_record_number}</p>
                    </div>
                    <button
                        className="min-h-9 border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700"
                        onClick={() => onSelect(null)}
                        type="button"
                    >
                        Ganti pasien
                    </button>
                </div>
                {error && <p className="mt-2 text-sm text-red-700" role="alert">{error}</p>}
            </div>
        );
    }

    return (
        <div>
            <label className="mb-2 block text-sm font-medium text-slate-700" htmlFor="patient-search">
                Cari pasien
            </label>
            <input
                aria-invalid={Boolean(error)}
                aria-describedby={error ? 'patient-search-error' : 'patient-search-hint'}
                autoComplete="off"
                className="min-h-11 w-full border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-500 focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                id="patient-search"
                onChange={(event) => {
                    setQuery(event.target.value);
                    setPatients([]);
                }}
                placeholder="Ketik minimal 2 karakter"
                value={query}
            />
            {error && <p className="mt-2 text-sm text-red-700" id="patient-search-error" role="alert">{error}</p>}
            {!error && <p className="mt-2 text-sm text-slate-500" id="patient-search-hint">Cari menggunakan nama atau nomor rekam medis</p>}
            {loading && <p className="mt-2 text-sm text-slate-600" role="status">Mencari pasien</p>}
            {searchError && <p className="mt-2 text-sm text-red-700" role="alert">{searchError}</p>}
            {!loading && patients.length > 0 && (
                <ul aria-label="Hasil pencarian pasien" className="mt-2 max-h-60 overflow-y-auto border border-slate-200 bg-white">
                    {patients.map((patient) => (
                        <li key={patient.id}>
                            <button
                                className="w-full border-b border-slate-100 px-4 py-3 text-left last:border-b-0 hover:bg-slate-50 focus-visible:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-teal-700"
                                onClick={() => onSelect(patient)}
                                type="button"
                            >
                                <span className="block text-sm font-medium text-slate-900">{patient.full_name}</span>
                                <span className="mt-1 block text-xs text-slate-600">{patient.medical_record_number}</span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {!loading && query.trim().length >= 2 && !searchError && patients.length === 0 && (
                <p className="mt-3 border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600">
                    Tidak ada pasien yang cocok. Periksa kembali pencarian atau daftarkan pasien baru.
                </p>
            )}
        </div>
    );
}
