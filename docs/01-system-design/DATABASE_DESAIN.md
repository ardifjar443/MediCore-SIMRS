# DATABASE DESIGN

**Project:** MediCore SIMRS  
**Document:** Database Design  
**Version:** 0.1  
**Status:** Draft — M1 Review  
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
| Registration & Appointment | appointments, registrations |
| Queue Management | queues |
| Clinical / Encounter | encounters, vital_signs, diagnoses, medical_notes |
| Prescription & Pharmacy | medications, prescriptions, prescription_items, inventory_stocks, stock_movements |
| Billing & Payment | invoices, invoice_items, payments, refunds |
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
    USERS ||--o{ APPOINTMENTS : creates
    USERS ||--o{ REGISTRATIONS : processes
    USERS ||--o{ QUEUES : manages
    USERS ||--o{ ENCOUNTERS : handles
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
    ENCOUNTERS ||--o{ DIAGNOSES : contains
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

#### 5.3.1 appointments

Menyimpan jadwal kunjungan pasien.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Appointment identifier |
| patient_id | BIGINT | FK → patients.id | Pasien |
| appointment_number | VARCHAR(50) | UNIQUE | Nomor appointment |
| appointment_date | DATE | NOT NULL | Tanggal kunjungan |
| appointment_time | TIME | NULL | Jam rencana |
| clinic_name | VARCHAR(100) | NOT NULL | Klinik tujuan |
| status | VARCHAR(30) | NOT NULL | Status appointment |
| notes | TEXT | NULL | Catatan |
| created_by | BIGINT | FK → users.id | Pembuat |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Status mengikuti M0:
- PLANNED
- CONFIRMED
- CANCELLED
- NO_SHOW

#### 5.3.2 registrations

Mencatat proses registrasi kunjungan pasien.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Registration identifier |
| patient_id | BIGINT | FK → patients.id | Pasien |
| appointment_id | BIGINT | FK → appointments.id, NULL | Appointment terkait |
| registration_number | VARCHAR(50) | UNIQUE, NOT NULL | Nomor registrasi |
| registration_date | DATE | NOT NULL | Tanggal registrasi |
| clinic_name | VARCHAR(100) | NOT NULL | Klinik tujuan |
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
| registration_id | BIGINT | FK → registrations.id | Registrasi |
| queue_number | VARCHAR(30) | NOT NULL | Nomor antrean |
| queue_date | DATE | NOT NULL | Tanggal antrean |
| clinic_name | VARCHAR(100) | NOT NULL | Klinik |
| status | VARCHAR(30) | NOT NULL | Status antrean |
| called_at | TIMESTAMP | NULL | Waktu dipanggil |
| served_at | TIMESTAMP | NULL | Waktu mulai dilayani |
| completed_at | TIMESTAMP | NULL | Waktu selesai |
| managed_by | BIGINT | FK → users.id, NULL | Petugas |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Status mengikuti M0:
- WAITING
- CALLED
- SERVED
- SKIPPED
- NO_SHOW
- COMPLETED

Catatan:
- Nomor antrean perlu memiliki aturan keunikan berdasarkan tanggal dan klinik.
- Reaktivasi antrean SKIPPED harus mengikuti otorisasi dan pencatatan alasan sesuai M0.
- Riwayat perubahan status perlu dapat ditelusuri melalui audit log.

---

### 5.5 Clinical / Encounter

#### 5.5.1 encounters

Menyimpan data kunjungan klinis pasien.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Encounter identifier |
| registration_id | BIGINT | FK → registrations.id, UNIQUE | Registrasi |
| patient_id | BIGINT | FK → patients.id | Pasien |
| doctor_id | BIGINT | FK → users.id, NULL | Dokter |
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
| diagnosis_code | VARCHAR(30) | NULL | Kode diagnosis |
| diagnosis_name | VARCHAR(255) | NOT NULL | Nama diagnosis |
| diagnosis_type | VARCHAR(30) | NULL | Jenis diagnosis |
| notes | TEXT | NULL | Catatan |
| created_by | BIGINT | FK → users.id | Pembuat |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Standar kode diagnosis dan klasifikasinya perlu ditetapkan sebelum implementasi.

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
| prescribed_by | BIGINT | FK → users.id | Dokter |
| finalized_at | TIMESTAMP | NULL | Waktu finalisasi |
| dispensed_at | TIMESTAMP | NULL | Waktu penyerahan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

Status mengikuti M0, minimal:
- DRAFT
- FINALIZED
- DISPENSED
- CANCELLED

Aturan:
- Resep FINALIZED dapat dibatalkan sebelum DISPENSED dengan pencatatan riwayat.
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
| quantity_on_hand | DECIMAL(12,2) | NOT NULL | Jumlah stok |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

#### 5.6.5 stock_movements

Menyimpan riwayat pergerakan stok.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Stock movement identifier |
| medication_id | BIGINT | FK → medications.id | Obat |
| prescription_id | BIGINT | FK → prescriptions.id, NULL | Resep terkait |
| movement_type | VARCHAR(30) | NOT NULL | Jenis pergerakan |
| quantity | DECIMAL(12,2) | NOT NULL | Jumlah perubahan |
| reference_number | VARCHAR(100) | NULL | Referensi |
| notes | TEXT | NULL | Catatan |
| created_by | BIGINT | FK → users.id | Pengguna |
| created_at | TIMESTAMP | NOT NULL | Waktu transaksi |

Catatan:
- Pergerakan stok menjadi catatan transaksi stok.
- Koreksi stok setelah resep DISPENSED masih merupakan keputusan bisnis terbuka.
- Rancangan ini belum menetapkan siapa yang berwenang melakukan koreksi.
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
| status | VARCHAR(30) | NOT NULL | Status invoice |
| issued_at | TIMESTAMP | NULL | Waktu diterbitkan |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

#### 5.7.2 invoice_items

Menyimpan rincian komponen tagihan.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Invoice item identifier |
| invoice_id | BIGINT | FK → invoices.id | Invoice |
| item_type | VARCHAR(50) | NOT NULL | Kategori item |
| description | VARCHAR(255) | NOT NULL | Deskripsi |
| quantity | DECIMAL(10,2) | NOT NULL | Jumlah |
| unit_price | BIGINT | NOT NULL | Harga satuan IDR |
| subtotal | BIGINT | NOT NULL | Subtotal IDR |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

#### 5.7.3 payments

Menyimpan transaksi pembayaran.

| Column | Type | Constraint | Description |
|---|---|---|---|
| id | BIGINT | PK | Payment identifier |
| invoice_id | BIGINT | FK → invoices.id | Invoice |
| payment_number | VARCHAR(50) | UNIQUE, NOT NULL | Nomor pembayaran |
| payment_method | VARCHAR(50) | NOT NULL | Metode pembayaran |
| amount | BIGINT | NOT NULL | Nominal IDR |
| status | VARCHAR(30) | NOT NULL | Status pembayaran |
| paid_at | TIMESTAMP | NULL | Waktu pembayaran |
| processed_by | BIGINT | FK → users.id | Kasir |
| created_at | TIMESTAMP | NOT NULL | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL | Waktu diperbarui |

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
- `medications.code`
- `appointments.appointment_number`
- `registrations.registration_number`
- `prescriptions.prescription_number`
- `invoices.invoice_number`
- `payments.payment_number`
- `refunds.refund_number`

Unique constraint tambahan:
- `encounters.registration_id`
- `medical_notes.encounter_id`
- `inventory_stocks.medication_id`
- Pivot key pada `role_user` dan `permission_role`.

Aturan keunikan antrean harus ditetapkan berdasarkan tanggal dan klinik.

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
| registrations | patient_id, registration_date | Riwayat registrasi |
| registrations | registration_date, clinic_name | Daftar registrasi klinik |
| queues | queue_date, clinic_name, status | Monitoring antrean |
| encounters | patient_id | Riwayat encounter pasien |
| encounters | status | Daftar encounter berdasarkan status |
| diagnoses | encounter_id | Diagnosis dalam encounter |
| prescriptions | encounter_id | Resep berdasarkan encounter |
| prescription_items | prescription_id | Detail resep |
| stock_movements | medication_id, created_at | Riwayat pergerakan stok |
| invoices | invoice_number | Pencarian invoice |
| payments | invoice_id, status | Pembayaran berdasarkan invoice |
| refunds | payment_id | Riwayat refund |
| audit_logs | user_id, created_at | Aktivitas pengguna |
| audit_logs | module, entity_type, entity_id | Riwayat entitas |
| integration_logs | integration_type, status, created_at | Monitoring integrasi |

Catatan:
- Index final ditentukan berdasarkan query aktual.
- Hindari index berlebihan pada kolom yang jarang digunakan.
- Index untuk kolom status dan tanggal harus dievaluasi berdasarkan pola query.
- Index pencarian nama pasien dapat menggunakan strategi pencarian yang sesuai kebutuhan implementasi.

---

## 8. Transaction Integrity

### 8.1 Registration Transaction

Saat registrasi:
1. Validasi pasien.
2. Validasi appointment jika tersedia.
3. Simpan registrasi.
4. Buat data antrean apabila proses registrasi memenuhi aturan antrean.
5. Catat aktivitas penting.

Operasi yang saling bergantung harus menggunakan database transaction.

### 8.2 Encounter Transaction

Saat encounter dibuat:
1. Validasi registrasi.
2. Validasi bahwa registrasi belum memiliki encounter aktif/terkait.
3. Buat encounter.
4. Simpan perubahan status terkait.
5. Catat aktivitas penting.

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
1. Validasi invoice.
2. Validasi nominal pembayaran.
3. Simpan transaksi pembayaran.
4. Perbarui status invoice sesuai hasil pembayaran.
5. Catat aktivitas penting.

Aturan pembayaran parsial, lebih dari satu pembayaran, dan status invoice final perlu ditetapkan pada tahap penyelarasan aturan bisnis sebelum implementasi.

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
| DB-OD-007 | Pembayaran parsial | To Confirm | Belum dipastikan dalam rancangan |
| DB-OD-008 | Aturan status invoice | To Confirm | Perlu pemetaan status final |
| DB-OD-009 | Master klinik dan jadwal dokter | To Confirm | Perlu diputuskan apakah membutuhkan tabel khusus |
| DB-OD-010 | Standar kode diagnosis | To Confirm | Perlu standar yang digunakan |
| DB-OD-011 | Detail identitas simulasi BPJS | To Confirm | Hanya untuk simulasi MVP |
| DB-OD-012 | Koreksi catatan klinis | To Confirm | Perlu aturan perubahan dan audit |

---

## 13. Architecture Decision Records

### ADR-DB-001 — Single Relational Database

**Status:** Proposed

MVP menggunakan satu database MySQL sebagai penyimpanan utama seluruh modul.

**Alasan:**
- Modular Monolith.
- Kompleksitas operasional lebih rendah.
- Konsistensi transaksi lebih mudah dijaga.
- Sesuai skala MVP satu fasilitas.

### ADR-DB-002 — Module Data Ownership

**Status:** Proposed

Setiap modul bertanggung jawab atas data yang dikelolanya. Modul lain mengakses data melalui kontrak internal yang disepakati.

**Alasan:**
- Menghindari ketergantungan langsung yang berlebihan.
- Menjaga batas modul.
- Mempermudah pengembangan dan pengujian.

### ADR-DB-003 — Reporting Query Strategy

**Status:** Approved

Reporting membaca data melalui query contract dari modul pemilik data. Tidak ada database reporting terpisah pada MVP.

**Alasan:**
- Sesuai keputusan pada Module Design.
- Menghindari duplikasi sumber data.
- Mengurangi kompleksitas MVP.

### ADR-DB-004 — Transaction History Preservation

**Status:** Proposed

Transaksi penting seperti Payment, Refund, dan Stock Movement mempertahankan histori dan tidak dihapus untuk melakukan koreksi.

**Alasan:**
- Menjaga keterlacakan transaksi.
- Mendukung audit.
- Mencegah hilangnya histori operasional.

---

## 14. Document Approval

| Reviewer | Status | Date | Notes |
|---|---|---|---|
| Product Owner | Pending Review | - | - |
| System Designer | Pending Review | - | - |
| Technical Reviewer | Pending Review | - | - |

**Final Status:** Draft — M1 Review

Dokumen ini belum menjadi dasar implementasi migration atau database sebelum disetujui.

---

## 15. Change Log

| Version | Date | Changes |
|---|---|---|
| 0.1 | 2026-12-12 | Initial database design draft |