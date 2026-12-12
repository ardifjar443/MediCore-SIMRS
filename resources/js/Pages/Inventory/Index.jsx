import axios from 'axios';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import PageHeader from '../../Components/PageHeader';

function quantity(value) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value));
}

function dateTime(value) {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(value));
}

function Pagination({ meta, page, setPage, label, loading }) {
    if (!meta || meta.last_page <= 1) {
        return null;
    }

    return (
        <nav aria-label={`Navigasi ${label}`} className="mt-4 flex items-center justify-between">
            <button
                className="min-h-9 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                disabled={page <= 1 || loading}
                onClick={() => setPage((current) => current - 1)}
                type="button"
            >
                Sebelumnya
            </button>
            <p aria-live="polite" className="text-sm text-slate-600">Halaman {meta.current_page} dari {meta.last_page}</p>
            <button
                className="min-h-9 border border-slate-300 px-3 text-sm text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                disabled={page >= meta.last_page || loading}
                onClick={() => setPage((current) => current + 1)}
                type="button"
            >
                Berikutnya
            </button>
        </nav>
    );
}

export default function InventoryIndex() {
    const [stocks, setStocks] = useState([]);
    const [stockMeta, setStockMeta] = useState(null);
    const [movements, setMovements] = useState([]);
    const [movementMeta, setMovementMeta] = useState(null);
    const [stockPage, setStockPage] = useState(1);
    const [movementPage, setMovementPage] = useState(1);
    const [search, setSearch] = useState('');
    const [lowStock, setLowStock] = useState('');
    const [refreshKey, setRefreshKey] = useState(0);
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState('');
    const [medicationSearch, setMedicationSearch] = useState('');
    const [medications, setMedications] = useState([]);
    const [stockValues, setStockValues] = useState({
        medication_id: '',
        quantity: '',
        reference_number: '',
        notes: '',
    });
    const [formErrors, setFormErrors] = useState({});
    const [formError, setFormError] = useState('');
    const [saved, setSaved] = useState(false);
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            setLoading(true);
            setLoadError('');
            Promise.all([
                axios.get('/api/v1/inventory/stocks', {
                    params: {
                        search: search || undefined,
                        low_stock: lowStock || undefined,
                        page: stockPage,
                    },
                    signal: controller.signal,
                }),
                axios.get('/api/v1/inventory/stock-movements', {
                    params: { page: movementPage },
                    signal: controller.signal,
                }),
            ])
                .then(([stockResponse, movementResponse]) => {
                    setStocks(stockResponse.data.data);
                    setStockMeta(stockResponse.data.meta);
                    setMovements(movementResponse.data.data);
                    setMovementMeta(movementResponse.data.meta);
                })
                .catch((requestError) => {
                    if (!axios.isCancel(requestError)) {
                        setLoadError(requestError.response?.data?.message ?? 'Data inventaris gagal dimuat.');
                    }
                })
                .finally(() => {
                    if (!controller.signal.aborted) {
                        setLoading(false);
                    }
                });
        }, 200);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [search, lowStock, stockPage, movementPage, refreshKey]);

    useEffect(() => {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => {
            axios.get('/api/v1/medications', {
                params: {
                    search: medicationSearch || undefined,
                    active: 'true',
                    per_page: 20,
                },
                signal: controller.signal,
            })
                .then((response) => {
                    setMedications(response.data.data);
                    setFormError('');
                })
                .catch((requestError) => {
                    if (!axios.isCancel(requestError)) {
                        setFormError(requestError.response?.data?.message ?? 'Daftar obat untuk penerimaan stok gagal dimuat.');
                    }
                });
        }, 200);

        return () => {
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [medicationSearch, refreshKey]);

    async function submitStockIn(event) {
        event.preventDefault();
        setProcessing(true);
        setFormErrors({});
        setFormError('');
        setSaved(false);

        try {
            await axios.post('/api/v1/inventory/stock-in', {
                ...stockValues,
                medication_id: Number(stockValues.medication_id),
            });
            setStockValues({ medication_id: '', quantity: '', reference_number: '', notes: '' });
            setMedicationSearch('');
            setStockPage(1);
            setMovementPage(1);
            setSaved(true);
            setRefreshKey((current) => current + 1);
        } catch (requestError) {
            if (requestError.response?.status === 422) {
                setFormErrors(requestError.response.data.errors ?? {});
            } else {
                setFormError(requestError.response?.data?.message ?? 'Penerimaan stok gagal disimpan.');
            }
        } finally {
            setProcessing(false);
        }
    }

    return (
        <>
            <Head title="Inventaris obat" />
            <AppLayout>
                <PageHeader
                    title="Inventaris obat"
                    description="Pantau saldo dan catat penerimaan obat"
                    action={(
                        <Link className="inline-flex min-h-10 items-center border border-slate-300 px-3 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700" href="/medications">
                            Buka katalog obat
                        </Link>
                    )}
                />

                <section className="mt-6 border border-slate-200 bg-white p-4 sm:p-6">
                    <h2 className="text-base font-semibold text-slate-900">Terima stok</h2>
                    <p className="mt-1 text-sm text-slate-600">Penerimaan menambah saldo dan tercatat pada riwayat stok.</p>
                    {formError && <p className="mt-4 border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{formError}</p>}
                    {saved && <p className="mt-4 text-sm text-teal-800" role="status">Penerimaan stok berhasil dicatat.</p>}
                    <form className="mt-4 space-y-4" onSubmit={submitStockIn}>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="medication-search">Cari obat aktif <span className="text-red-700">*</span></label>
                                <input
                                    className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                    id="medication-search"
                                    onChange={(event) => {
                                        setMedicationSearch(event.target.value);
                                        setStockValues((current) => ({ ...current, medication_id: '' }));
                                    }}
                                    placeholder="Nama atau kode obat"
                                    value={medicationSearch}
                                />
                                <select
                                    aria-invalid={Boolean(formErrors.medication_id)}
                                    className="mt-2 min-h-11 w-full border border-slate-300 bg-white px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                    id="medication_id"
                                    onChange={(event) => {
                                        setStockValues((current) => ({ ...current, medication_id: event.target.value }));
                                        setFormErrors((current) => ({ ...current, medication_id: undefined }));
                                    }}
                                    required
                                    value={stockValues.medication_id}
                                >
                                    <option value="">Pilih hasil pencarian</option>
                                    {medications.map((medication) => (
                                        <option key={medication.id} value={medication.id}>{medication.code} · {medication.name} ({medication.unit})</option>
                                    ))}
                                </select>
                                {formErrors.medication_id && <p className="mt-1 text-sm text-red-700">{formErrors.medication_id[0]}</p>}
                                {medications.length === 0 && <p className="mt-2 text-sm text-slate-600">Tidak ada obat aktif yang cocok. Tambahkan obat melalui katalog jika diperlukan.</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="quantity">Jumlah diterima <span className="text-red-700">*</span></label>
                                <input
                                    aria-invalid={Boolean(formErrors.quantity)}
                                    className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm tabular-nums focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                    id="quantity"
                                    min="0.01"
                                    onChange={(event) => {
                                        setStockValues((current) => ({ ...current, quantity: event.target.value }));
                                        setFormErrors((current) => ({ ...current, quantity: undefined }));
                                    }}
                                    required
                                    step="0.01"
                                    type="number"
                                    value={stockValues.quantity}
                                />
                                {formErrors.quantity && <p className="mt-1 text-sm text-red-700">{formErrors.quantity[0]}</p>}
                            </div>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="reference_number">Nomor referensi</label>
                                <input
                                    aria-invalid={Boolean(formErrors.reference_number)}
                                    className="mt-2 min-h-11 w-full border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                    id="reference_number"
                                    maxLength="100"
                                    onChange={(event) => {
                                        setStockValues((current) => ({ ...current, reference_number: event.target.value }));
                                        setFormErrors((current) => ({ ...current, reference_number: undefined }));
                                    }}
                                    value={stockValues.reference_number}
                                />
                                {formErrors.reference_number && <p className="mt-1 text-sm text-red-700">{formErrors.reference_number[0]}</p>}
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="notes">Catatan</label>
                                <textarea
                                    aria-invalid={Boolean(formErrors.notes)}
                                    className="mt-2 min-h-11 w-full border border-slate-300 px-3 py-2 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                    id="notes"
                                    maxLength="5000"
                                    onChange={(event) => {
                                        setStockValues((current) => ({ ...current, notes: event.target.value }));
                                        setFormErrors((current) => ({ ...current, notes: undefined }));
                                    }}
                                    rows="2"
                                    value={stockValues.notes}
                                />
                                {formErrors.notes && <p className="mt-1 text-sm text-red-700">{formErrors.notes[0]}</p>}
                            </div>
                        </div>
                        <button
                            className="min-h-11 bg-teal-800 px-5 text-sm font-medium text-white hover:bg-teal-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                            disabled={processing || medications.length === 0}
                            type="submit"
                        >
                            {processing ? 'Menyimpan penerimaan' : 'Catat penerimaan stok'}
                        </button>
                    </form>
                </section>

                {loadError && <p className="mt-6 border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{loadError}</p>}
                {loading && <p className="mt-6 text-sm text-slate-600" role="status">Memuat inventaris</p>}

                <section className="mt-6">
                    <div className="flex flex-col gap-4 border-b border-slate-200 pb-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 className="text-lg font-semibold text-slate-900">Saldo stok</h2>
                            <p className="mt-1 text-sm text-slate-600">Status rendah mengikuti batas minimum yang tersimpan.</p>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="stock-search">Cari obat</label>
                                <input
                                    className="mt-1 min-h-10 border border-slate-300 px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                    id="stock-search"
                                    onChange={(event) => {
                                        setSearch(event.target.value);
                                        setStockPage(1);
                                    }}
                                    value={search}
                                />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-slate-700" htmlFor="low-stock">Status stok</label>
                                <select
                                    className="mt-1 min-h-10 border border-slate-300 bg-white px-3 text-sm focus:border-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-700/20"
                                    id="low-stock"
                                    onChange={(event) => {
                                        setLowStock(event.target.value);
                                        setStockPage(1);
                                    }}
                                    value={lowStock}
                                >
                                    <option value="">Semua stok</option>
                                    <option value="true">Stok rendah</option>
                                    <option value="false">Stok di atas batas</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    {!loading && stocks.length === 0 && !loadError && (
                        <p className="mt-4 border border-slate-200 bg-white p-5 text-sm text-slate-600">Belum ada data saldo stok.</p>
                    )}
                    {!loading && stocks.length > 0 && (
                        <div className="mt-4 space-y-3">
                            {stocks.map((stock) => (
                                <article className="border border-slate-200 bg-white p-4 sm:p-5" key={stock.id}>
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h3 className="font-medium text-slate-900">{stock.medication.name}</h3>
                                            <p className="mt-1 text-sm text-slate-600">{stock.medication.code} · {stock.medication.unit}{stock.medication.dosage_form ? ` · ${stock.medication.dosage_form}` : ''}</p>
                                        </div>
                                        <span className={`inline-flex min-h-7 items-center border px-2 text-xs font-medium ${stock.is_low_stock ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-slate-300 bg-slate-50 text-slate-700'}`}>
                                            {stock.is_low_stock ? 'Stok rendah' : 'Stok tersedia'}
                                        </span>
                                    </div>
                                    <dl className="mt-4 grid grid-cols-2 gap-4 border-t border-slate-100 pt-3 sm:grid-cols-3">
                                        <div>
                                            <dt className="text-sm text-slate-600">Saldo</dt>
                                            <dd className="mt-1 text-lg font-semibold tabular-nums text-slate-900">{quantity(stock.quantity_on_hand)} {stock.medication.unit}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-sm text-slate-600">Batas minimum</dt>
                                            <dd className="mt-1 text-sm tabular-nums text-slate-900">{quantity(stock.minimum_stock)} {stock.medication.unit}</dd>
                                        </div>
                                        <div className="col-span-2 sm:col-span-1">
                                            <dt className="text-sm text-slate-600">Diperbarui</dt>
                                            <dd className="mt-1 text-sm text-slate-900">{dateTime(stock.updated_at)}</dd>
                                        </div>
                                    </dl>
                                </article>
                            ))}
                        </div>
                    )}
                    <Pagination label="saldo stok" meta={stockMeta} page={stockPage} setPage={setStockPage} loading={loading} />
                </section>

                <section className="mt-8">
                    <div className="border-b border-slate-200 pb-4">
                        <h2 className="text-lg font-semibold text-slate-900">Riwayat pergerakan stok</h2>
                    </div>
                    {!loading && movements.length === 0 && !loadError && (
                        <p className="mt-4 border border-slate-200 bg-white p-5 text-sm text-slate-600">Belum ada penerimaan stok yang dicatat.</p>
                    )}
                    {!loading && movements.length > 0 && (
                        <div className="mt-4 space-y-3">
                            {movements.map((movement) => (
                                <article className="border border-slate-200 bg-white p-4" key={movement.id}>
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h3 className="font-medium text-slate-900">{movement.medication.name}</h3>
                                                <p className="mt-1 text-sm text-slate-600">{movement.medication.code} · {movement.movement_type === 'STOCK_IN' ? 'Penerimaan' : movement.movement_type === 'DISPENSE' ? 'Dispensing' : 'Penyesuaian'} · {dateTime(movement.created_at)} · {movement.created_by}</p>
                                        </div>
                                            <span className="text-sm font-medium text-teal-900">
                                                {movement.movement_type === 'STOCK_IN' ? '+' : movement.movement_type === 'DISPENSE' ? '−' : ''}
                                                {quantity(movement.quantity)} {movement.medication.unit}
                                            </span>
                                    </div>
                                    {(movement.reference_number || movement.notes) && (
                                        <p className="mt-3 border-t border-slate-100 pt-3 text-sm text-slate-700">
                                            {movement.reference_number && `Referensi ${movement.reference_number}`}
                                            {movement.reference_number && movement.notes && ' · '}
                                            {movement.notes}
                                        </p>
                                    )}
                                </article>
                            ))}
                        </div>
                    )}
                    <Pagination label="riwayat pergerakan stok" meta={movementMeta} page={movementPage} setPage={setMovementPage} loading={loading} />
                </section>
            </AppLayout>
        </>
    );
}
