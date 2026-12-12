# Product Requirements Document (PRD) — MediCore SIMRS v1.0

## 1. Document Information
- **Version:** 1.0
- **Status:** Approved
- **Date:** 12 Desember 2026

## 2. Executive Summary
MediCore SIMRS adalah sistem manajemen rumah sakit rawat jalan berbasis web yang dirancang untuk mengelola alur kerja rawat jalan, administrasi pasien, dokumentasi klinis, farmasi, billing, dan simulasi integrasi eksternal.

## 3. Product Vision
Menyediakan platform SIMRS yang modular, aman, dan handal untuk mendukung operasional rumah sakit umum dengan fokus utama pada pelayanan rawat jalan.

## 4. Problem Statement
Rumah sakit umum memerlukan sistem terintegrasi yang mampu menangani pendaftaran, rekam medis elektronik, manajemen farmasi, dan billing, serta memenuhi kebutuhan simulasi integrasi dengan platform nasional BPJS dan SATUSEHAT.

## 5. Product Objectives
- Digitalisasi proses pendaftaran hingga penagihan rawat jalan yang tercakup dalam MVP.
- Menerapkan keamanan data klinis dan otorisasi berbasis peran.
- Menyediakan simulasi integrasi eksternal yang dapat diuji.
- Menjaga konsistensi data transaksi dan histori aktivitas penting.

## 6. Target Users
Super Admin, IT Administrator, Registration Staff, Doctor, Nurse, Pharmacist, dan Cashier.

## 7. User Roles Overview
- **Super Admin:** Manajemen konfigurasi sistem dan administrasi global. Tidak memiliki akses klinis atau finansial secara default.
- **IT Administrator:** Manajemen teknis pengguna, monitoring integrasi, dan pemantauan log teknis. Tidak memiliki akses klinis atau finansial.
- **Registration Staff:** Pendaftaran pasien, pencarian data, registrasi kunjungan, dan pembuatan nomor antrean.
- **Doctor:** Pemeriksaan medis, pencatatan EMR, diagnosis ICD-10, tindakan, dan pembuatan resep.
- **Nurse:** Screening awal, pencatatan tanda vital, dan catatan keperawatan. Akses rekam medis dibatasi pada Encounter aktif yang ditugaskan.
- **Pharmacist:** Manajemen stok obat dan dispensing resep. Akses resep dibatasi pada kebutuhan proses dispensing.
- **Cashier:** Penagihan, pencatatan pembayaran penuh, dan pencetakan kuitansi. Tidak memiliki izin Void atau Refund.

## 8. MVP Scope
- Autentikasi dan Otorisasi (RBAC & Policies).
- Manajemen Pengguna dan Peran (7 Role).
- Manajemen Pasien dan Data Demografi (data sintetis).
- Manajemen Dokter dan Klinik / Poli.
- Jadwal Dokter dan Pendaftaran Rawat Jalan (Appointment & Registration).
- Manajemen Antrean (Queueing dengan DB Concurrency Safety).
- Outpatient Encounter dan Catatan Medis Elektronik (EMR) dasar.
- Diagnosis (ICD-10) dan Prosedur Medis.
- Manajemen Resep (Prescription) dan Dispensing Farmasi.
- Penagihan (Billing) dan Pembayaran Penuh (Full Payment + Idempotency).
- Audit Logs (pencatatan akses baca RME dan perubahan data sensitif).
- REST API v1 dan Mock Integration (BPJS & SATUSEHAT dengan Adapter Pattern).

## 9. Out of Scope
- Inpatient Services (Rawat Inap).
- ICU, Bedah (Surgery), Laboratorium, dan Radiologi.
- Real BPJS Claims & Production SATUSEHAT Integration.
- Full Accounting System.
- Mobile Applications & Multi-hospital Management.

## 10. Functional Requirements (FR)

| ID | Feature Name | Actor | Description | Acceptance Criteria Summary |
| :--- | :--- | :--- | :--- | :--- |
| FR-001 | Patient Registration | Registration Staff | Mendaftarkan pasien baru atau lama | Data demografi sintetis tersimpan dengan validasi |
| FR-002 | Queue Generation | Registration Staff | Menghasilkan nomor antrean unik per poli/tanggal | Thread-safe, tidak ada nomor duplikat |
| FR-003 | Outpatient Encounter | Registration Staff | Membuka kunjungan rawat jalan | Encounter terikat pada pasien, tanggal, dan poli |
| FR-004 | Vital Signs Entry | Nurse | Mencatat screening dan tanda vital | Data tersimpan pada Encounter aktif yang ditugaskan |
| FR-005 | Diagnosis Recording | Doctor | Mencatat diagnosis menggunakan ICD-10 | Diagnosis terikat pada Encounter |
| FR-006 | Medical Notes | Doctor | Mencatat narasi pemeriksaan medis | Catatan tersimpan pada Encounter yang sah |
| FR-007 | Prescription Creation | Doctor | Membuat resep obat untuk pasien | Resep tervalidasi sebelum difinalisasi |
| FR-008 | Drug Dispensing | Pharmacist | Memproses dispensing resep | Stok obat berkurang secara konsisten |
| FR-009 | Billing Generation | System | Menghitung tagihan otomatis dari layanan | Total tagihan akurat sesuai rincian |
| FR-010 | Payment Processing | Cashier | Memproses pembayaran penuh (Full Payment) | Transaksi atomik dan Idempotent |
| FR-011 | Receipt Printing | Cashier | Mencetak kuitansi pembayaran format PDF | Kuitansi berisi rincian pembayaran |
| FR-012 | Inventory Control | System | Mengelola stok obat dan peringatan stok | Dispensing ditolak jika stok tidak cukup |
| FR-013 | Audit Logging | System | Mencatat perubahan data dan akses baca RME | Log mencatat UserID, Action, ResourceID, Timestamp |
| FR-014 | BPJS Mock Adapter | System | Simulasi integrasi eligibility BPJS | Mendukung active, inactive, timeout, dan failure |
| FR-015 | SATUSEHAT Mock | System | Simulasi pengiriman data klinis | Mendukung success, failure, dan retry |
| FR-016 | User Management | IT Administrator | Menambah atau menonaktifkan pengguna sistem | User dikelola sesuai kewenangan |
| FR-017 | RBAC Enforcement | System | Menegakkan kebijakan akses (Policies) | Mengembalikan error 403 jika tidak sah |
| FR-018 | Integration Monitor | IT Administrator | Memantau log integrasi eksternal | Correlation ID tercatat dengan jelas |
| FR-019 | Operational Dashboard | Admin/Staff | Menampilkan ringkasan operasional harian | Statistik kunjungan dan antrean tersedia sesuai hak akses |
| FR-020 | Global Search | Staff | Pencarian cepat data pasien dan kunjungan | Hasil pencarian akurat dan dibatasi berdasarkan hak akses |

## 11. Non-Functional Requirements (Proposed)
- **Performance:** (Proposed) P95 response time < 2 detik untuk operasi umum.
- **Security:** (Proposed) Enkripsi AES-256 at-rest, TLS 1.3 in-transit, dan HTTP Security Headers.
- **Privacy:** Masking data sensitif pada tampilan non-klinis.
- **Reliability:** Konsistensi data melalui DB Transactions dan Idempotency.
- **Auditability:** Log penting tidak dapat diubah secara langsung oleh user biasa.
- **Authorization:** Semua akses resource harus diperiksa melalui RBAC dan Laravel Policies, termasuk validasi hubungan tugas dan konteks Encounter.

## 12. Lifecycle Status Transitions

### 12.1 Appointment
| Status Awal | Event | Status Tujuan |
| :--- | :--- | :--- |
| PLANNED | Confirm | CONFIRMED |
| PLANNED | Cancel | CANCELLED |
| CONFIRMED | Check-in | CHECKED_IN |
| CONFIRMED | No-show | NO_SHOW |
| CONFIRMED | Cancel | CANCELLED |

### 12.2 Queue
| Status Awal | Event | Status Tujuan |
| :--- | :--- | :--- |
| WAITING | Call | CALLED |
| CALLED | Serve | SERVED |
| WAITING/CALLED | Skip | SKIPPED |
| SKIPPED | Reactivate | WAITING/CALLED |
| WAITING/CALLED | No-show | NO_SHOW |
| SERVED | Complete | COMPLETED |

Reaktivasi SKIPPED memerlukan otorisasi dan Audit Log. Kebijakan NO_SHOW belum ditetapkan.

### 12.3 Encounter
| Status Awal | Event | Status Tujuan |
| :--- | :--- | :--- |
| REGISTERED | Examine | EXAMINING |
| EXAMINING | Diagnose | DIAGNOSED |
| DIAGNOSED | Complete | COMPLETED |

### 12.4 Prescription
| Status Awal | Event | Status Tujuan |
| :--- | :--- | :--- |
| DRAFT | Finalize | FINALIZED |
| FINALIZED | Cancel | CANCELLED |
| FINALIZED | Dispense | DISPENSED |

Prescription FINALIZED yang belum DISPENSED dapat dibatalkan dengan mempertahankan histori dan Audit Log. Prescription DISPENSED tidak dapat dihapus dan stok tidak boleh otomatis dikembalikan.

### 12.5 Invoice
| Status Awal | Event | Status Tujuan |
| :--- | :--- | :--- |
| DRAFT | Issue | ISSUED |
| ISSUED | Pay | PAID |
| ISSUED | Void | VOIDED |

Invoice dengan Payment SUCCESS tidak boleh diubah menjadi VOIDED hanya karena Refund.

### 12.6 Payment
| Status Awal | Event | Status Tujuan |
| :--- | :--- | :--- |
| PENDING | Success | SUCCESS |
| PENDING | Fail | FAILED |

Payment SUCCESS tidak boleh ditimpa atau dihapus. Refund merupakan transaksi terpisah yang merujuk ke Payment asli.

### 12.7 Refund
- Refund merupakan transaksi terpisah dari Payment asli.
- Refund harus memiliki referensi Payment asli berstatus SUCCESS.
- Payment asli tetap tersimpan dengan status SUCCESS.
- Refund tidak otomatis mengubah Invoice menjadi VOIDED.
- Proses dan otorisasi Refund belum ditetapkan.
- Setiap aktivitas Refund wajib tercatat pada Audit Log.

## 13. Business Rules
- Mata uang: IDR.
- Zona waktu: Asia/Jakarta.
- Antrean unik per poli dan tanggal, serta thread-safe.
- Billing hanya mendukung Full Payment.
- Pembayaran melebihi tagihan ditolak.
- Refund merupakan transaksi terpisah.
- Data pasien harus sintetis.
- UI dan dokumentasi menggunakan bahasa Indonesia.
- Code, database, model, controller, dan variable menggunakan bahasa Inggris.
- Penghapusan permanen data klinis, finansial, dan audit dilarang melalui alur operasional biasa.

## 14. External Integration
- Menggunakan Internal Mock Adapter dengan Correlation ID.
- Kegagalan integrasi eksternal tidak boleh merusak transaksi internal yang valid.
- Tidak ada integrasi produksi BPJS atau SATUSEHAT pada MVP.

## 15. Security & Privacy
- Menerapkan Least Privilege melalui RBAC dan Laravel Policies.
- Super Admin tidak memperoleh akses klinis atau finansial secara otomatis.
- IT Administrator tidak memiliki akses klinis atau finansial.
- Nurse hanya dapat mengakses RME pada Encounter aktif yang ditugaskan.
- Pharmacist hanya dapat mengakses resep sesuai kebutuhan dispensing.
- Akses baca RME dan perubahan data sensitif dicatat dalam Audit Log.
- Log teknis dipisahkan dari audit log klinis.
- Permintaan akses tidak sah ditolak dengan HTTP 403.

## 16. Unresolved Decisions
- **Otorisasi Void/Refund:** Role yang berwenang mengajukan, menyetujui, dan mengeksekusi Void/Refund belum ditetapkan.
- **Koreksi Stok DISPENSED:** Prosedur dan otorisasi koreksi stok setelah dispensing belum ditetapkan.
- **Archiving Audit Log:** Mekanisme retensi dan penyimpanan jangka panjang belum ditetapkan.
- **SOP Refund Keuangan:** Prosedur pengembalian dana belum ditetapkan.
- **NO_SHOW Policy:** Kriteria, konsekuensi, dan kebijakan penjadwalan ulang belum ditetapkan.