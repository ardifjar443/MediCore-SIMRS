# Module Design — MediCore SIMRS

## 1. Document Information

- **Project:** MediCore SIMRS
- **Document:** Module Design
- **Version:** 0.3
- **Status:** Approved
- **Date:** 12 December 2026
- **Parent Phase:** M1 — System Design
- **Related Documents:**
  - `docs/00-product/PRD.md`
  - `docs/00-product/BUSINESS_PROCESS.md`
  - `docs/00-product/USER_ROLES.md`
  - `docs/00-product/ACCEPTANCE_CRITERIA.md`
  - `docs/01-system-design/SYSTEM_ARCHITECTURE.md`
  - `docs/01-system-design/DATABASE_DESIGN.md`
  - `docs/01-system-design/API_DESIGN.md`
  - `docs/01-system-design/SECURITY_DESIGN.md`
  - `docs/01-system-design/UI_UX_DESIGN.md`

---

## 2. Purpose

Dokumen ini mendefinisikan batas modul dan tanggung jawab domain setiap modul dalam MediCore SIMRS.

Tujuan utama:

1. Memastikan setiap modul memiliki tanggung jawab yang jelas.
2. Menentukan ownership terhadap data dan business rules.
3. Mengatur dependensi antar-modul.
4. Mencegah duplikasi business logic.
5. Menghindari circular dependency.
6. Menentukan pola komunikasi antar-modul.
7. Menjadi acuan untuk Database Design dan API Specification.
8. Menjadi panduan implementasi Modular Monolith pada tahap development.

Dokumen ini mendefinisikan desain logis modul, bukan implementasi source code atau struktur database final.

## 3. Module Design Principles

### 3.1 Domain Ownership

Setiap modul memiliki tanggung jawab terhadap domain bisnis tertentu.

Modul pemilik bertanggung jawab atas:

- Business rules.
- Validasi domain.
- Perubahan lifecycle.
- Konsistensi data.
- Operasi yang mengubah state domain.
- Penyediaan kontrak akses bagi modul lain.

Modul lain tidak boleh mengubah data milik modul tersebut secara langsung.

### 3.2 Single Responsibility

Setiap modul harus memiliki tujuan dan tanggung jawab utama yang dapat dijelaskan secara jelas.

Satu modul tidak boleh mengambil alih business rules modul lain hanya untuk mempermudah implementasi.

### 3.3 Controlled Dependencies

Dependensi antar-modul harus eksplisit.

Ketentuan:

- Modul boleh menggunakan kontrak publik modul lain.
- Modul tidak boleh bergantung pada detail internal modul lain.
- Circular dependency tidak diperbolehkan.
- Perubahan data harus dilakukan oleh modul pemilik.
- Ketergantungan harus mengikuti alur bisnis yang telah ditentukan.

### 3.4 Shared Infrastructure

Komponen teknis yang digunakan lintas modul dapat ditempatkan pada shared infrastructure, misalnya:

- Database connection.
- Logging infrastructure.
- File storage abstraction.
- Clock/time provider.
- Common exception handling.
- Authentication infrastructure.

Shared infrastructure tidak boleh menjadi tempat penumpukan business logic lintas domain.

### 3.5 Auditability

Operasi yang mengubah data penting atau mengakses data sensitif harus dapat ditelusuri melalui mekanisme Audit Log sesuai kebutuhan dan kebijakan akses.

---

## 4. Module Overview

MediCore SIMRS menggunakan 10 modul utama.

| No. | Module | Primary Responsibility |
|---|---|---|
| 1 | Identity & Access | Authentication, user, role, permission |
| 2 | Patient Management | Identitas dan demografi pasien |
| 3 | Registration & Appointment | Registrasi, appointment, serta master dokter, klinik/poli, dan jadwal dokter |
| 4 | Queue Management | Pembuatan dan lifecycle antrean |
| 5 | Clinical / Encounter | Encounter, vital signs, catatan keperawatan, diagnosis, tindakan medis, catatan medis |
| 6 | Prescription & Pharmacy | Resep, katalog obat, dispensing, inventory |
| 7 | Billing & Payment | Invoice, tarif tindakan, Payment, receipt, Refund |
| 8 | Audit & Logging | Audit trail dan aktivitas sistem |
| 9 | Integration | Mock BPJS dan mock SATUSEHAT |
| 10 | Reporting & Dashboard | Statistik dan informasi operasional |

### 4.1 Module Boundary Diagram

```mermaid
flowchart TB
    IA[Identity & Access]
    PM[Patient Management]
    RA[Registration & Appointment]
    QM[Queue Management]
    CE[Clinical / Encounter]
    PP[Prescription & Pharmacy]
    BP[Billing & Payment]
    AL[Audit & Logging]
    IN[Integration]
    RD[Reporting & Dashboard]

    RA --> IA
    QM --> IA
    CE --> IA
    PP --> IA
    BP --> IA
    PM --> IA
    IN --> IA
    RD --> IA
    AL --> IA

    RA --> PM
    QM --> RA
    CE --> PM
    CE --> RA
    CE --> QM
    PP --> CE
    BP --> RA
    BP --> CE
    BP --> PP

    IN --> PM
    IN --> CE

    RD --> PM
    RD --> RA
    RD --> QM
    RD --> CE
    RD --> PP
    RD --> BP

    PM -.-> AL
    RA -.-> AL
    QM -.-> AL
    CE -.-> AL
    PP -.-> AL
    BP -.-> AL
    IN -.-> AL
```

**Diagram interpretation:**

- Garis penuh (`A --> B`) berarti modul `A` **bergantung pada** (`depends on`) kontrak modul `B` (bersifat asiklik / bebas circular dependency).
- Garis putus-putus (`-.-> AL`) menggambarkan pengiriman audit event melalui shared `Audit Interface` ke Audit & Logging.
- Diagram menunjukkan hubungan kontrak antar-domain, bukan izin untuk melakukan akses langsung ke tabel modul lain.
- Orkestrasi lintas modul (seperti alur Check-in yang membentuk Registration, Queue, dan Encounter) dilakukan pada Application Layer.

---

## 5. Module Specifications

## 5.1 Identity & Access Module

### Purpose

Mengelola identitas pengguna, autentikasi, role, permission, dan kontrol akses aplikasi.

### Responsibilities

- User account management.
- Authentication.
- Role management.
- Permission management.
- Role assignment.
- User activation dan deactivation.
- Authorization integration.
- Session-related access control.

### Main Domain Concepts

- User
- Role
- Permission
- UserRole
- RolePermission

Nama tersebut merupakan konsep domain awal, bukan keputusan nama tabel final.

### Data Ownership

Modul ini menjadi pemilik data:

- User account.
- Role.
- Permission.
- Hubungan user dengan role.
- Hubungan role dengan permission.

### Business Rules

1. User harus terautentikasi sebelum mengakses resource yang dilindungi.
2. Permission harus diperiksa pada backend.
3. Role tidak otomatis memberikan akses yang tidak didefinisikan.
4. Super Admin tidak otomatis memiliki akses klinis dan finansial.
5. IT Administrator tidak memiliki akses klinis dan finansial.
6. Contextual authorization harus diperiksa melalui Policies.
7. User yang dinonaktifkan tidak boleh melanjutkan akses sesuai kebijakan autentikasi.
8. Perubahan hak akses harus dapat ditelusuri.

### Dependencies

**Depends On:**
- Tidak memiliki dependensi domain terhadap modul bisnis lain.
- Menggunakan shared `Audit Interface` (Audit & Logging) untuk pencatatan aktivitas administrasi dan keamanan.

**Consumed By:**
- Seluruh modul bisnis dan teknis (untuk konteks identitas dan hasil authorization).

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Data demografi pasien.
- Data klinis.
- Transaksi keuangan.
- Pengelolaan antrean.

---

## 5.2 Patient Management Module

### Purpose

Mengelola identitas dan informasi demografi pasien sebagai sumber data utama identitas pasien.

### Responsibilities

- Patient registration data ownership.
- Patient demographic management.
- Medical record identity management.
- Patient search.
- Patient profile.
- Patient demographic updates.
- Patient identity validation.

### Main Domain Concepts

- Patient
- Medical Record Number (MRN)
- Patient Demographic

### Data Ownership

Modul ini memiliki ownership terhadap:

- Patient identity.
- Nama dan informasi demografi.
- Nomor rekam medis.
- Informasi identitas pasien lainnya sesuai ruang lingkup MVP.

### Business Rules

1. Setiap pasien harus memiliki identitas internal yang unik.
2. Nomor rekam medis harus mengikuti aturan pembentukan identitas yang disepakati.
3. Pencarian pasien tidak boleh mengungkap data di luar hak akses user.
4. Perubahan data demografi harus dapat ditelusuri.
5. Data pasien yang telah memiliki riwayat pelayanan tidak boleh dihapus secara sembarangan.
6. Identitas pasien menjadi referensi bagi Appointment dan Encounter.
7. Data NIK pada lingkungan demo harus menggunakan data sintetis atau mekanisme penyamaran sesuai ketentuan M0.

### Dependencies

**Depends On:**
- Identity & Access untuk authentication dan authorization.
- Audit & Logging (melalui `Audit Interface`) untuk pencatatan aktivitas sensitif.

**Consumed By:**
- Registration & Appointment untuk registrasi pelayanan.
- Clinical / Encounter untuk referensi identitas pasien.
- Integration untuk kebutuhan mapping identitas pada mock integration.
- Reporting & Dashboard untuk informasi agregat.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Diagnosis.
- Vital signs.
- Prescription.
- Invoice.
- Payment.

---

## 5.3 Registration & Appointment Module

### Purpose

Mengelola proses pendaftaran pelayanan rawat jalan dan jadwal Appointment pasien.

### Responsibilities

- Registration workflow.
- Appointment creation.
- Appointment confirmation.
- Appointment cancellation.
- Appointment status management.
- Registration validation.
- Patient-to-service registration association.
- Doctor profile management (terhubung dengan akun User milik Identity & Access).
- Clinic/poli management.
- Doctor schedule management.

### Main Domain Concepts

- Registration
- Appointment
- Outpatient Service
- Registration Status
- Doctor Profile
- Clinic
- Doctor Schedule

### Data Ownership

Modul ini memiliki ownership terhadap:

- Data registrasi pelayanan.
- Appointment.
- Status Appointment.
- Hubungan registrasi dengan pasien dan layanan.
- Profil dokter, klinik/poli (termasuk `consultation_fee`), dan jadwal dokter.

Akun, autentikasi, dan role dokter tetap dimiliki Identity & Access. Modul lain membaca master ini melalui kontrak query. Role yang berwenang mengelola master ini belum ditetapkan (tidak ada pada matriks M0).

### Business Rules

1. Registrasi harus terhubung dengan pasien yang valid.
2. Appointment harus terhubung dengan pasien dan layanan tujuan.
3. Appointment mengikuti lifecycle yang telah ditetapkan pada PRD.
4. Appointment yang telah dibatalkan harus mempertahankan histori.
5. Appointment yang ditandai NO_SHOW harus mengikuti kebijakan NO_SHOW yang disepakati.
6. Registrasi pelayanan dan check-in harus memenuhi persyaratan bisnis sebelum diteruskan ke antrean dan Encounter oleh Application Layer.
7. Perubahan status harus dapat ditelusuri.

### Dependencies

**Depends On:**
- Patient Management untuk identitas pasien.
- Identity & Access untuk authorization dan referensi akun User dokter.
- Audit & Logging (melalui `Audit Interface`) untuk aktivitas registrasi.

**Consumed By:**
- Queue Management untuk referensi registrasi dan klinik.
- Clinical / Encounter untuk referensi registrasi, klinik, dan master dokter (`doctors`).
- Billing & Payment untuk referensi registrasi dan tarif konsultasi poli (`consultation_fee`).
- Reporting & Dashboard untuk statistik registrasi dan appointment.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Penentuan diagnosis.
- Pemeriksaan klinis.
- Pembayaran.
- Dispensing obat.

---

## 5.4 Queue Management Module

### Purpose

Mengelola antrean pasien rawat jalan, termasuk pembuatan nomor antrean, pemanggilan, dan perubahan status.

### Responsibilities

- Queue generation.
- Queue numbering.
- Queue ordering.
- Queue calling.
- Queue skipping.
- Queue reactivation.
- Queue NO_SHOW.
- Queue completion.
- Queue status validation.

### Main Domain Concepts

- Queue
- Queue Number
- Queue Status
- Queue Assignment

### Data Ownership

Modul ini memiliki ownership terhadap:

- Queue record.
- Nomor antrean.
- Status antrean.
- Urutan antrean.
- Informasi pemanggilan dan perubahan status antrean.

### Business Rules

1. Nomor antrean harus unik berdasarkan lingkup poli dan tanggal yang ditentukan.
2. Pembuatan antrean secara bersamaan tidak boleh menghasilkan duplikasi nomor.
3. Queue mengikuti lifecycle yang ditetapkan pada PRD.
4. Queue berstatus SKIPPED hanya dapat diaktifkan kembali oleh user yang berwenang.
5. Reaktivasi harus mencatat alasan dan aktor.
6. Queue NO_SHOW mengikuti kebijakan yang belum ditetapkan pada M0.
7. Queue yang telah COMPLETED tidak boleh diperlakukan sebagai antrean aktif.
8. Setiap perubahan status harus divalidasi oleh modul pemilik.

### Dependencies

**Depends On:**
- Registration & Appointment untuk sumber registrasi dan klinik.
- Identity & Access untuk otorisasi.
- Audit & Logging (melalui `Audit Interface`) untuk pencatatan perubahan status dan reaktivasi.

**Consumed By:**
- Clinical / Encounter untuk konteks antrean pelayanan.
- Reporting & Dashboard untuk statistik antrean.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Pemeriksaan medis.
- Diagnosis.
- Resep.
- Pembayaran.

---

## 5.5 Clinical / Encounter Module

### Purpose

Mengelola proses pelayanan klinis rawat jalan dan dokumentasi rekam medis elektronik.

### Responsibilities

- Encounter creation.
- Encounter lifecycle.
- Vital signs recording.
- Nursing notes & initial screening recording (oleh Nurse pada Encounter aktif yang ditugaskan).
- Diagnosis recording.
- Medical procedure recording (ICD-9-CM).
- Medical notes (SOAP oleh Doctor).
- Clinical record management.
- Encounter completion.
- Clinical data access validation.

### Main Domain Concepts

- Encounter
- Vital Signs
- Nursing Note
- Diagnosis
- Medical Procedure
- Medical Note
- Clinical Record

### Data Ownership

Modul ini memiliki ownership terhadap:

- Encounter (termasuk penugasan `doctor_id` dan `nurse_id`).
- Vital signs.
- Catatan keperawatan (`nursing_notes`).
- Diagnosis.
- Tindakan/prosedur medis.
- Catatan medis dokter.
- Status pelayanan klinis.
- Hubungan data klinis dengan Encounter.

### Business Rules

1. Encounter harus terhubung dengan pasien dan registrasi yang valid.
2. Data klinis harus terhubung dengan Encounter yang sesuai.
3. Nurse hanya dapat mengakses Encounter aktif yang ditugaskan kepadanya sesuai ketentuan M0. Penugasan dilakukan oleh Registration Staff saat registrasi atau check-in; data penugasan dimiliki modul ini dan diubah melalui kontraknya.
4. Nurse mencatat tanda vital dan catatan keperawatan/keluhan awal pada Encounter aktif yang ditugaskan.
5. Doctor (`doctor_id` merujuk `doctors.id` pada modul Registration & Appointment) hanya dapat mengubah data klinis sesuai hak akses dan konteks pelayanan.
6. Diagnosis menggunakan standar ICD-10. Kode wajib ada agar Encounter dapat berubah menjadi DIAGNOSED, serta pada diagnosis yang ditambahkan atau diubah setelahnya. Tidak ada status diagnosis tambahan.
7. Tindakan medis dicatat oleh Doctor pada Encounter yang menjadi tanggung jawabnya dan wajib berkode ICD-9-CM. Tindakan bersifat opsional per Encounter dan tidak memiliki status tersendiri. Perubahan dan akses bacanya diaudit.
8. Encounter mengikuti lifecycle yang ditentukan pada PRD (`REGISTERED → EXAMINING → DIAGNOSED → COMPLETED`).
9. Encounter yang COMPLETED tidak boleh diperlakukan sebagai Encounter aktif.
10. Koreksi data klinis harus mempertahankan histori sesuai kebijakan audit.
11. Akses baca dan tulis data klinis harus melalui authorization backend serta menghasilkan Audit Log.

### Dependencies

**Depends On:**
- Patient Management untuk identitas pasien.
- Registration & Appointment untuk sumber kunjungan dan referensi master dokter (`doctors`).
- Queue Management untuk konteks antrean pelayanan.
- Identity & Access untuk authentication dan authorization (termasuk referensi akun `nurse_id`).
- Audit & Logging (melalui `Audit Interface`) untuk aktivitas baca dan tulis klinis.

**Consumed By:**
- Prescription & Pharmacy untuk referensi Encounter pada pembuatan resep.
- Billing & Payment untuk informasi layanan dan tindakan medis yang menjadi dasar penagihan.
- Integration untuk mock SATUSEHAT (pengiriman data klinis).
- Reporting & Dashboard untuk statistik Encounter dan klinis sesuai hak akses.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Pengelolaan stok obat.
- Dispensing.
- Pemrosesan pembayaran.
- Pengelolaan user dan permission.

---

## 5.6 Prescription & Pharmacy Module

### Purpose

Mengelola resep, katalog obat, persediaan obat, dan proses dispensing.

### Responsibilities

- Medication catalog.
- Medication information.
- Inventory management.
- Stock balance.
- Stock movement.
- Prescription creation support.
- Prescription finalization workflow.
- Prescription cancellation before dispensing.
- Dispensing.
- Stock validation.

### Main Domain Concepts

- Medication
- Medication Stock
- Stock Movement
- Prescription
- Prescription Item
- Dispensing Record

### Data Ownership

Modul ini memiliki ownership terhadap:

- Master obat (termasuk `unit_price` sebagai acuan harga obat).
- Data stok obat (termasuk `minimum_stock`).
- Mutasi stok.
- Prescription (termasuk histori pembatalan sebelum `DISPENSED`).
- Prescription item.
- Dispensing record.

### Business Rules

1. Prescription harus memiliki referensi Encounter yang valid.
2. Prescription dibuat dan difinalisasi oleh Doctor yang memiliki kewenangan.
3. Prescription FINALIZED yang belum DISPENSED dapat dibatalkan oleh user berwenang.
4. Pembatalan Prescription harus mempertahankan histori.
5. Prescription DISPENSED tidak boleh dihapus atau dibatalkan dengan menghilangkan histori dispensing.
6. Stok harus divalidasi sebelum dispensing.
7. Stok tidak boleh menjadi negatif.
8. Pengurangan stok harus konsisten dengan transaksi dispensing.
9. Pembatalan Prescription DISPENSED tidak otomatis mengembalikan stok.
10. Prosedur koreksi stok setelah DISPENSED tetap mengikuti keputusan stakeholder yang belum ditetapkan.

### Dependencies

**Depends On:**
- Clinical / Encounter untuk referensi klinis dan Encounter yang sah.
- Identity & Access untuk authorization.
- Audit & Logging (melalui `Audit Interface`) untuk aktivitas resep, stok, dan dispensing.

**Consumed By:**
- Billing & Payment untuk informasi item dan harga obat yang menjadi dasar penagihan.
- Reporting & Dashboard untuk statistik obat dan stok.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Diagnosis.
- Penentuan hak akses user.
- Pemrosesan pembayaran.
- Pengelolaan Invoice.

---

## 5.7 Billing & Payment Module

### Purpose

Mengelola tagihan pelayanan, Invoice, pembayaran, kuitansi, dan pencatatan Refund.

### Responsibilities

- Billing generation.
- Invoice creation.
- Invoice status management.
- Payment processing.
- Payment status management.
- Payment idempotency.
- Receipt generation.
- Refund transaction recording.
- Financial transaction history.

### Main Domain Concepts

- Invoice
- Invoice Item
- Service Tariff (tarif tindakan medis ICD-9-CM)
- Payment
- Payment Reference
- Refund
- Receipt

### Data Ownership

Modul ini memiliki ownership terhadap:

- Invoice.
- Invoice items.
- Master tarif tindakan (`service_tariffs`).
- Payment.
- Refund records.
- Receipt.
- Histori transaksi keuangan.

### Business Rules

1. Invoice harus memiliki referensi pelayanan atau sumber tagihan yang valid.
2. Invoice mengikuti lifecycle yang ditetapkan pada PRD (`DRAFT → ISSUED → PAID`, serta `ISSUED → VOIDED`).
3. Perhitungan tagihan otomatis menggunakan `consultation_fee` dari klinik (`Registration & Appointment`), `service_tariffs` untuk tindakan medis (`Clinical / Encounter`), dan `unit_price` obat dari resep (`Prescription & Pharmacy`).
4. Payment harus mengacu pada Invoice.
5. Payment yang berhasil tidak boleh dihapus untuk menghilangkan histori transaksi.
6. Payment idempotency harus mencegah transaksi ganda.
7. Kegagalan transaksi tidak boleh menghasilkan status SUCCESS yang tidak valid.
8. Refund merupakan transaksi terpisah yang merujuk Payment asli.
9. Refund tidak boleh menghapus histori Payment asli.
10. Refund tidak otomatis mengubah Invoice menjadi VOIDED.
11. Cashier tidak otomatis memiliki kewenangan Void atau Refund.
12. Otorisasi Void dan Refund harus mengikuti keputusan stakeholder.
13. Operasi finansial penting harus memiliki Audit Log.
14. MVP hanya mendukung Full Payment, dengan maksimal satu Payment SUCCESS per Invoice; riwayat Payment dipertahankan.
15. Status Invoice (DRAFT, ISSUED, PAID, VOIDED) dan Payment (PENDING, SUCCESS, FAILED) mengikuti PRD §12.5 dan §12.6.

### Dependencies

**Depends On:**
- Registration & Appointment untuk informasi kunjungan dan `consultation_fee` klinik.
- Clinical / Encounter untuk informasi layanan dan tindakan medis yang menjadi dasar penagihan.
- Prescription & Pharmacy untuk informasi obat dan `unit_price` yang menjadi dasar penagihan.
- Identity & Access untuk authorization.
- Audit & Logging (melalui `Audit Interface`) untuk pencatatan transaksi.

**Consumed By:**
- Reporting & Dashboard untuk statistik finansial yang telah dibatasi hak aksesnya.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Penentuan diagnosis.
- Pengelolaan data demografi pasien.
- Pengelolaan stok obat.
- Pengaturan user dan permission.

---

## 5.8 Audit & Logging Module

### Purpose

Menyediakan mekanisme pencatatan aktivitas sistem, perubahan data penting, dan akses terhadap data sensitif.

### Responsibilities

- Audit event recording.
- Actor identification.
- Resource identification.
- Action recording.
- Timestamp recording.
- Audit event retrieval.
- Technical application logging coordination.
- Audit traceability.

### Main Domain Concepts

- Audit Event
- Actor
- Resource
- Action
- Timestamp
- Correlation ID

### Data Ownership

Modul ini memiliki ownership terhadap:

- Audit event records.
- Informasi aktor.
- Informasi resource yang diakses atau diubah.
- Informasi aktivitas yang dicatat.

Technical application logs dan clinical audit records harus dibedakan berdasarkan tujuan dan kebijakan akses.

### Business Rules

1. Audit Log harus mencatat aktivitas penting sesuai kebutuhan M0.
2. Audit event harus memiliki aktor, tindakan, resource, dan waktu.
3. Aktivitas perubahan data sensitif harus dapat ditelusuri.
4. Audit Log tidak boleh menyediakan mekanisme untuk mengubah histori aktivitas secara sembarangan.
5. Akses terhadap audit log harus melalui authorization.
6. IT Administrator tidak otomatis memiliki akses ke audit log klinis.
7. Kebijakan retensi dan archiving tetap mengikuti keputusan stakeholder.
8. Audit logging tidak boleh mengekspos data sensitif secara berlebihan.
9. Akses baca RME wajib dicatat tanpa menyalin isi klinis. Ketentuan ini tidak menetapkan siapa yang boleh mengakses Clinical Audit Log.

### Dependencies

**Depends On:**
- Identity & Access untuk identitas aktor dan authorization pembacaan audit log.
- Infrastructure Logging untuk kebutuhan log teknis.

**Consumed By:**
- Seluruh modul bisnis sebagai tujuan pencatatan aktivitas melalui shared `Audit Interface`.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Business process transaksi.
- Perubahan status domain secara mandiri.
- Penentuan permission.
- Pengelolaan data klinis atau finansial.

---

## 5.9 Integration Module

### Purpose

Mengelola komunikasi MediCore SIMRS dengan sistem eksternal melalui adapter yang terisolasi dari domain inti.

### Responsibilities

- Integration adapter management.
- Mock BPJS.
- Mock SATUSEHAT.
- Request and response mapping.
- Correlation ID.
- Integration status.
- Timeout handling.
- Error handling.
- Retry handling.
- Integration Logs.

### Main Domain Concepts

- Integration Request
- Integration Response
- Integration Status
- Integration Log
- Correlation ID
- Provider Adapter

### Data Ownership

Modul ini memiliki ownership terhadap:

- Integration execution records.
- Integration status.
- Correlation ID.
- Integration Logs.
- Mapping teknis request dan response.

Modul ini bukan pemilik utama data pasien atau data klinis.

### Business Rules

1. Integrasi MVP menggunakan mock adapter.
2. Domain inti tidak boleh bergantung langsung pada detail implementasi provider.
3. Setiap proses integrasi harus dapat ditelusuri.
4. Error dan timeout harus ditangani secara eksplisit.
5. Retry harus mengikuti aturan yang ditentukan.
6. Mock response tidak boleh dianggap sebagai hasil validasi produksi.
7. Data sintetis digunakan untuk seluruh skenario pengembangan.
8. Integration Logs tidak boleh mengekspos data klinis yang tidak diperlukan.

### Dependencies

**Depends On:**
- Identity & Access untuk authorization operasional.
- Patient Management untuk kebutuhan mapping identitas pasien.
- Clinical / Encounter untuk kebutuhan mapping data klinis (mock SATUSEHAT).
- Audit & Logging (melalui `Audit Interface`) untuk pencatatan aktivitas integrasi.
- Infrastructure Logging untuk observability teknis.

**Consumed By:**
- Registration & Appointment / Application Layer (ketika memicu simulasi eligibility BPJS) dan modul terkait secara orkestrasi.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Business rules klinis.
- Pengelolaan identitas pasien.
- Pembuatan Invoice.
- Pemrosesan Payment.

---

## 5.10 Reporting & Dashboard Module

### Purpose

Menyediakan informasi operasional dan statistik yang dibutuhkan oleh user sesuai hak akses.

### Responsibilities

- Operational dashboard.
- Daily statistics.
- Patient visit statistics.
- Queue statistics.
- Encounter statistics.
- Pharmacy statistics.
- Financial statistics sesuai authorization.
- Aggregated reporting.
- Dashboard filtering.

### Main Domain Concepts

- Dashboard Metric
- Operational Report
- Aggregated Data
- Report Filter

### Data Ownership

Modul ini memiliki ownership terhadap:

- Definisi metrik dashboard.
- Definisi laporan.
- Konfigurasi agregasi dan filter.

Modul ini bukan pemilik data transaksi sumber.

### Business Rules

1. Statistik harus berasal dari data sumber yang valid.
2. Hak akses dashboard mengikuti role dan permission.
3. Data klinis tidak boleh ditampilkan kepada user yang tidak berhak.
4. Data finansial tidak boleh ditampilkan kepada user yang tidak berhak.
5. Agregasi tidak boleh membuka akses ke data detail yang tidak diizinkan.
6. Angka laporan harus konsisten dengan sumber datanya.
7. Perbedaan periode dan filter harus ditampilkan secara jelas.

### Dependencies

**Depends On:**
- Patient Management melalui kontrak query.
- Registration & Appointment melalui kontrak query.
- Queue Management melalui kontrak query.
- Clinical / Encounter melalui kontrak query yang dibatasi authorization.
- Prescription & Pharmacy melalui kontrak query.
- Billing & Payment melalui kontrak query yang dibatasi authorization.
- Identity & Access untuk authorization.

**Consumed By:**
- Tidak dikonsumsi oleh modul transaksi bisnis lain (hanya melayani Presentation Layer / dashboard & laporan).

### Reporting Strategy

1. Reporting & Dashboard menggunakan query terhadap sumber data melalui kontrak read/query modul pemilik.
2. Tidak ada database reporting terpisah pada MVP.
3. Reporting tidak memiliki ownership atas data transaksi sumber.
4. Reporting tidak boleh mengubah data sumber.
5. Query harus menerapkan batasan akses sesuai role dan permission.
6. Optimasi menggunakan read model khusus hanya dipertimbangkan jika kebutuhan performa telah dibuktikan melalui pengujian.

### Exclusions

Modul ini tidak memiliki tanggung jawab atas:

- Mengubah data transaksi sumber.
- Mengubah status Encounter.
- Mengubah stok obat.
- Memproses Payment.
- Mengubah hak akses user.

---

## 6. Cross-Module Business Workflows

Bagian ini mendefinisikan hubungan antar-modul berdasarkan proses bisnis MVP.

### 6.1 Outpatient Registration & Check-in Workflow

```mermaid
flowchart TD
    A[Registration Staff] --> B[Patient Management]
    B --> C[Application Check-in / Registration Service]
    C --> D[Registration & Appointment]
    C --> E[Queue Management]
    C --> F[Clinical / Encounter]
    C -.-> G[Audit & Logging]
```

Flow:

1. Registration Staff mencari atau membuat pasien melalui Patient Management.
2. Pada saat check-in appointment `CONFIRMED` atau registrasi walk-in, Application Service mengorkestrasi satu transaction boundary:
   - Mengubah Appointment menjadi `CHECKED_IN` (jika berasal dari Appointment) dan membuat `Registration`.
   - Memanggil Queue Management untuk men-generate nomor antrean unik secara concurrency-safe (`WAITING`).
   - Memanggil Clinical / Encounter untuk membuat `Encounter` berstatus `REGISTERED` beserta penugasan awal `doctor_id` dan `nurse_id` (opsional/sesuai ketersediaan).
3. Aktivitas penting dicatat melalui Audit & Logging.

### 6.2 Clinical Workflow

```mermaid
flowchart TD
    A[Encounter REGISTERED] --> B[Nurse: Vital Signs & Nursing Notes]
    B --> C[Encounter EXAMINING]
    C --> D[Doctor: Diagnosis, Procedures & Medical Notes]
    D --> E[Encounter DIAGNOSED]
    E --> F[Prescription & Pharmacy]
    F --> G[Dispensing]
    E --> H[Encounter COMPLETED]
```

Flow:

1. Encounter telah dibuat berstatus `REGISTERED` saat registrasi/check-in.
2. Nurse yang ditugaskan mencatat vital signs dan nursing notes/keluhan awal sehingga Encounter beralih ke `EXAMINING`.
3. Doctor yang ditugaskan melakukan pemeriksaan, mencatat diagnosis (kode ICD-10 wajib saat/setelah `DIAGNOSED`), tindakan medis ICD-9-CM (bila ada), dan medical notes (SOAP).
4. Doctor memfinalisasi diagnosis (`EXAMINING → DIAGNOSED`).
5. Doctor membuat dan memfinalisasi Prescription bila diperlukan.
6. Pharmacist melakukan dispensing sesuai kewenangan.
7. Doctor menyelesaikan Encounter (`DIAGNOSED → COMPLETED`).

### 6.3 Billing & Payment Workflow

```mermaid
flowchart TD
    A[Completed Service] --> B[Billing & Payment]
    B --> C[Invoice Issued]
    C --> D[Payment Processing]
    D --> E{Payment Result}
    E -->|Success| F[Invoice Paid]
    E -->|Failed| G[Invoice Remains Issued]
    F --> H[Receipt]
    F --> I[Refund Transaction if Authorized]
```

Flow:

1. Sumber layanan yang valid dikirimkan sebagai dasar pembuatan tagihan.
2. Billing & Payment membuat Invoice.
3. Cashier memproses pembayaran.
4. Payment SUCCESS mengubah Invoice menjadi PAID.
5. Payment gagal tidak boleh menghasilkan status SUCCESS.
6. Receipt dibuat berdasarkan pembayaran yang berhasil.
7. Refund, jika diizinkan, dicatat sebagai transaksi terpisah.

### 6.4 Mock Integration Workflow

```mermaid
flowchart TD
    A[Core Module] --> B[Integration Contract]
    B --> C[Provider Adapter]
    C --> D[Mock Provider]
    D --> E[Response Mapping]
    E --> F[Integration Status]
    F --> G[Integration Logs]
```

Flow:

1. Modul inti meminta operasi integrasi melalui kontrak.
2. Integration Module memilih adapter yang sesuai.
3. Adapter mengirim request ke mock provider.
4. Response dipetakan ke format internal.
5. Status integrasi dicatat.
6. Error, timeout, dan retry ditangani sesuai kebijakan.
7. Integration Logs menyediakan traceability.

---

## 7. Inter-Module Communication Rules

### 7.1 Communication Strategy

MediCore SIMRS menggunakan komunikasi internal berbasis Application Services dan interface internal.

Strategi ini dipilih untuk menjaga Modular Monolith tetap sederhana, mudah dipahami, dan mudah diuji pada MVP.

Ketentuan:

1. Komunikasi antar-modul dilakukan melalui kontrak internal yang terdefinisi.
2. Application Services mengorkestrasi use case lintas modul.
3. Command yang mengubah data harus diproses oleh modul pemilik data.
4. Query lintas modul dilakukan melalui kontrak read/query modul pemilik.
5. Modul tidak boleh mengakses detail internal modul lain secara langsung.
6. Domain Events bersifat opsional dan hanya digunakan ketika ada kebutuhan bisnis atau teknis yang jelas.
7. Event bus dan message broker tidak menjadi komponen wajib pada MVP.

### 7.2 Command Ownership

Command yang mengubah data harus diproses oleh modul pemilik domain.

Contoh:

- Perubahan data pasien diproses Patient Management.
- Perubahan status antrean diproses Queue Management.
- Perubahan status Encounter diproses Clinical / Encounter.
- Perubahan stok diproses Prescription & Pharmacy.
- Pembuatan Invoice dan Payment diproses Billing & Payment.

Modul pemanggil tidak boleh langsung mengubah tabel milik modul lain.

### 7.3 Query Access

Pembacaan data lintas modul dilakukan melalui kontrak query yang disediakan modul pemilik.

Ketentuan:

1. Modul pemilik menentukan informasi yang boleh dibaca modul lain.
2. Data yang dikembalikan harus dibatasi sesuai kebutuhan use case.
3. Authorization tetap berlaku pada setiap akses.
4. Modul konsumen tidak boleh bergantung pada struktur internal tabel modul lain.
5. Query agregat dashboard harus mengikuti batasan akses sumber data.
6. Reporting & Dashboard menggunakan kontrak query modul pemilik sebagai sumber informasi.
7. Reporting & Dashboard tidak boleh mengubah data transaksi sumber.

### 7.4 Domain Events

Domain Events bukan mekanisme komunikasi utama pada MVP.

Domain Event dapat digunakan jika terdapat kebutuhan yang jelas, misalnya:

- Pemberitahuan bahwa Encounter telah diselesaikan.
- Pemberitahuan bahwa Prescription telah difinalisasi.
- Pemberitahuan bahwa Payment telah berhasil.

Ketentuan:

- Event harus memiliki sumber modul yang jelas.
- Event tidak boleh digunakan untuk melewati authorization.
- Event tidak boleh menggantikan command ownership.
- Konsistensi transaksi dan penanganan kegagalan event harus dirancang sebelum implementasi.
- Penggunaan event harus didokumentasikan dan disetujui.

### 7.5 Circular Dependency Prevention

Circular dependency antar-modul dilarang.

Jika dua modul saling membutuhkan:

1. Identifikasi kebutuhan data masing-masing.
2. Tentukan modul pemilik setiap business rule.
3. Buat kontrak query atau command yang terdefinisi.
4. Gunakan Application Services untuk mengorkestrasi proses lintas modul.
5. Gunakan Domain Event hanya jika sesuai kebutuhan.
6. Hindari memindahkan business logic ke shared module hanya untuk menyelesaikan dependency.

## 8. Shared Components

Komponen berikut dapat digunakan bersama oleh beberapa modul:

| Shared Component | Responsibility | Constraint |
|---|---|---|
| Authentication Context | Identitas user aktif | Tidak mengambil alih authorization |
| Authorization Service | Pemeriksaan akses | Mengikuti role dan Policies |
| Audit Interface | Pencatatan aktivitas | Tidak mengubah business rules domain |
| Logging Interface | Logging teknis | Tidak menyimpan data sensitif tanpa kebutuhan |
| File Storage Interface | Penyimpanan file | Akses harus dikontrol |
| Clock Provider | Konsistensi waktu aplikasi | Mengikuti timezone Asia/Jakarta |
| Correlation ID | Penelusuran proses | Digunakan untuk integrasi dan proses terkait |
| Common Error Handling | Konsistensi error | Tidak menyembunyikan detail kegagalan internal yang dibutuhkan untuk diagnosis |

Shared components bukan modul bisnis tambahan dan tidak boleh menjadi tempat penumpukan domain logic.

---

## 9. Module Dependency Rules

Aturan dependensi:

1. Identity & Access menjadi penyedia konteks identitas dan authorization.
2. Patient Management menjadi pemilik identitas pasien.
3. Registration & Appointment bergantung pada identitas pasien.
4. Queue Management bergantung pada registrasi pelayanan.
5. Clinical / Encounter bergantung pada konteks pasien dan registrasi.
6. Prescription & Pharmacy bergantung pada konteks Encounter untuk resep.
7. Billing & Payment bergantung pada sumber layanan yang menjadi dasar tagihan.
8. Integration berkomunikasi melalui adapter dan kontrak.
9. Reporting & Dashboard membaca informasi sesuai hak akses.
10. Audit & Logging menerima aktivitas dari modul lain tanpa mengambil alih kepemilikan datanya.
11. Modul tidak boleh mengakses atau memodifikasi internal modul lain secara langsung.
12. Circular dependency tidak diperbolehkan.

---

## 10. Error Handling Across Modules

Setiap modul harus membedakan jenis kegagalan:

| Error Category | Description | Expected Handling |
|---|---|---|
| Validation Error | Input tidak memenuhi aturan | Tolak operasi dan kembalikan informasi validasi |
| Authorization Error | User tidak memiliki izin | Tolak akses |
| Domain Rule Violation | Transisi atau operasi tidak valid | Tolak perubahan state |
| Resource Not Found | Resource tidak ditemukan | Kembalikan hasil not found |
| Concurrency Conflict | Terjadi konflik perubahan bersamaan | Tangani konflik tanpa merusak konsistensi |
| Integration Failure | Provider gagal merespons | Catat kegagalan dan terapkan retry sesuai kebijakan |
| Persistence Failure | Database gagal memproses operasi | Jaga transaction consistency |
| Unexpected Error | Kesalahan yang tidak terduga | Catat secara teknis tanpa membocorkan data sensitif |

Detail HTTP response dan error code akan ditetapkan pada API Specification.

---

## 11. Module Testing Responsibilities

Setiap modul harus memiliki pengujian sesuai tanggung jawabnya.

| Module | Minimum Testing Focus |
|---|---|
| Identity & Access | Authentication, role, permission, authorization |
| Patient Management | Patient creation, identity uniqueness, demographic validation |
| Registration & Appointment | Registration flow, appointment lifecycle |
| Queue Management | Unique numbering, concurrency, lifecycle transition |
| Clinical / Encounter | Encounter lifecycle, clinical access, clinical data integrity |
| Prescription & Pharmacy | Prescription lifecycle, stock validation, dispensing |
| Billing & Payment | Invoice, payment idempotency, failure, refund history |
| Audit & Logging | Audit event completeness, access restriction |
| Integration | Mock response, timeout, failure, retry, correlation |
| Reporting & Dashboard | Metric consistency, data filtering, authorization |

Semua pengujian harus menggunakan data sintetis atau demo.

---

## 12. Open Design Decisions

Keputusan berikut masih perlu ditetapkan pada dokumen desain terkait:

1. Struktur folder dan namespace setiap modul.
2. Strategi implementasi domain events (bersifat opsional pada MVP sesuai ADR-MOD-002).
3. Optimasi read model khusus untuk laporan (hanya dipertimbangkan jika uji performa menunjukkan kebutuhan sesuai ADR-MOD-003).
4. Apakah modul Integration memerlukan asynchronous processing (queue worker).
5. Strategi pengelolaan file dan dokumen (termasuk penyimpanan/rendering kuitansi PDF).
6. Strategi audit event ketika operasi domain gagal.
7. Role yang berwenang mengelola master dokter, klinik/poli, jadwal dokter, serta master tarif tindakan (kepemilikan modul telah diputuskan).

Catatan: Pola komunikasi antar-modul (Application Services dan kontrak internal) serta strategi query reporting telah ditetapkan pada ADR-MOD-002 dan ADR-MOD-003. Seluruh Open Decisions bisnis M0 dan M1 mengacu pada satu daftar terpadu di `M1_REVIEW_REPORT.md` §5.

---

## 13. Architecture Decision Records

### ADR-MOD-001 — Module Boundary

- **Status:** Approved (12 Desember 2026)
- **Context:** MediCore SIMRS membutuhkan pemisahan domain yang jelas dalam Modular Monolith.
- **Decision:** Menggunakan 10 modul utama sebagaimana didefinisikan pada dokumen ini.
- **Consequence:** Setiap modul memiliki ownership terhadap domain dan business rules masing-masing.

### ADR-MOD-002 — Inter-Module Communication

- **Status:** Approved (12 Desember 2026)
- **Context:** MVP membutuhkan komunikasi antar-modul yang sederhana dan mudah diuji.
- **Decision:** Menggunakan Application Services dan internal interfaces sebagai mekanisme komunikasi utama.
- **Consequence:** Domain Events bersifat opsional. Event bus dan message broker tidak diwajibkan pada MVP.

### ADR-MOD-003 — Reporting Data Access

- **Status:** Approved (12 Desember 2026)
- **Context:** Dashboard membutuhkan informasi dari beberapa domain tanpa mengambil alih kepemilikan data.
- **Decision:** Reporting menggunakan query melalui kontrak read/query modul pemilik.
- **Consequence:** Tidak menggunakan database reporting terpisah pada MVP. Read model khusus dapat dipertimbangkan berdasarkan hasil pengujian performa.

### ADR-MOD-004 — Doctor, Clinic, and Schedule Ownership

- **Status:** Approved (keputusan user, 12 Desember 2026)
- **Context:** Manajemen dokter, klinik/poli, dan jadwal dokter termasuk MVP, tetapi belum memiliki modul pemilik.
- **Decision:** Dimiliki oleh Registration & Appointment; jumlah modul tetap 10.
- **Consequence:** Modul ini mengelola master data selain transaksi. Permission pengelolaannya tetap open decision.

---

## 14. Document Approval

| Reviewer | Status | Date | Notes |
|---|---|---|---|
| Product Owner | Approved | 2026-12-12 | Disetujui oleh Project Owner |
| System Designer | Approved | 2026-12-12 | Selaras lintas dokumen M1 |
| Technical Reviewer | Approved | 2026-12-12 | Siap sebagai acuan desain M1 |

**Final Status:** Approved

---

## 15. Change Log

| Version | Date | Changes |
|---|---|---|
| 0.1 | 2026-12-12 | Initial module design draft |
| 0.2 | 2026-12-12 | Koreksi Group 1 (C-04, H-05, H-06), C-06, dan C-07 |
| 0.3 | 2026-12-12 | Pisahkan Depends On/Consumed By (H-03), selaraskan alur check-in (H-02), tambah Nursing Notes (H-07) dan sumber tarif (H-08), perbaiki penomoran §5.5, Open Decisions (M-04, M-07), format ADR (L-04, M-05), dan persetujuan status menjadi Approved |

