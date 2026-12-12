# API DESIGN

**Project:** MediCore SIMRS  
**Document:** API Design  
**Version:** 0.7
**Status:** Approved  
**API Style:** REST  
**API Version:** v1  
**Backend:** Laravel 13  
**Frontend:** React + Inertia JSX  
**Authentication:** Laravel Authentication  
**Timezone:** Asia/Jakarta  
**Currency:** IDR

---

## 1. Tujuan Dokumen

Dokumen ini mendefinisikan standar dan kontrak REST API MediCore SIMRS MVP.

API digunakan untuk menghubungkan antarmuka pengguna dengan backend serta mengatur komunikasi antarfitur yang memerlukan endpoint HTTP.

Dokumen mencakup:
- API conventions.
- Authentication dan authorization.
- Endpoint berdasarkan modul.
- Request dan response format.
- Validation dan error handling.
- Pagination dan filtering.
- Audit dan keamanan API.
- Mock integration endpoints.

Dokumen ini merupakan spesifikasi desain dan bukan implementasi controller atau route Laravel.

## 2. API Design Principles

1. **RESTful:** Endpoint menggunakan resource-oriented naming.
2. **Versioned:** Seluruh API berada di bawah prefix `/api/v1`.
3. **Consistent Response:** Format response mengikuti standar yang sama.
4. **Secure by Default:** Endpoint memerlukan autentikasi kecuali dinyatakan sebagai public.
5. **Role-Based Authorization:** Akses mengikuti RBAC dan Policies dari M0.
6. **Validation:** Seluruh input divalidasi backend.
7. **Auditability:** Aktivitas penting dicatat.
8. **Modular Ownership:** Setiap modul bertanggung jawab atas resource miliknya.
9. **No Direct Cross-Module Database Access:** Komunikasi internal mengikuti kontrak modul.
10. **Synthetic Data:** MVP hanya menggunakan data simulasi.

## 3. Base URL dan Versioning

Base path:

`/api/v1`

Contoh:

- `/api/v1/patients`
- `/api/v1/appointments`
- `/api/v1/registrations`
- `/api/v1/encounters`

API versioning menggunakan URL prefix. Perubahan yang tidak kompatibel dengan kontrak v1 harus dipertimbangkan sebagai versi API baru.

## 4. HTTP Methods

| Method | Usage |
|---|---|
| GET | Mengambil data |
| POST | Membuat resource atau menjalankan command |
| PUT | Mengganti representasi resource |
| PATCH | Memperbarui sebagian data atau status |
| DELETE | Menghapus resource apabila diizinkan kebijakan |

Penghapusan data transaksi klinis dan keuangan tidak boleh dilakukan hanya dengan menggunakan DELETE biasa.

Operasi pembatalan, finalisasi, pembayaran, dispensing, dan refund menggunakan endpoint command yang eksplisit.

## 5. Standard Response Format

### 5.1 Success Response

Contoh:

```json
{
  "success": true,
  "message": "Data pasien berhasil diambil.",
  "data": {
    "id": 1,
    "medical_record_number": "RM-000001",
    "full_name": "Pasien Demo"
  },
  "meta": null
}
```

### 5.2 Collection Response

```json
{
  "success": true,
  "message": "Data berhasil diambil.",
  "data": [],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 100,
    "last_page": 5
  }
}
```

### 5.3 Error Response

```json
{
  "success": false,
  "message": "Validasi gagal.",
  "errors": {
    "full_name": [
      "Nama pasien wajib diisi."
    ]
  },
  "meta": null
}
```

### 5.4 Response Rules

- `success` menunjukkan keberhasilan operasi.
- `message` memberikan informasi singkat.
- `data` berisi hasil operasi.
- `errors` berisi detail kesalahan validasi jika tersedia.
- `meta` berisi metadata tambahan seperti pagination.

Struktur final harus konsisten antara seluruh modul.

## 6. HTTP Status Codes

| Status | Meaning | Usage |
|---|---|---|
| 200 | OK | Request berhasil |
| 201 | Created | Resource berhasil dibuat |
| 204 | No Content | Operasi berhasil tanpa response body |
| 400 | Bad Request | Request tidak valid |
| 401 | Unauthorized | Belum terautentikasi |
| 403 | Forbidden | Tidak memiliki hak akses |
| 404 | Not Found | Resource tidak ditemukan |
| 409 | Conflict | Konflik status atau transaksi |
| 422 | Unprocessable Entity | Validasi gagal |
| 429 | Too Many Requests | Rate limit |
| 500 | Internal Server Error | Kesalahan internal |

## 7. Authentication & Authorization

### 7.1 Authentication

API dan aplikasi web React + Inertia.js menggunakan **Laravel Session-based Authentication** dengan cookie session dan perlindungan CSRF (keputusan user 12 Desember 2026).

Ketentuan:
- Endpoint operasional memerlukan autentikasi session yang valid.
- Password tidak pernah dikirim kembali dalam response.
- Logout harus mengakhiri sesi autentikasi dan meregenerasi token sesi.
- Endpoint login dan logout mengikuti mekanisme autentikasi sesi Laravel + Inertia.

### 7.2 Authorization

Authorization menggunakan:
- Roles.
- Permissions.
- Laravel Policies.
- Application-level authorization.

Tujuh role mengikuti M0:
- Super Admin.
- IT Administrator.
- Registration Staff.
- Doctor.
- Nurse.
- Pharmacist.
- Cashier.

Tidak boleh ada pemberian hak akses klinis atau finansial secara otomatis kepada Super Admin maupun IT Administrator.

### 7.3 Resource-Level Authorization

Setiap endpoint harus memeriksa:
1. Apakah pengguna sudah terautentikasi?
2. Apakah pengguna memiliki permission?
3. Apakah pengguna boleh mengakses resource tersebut?
4. Apakah status resource memungkinkan operasi?
5. Apakah operasi membutuhkan alasan atau otorisasi tambahan?

Pembatasan data Nurse terhadap Encounter aktif yang ditugaskan dan pembatasan akses Pharmacist terhadap resep terkait dispensing tetap mengikuti M0.

## 8. API Endpoint Design

Endpoint berikut merupakan rancangan awal. Permission final harus mengacu pada matriks RBAC M0.

### 8.1 Identity & Access

| Method | Endpoint | Description |
|---|---|---|
| GET | `/users` | Daftar pengguna |
| POST | `/users` | Membuat pengguna |
| GET | `/users/{id}` | Detail pengguna |
| PATCH | `/users/{id}` | Memperbarui pengguna |
| PATCH | `/users/{id}/status` | Mengubah status pengguna |
| GET | `/roles` | Daftar role |
| GET | `/permissions` | Daftar permission |
| GET | `/me` | Informasi pengguna login |

Pembuatan dan perubahan role atau permission hanya dapat dilakukan sesuai kewenangan yang ditetapkan M0.

### 8.2 Patient Management

| Method | Endpoint | Description |
|---|---|---|
| GET | `/patients` | Daftar pasien |
| POST | `/patients` | Registrasi pasien baru |
| GET | `/patients/{id}` | Detail pasien |
| PATCH | `/patients/{id}` | Memperbarui data pasien |
| GET | `/patients/{id}/appointments` | Riwayat appointment |
| GET | `/patients/{id}/encounters` | Riwayat encounter |

Query parameters:
- `search`
- `medical_record_number`
- `full_name`
- `page`
- `per_page`

Akses data pasien harus mengikuti pembatasan role dan konteks pelayanan.

### 8.3 Registration & Appointment

| Method | Endpoint | Description |
|---|---|---|
| GET | `/appointments` | Daftar appointment |
| POST | `/appointments` | Membuat appointment |
| GET | `/appointments/{id}` | Detail appointment |
| PATCH | `/appointments/{id}` | Memperbarui appointment |
| POST | `/appointments/{id}/confirm` | Konfirmasi appointment |
| POST | `/appointments/{id}/check-in` | Check-in appointment CONFIRMED (atomik membuat Registration, Queue WAITING, dan Encounter REGISTERED) |
| POST | `/appointments/{id}/cancel` | Membatalkan appointment |
| POST | `/appointments/{id}/mark-no-show` | Menandai NO_SHOW |
| GET | `/registrations` | Daftar registrasi |
| POST | `/registrations` | Membuat registrasi walk-in (atomik membuat Registration, Queue WAITING, dan Encounter REGISTERED) |
| GET | `/registrations/{id}` | Detail registrasi |

Aturan registrasi & check-in (`H-02`, `H-04`):
- `POST /appointments/{id}/check-in` (untuk pasien ber-appointment `CONFIRMED`) dan `POST /registrations` (untuk pasien walk-in tanpa appointment) masing-masing berjalan dalam satu DB transaction yang atomik: membuat `Registration`, men-generate nomor `Queue` (`WAITING`) secara concurrency-safe, serta membuat `Encounter` (`REGISTERED`) dengan penugasan opsional `doctor_id` dan `nurse_id`.
- Jika `appointment` tidak berstatus `CONFIRMED`, check-in ditolak dengan HTTP 409.
- Implementasi saat ini menyimpan `registration_status=REGISTERED` dan belum menyediakan transisi status registrasi lain sampai aturan lifecycle registrasi diselaraskan.
- Check-in hanya menerima appointment `CONFIRMED`; pengulangan check-in menghasilkan HTTP 409 dan tidak membuat registrasi, antrean, atau encounter duplikat.
- Appointment hanya dapat ditandai `NO_SHOW` melalui kebijakan yang belum disetujui; endpoint `mark-no-show` untuk appointment saat ini mengembalikan HTTP 403.

Master dokter, klinik/poli, dan jadwal:

| Method | Endpoint | Description |
|---|---|---|
| GET | `/clinics` | Daftar klinik |
| POST | `/clinics` | Membuat klinik |
| PATCH | `/clinics/{id}` | Memperbarui atau menonaktifkan klinik |
| GET | `/doctors` | Daftar dokter |
| POST | `/doctors` | Membuat profil dokter dari akun User |
| PATCH | `/doctors/{id}` | Memperbarui atau menonaktifkan profil dokter |
| GET | `/doctor-schedules` | Daftar jadwal dokter |
| POST | `/doctor-schedules` | Membuat jadwal |
| PATCH | `/doctor-schedules/{id}` | Memperbarui atau menonaktifkan jadwal |

Role yang berwenang mengakses endpoint master ini belum ditetapkan pada M0 (API-OD-011). Sampai diputuskan, endpoint tulis ditolak (deny by default).

### 8.4 Queue Management

| Method | Endpoint | Description |
|---|---|---|
| GET | `/queues` | Daftar antrean |
| GET | `/queues/{id}` | Detail antrean |
| POST | `/queues/{id}/call` | Memanggil antrean |
| POST | `/queues/{id}/serve` | Memulai pelayanan |
| POST | `/queues/{id}/skip` | Melewati antrean |
| POST | `/queues/{id}/mark-no-show` | Menandai NO_SHOW |
| POST | `/queues/{id}/complete` | Menyelesaikan antrean |
| POST | `/queues/{id}/reactivate` | Mengaktifkan kembali antrean |

Endpoint reaktivasi wajib memeriksa otorisasi dan menerima alasan tindakan.

`Registration Staff` dapat membaca dan mengelola antrean. Doctor dan Nurse hanya dapat membaca antrean dari Encounter aktif yang ditugaskan kepada mereka.

**Batas implementasi saat ini:** `mark-no-show` dan `reactivate` ditolak (HTTP 403) sampai kebijakan NO_SHOW dan otorisasi reaktivasi disetujui. Perubahan master clinics/doctors/schedules belum diekspos karena role otorisasi master masih unresolved (API-OD-011).

### 8.5 Clinical / Encounter

| Method | Endpoint | Description |
|---|---|---|
| GET | `/encounters` | Daftar encounter |
| PATCH | `/encounters/{id}/assignment` | Menugaskan dokter dan Nurse (Registration Staff) |
| GET | `/encounters/{id}` | Detail encounter |
| POST | `/encounters/{id}/examine` | Memulai pemeriksaan (`REGISTERED → EXAMINING`) |
| POST | `/encounters/{id}/diagnose` | Memfinalisasi diagnosis (`EXAMINING → DIAGNOSED`) |
| POST | `/encounters/{id}/complete` | Menyelesaikan encounter (`DIAGNOSED → COMPLETED`) |
| GET | `/encounters/{id}/vital-signs` | Daftar tanda vital |
| POST | `/encounters/{id}/vital-signs` | Mencatat tanda vital |
| GET | `/encounters/{id}/nursing-notes` | Daftar catatan keperawatan |
| POST | `/encounters/{id}/nursing-notes` | Mencatat catatan keperawatan & keluhan awal (Nurse yang ditugaskan) |
| GET | `/encounters/{id}/diagnoses` | Daftar diagnosis |
| POST | `/encounters/{id}/diagnoses` | Menambahkan diagnosis |
| GET | `/encounters/{id}/procedures` | Daftar tindakan medis |
| POST | `/encounters/{id}/procedures` | Menambahkan tindakan (Doctor yang ditugaskan) |
| GET | `/encounters/{id}/medical-note` | Detail catatan klinis |
| PUT | `/encounters/{id}/medical-note` | Membuat atau memperbarui catatan klinis |

Catatan: Encounter tidak dibuat melalui endpoint terpisah, melainkan otomatis terbentuk dalam transaksi atomik pada `POST /appointments/{id}/check-in` atau `POST /registrations` (`H-02`). Perubahan status Encounter hanya dilakukan melalui command endpoint `/examine`, `/diagnose`, dan `/complete` (`H-01`); transisi yang tidak valid ditolak dengan HTTP 409.

Perubahan catatan klinis harus mengikuti kebijakan koreksi, akses, dan audit yang disepakati.

Aturan penugasan:
- Hanya Registration Staff, saat registrasi/check-in atau sebelum Encounter `COMPLETED`; Encounter yang `COMPLETED` ditolak dengan HTTP 409.
- Payload `doctor_id` merujuk pada profil dokter aktif (`doctors.id`, dengan akun User aktif ber-role Doctor) dan `nurse_id` merujuk pada pengguna aktif (`users.id`) ber-role Nurse (HTTP 422 jika tidak valid).
- Response `GET /encounters` dan `GET /encounters/{id}` untuk Registration Staff hanya mengembalikan ringkasan administratif/penugasan dan tidak memuat isi klinis (tanda vital, catatan keperawatan, diagnosis, tindakan, catatan klinis, resep).
- Perubahan penugasan diaudit.

Aturan catatan keperawatan (`H-07`):
- `POST /encounters/{id}/nursing-notes` hanya dapat diakses oleh Nurse yang ditugaskan (`nurse_id`) pada Encounter aktif (belum `COMPLETED`); selain itu HTTP 403/409.
- `GET /encounters/{id}/nursing-notes` dapat diakses oleh Nurse yang ditugaskan pada Encounter aktif atau Doctor yang ditugaskan, dan wajib diaudit sebagai akses baca RME.

Aturan tindakan medis:
- `procedure_code` (ICD-9-CM), `procedure_name`, dan `performed_at` wajib; data tidak valid ditolak dengan HTTP 422.
- Penulisan hanya oleh Doctor pada Encounter yang menjadi tanggung jawabnya.
- Akses baca dan perubahan diaudit.

Aturan diagnosis (FR-005):
- `diagnosis_code` menggunakan ICD-10.
- `POST /encounters/{id}/diagnose` (transisi `EXAMINING → DIAGNOSED`) ditolak dengan HTTP 422 jika ada diagnosis tanpa kode ICD-10 yang valid.
- Diagnosis yang ditambahkan atau diubah setelah Encounter berstatus `DIAGNOSED` wajib memiliki kode ICD-10.

Setiap endpoint GET yang mengembalikan isi RME (detail dan riwayat encounter klinis, tanda vital, catatan keperawatan, diagnosis, tindakan medis, catatan klinis, resep) wajib menghasilkan audit event akses baca.

### 8.6 Prescription & Pharmacy

| Method | Endpoint | Description |
|---|---|---|
| GET | `/medications` | Daftar obat |
| POST | `/medications` | Membuat master obat (termasuk `unit_price`) |
| GET | `/medications/{id}` | Detail obat |
| PATCH | `/medications/{id}` | Memperbarui data master obat, harga satuan, atau status aktif (Pharmacist) |
| GET | `/inventory/stocks` | Daftar stok (termasuk `minimum_stock` dan indikator stok rendah) |
| POST | `/inventory/stock-in` | Mencatat penerimaan/penambahan stok obat (`STOCK_IN`, Pharmacist) |
| GET | `/inventory/stock-movements` | Riwayat pergerakan stok |
| GET | `/prescriptions` | Daftar resep yang dapat diakses (opsional filter `encounter_id`, `status`, `page`, `per_page`) |
| POST | `/encounters/{id}/prescriptions` | Membuat resep |
| GET | `/prescriptions/{id}` | Detail resep |
| PATCH | `/prescriptions/{id}` | Memperbarui resep draft |
| POST | `/prescriptions/{id}/finalize` | Finalisasi resep |
| POST | `/prescriptions/{id}/cancel` | Membatalkan resep FINALIZED sebelum DISPENSED (wajib `reason`) |
| POST | `/prescriptions/{id}/dispense` | Menyerahkan resep |

Aturan:
- Resep FINALIZED dapat dibatalkan sebelum DISPENSED dengan wajib menyertakan alasan (`cancellation_reason`), mencatat aktor/waktu, serta mempertahankan histori (`M-02`).
- Resep DISPENSED tidak dapat dihapus.
- Proses dispensing harus menjaga konsistensi antara status resep dan transaksi stok serta menolak jika stok tidak mencukupi (HTTP 409 / 422).
- `POST /inventory/stock-in` hanya menambah stok baru (`STOCK_IN`) dan mencatat histori di `stock_movements`; koreksi stok setelah `DISPENSED` masih menunggu keputusan bisnis M0.
- Dokter hanya dapat membuat dan mengubah resep pada Encounter aktif yang ditugaskan kepadanya; resep hanya dapat diubah saat `DRAFT`.
- Pembuatan resep menerima `notes` opsional dan `items` wajib (1–100 item); setiap item berisi `medication_id`, `quantity` positif maksimal dua angka desimal, serta instruksi, frekuensi, durasi, dan catatan opsional.
- Pembuatan menghasilkan `DRAFT`; finalisasi merupakan aksi terpisah dan hanya diizinkan jika resep memiliki item obat aktif.
- Pharmacist hanya dapat membaca resep `FINALIZED` atau `DISPENSED` yang relevan untuk dispensing. Dispensing mengunci saldo per obat, mencatat `DISPENSE`, mengurangi stok, dan mengubah status resep dalam satu transaksi; kekurangan stok menggagalkan seluruh transaksi dengan HTTP 409.
- Pembatalan `FINALIZED` dilakukan oleh dokter pembuat resep dan wajib menyertakan `reason`; resep serta item dipertahankan dengan status `CANCELLED`.

### 8.7 Billing & Payment

| Method | Endpoint | Description |
|---|---|---|
| GET | `/invoices` | Daftar invoice |
| POST | `/invoices` | Membuat invoice (`DRAFT`) berdasarkan layanan & tarif master |
| GET | `/invoices/{id}` | Detail invoice |
| POST | `/invoices/{id}/issue` | Menerbitkan invoice (`DRAFT → ISSUED`) |
| POST | `/invoices/{id}/void` | Membatalkan invoice belum dibayar (`ISSUED → VOIDED`, deny by default sampai otorisasi M0 ditetapkan) |
| GET | `/invoices/{id}/payments` | Riwayat pembayaran |
| POST | `/invoices/{id}/payments` | Membuat pembayaran |
| GET | `/payments/{id}` | Detail pembayaran |
| GET | `/payments/{id}/receipt` | Mengunduh / mencetak kuitansi PDF (FR-011; hanya Payment `SUCCESS`) |
| GET | `/payments/{id}/refunds` | Riwayat refund |
| POST | `/payments/{id}/refunds` | Mengajukan atau memproses refund (deny by default sampai otorisasi M0 ditetapkan) |
| GET | `/service-tariffs` | Daftar master tarif tindakan ICD-9-CM |
| POST | `/service-tariffs` | Membuat master tarif tindakan (deny by default sampai OD-03 ditetapkan) |
| PATCH | `/service-tariffs/{id}` | Memperbarui atau menonaktifkan tarif tindakan (deny by default sampai OD-03 ditetapkan) |

Ketentuan:
- Pembayaran harus merujuk pada invoice.
- `POST /invoices/{id}/payments` wajib menyertakan header `Idempotency-Key`; tanpa header ditolak dengan HTTP 422.
- Key dan payload yang sama mengembalikan hasil sebelumnya tanpa Payment baru; key yang sama dengan payload berbeda ditolak dengan HTTP 409.
- Hanya Full Payment: `amount` harus sama dengan total tagihan, selain itu HTTP 422.
- Permintaan baru untuk Invoice yang tidak berstatus ISSUED (termasuk sudah PAID) ditolak dengan HTTP 409; maksimal satu Payment SUCCESS per Invoice.
- Riwayat Payment dipertahankan.
- Refund harus merujuk pada payment berhasil.
- Refund tidak menghapus payment asal.
- Endpoint refund harus memeriksa otorisasi.
- Perbedaan antara pengajuan dan persetujuan refund belum ditetapkan dan tidak boleh diasumsikan.
- Kebijakan Void/Refund masih menunggu keputusan bisnis M0.

### 8.8 Audit & Logging

| Method | Endpoint | Description |
|---|---|---|
| GET | `/audit-logs` | Daftar audit log |
| GET | `/audit-logs/{id}` | Detail audit log |
| GET | `/integration-logs` | Daftar log integrasi |
| GET | `/integration-logs/{id}` | Detail log integrasi |

Audit log tidak menyediakan endpoint edit atau delete umum.

Akses audit log mengikuti kebijakan otorisasi yang masih perlu diselesaikan.

### 8.9 Integration

| Method | Endpoint | Description |
|---|---|---|
| POST | `/integrations/bpjs/eligibility-check` | Simulasi pengecekan kepesertaan (FR-014) |
| POST | `/integrations/satusehat/patient-sync` | Simulasi sinkronisasi pasien |
| POST | `/integrations/satusehat/encounter-sync` | Simulasi pengiriman data klinis Encounter/Diagnosis ke mock SATUSEHAT (FR-015) |
| POST | `/integration-logs/{id}/retry` | Mengulangi pengiriman integrasi yang gagal dengan `correlation_id` sama (AC-015) |

Ketentuan:
- Daftar dan detail log integrasi diakses melalui `GET /integration-logs` dan `GET /integration-logs/{id}` pada §8.8 (tidak diduplikasi pada path lain).
- Seluruh endpoint menggunakan mock adapter.
- Tidak melakukan komunikasi ke sistem produksi.
- Request dan response dicatat secara aman.
- Setiap permintaan memiliki `correlation_id` yang dikembalikan pada `meta` dan dicatat di log integrasi beserta `attempt_number`.
- Credential dan data sensitif tidak boleh disimpan dalam log.
- Detail kontrak payload mock ditentukan dalam dokumen desain ini dan `MODULE_DESIGN.md` (dokumen `INTEGRATION_DESIGN.md` terpisah bersifat opsional/direncanakan).

### 8.10 Reporting, Dashboard & Global Search

| Method | Endpoint | Description |
|---|---|---|
| GET | `/dashboard/summary` | Ringkasan dashboard |
| GET | `/search` | Pencarian global pasien/registrasi/kunjungan sesuai hak akses (FR-020, AC-020) |
| GET | `/reports/registrations` | Laporan registrasi |
| GET | `/reports/appointments` | Laporan appointment |
| GET | `/reports/encounters` | Laporan encounter |
| GET | `/reports/revenue` | Laporan pendapatan |
| GET | `/reports/pharmacy` | Laporan farmasi |

Ketentuan:
- Reporting membaca data melalui query contract modul pemilik data.
- Reporting tidak mengubah data transaksi.
- Semua laporan harus mengikuti authorization.
- Tidak ada reporting database terpisah pada MVP.

## 9. Query Parameters

### 9.1 Pagination

Parameter standar:

| Parameter | Default | Description |
|---|---|---|
| page | 1 | Halaman |
| per_page | 20 | Jumlah data |
| sort_by | created_at | Kolom pengurutan |
| sort_direction | desc | Arah pengurutan |

Backend harus membatasi nilai maksimum `per_page`.

### 9.2 Filtering

Filter yang dapat digunakan sesuai resource:
- `search`
- `status`
- `date_from`
- `date_to`
- `clinic_id`
- `patient_id`
- `doctor_id`

Backend hanya menerima kolom filter dan sort yang diizinkan.

### 9.3 Date and Time

- Format tanggal: `YYYY-MM-DD`.
- Format timestamp: ISO 8601.
- Timezone aplikasi: Asia/Jakarta.
- Timestamp harus konsisten ketika disimpan dan ditampilkan.

## 10. Validation Rules

Validasi dilakukan di backend.

Contoh:

| Resource | Field | Validation |
|---|---|---|
| Patient | full_name | Required |
| Patient | medical_record_number | Required, unique |
| Appointment | patient_id | Must exist |
| Appointment | appointment_date | Valid date |
| Registration | patient_id | Must exist |
| Queue | status | Allowed transition |
| Encounter | registration_id | Must be valid |
| Vital Signs | values | At least one measurement; supplied values are non-negative numeric values with up to two decimal places |
| Nursing Note | nursing_note | Required; `chief_complaint` is optional |
| Diagnosis | diagnosis_name | Required |
| Diagnosis | diagnosis_code | Kode ICD-10 valid; wajib saat dan setelah Encounter DIAGNOSED |
| Medical Procedure | procedure_code | Required, kode ICD-9-CM valid |
| Prescription Item | quantity | Greater than zero |
| Payment | amount | Positive integer, sama dengan total tagihan |
| Refund | amount | Positive and within refundable amount |

Validasi status tidak hanya memeriksa nilai yang diperbolehkan, tetapi juga transisi status yang sah.

## 11. Business State Transition

API tidak boleh mengizinkan perubahan status secara bebas.

| Resource | Transition Rule |
|---|---|
| Appointment | Mengikuti lifecycle M0 |
| Queue | WAITING → CALLED → SERVED → COMPLETED, dengan SKIPPED dan NO_SHOW sesuai aturan |
| Encounter | REGISTERED → EXAMINING (`/examine`) → DIAGNOSED (`/diagnose`) → COMPLETED (`/complete`) |
| Prescription | DRAFT → FINALIZED → DISPENSED |
| Prescription Cancellation | FINALIZED → CANCELLED sebelum DISPENSED |
| Invoice | DRAFT → ISSUED (`/issue`) → PAID; ISSUED → VOIDED (`/void`) |
| Payment | PENDING → SUCCESS atau FAILED |
| Refund | Transaksi terpisah dari Payment |

Transisi yang tidak valid harus ditolak dan menghasilkan HTTP 409 atau 422 sesuai jenis kesalahan.

## 12. Audit Requirements

Operasi berikut harus menghasilkan audit event:
- Pembuatan dan perubahan data pasien.
- Pembuatan dan perubahan appointment.
- Registrasi pasien.
- Perubahan status antrean.
- Perubahan encounter.
- Pencatatan diagnosis, tindakan medis, dan catatan klinis.
- Finalisasi, pembatalan, dan dispensing resep.
- Perubahan stok.
- Pembuatan invoice.
- Pembayaran.
- Refund.
- Perubahan hak akses pengguna.
- Akses baca RME.

Cakupan audit ini tidak menetapkan siapa yang boleh membaca atau meninjau Clinical Audit Log; hal tersebut tetap open decision.

Audit event minimal mencatat:
- User.
- Action.
- Module.
- Entity.
- Timestamp.
- Perubahan data yang relevan jika diperlukan.

Audit harus menghindari penyimpanan password, token, dan credential.

## 13. Error Handling

Kesalahan API harus menggunakan response format yang konsisten.

Kategori:
- Authentication error.
- Authorization error.
- Validation error.
- Resource not found.
- Business rule violation.
- Transaction conflict.
- Integration failure.
- Internal server error.

Pesan untuk pengguna tidak boleh menampilkan:
- SQL query internal.
- Stack trace.
- Password.
- API key.
- Token.
- Credential.
- Detail konfigurasi server.

Kesalahan teknis dapat dicatat dalam log internal yang aman.

## 14. API Security

1. Semua endpoint operasional memerlukan autentikasi.
2. Authorization diperiksa di backend.
3. Input divalidasi dan disanitasi sesuai kebutuhan.
4. Mass assignment harus dibatasi.
5. Rate limiting diterapkan pada endpoint yang sesuai.
6. Endpoint sensitif harus dilindungi dari akses tanpa izin.
7. Data klinis dan finansial tidak boleh dikirim kepada role yang tidak berwenang.
8. Penggunaan HTTPS wajib untuk deployment.
9. API tidak boleh mengekspos data pasien nyata karena MVP menggunakan data sintetis.
10. Log tidak boleh menyimpan credential.
11. Perubahan status transaksi harus memeriksa status sebelumnya.
12. Operasi finansial dan stok harus memperhatikan concurrency dan atomic transaction.

## 15. Open Decisions

| ID | Item | Status | Notes |
|---|---|---|---|
| API-OD-001 | Session-based atau token-based authentication | Closed | Session-based authentication (Laravel session + CSRF untuk React/Inertia, keputusan user 12 Desember 2026) |
| API-OD-002 | Format final response envelope | Proposed | Perlu persetujuan |
| API-OD-004 | Refund request dan approval flow + Void authority | Open | Mengikuti keputusan M0 |
| API-OD-005 | Detail payload mock BPJS | Open | Perlu penyelarasan payload mock |
| API-OD-006 | Detail payload mock SATUSEHAT | Open | Perlu penyelarasan payload mock |
| API-OD-007 | Batas maksimum pagination | Open | Ditentukan sebelum implementasi |
| API-OD-008 | Kebijakan akses audit log | Open | Mengikuti keputusan M0 |
| API-OD-010 | API untuk koreksi catatan klinis & koreksi stok pasca-DISPENSED | Open | Menunggu kebijakan klinis & M0 |
| API-OD-011 | Permission master dokter, klinik, jadwal, tarif, dashboard, dan laporan | Open | Tidak ada pada matriks M0 (`OD-03`) |
| API-OD-012 | Kebijakan `NO_SHOW`, reaktivasi Queue `SKIPPED`, dan makna "Assigned Billing/Payment" Cashier | Open | Mengikuti `M1_REVIEW_REPORT.md` §5 |

Daftar terpadu Open Decisions M0 dan M1 mengacu pada `M1_REVIEW_REPORT.md` §5.

## 16. Architecture Decision Records

### ADR-API-001 — REST API Versioning

**Status:** Approved (12 Desember 2026)

API menggunakan REST dengan prefix `/api/v1`.

### ADR-API-002 — Standard Response Envelope

**Status:** Approved (12 Desember 2026)

Response API menggunakan struktur standar `success`, `message`, `data`, `errors`, dan `meta`.

### ADR-API-003 — Backend Authorization

**Status:** Approved (12 Desember 2026)

Otorisasi selalu dilakukan di backend menggunakan RBAC dan Policies. Frontend hanya menyesuaikan tampilan berdasarkan hak akses dan bukan menjadi sumber keputusan otorisasi.

### ADR-API-004 — Module Ownership

**Status:** Approved (12 Desember 2026)

Setiap modul bertanggung jawab terhadap endpoint dan operasi bisnis miliknya. Komunikasi internal mengikuti Application Services dan internal interfaces.

---

## 17. Document Approval

| Reviewer | Status | Date | Notes |
|---|---|---|---|
| Product Owner | Approved | 2026-12-12 | Disetujui oleh Project Owner |
| System Designer | Approved | 2026-12-12 | Selaras lintas dokumen M1 |
| Technical Reviewer | Approved | 2026-12-12 | Siap sebagai acuan kontrak API M1 |

**Final Status:** Approved

Dokumen ini menjadi spesifikasi API M1; implementasi route dan controller dilanjutkan bertahap atas instruksi Project Owner, tanpa mengaktifkan keputusan bisnis yang masih terbuka.

## 18. Change Log

| Version | Date | Changes |
|---|---|---|
| 0.1 | 2026-12-12 | Initial API design draft |
| 0.2 | 2026-12-12 | Koreksi Group 1 (C-03, C-04, C-05, H-05, H-06); API-OD-003 dan 009 dihapus berdasarkan PRD |
| 0.3 | 2026-12-12 | Endpoint master klinik, dokter, dan jadwal (C-06) |
| 0.4 | 2026-12-12 | Endpoint tindakan medis (C-07) |
| 0.5 | 2026-12-12 | Endpoint penugasan Encounter (C-02) |
| 0.6 | 2026-12-12 | Command endpoint Encounter & Invoice (H-01), alur check-in atomik (H-02), endpoint `nursing-notes` (H-07), `service-tariffs` (H-08), receipt PDF, global search, SATUSEHAT encounter-sync & retry (H-09), `PATCH /medications/{id}` & `stock-in` (M-01), hapus duplikat log (L-02), tetapkan session auth (OD-01), dan persetujuan status menjadi Approved |
| 0.7 | 2026-12-12 | Catat aturan validasi pengukuran vital dan status otorisasi implementasi bertahap |