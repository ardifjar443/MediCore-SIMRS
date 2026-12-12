# DATABASE DESIGN

**Project:** MediCore SIMRS  
**Document:** Database Design  
**Version:** 0.6  
**Status:** Approved  
**Database Engine:** MySQL  
**Timezone:** Asia/Jakarta  
**Currency:** IDR  
**Data Environment:** Synthetic / Demo Data Only

---

## 1. Tujuan Dokumen

Dokumen ini mendefinisikan rancangan struktur database untuk MediCore SIMRS MVP. Rancangan mencakup entitas, atribut utama, relasi, constraint, indexing, serta aturan integritas data dan transaksi.

Database dirancang untuk mendukung pelayanan rawat jalan pada satu fasilitas rumah sakit umum.

Dokumen ini menjadi acuan untuk tahap implementasi database setelah keseluruhan M1 disetujui.

### 1.1 Ruang Lingkup

Termasuk:
- Manajemen pengguna dan hak akses.
- Data pasien.
- Appointment dan registrasi rawat jalan.
- Antrean pasien.
- Encounter dan dokumentasi klinis.
- Diagnosis.
- Resep dan farmasi.
- Tagihan, pembayaran, dan refund.
- Audit log.
- Integrasi mock BPJS dan SATUSEHAT.
- Kebutuhan data reporting dan dashboard.

Tidak termasuk:
- Rawat inap.
- Operasi dan tindakan kompleks.
- Laboratorium dan radiologi.
- Akuntansi rumah sakit secara menyeluruh.
- Integrasi produksi BPJS dan SATUSEHAT.
- Penggunaan data pasien nyata.

---

## 2. Prinsip Desain Database

Database mengikuti prinsip berikut:

1. **Relational Database:** MySQL sebagai penyimpanan utama.
2. **Module Ownership:** Setiap modul memiliki tanggung jawab terhadap data yang dikelolanya.
3. **Referential Integrity:** Relasi antarentitas menggunakan primary key dan foreign key.
4. **Data Consistency:** Perubahan transaksi harus menjaga konsistensi data.
5. **Auditability:** Aktivitas penting dapat ditelusuri melalui audit log.
6. **Historical Preservation:** Data transaksi dan riwayat penting tidak dihapus hanya untuk mengoreksi kesalahan.
7. **Least Privilege:** Akses data mengikuti RBAC dan Policies.
8. **Synthetic Data:** Seluruh data pasien dan transaksi untuk MVP merupakan data simulasi.
9. **No Premature Optimization:** Index dan optimasi mengikuti pola query yang benar-benar dibutuhkan.
10. **Single Database:** MVP menggunakan satu database MySQL tanpa database reporting terpisah.

### 2.1 Konvensi Penamaan

| Elemen | Konvensi | Contoh |
|---|---|---|
| Table | snake_case, plural | patients |
| Column | snake_case | medical_record_number |
| Primary Key | id | id |
| Foreign Key | nama_referensi_id | patient_id |
| Timestamp | created_at, updated_at | created_at |
| Boolean | is_ / has_ | is_active |
| Status | status | appointment status |
| Amount | integer IDR | total_amount |

Nama tabel, kolom, dan atribut menggunakan bahasa Inggris.

---

## 3. Arsitektur Entitas

Database dikelompokkan berdasarkan kepemilikan modul.

| Modul | Entitas Utama |
|---|---|
| Identity & Access | users, roles, permissions, role_user, permission_role |
| Patient Management | patients |
| Registration & Appointment | appointments, registrations, clinics, doctors, doctor_schedules |
| Queue Management | queues |
| Clinical / Encounter | encounters, vital_signs, nursing_notes, diagnoses, medical_procedures, medical_notes |
| Prescription & Pharmacy | medications, prescriptions, prescription_items, inventory_stocks, stock_movements |
| Billing & Payment | invoices, invoice_items, service_tariffs, payments, refunds |
| Audit & Logging | audit_logs |
| Integration | integration_logs |
| Reporting & Dashboard | Menggunakan query contract dari modul pemilik data |

Catatan:
- Tabel di atas merupakan rancangan awal entitas MVP.
- Tabel pendukung dapat ditambahkan jika diperlukan untuk memenuhi kebutuhan yang sudah disetujui.
- Reporting tidak memiliki kepemilikan data transaksi.
- Tidak ada database reporting terpisah pada MVP.

---

## 4. Entity Relationship Diagram

ERD berikut menggambarkan relasi utama antartabel. Detail atribut dan constraint dijelaskan pada bagian selanjutnya.

```mermaid
erDiagram
    USERS ||--o| DOCTORS : has_profile
    DOCTORS ||--o{ DOCTOR_SCHEDULES : has
    CLINICS ||--o{ DOCTOR_SCHEDULES : hosts
    CLINICS ||--o{ APPOINTMENTS : receives
    CLINICS ||--o{ REGISTRATIONS : receives
    CLINICS ||--o{ QUEUES : groups
    DOCTORS ||--o{ APPOINTMENTS : scheduled_for
    DOCTORS ||--o{ REGISTRATIONS : assigned_to
    DOCTORS ||--o{ ENCOUNTERS : examines
    USERS ||--o{ APPOINTMENTS : creates
    USERS ||--o{ REGISTRATIONS : processes
    USERS ||--o{ QUEUES : manages
    USERS ||--o{ ENCOUNTERS : assigned_nurse
    USERS ||--o{ PRESCRIPTIONS : creates
    USERS ||--o{ PAYMENTS : processes

    ROLES ||--o{ ROLE_USER : assigned
    USERS ||--o{ ROLE_USER : has
    ROLES ||--o{ PERMISSION_ROLE : grants
    PERMISSIONS ||--o{ PERMISSION_ROLE : assigned

    PATIENTS ||--o{ APPOINTMENTS : books
    PATIENTS ||--o{ REGISTRATIONS : registers
    PATIENTS ||--o{ ENCOUNTERS : visits

    APPOINTMENTS o|--o| REGISTRATIONS : converted_to
    REGISTRATIONS ||--o| QUEUES : generates
    REGISTRATIONS ||--o| ENCOUNTERS : creates

    ENCOUNTERS ||--o{ VITAL_SIGNS : records
    ENCOUNTERS ||--o{ NURSING_NOTES : documents_nursing
    ENCOUNTERS ||--o{ DIAGNOSES : contains
    ENCOUNTERS ||--o{ MEDICAL_PROCEDURES : includes
    ENCOUNTERS ||--o| MEDICAL_NOTES : documents
    ENCOUNTERS ||--o{ PRESCRIPTIONS : produces

    MEDICATIONS ||--o{ PRESCRIPTION_ITEMS : prescribed
    PRESCRIPTIONS ||--|{ PRESCRIPTION_ITEMS : contains
    MEDICATIONS ||--o| INVENTORY_STOCKS : stocked
    MEDICATIONS ||--o{ STOCK_MOVEMENTS : movement

    REGISTRATIONS ||--o| INVOICES : billed
    INVOICES ||--|{ INVOICE_ITEMS : contains
    INVOICES ||--o{ PAYMENTS : paid_by
    PAYMENTS ||--o{ REFUNDS : refunded_by

    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ INTEGRATION_LOGS : triggers
```

Catatan ERD:
- Hubungan optional dan mandatory akan ditegaskan melalui constraint pada implementasi.
- `appointment_id` pada registrasi dapat bernilai NULL apabila pasien datang tanpa appointment.
- Refund merupakan transaksi tersendiri yang merujuk ke Payment.
- Diagram ini merupakan logical ERD, bukan migration atau SQL siap eksekusi.

---

## 5. Database Table Design

### 5.1 Identity & Access

#### 5.1.1 users

Menyimpan akun pengguna aplikasi.

| Column | Type (Logical) | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | User identifier |
| name | VARCHAR(150) | NOT NULL | Nama pengguna |
| email | VARCHAR(150) | UNIQUE, NOT NULL | Email login |
| password | VARCHAR | NOT NULL | Password hash |
| is_active | BOOLEAN | NOT NULL | Status akun |
| email_verified_at | TIMESTAMP | NULL | Waktu verifikasi |
| last_login_at | TIMESTAMP | NULL | Login terakhir |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

#### 5.1.2 roles

Menyimpan tujuh role yang disepakati pada M0.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Role identifier |
| name | VARCHAR(100) | UNIQUE, NOT NULL | Nama role |
| description | VARCHAR(255) | NULL | Deskripsi |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Role awal:
- Super Admin
- IT Administrator
- Registration Staff
- Doctor
- Nurse
- Pharmacist
- Cashier

#### 5.1.3 permissions

Menyimpan daftar permission aplikasi.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Permission identifier |
| resource | VARCHAR(100) | NOT NULL | Resource |
| action | VARCHAR(100) | NOT NULL | Aksi |
| description | VARCHAR(255) | NULL | Deskripsi |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Unique constraint: kombinasi `resource` dan `action`.

#### 5.1.4 role_user

Pivot relasi pengguna dan role.

| Column | Type | Constraint |
|---|---|---|
| user_id | BIGINT | PK, FK → users.id |
| role_id | BIGINT | PK, FK → roles.id |
| created_at | TIMESTAMP | NOT NULL |

#### 5.1.5 permission_role

Pivot relasi role dan permission.

| Column | Type | Constraint |
|---|---|---|
| role_id | BIGINT | PK, FK → roles.id |
| permission_id | BIGINT | PK, FK → permissions.id |
| created_at | TIMESTAMP | NOT NULL |

Penetapan permission harus mengikuti matriks RBAC yang telah disepakati pada M0. Database tidak menjadi dasar untuk memberikan kewenangan tambahan di luar matriks tersebut.

---

### 5.2 Patient Management

#### 5.2.1 patients

Menyimpan identitas pasien.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Patient identifier |
| medical_record_number | VARCHAR(50) | UNIQUE, NOT NULL | Nomor rekam medis |
| national_id | VARCHAR(100) | NULL | Identitas nasional simulasi |
| full_name | VARCHAR(150) | NOT NULL | Nama pasien |
| birth_date | DATE | NULL | Tanggal lahir |
| gender | VARCHAR(20) | NULL | Jenis kelamin |
| phone | VARCHAR(30) | NULL | Nomor telepon |
| address | TEXT | NULL | Alamat |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Catatan:
- Data identitas yang digunakan merupakan data sintetis.
- `national_id` tidak boleh diisi menggunakan NIK pasien nyata.
- Format dan aturan validasi nomor rekam medis perlu ditentukan pada tahap implementasi.

---

### 5.3 Registration & Appointment

#### 5.3.0 Master clinics, doctors, dan doctor_schedules

**clinics**

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Clinic identifier |
| code | VARCHAR(30) | UNIQUE, NOT NULL | Kode poli |
| name | VARCHAR(100) | NOT NULL | Nama klinik/poli |
| consultation_fee | BIGINT | NOT NULL, DEFAULT 0 | Tarif konsultasi dasar poli IDR |
| is_active | BOOLEAN | NOT NULL | Status aktif |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

**doctors**

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Doctor identifier |
| user_id | BIGINT | FK → users.id, UNIQUE, NOT NULL | Akun dokter |
| is_active | BOOLEAN | NOT NULL | Status aktif |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

**doctor_schedules**

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Schedule identifier |
| doctor_id | BIGINT | FK → doctors.id, NOT NULL | Dokter |
| clinic_id | BIGINT | FK → clinics.id, NOT NULL | Klinik |
| day_of_week | TINYINT | NOT NULL | 1 (Senin) s.d. 7 (Minggu) |
| start_time | TIME | NOT NULL | Jam mulai |
| end_time | TIME | NOT NULL | Jam selesai, setelah jam mulai |
| is_active | BOOLEAN | NOT NULL | Status aktif |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Master yang sudah digunakan dinonaktifkan, tidak dihapus.

#### 5.3.1 appointments

Menyimpan jadwal kunjungan pasien.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Appointment identifier |
| patient_id | BIGINT | FK → patients.id | Pasien |
| appointment_number | VARCHAR(50) | UNIQUE | Nomor appointment |
| appointment_date | DATE | NOT NULL | Tanggal kunjungan |
| appointment_time | TIME | NULL | Jam rencana |
| clinic_id | BIGINT | FK → clinics.id, NOT NULL | Klinik tujuan |
| doctor_id | BIGINT | FK → doctors.id, NULL | Dokter tujuan (opsional) |
| status | VARCHAR(30) | NOT NULL | Status appointment |
| notes | TEXT | NULL | Catatan |
| created_by | BIGINT | FK → users.id | Pembuat |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Status mengikuti M0 (PRD §12.1):
- PLANNED
- CONFIRMED
- CHECKED_IN
- CANCELLED
- NO_SHOW

Transisi yang diizinkan:
- PLANNED → CONFIRMED atau CANCELLED
- CONFIRMED → CHECKED_IN, NO_SHOW, atau CANCELLED

#### 5.3.2 registrations

Mencatat proses registrasi kunjungan pasien.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Registration identifier |
| patient_id | BIGINT | FK → patients.id | Pasien |
| appointment_id | BIGINT | FK → appointments.id, NULL | Appointment terkait |
| registration_number | VARCHAR(50) | UNIQUE, NOT NULL | Nomor registrasi |
| registration_date | DATE | NOT NULL | Tanggal registrasi |
| clinic_id | BIGINT | FK → clinics.id, NOT NULL | Klinik tujuan |
| doctor_id | BIGINT | FK → doctors.id, NULL | Dokter tujuan (opsional) |
| payment_category | VARCHAR(30) | NOT NULL | GENERAL / BPJS_SIMULATION |
| registration_status | VARCHAR(30) | NOT NULL | Status registrasi |
| registered_by | BIGINT | FK → users.id | Petugas |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Catatan:
- `appointment_id` dapat NULL untuk pasien walk-in.
- `payment_category` hanya membedakan kategori layanan pembayaran pada MVP.
- BPJS pada MVP merupakan simulasi, bukan proses klaim atau verifikasi produksi.
- Detail aturan status registrasi masih perlu diselaraskan dengan workflow implementasi.

---

### 5.4 Queue Management

#### 5.4.1 queues

Menyimpan antrean pelayanan.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Queue identifier |
| registration_id | BIGINT | FK → registrations.id, UNIQUE, NOT NULL | Registrasi (relasi 1:0..1) |
| queue_number | VARCHAR(30) | NOT NULL | Nomor antrean unik per poli & tanggal |
| queue_date | DATE | NOT NULL | Tanggal antrean |
| clinic_id | BIGINT | FK → clinics.id, NOT NULL | Klinik |
| status | VARCHAR(30) | NOT NULL | Status antrean |
| called_at | TIMESTAMP | NULL | Waktu dipanggil |
| served_at | TIMESTAMP | NULL | Waktu mulai dilayani |
| skipped_at | TIMESTAMP | NULL | Waktu dilewati |
| reactivated_at | TIMESTAMP | NULL | Waktu reaktivasi terakhir |
| reactivated_by | BIGINT | FK → users.id, NULL | Petugas yang mereaktivasi |
| reactivation_reason | TEXT | NULL | Alasan reaktivasi dari SKIPPED |
| completed_at | TIMESTAMP | NULL | Waktu selesai |
| managed_by | BIGINT | FK → users.id, NULL | Petugas terakhir |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Status mengikuti M0:
- WAITING
- CALLED
- SERVED
- SKIPPED
- NO_SHOW
- COMPLETED

Catatan & Concurrency Safety:
- Unique constraint komposit `(clinic_id, queue_date, queue_number)` wajib diterapkan pada level database untuk mencegah duplikasi nomor antrean.
- `registration_id` bersifat `UNIQUE` (satu registrasi maksimal memiliki satu antrean).
- Penomoran antrean (`FR-002`, `AC-QUEUE-001`) harus concurrency-safe: dijalankan dalam database transaction menggunakan pessimistic locking (`SELECT ... FOR UPDATE` pada baris antrean terakhir atau tabel counter antrean per `(clinic_id, queue_date)`) serta mekanisme retry bila terjadi unique conflict.
- Reaktivasi antrean `SKIPPED` harus mengikuti otorisasi dan mencatat `reactivated_by`, `reactivated_at`, `reactivation_reason`, serta Audit Log sesuai M0.
- Riwayat perubahan status dicatat melalui Audit Log.

**queue_counters** (opsi implementasi yang dipakai untuk locking nomor antrean)

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Counter identifier |
| clinic_id | BIGINT | FK → clinics.id | Klinik/poli |
| queue_date | DATE | NOT NULL | Tanggal antrean |
| last_number | INT UNSIGNED | NOT NULL, DEFAULT 0 | Nomor terakhir yang dialokasikan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Unique constraint `(clinic_id, queue_date)` menjaga satu counter per poli dan tanggal. Counter dikunci dalam transaction sebelum nomor antrean dialokasikan.

---

### 5.5 Clinical / Encounter

#### 5.5.1 encounters

Menyimpan data kunjungan klinis pasien.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Encounter identifier |
| registration_id | BIGINT | FK → registrations.id, UNIQUE | Registrasi |
| patient_id | BIGINT | FK → patients.id | Pasien |
| doctor_id | BIGINT | FK → doctors.id, NULL | Dokter yang ditugaskan (master doctors) |
| nurse_id | BIGINT | FK → users.id, NULL | Nurse yang ditugaskan |
| status | VARCHAR(30) | NOT NULL | Status encounter |
| started_at | TIMESTAMP | NULL | Waktu mulai |
| completed_at | TIMESTAMP | NULL | Waktu selesai |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Status mengikuti M0:
- REGISTERED
- EXAMINING
- DIAGNOSED
- COMPLETED

Penugasan:
- Registration Staff menugaskan `doctor_id` (merujuk `doctors.id`) dan `nurse_id` (merujuk `users.id` dengan role Nurse) saat registrasi atau check-in, dan dapat memperbaruinya sebelum Encounter `COMPLETED`.
- Satu Encounter memiliki maksimal satu Nurse pada satu waktu; pergantian dicatat di audit log.
- Encounter aktif adalah Encounter yang belum `COMPLETED`. Akses Nurse hanya diberikan jika `nurse_id` sama dengan pengguna dan Encounter aktif.
- Jika `nurse_id` kosong, tidak ada Nurse yang memiliki akses.

#### 5.5.2 vital_signs

Menyimpan hasil pemeriksaan tanda vital.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Vital sign identifier |
| encounter_id | BIGINT | FK → encounters.id | Encounter |
| recorded_by | BIGINT | FK → users.id | Petugas |
| systolic_pressure | DECIMAL(6,2) | NULL | Tekanan sistolik |
| diastolic_pressure | DECIMAL(6,2) | NULL | Tekanan diastolik |
| heart_rate | DECIMAL(6,2) | NULL | Denyut jantung |
| body_temperature | DECIMAL(5,2) | NULL | Suhu tubuh |
| respiratory_rate | DECIMAL(6,2) | NULL | Frekuensi napas |
| oxygen_saturation | DECIMAL(5,2) | NULL | Saturasi oksigen |
| weight | DECIMAL(6,2) | NULL | Berat badan |
| height | DECIMAL(6,2) | NULL | Tinggi badan |
| recorded_at | TIMESTAMP | NOT NULL | Waktu pemeriksaan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |

#### 5.5.3 diagnoses

Menyimpan diagnosis dalam encounter.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Diagnosis identifier |
| encounter_id | BIGINT | FK → encounters.id | Encounter |
| diagnosis_code | VARCHAR(30) | NULL, wajib sesuai aturan di bawah | Kode diagnosis ICD-10 |
| diagnosis_name | VARCHAR(255) | NOT NULL | Nama diagnosis |
| diagnosis_type | VARCHAR(30) | NULL | Jenis diagnosis |
| notes | TEXT | NULL | Catatan |
| created_by | BIGINT | FK → users.id | Pembuat |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Aturan kode diagnosis (FR-005):
- Standar kode diagnosis adalah ICD-10.
- `diagnosis_code` boleh kosong hanya selama Encounter belum berstatus DIAGNOSED.
- Transisi Encounter EXAMINING → DIAGNOSED ditolak jika ada diagnosis tanpa kode ICD-10 yang valid.
- Diagnosis yang ditambahkan atau diubah setelah Encounter berstatus DIAGNOSED wajib memiliki kode ICD-10. Aturan ini tidak memberikan izin koreksi baru.
- Tidak ada status diagnosis tambahan.

#### 5.5.4 medical_notes

Menyimpan catatan klinis pasien.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Medical note identifier |
| encounter_id | BIGINT | FK → encounters.id, UNIQUE | Encounter |
| subjective | TEXT | NULL | Keluhan dan riwayat subjektif |
| objective | TEXT | NULL | Hasil pemeriksaan |
| assessment | TEXT | NULL | Penilaian klinis |
| plan | TEXT | NULL | Rencana penanganan |
| created_by | BIGINT | FK → users.id | Dokter pembuat |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Catatan:
- Struktur ini merupakan rancangan dokumentasi klinis awal.
- Perubahan catatan klinis harus mengikuti aturan akses dan audit.
- Kebijakan koreksi dan penguncian catatan klinis perlu ditetapkan sebelum implementasi.

---

#### 5.5.5 medical_procedures

Menyimpan tindakan/prosedur medis dalam encounter.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Procedure identifier |
| encounter_id | BIGINT | FK → encounters.id, NOT NULL | Encounter |
| procedure_code | VARCHAR(30) | NOT NULL | Kode ICD-9-CM |
| procedure_name | VARCHAR(255) | NOT NULL | Nama tindakan |
| notes | TEXT | NULL | Catatan |
| performed_at | TIMESTAMP | NOT NULL | Waktu tindakan |
| created_by | BIGINT | FK → users.id, NOT NULL | Dokter pencatat |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Aturan:
- `procedure_code` wajib dan harus kode ICD-9-CM yang valid.
- Encounter boleh tidak memiliki tindakan.
- Tidak ada status tindakan dan tidak dihapus permanen melalui operasi biasa.

#### 5.5.6 nursing_notes

Menyimpan catatan keperawatan dan keluhan awal yang dicatat Nurse pada Encounter aktif yang ditugaskan.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Nursing note identifier |
| encounter_id | BIGINT | FK → encounters.id, NOT NULL | Encounter |
| recorded_by | BIGINT | FK → users.id, NOT NULL | Nurse pencatat |
| chief_complaint | TEXT | NULL | Keluhan awal pasien |
| nursing_note | TEXT | NOT NULL | Catatan keperawatan / screening awal |
| recorded_at | TIMESTAMP | NOT NULL | Waktu pencatatan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Aturan:
- Hanya dapat dibuat/diperbarui oleh Nurse yang ditugaskan (`encounters.nurse_id`) selama Encounter masih aktif (belum `COMPLETED`).
- Doctor yang ditugaskan dapat membaca `nursing_notes` pada Encounter terkait.
- Akses baca dan perubahan wajib menghasilkan Audit Log dan tidak boleh dihapus permanen.

### 5.6 Prescription & Pharmacy

#### 5.6.1 medications

Menyimpan master data obat.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Medication identifier |
| code | VARCHAR(50) | UNIQUE, NOT NULL | Kode obat |
| name | VARCHAR(150) | NOT NULL | Nama obat |
| dosage_form | VARCHAR(50) | NULL | Bentuk sediaan |
| unit | VARCHAR(30) | NOT NULL | Satuan |
| unit_price | BIGINT | NOT NULL, DEFAULT 0 | Harga satuan obat IDR |
| is_active | BOOLEAN | NOT NULL | Status aktif |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

#### 5.6.2 prescriptions

Menyimpan resep yang dibuat dari encounter.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Prescription identifier |
| encounter_id | BIGINT | FK → encounters.id | Encounter |
| prescription_number | VARCHAR(50) | UNIQUE, NOT NULL | Nomor resep |
| status | VARCHAR(30) | NOT NULL | Status resep |
| notes | TEXT | NULL | Catatan resep |
| prescribed_by | BIGINT | FK → users.id | Dokter |
| finalized_at | TIMESTAMP | NULL | Waktu finalisasi |
| dispensed_at | TIMESTAMP | NULL | Waktu penyerahan |
| cancelled_at | TIMESTAMP | NULL | Waktu pembatalan (sebelum DISPENSED) |
| cancelled_by | BIGINT | FK → users.id, NULL | User pembatal |
| cancellation_reason | TEXT | NULL | Alasan pembatalan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Status mengikuti M0, minimal:
- DRAFT
- FINALIZED
- DISPENSED
- CANCELLED

Aturan:
- Resep FINALIZED dapat dibatalkan sebelum DISPENSED dengan pencatatan riwayat (`cancelled_at`, `cancelled_by`, `cancellation_reason`, dan Audit Log).
- Resep DISPENSED tidak dapat dihapus.
- Pembatalan resep DISPENSED tidak otomatis mengembalikan stok.

#### 5.6.3 prescription_items

Menyimpan detail obat dalam resep.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Prescription item identifier |
| prescription_id | BIGINT | FK → prescriptions.id | Resep |
| medication_id | BIGINT | FK → medications.id | Obat |
| quantity | DECIMAL(10,2) | NOT NULL | Jumlah |
| dosage_instruction | VARCHAR(255) | NULL | Aturan pakai |
| frequency | VARCHAR(100) | NULL | Frekuensi |
| duration_days | INT | NULL | Durasi |
| notes | TEXT | NULL | Catatan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

#### 5.6.4 inventory_stocks

Menyimpan ringkasan stok obat.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Stock identifier |
| medication_id | BIGINT | FK → medications.id, UNIQUE | Obat |
| quantity_on_hand | DECIMAL(12,2) | NOT NULL | Jumlah stok saat ini |
| minimum_stock | DECIMAL(12,2) | NOT NULL, DEFAULT 0 | Batas stok minimum untuk peringatan stok (FR-012) |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

#### 5.6.5 stock_movements

Menyimpan riwayat pergerakan stok.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Stock movement identifier |
| medication_id | BIGINT | FK → medications.id | Obat |
| prescription_id | BIGINT | FK → prescriptions.id, NULL | Resep terkait |
| movement_type | VARCHAR(30) | NOT NULL | STOCK_IN / DISPENSE / ADJUSTMENT |
| quantity | DECIMAL(12,2) | NOT NULL | Jumlah perubahan (positif; arah mengikuti movement_type) |
| reference_number | VARCHAR(100) | NULL | Referensi |
| notes | TEXT | NULL | Catatan |
| created_by | BIGINT | FK → users.id | Pengguna |
| created_at | TIMESTAMP | NOT NULL | Waktu transaksi |

Catatan:
- Pergerakan stok menjadi catatan transaksi stok.
- `STOCK_IN` menambah `quantity_on_hand` (penerimaan stok oleh Pharmacist); `DISPENSE` mengurangi `quantity_on_hand` saat dispensing resep `FINALIZED` dan wajib menjaga stok tidak negatif.
- Koreksi stok setelah resep DISPENSED (termasuk penggunaan `ADJUSTMENT` pasca-dispensing) masih merupakan keputusan bisnis terbuka (DB-OD-002).
- Rancangan ini belum menetapkan siapa yang berwenang melakukan koreksi pasca-DISPENSED.
- Kebijakan batch, expiry date, dan multi-gudang belum menjadi cakupan MVP yang disepakati.

---

### 5.7 Billing & Payment

#### 5.7.1 invoices

Menyimpan tagihan kunjungan.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Invoice identifier |
| registration_id | BIGINT | FK → registrations.id, UNIQUE | Registrasi |
| invoice_number | VARCHAR(50) | UNIQUE, NOT NULL | Nomor invoice |
| total_amount | BIGINT | NOT NULL | Total tagihan IDR |
| status | VARCHAR(30) | NOT NULL | DRAFT / ISSUED / PAID / VOIDED (PRD §12.5) |
| issued_at | TIMESTAMP | NULL | Waktu diterbitkan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

#### 5.7.2 invoice_items

Menyimpan rincian komponen tagihan.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Invoice item identifier |
| invoice_id | BIGINT | FK → invoices.id | Invoice |
| item_type | VARCHAR(50) | NOT NULL | CONSULTATION / PROCEDURE / MEDICATION |
| description | VARCHAR(255) | NOT NULL | Deskripsi |
| quantity | DECIMAL(10,2) | NOT NULL | Jumlah |
| unit_price | BIGINT | NOT NULL | Harga satuan IDR (snapshot saat tagihan dibuat) |
| subtotal | BIGINT | NOT NULL | Subtotal IDR |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Sumber harga komponen tagihan (FR-009):
- `CONSULTATION`: `clinics.consultation_fee`
- `PROCEDURE`: `service_tariffs.unit_price` berdasarkan `medical_procedures.procedure_code` (ICD-9-CM)
- `MEDICATION`: `medications.unit_price` dari item resep yang telah `DISPENSED` (atau difinalisasi sesuai alur layanan). Harga disalin sebagai snapshot ke `invoice_items.unit_price` agar perubahan tarif master tidak mengubah histori tagihan lama.

#### 5.7.3 payments

Menyimpan transaksi pembayaran.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Payment identifier |
| invoice_id | BIGINT | FK → invoices.id | Invoice |
| payment_number | VARCHAR(50) | UNIQUE, NOT NULL | Nomor pembayaran |
| payment_method | VARCHAR(50) | NOT NULL | Metode pembayaran |
| amount | BIGINT | NOT NULL | Nominal IDR |
| status | VARCHAR(30) | NOT NULL | PENDING / SUCCESS / FAILED (PRD §12.6) |
| paid_at | TIMESTAMP | NULL | Waktu pembayaran |
| processed_by | BIGINT | FK → users.id | Kasir |
| idempotency_key | VARCHAR(100) | UNIQUE, NOT NULL | Idempotency Key permintaan pembayaran |
| request_hash | VARCHAR(64) | NOT NULL | Hash payload (invoice_id, amount, payment_method) |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Aturan pembayaran:
- MVP hanya mendukung Full Payment: `amount` harus sama dengan `invoices.total_amount`.
- Satu Invoice dapat memiliki beberapa percobaan Payment, tetapi maksimal satu berstatus SUCCESS. Penegakan database: unique index pada nilai turunan yang berisi `invoice_id` hanya jika status SUCCESS.
- Riwayat Payment dipertahankan; Payment SUCCESS tidak boleh ditimpa atau dihapus.
- Key dan hash yang sama mengembalikan hasil transaksi sebelumnya tanpa Payment baru.
- Key yang sama dengan hash berbeda ditolak (HTTP 409).

#### 5.7.4 refunds

Menyimpan transaksi pengembalian dana.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Refund identifier |
| payment_id | BIGINT | FK → payments.id | Pembayaran asal |
| refund_number | VARCHAR(50) | UNIQUE, NOT NULL | Nomor refund |
| amount | BIGINT | NOT NULL | Nominal refund IDR |
| reason | TEXT | NOT NULL | Alasan |
| status | VARCHAR(30) | NOT NULL | Status refund |
| processed_by | BIGINT | FK → users.id, NULL | Petugas |
| processed_at | TIMESTAMP | NULL | Waktu proses |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Aturan:
- Refund merupakan transaksi terpisah yang merujuk pada Payment berhasil.
- Riwayat Payment tetap dipertahankan.
- Refund tidak otomatis mengubah Invoice menjadi VOIDED.
- Otoritas pelaksanaan dan persetujuan Void/Refund masih menunggu keputusan bisnis.
- Batas akumulasi refund terhadap pembayaran asal perlu dijaga oleh validasi transaksi.

#### 5.7.5 service_tariffs

Menyimpan master tarif layanan dan tindakan medis ICD-9-CM sebagai acuan perhitungan tagihan (`FR-009`).

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Tariff identifier |
| procedure_code | VARCHAR(30) | UNIQUE, NOT NULL | Kode tindakan ICD-9-CM |
| service_name | VARCHAR(255) | NOT NULL | Nama layanan/tindakan |
| unit_price | BIGINT | NOT NULL | Tarif IDR |
| is_active | BOOLEAN | NOT NULL | Status aktif |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Catatan: Master tarif yang sudah digunakan dalam Invoice tidak dihapus, melainkan dinonaktifkan (`is_active = false`). Role yang berwenang mengelola master tarif masih mengikuti Open Decision (`OD-03`).

---

### 5.8 Audit & Logging

#### 5.8.1 audit_logs

Menyimpan jejak aktivitas penting pengguna.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Audit identifier |
| user_id | BIGINT | FK → users.id, NULL | Pengguna |
| action | VARCHAR(100) | NOT NULL | Jenis aktivitas |
| module | VARCHAR(100) | NOT NULL | Modul |
| entity_type | VARCHAR(100) | NULL | Jenis entitas |
| entity_id | VARCHAR(100) | NULL | ID entitas |
| old_values | JSON | NULL | Nilai sebelum perubahan |
| new_values | JSON | NULL | Nilai sesudah perubahan |
| ip_address | VARCHAR(45) | NULL | IP address |
| user_agent | TEXT | NULL | Informasi perangkat |
| created_at | TIMESTAMP | NOT NULL | Waktu aktivitas |

Catatan:
- Audit log digunakan untuk menelusuri aktivitas penting.
- Akses baca RME dicatat (user_id, action, entity_id, created_at) tanpa menyalin isi klinis; `old_values` dan `new_values` bernilai NULL.
- Data audit tidak boleh menjadi sarana menyimpan password, token, atau rahasia autentikasi.
- Akses ke audit log mengikuti kebijakan yang belum sepenuhnya diputuskan.
- Retensi dan pengarsipan audit log masih merupakan keputusan terbuka.

#### 5.8.2 integration_logs

Menyimpan riwayat komunikasi dengan adapter integrasi.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Integration log identifier |
| integration_type | VARCHAR(50) | NOT NULL | MOCK_BPJS / MOCK_SATUSEHAT |
| operation | VARCHAR(100) | NOT NULL | Operasi |
| correlation_id | VARCHAR(36) | NOT NULL | Penelusuran satu permintaan integrasi |
| attempt_number | INT | NOT NULL | Urutan percobaan, mulai dari 1 |
| reference_type | VARCHAR(100) | NULL | Jenis referensi |
| reference_id | VARCHAR(100) | NULL | ID referensi |
| request_payload | JSON | NULL | Payload request yang sudah disanitasi |
| response_payload | JSON | NULL | Payload response yang sudah disanitasi |
| status | VARCHAR(30) | NOT NULL | Status integrasi |
| error_message | TEXT | NULL | Informasi kesalahan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |

Catatan:
- Payload harus disanitasi sebelum disimpan.
- Tidak boleh menyimpan data autentikasi atau credential.
- Integrasi tetap menggunakan mock adapter untuk MVP.
- Setiap percobaan dicatat sebagai baris tersendiri; retry memakai `correlation_id` yang sama.

---

## 6. Relational Constraints

Constraint berikut menjadi aturan dasar integritas database.

### 6.1 Primary Key

- Setiap tabel transaksi dan master data memiliki primary key.
- Pivot table menggunakan composite primary key.
- ID menggunakan BIGINT untuk konsistensi dan ruang pertumbuhan.

### 6.2 Foreign Key

Foreign key harus diterapkan pada relasi antartabel yang sudah ditentukan.

Kebijakan awal:
- Data transaksi tidak dihapus secara cascading apabila penghapusan dapat merusak riwayat.
- Penghapusan akun pengguna tidak boleh menghapus histori transaksi.
- Referensi pengguna pada histori dapat menggunakan nullable reference jika kebijakan penghapusan akun mengharuskannya.
- Master data yang sudah digunakan transaksi sebaiknya dinonaktifkan daripada dihapus.

### 6.3 Unique Constraints

Minimal unique constraint:
- `users.email`
- `patients.medical_record_number`
- `roles.name`
- `permissions(resource, action)`
- `clinics.code`
- `doctors.user_id`
- `medications.code`
- `service_tariffs.procedure_code`
- `appointments.appointment_number`
- `registrations.registration_number`
- `queues.registration_id`
- `queues(clinic_id, queue_date, queue_number)`
- `prescriptions.prescription_number`
- `invoices.invoice_number`
- `payments.payment_number`
- `refunds.refund_number`
- `payments.idempotency_key`
- Maksimal satu Payment berstatus SUCCESS per Invoice.

Unique constraint tambahan:
- `encounters.registration_id`
- `medical_notes.encounter_id`
- `inventory_stocks.medication_id`
- Pivot key pada `role_user` dan `permission_role`.

### 6.4 Check Constraints dan Validasi

Nilai yang harus divalidasi:
- Nominal transaksi tidak negatif.
- Jumlah item resep harus lebih besar dari nol.
- Jumlah pergerakan stok harus valid.
- Tanggal kunjungan harus valid.
- Nilai tanda vital harus mengikuti rentang validasi yang ditentukan aplikasi.
- Status hanya boleh menggunakan nilai yang diizinkan.

Validasi bisnis lintas tabel tetap dilakukan melalui Application Service dan transaksi database, bukan hanya mengandalkan validasi UI.

---

## 7. Indexing Strategy

Index awal dirancang untuk mendukung pola pencarian dan akses operasional MVP.

| Table | Candidate Index | Purpose |
|---|---|---|
| patients | medical_record_number | Pencarian nomor rekam medis |
| patients | full_name | Pencarian pasien berdasarkan nama |
| appointments | patient_id, appointment_date | Riwayat appointment pasien |
| appointments | appointment_date, status | Daftar appointment harian |
| appointments | doctor_id, appointment_date | Jadwal appointment per dokter |
| registrations | patient_id, registration_date | Riwayat registrasi |
| registrations | registration_date, clinic_id | Daftar registrasi klinik |
| registrations | doctor_id, registration_date | Daftar registrasi per dokter |
| doctor_schedules | clinic_id, day_of_week | Jadwal dokter per klinik |
| queues | queue_date, clinic_id, status | Monitoring antrean |
| encounters | patient_id | Riwayat encounter pasien |
| encounters | status | Daftar encounter berdasarkan status |
| encounters | doctor_id, status | Daftar Encounter aktif milik Doctor |
| encounters | nurse_id, status | Daftar Encounter aktif milik Nurse |
| vital_signs | encounter_id | Tanda vital dalam encounter |
| nursing_notes | encounter_id | Catatan keperawatan dalam encounter |
| diagnoses | encounter_id | Diagnosis dalam encounter |
| medical_procedures | encounter_id | Tindakan dalam encounter |
| prescriptions | encounter_id | Resep berdasarkan encounter |
| prescription_items | prescription_id | Detail resep |
| stock_movements | medication_id, created_at | Riwayat pergerakan stok |
| invoices | invoice_number | Pencarian invoice |
| payments | invoice_id, status | Pembayaran berdasarkan invoice |
| refunds | payment_id | Riwayat refund |
| audit_logs | user_id, created_at | Aktivitas pengguna |
| audit_logs | module, entity_type, entity_id | Riwayat entitas |
| integration_logs | integration_type, status, created_at | Monitoring integrasi |
| integration_logs | correlation_id | Penelusuran percobaan integrasi |

Catatan:
- Index final ditentukan berdasarkan query aktual.
- Hindari index berlebihan pada kolom yang jarang digunakan.
- Index untuk kolom status dan tanggal harus dievaluasi berdasarkan pola query.
- Index pencarian nama pasien dapat menggunakan strategi pencarian yang sesuai kebutuhan implementasi.

---

## 8. Transaction Integrity

### 8.1 Registration & Check-in Transaction

Saat check-in appointment (`CONFIRMED`) atau registrasi walk-in dilakukan dalam satu database transaction:
1. Validasi pasien dan klinik aktif (serta dokter jika dipilih).
2. Jika berasal dari appointment: kunci baris appointment (`SELECT ... FOR UPDATE`), validasi status `CONFIRMED`, dan ubah status menjadi `CHECKED_IN`.
3. Simpan `registrations`.
4. Generate nomor antrean secara concurrency-safe (kunci ruang `(clinic_id, queue_date)` atau tabel counter antrean dalam transaksi) dan simpan `queues` berstatus `WAITING`.
5. Buat `encounters` berstatus `REGISTERED` yang terhubung ke `registration_id` beserta penugasan awal `doctor_id` (`doctors.id`) dan `nurse_id` (`users.id` role Nurse) jika tersedia.
6. Catat aktivitas penting ke Audit Log.

Operasi yang saling bergantung wajib berhasil atau rollback bersama dalam satu database transaction (`H-02`, `H-04`).

### 8.2 Encounter Lifecycle & Assignment Transaction

Saat penugasan atau perubahan status Encounter dilakukan:
1. Validasi keberadaan Encounter dan status aktif (bukan `COMPLETED`).
2. Untuk perubahan penugasan: validasi `doctor_id` (`doctors.is_active = true`) dan `nurse_id` (user aktif ber-role Nurse).
3. Untuk transisi `EXAMINING → DIAGNOSED`: validasi seluruh diagnosis pada Encounter memiliki kode ICD-10 yang valid.
4. Simpan perubahan dan catat Audit Log.

### 8.3 Prescription Transaction

Saat resep difinalisasi atau diserahkan:
1. Validasi status resep.
2. Validasi item resep.
3. Validasi ketersediaan stok sesuai aturan yang disetujui.
4. Simpan perubahan status.
5. Catat stock movement apabila transaksi stok terjadi.
6. Catat aktivitas penting.

Perubahan status dan pergerakan stok harus konsisten dalam satu transaksi database ketika keduanya merupakan bagian dari satu operasi bisnis.

### 8.4 Payment Transaction

Saat pembayaran:
1. Periksa Idempotency Key: hash sama mengembalikan hasil sebelumnya, hash berbeda ditolak.
2. Kunci baris Invoice dan validasi status ISSUED.
3. Validasi nominal sama dengan total tagihan (Full Payment).
4. Simpan Payment berstatus PENDING.
5. Jika berhasil, ubah Payment menjadi SUCCESS dan Invoice menjadi PAID.
6. Jika gagal, Invoice tetap ISSUED; informasi kegagalan dipertahankan sebagai FAILED dengan cara yang tidak merusak konsistensi transaksi.
7. Catat aktivitas penting.

Penyimpanan Payment dan perubahan Invoice berjalan dalam satu database transaction.

Aturan pembayaran dan status mengikuti PRD §12.5, §12.6, dan §13 (lihat §5.7).

### 8.5 Refund Transaction

Saat refund:
1. Validasi pembayaran asal.
2. Validasi status pembayaran.
3. Validasi nominal refund.
4. Validasi otorisasi.
5. Simpan refund sebagai transaksi terpisah.
6. Pertahankan histori pembayaran.
7. Catat aktivitas penting.

Otoritas dan SOP refund tidak ditetapkan dalam dokumen ini karena masih menjadi keputusan bisnis terbuka dari M0.

---

## 9. Data Lifecycle & Deletion Policy

### 9.1 Transaction Data

Data transaksi penting tidak boleh dihapus secara permanen apabila sudah menjadi bagian dari histori pelayanan atau keuangan.

### 9.2 Master Data

Master data yang sudah digunakan pada transaksi sebaiknya dinonaktifkan melalui status aktif/nonaktif.

### 9.3 User Data

Akun pengguna yang tidak lagi digunakan dapat dinonaktifkan. Histori aktivitas dan transaksi harus tetap dapat ditelusuri.

### 9.4 Audit Data

Audit log diperlakukan sebagai data historis. Kebijakan retensi, pengarsipan, dan penghapusan belum ditetapkan.

### 9.5 Correction

Kesalahan data transaksi harus dikoreksi melalui mekanisme yang dapat ditelusuri, bukan dengan menghilangkan histori transaksi sebelumnya.

---

## 10. Reporting Data Access

Reporting & Dashboard tidak memiliki tabel transaksi khusus pada MVP.

Aturan:
1. Reporting membaca data melalui query contract dari modul pemilik data.
2. Reporting tidak mengubah data sumber.
3. Query harus tetap mengikuti authorization dan access policy.
4. Tidak ada database reporting terpisah.
5. Read model khusus dapat dipertimbangkan apabila pengujian performa menunjukkan kebutuhan yang nyata.

---

## 11. Security Considerations

1. Password disimpan dalam bentuk hash.
2. Data autentikasi tidak boleh disimpan di audit log.
3. Akses data klinis dan keuangan mengikuti permission yang disepakati pada M0.
4. Data identitas pasien menggunakan data sintetis.
5. Payload integrasi harus disanitasi.
6. Database tidak boleh diekspos langsung ke jaringan publik.
7. Operasi penting harus memiliki jejak audit.
8. Backup dan recovery harus menjadi bagian dari rancangan operasional sebelum production deployment.
9. Kebijakan akses terhadap audit log klinis masih menunggu keputusan bisnis.
10. Kebijakan retensi data harus ditetapkan sebelum penggunaan produksi.

---

## 12. Open Decisions & Items to Confirm

Hal-hal berikut belum boleh dianggap sebagai keputusan final.

| ID | Item | Status | Catatan |
|---|---|---|---|
| DB-OD-001 | Kebijakan otorisasi Void/Refund | Open | Mengikuti keputusan bisnis M0 |
| DB-OD-002 | Koreksi stok setelah resep DISPENSED | Open | Perlu aturan otorisasi dan histori |
| DB-OD-003 | Retensi dan pengarsipan Audit Log | Open | Belum ada periode final |
| DB-OD-004 | SOP refund keuangan | Open | Perlu ketentuan proses |
| DB-OD-005 | Kebijakan NO_SHOW | Open | Perlu aturan operasional |
| DB-OD-006 | Akses Clinical Audit Log | Open | Mengikuti keputusan bisnis M0 |
| DB-OD-009 | Master klinik dan jadwal dokter | Closed | Tabel khusus, dimiliki Registration & Appointment (ADR-MOD-004). Role pengelola masih open |
| DB-OD-010 | Standar kode diagnosis | Closed | ICD-10 (FR-005, keputusan user 12 Desember 2026) |
| DB-OD-011 | Detail identitas simulasi BPJS | To Confirm | Hanya untuk simulasi MVP |
| DB-OD-012 | Koreksi catatan klinis | To Confirm | Perlu aturan perubahan dan audit |
| DB-OD-013 | Sumber tarif layanan dan harga obat (H-08) | Closed | `clinics.consultation_fee`, `medications.unit_price`, dan `service_tariffs` (keputusan user 12 Desember 2026); role pengelola master tarif tetap open |
| DB-OD-014 | Makna "Assigned Billing/Payment" untuk Cashier | Open | Belum ada kolom penugasan kasir pada tabel `invoices` (`OD-02`) |

Daftar terpadu Open Decisions M0 dan M1 mengacu pada `M1_REVIEW_REPORT.md` §5.

---

## 13. Architecture Decision Records

### ADR-DB-001 — Single Relational Database

**Status:** Approved (12 Desember 2026)

MVP menggunakan satu database MySQL sebagai penyimpanan utama seluruh modul.

**Alasan:**
- Modular Monolith.
- Kompleksitas operasional lebih rendah.
- Konsistensi transaksi lebih mudah dijaga.
- Sesuai skala MVP satu fasilitas.

### ADR-DB-002 — Module Data Ownership

**Status:** Approved (12 Desember 2026)

Setiap modul bertanggung jawab atas data yang dikelolanya. Modul lain mengakses data melalui kontrak internal yang disepakati.

**Alasan:**
- Menghindari ketergantungan langsung yang berlebihan.
- Menjaga batas modul.
- Mempermudah pengembangan dan pengujian.

### ADR-DB-003 — Reporting Query Strategy

**Status:** Approved (12 Desember 2026)

Reporting membaca data melalui query contract dari modul pemilik data. Tidak ada database reporting terpisah pada MVP.

**Alasan:**
- Sesuai keputusan pada Module Design.
- Menghindari duplikasi sumber data.
- Mengurangi kompleksitas MVP.

### ADR-DB-004 — Transaction History Preservation

**Status:** Approved (12 Desember 2026)

Transaksi penting seperti Payment, Refund, dan Stock Movement mempertahankan histori dan tidak dihapus untuk melakukan koreksi.

**Alasan:**
- Menjaga keterlacakan transaksi.
- Mendukung audit.
- Mencegah hilangnya histori operasional.

---

## 14. Document Approval

| Reviewer | Status | Date | Notes |
|---|---|---|---|
| Product Owner | Approved | 2026-12-12 | Disetujui oleh Project Owner |
| System Designer | Approved | 2026-12-12 | Selaras lintas dokumen M1 |
| Technical Reviewer | Approved | 2026-12-12 | Siap sebagai acuan desain database M1 |

**Final Status:** Approved

Dokumen ini telah disetujui sebagai desain database M1; pelaksanaan migration dan coding tetap menunggu instruksi implementasi Project Owner.

---

## 15. Change Log

| Version | Date | Changes |
|---|---|---|
| 0.1 | 2026-12-12 | Initial database design draft |
| 0.2 | 2026-12-12 | Koreksi Group 1 (C-01, C-03, C-04, C-05, H-05, H-06) |
| 0.3 | 2026-12-12 | Master klinik, dokter, dan jadwal (C-06) |
| 0.4 | 2026-12-12 | Tindakan medis ICD-9-CM (C-07) |
| 0.5 | 2026-12-12 | Penugasan Nurse pada Encounter (C-02) |
| 0.6 | 2026-12-12 | Seragamkan `doctor_id` ke `doctors.id`, tambah `doctor_id` opsional pada appointment/registrasi, alur check-in atomik (H-02), `queues` unique & concurrency-safe (H-04), `nursing_notes` (H-07), sumber tarif & `service_tariffs` (H-08), `minimum_stock` & kolom histori pembatalan/reaktivasi (M-01, M-02), dan persetujuan status menjadi Approved |