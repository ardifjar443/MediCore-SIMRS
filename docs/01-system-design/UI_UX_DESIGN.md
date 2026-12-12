# UI/UX Design — MediCore SIMRS

**Project:** MediCore SIMRS  
**Document:** UI/UX Design  
**Version:** 0.5
**Status:** Approved  
**Last Updated:** 12 December 2026

---

## 1. Tujuan Dokumen

Dokumen ini mendefinisikan rancangan pengalaman pengguna dan antarmuka MediCore SIMRS untuk MVP.

Cakupan rancangan meliputi:

- Information architecture dan navigasi aplikasi.
- Struktur layout utama.
- Navigasi berdasarkan role dan permission.
- Inventaris halaman setiap modul.
- Design system dan komponen UI.
- Pola formulir, tabel, dialog, dan notifikasi.
- Responsive behavior.
- Accessibility.
- UI states dan acceptance criteria.

Dokumen ini menjadi acuan implementasi frontend setelah tahap desain sistem disetujui.

## 2. Prinsip Desain

MediCore SIMRS menggunakan pendekatan **Minimalist Clinical Dashboard**.

Prinsip utama:

1. **Clarity:** Informasi klinis dan administratif mudah dibaca.
2. **Efficiency:** Alur kerja dibuat ringkas untuk mengurangi langkah yang tidak diperlukan.
3. **Consistency:** Komponen dan pola interaksi konsisten di seluruh modul.
4. **Safety:** Aksi yang berdampak pada data klinis dan finansial harus jelas dan terkontrol.
5. **Accessibility:** Antarmuka dapat digunakan dengan keyboard dan memiliki kontras yang memadai.
6. **Responsive:** Layout dapat beradaptasi dengan ukuran layar desktop, tablet, dan perangkat mobile.
7. **Role Awareness:** Pengguna hanya melihat menu dan tindakan yang relevan dengan permission mereka.

## 3. Information Architecture

### 3.1 Struktur Navigasi Utama

Struktur navigasi aplikasi:

- Dashboard
- Patient Management
  - Patient List
  - Patient Detail
  - Create Patient (Master Pasien)
- Registration & Appointment
  - Appointment List
  - Appointment Detail
  - Outpatient Registration & Check-in
  - Clinics
  - Doctors
  - Doctor Schedules
- Queue Management
  - Queue Dashboard
  - Queue Detail
- Clinical / Encounter
  - Encounter List
  - Encounter Detail
  - Vital Signs
  - Nursing Notes
  - Diagnosis
  - Medical Procedures
  - Medical Notes
- Prescription & Pharmacy
  - Medication List
  - Prescription List
  - Prescription Detail
  - Inventory
  - Stock Movement
- Billing & Payment
  - Invoice List
  - Invoice Detail
  - Payment
  - Refund History
  - Service Tariffs
- Audit & Logging
  - Audit Log
  - Integration Log
- Integration
  - Integration Overview
  - BPJS Mock
  - SATUSEHAT Mock
- Reporting & Dashboard
  - Operational Reports
  - Registration Reports
  - Queue Reports
  - Clinical Reports
  - Pharmacy Reports
  - Financial Reports
- Administration
  - User Management
  - Role Reference (Read-only sampai OD-03 ditetapkan)
  - Permission Reference (Read-only sampai OD-03 ditetapkan)

Menu ditampilkan berdasarkan role dan permission pengguna. Daftar di atas merupakan inventaris navigasi sistem menggunakan istilah domain standar; label aktual pada antarmuka aplikasi menggunakan Bahasa Indonesia sesuai `PRD.md` §13.

### 3.2 Aturan Navigasi

- Sidebar menjadi navigasi utama pada desktop.
- Navigasi dapat diciutkan untuk memberikan ruang kerja lebih luas.
- Halaman memiliki breadcrumb untuk menunjukkan posisi pengguna.
- Halaman detail menyediakan navigasi kembali ke halaman daftar.
- Menu aktif memiliki indikator visual.
- Menu tanpa permission tidak ditampilkan.
- Akses langsung melalui URL tetap harus diverifikasi oleh backend.
- Navigasi frontend bukan mekanisme otorisasi.

## 4. Role-Based Navigation

Navigasi mengikuti matriks role dan permission dari dokumen `USER_ROLES.md`.

Gambaran navigasi:

| Role | Area navigasi utama |
|---|---|
| Super Admin | Dashboard dan administrasi sistem sesuai permission |
| IT Administrator | Dashboard dan administrasi teknis sesuai permission |
| Registration Staff | Pasien, appointment, registrasi, antrean sesuai permission |
| Doctor | Encounter dan informasi klinis yang diizinkan |
| Nurse | Encounter aktif yang ditugaskan dan data keperawatan |
| Pharmacist | Resep, obat, dan aktivitas farmasi sesuai permission |
| Cashier | Invoice dan pembayaran sesuai permission |

Catatan:

- Daftar ini hanya gambaran area kerja.
- Tidak ada hak akses baru yang diberikan melalui dokumen UI/UX.
- Super Admin tidak otomatis memperoleh akses klinis atau finansial.
- IT Administrator tidak otomatis memperoleh akses klinis atau finansial.
- Nurse hanya mengakses Encounter aktif yang ditugaskan.
- Pharmacist hanya mengakses resep yang relevan dengan proses dispensing.
- Cashier tidak otomatis memiliki kewenangan Void atau Refund.

## 5. Application Shell

### 5.1 Desktop Layout

Layout utama terdiri dari:

**Sidebar**
- Logo dan nama aplikasi.
- Navigasi modul.
- Menu aktif.
- Profil pengguna dan logout.

**Topbar**
- Breadcrumb.
- Judul halaman.
- Global Search bar (pencarian cepat pasien/registrasi sesuai hak akses, `FR-020`).
- Informasi pengguna yang sedang login.
- Area notifikasi apabila fitur notifikasi diimplementasikan.

**Main Content**
- Page title.
- Deskripsi singkat halaman jika diperlukan.
- Primary action.
- Filter atau pencarian.
- Konten utama berupa tabel, form, kartu informasi, atau dashboard.

### 5.2 Tablet Layout

- Sidebar dapat diciutkan.
- Tabel dapat menggunakan horizontal scrolling jika diperlukan.
- Form menyesuaikan lebar layar.
- Informasi penting tetap diprioritaskan.

### 5.3 Mobile Layout

- Sidebar berubah menjadi drawer.
- Konten menggunakan satu kolom.
- Tombol tindakan utama mudah dijangkau.
- Tabel dapat menggunakan horizontal scrolling atau alternatif tampilan ringkas.
- Informasi klinis dan finansial tidak boleh terpotong sehingga mengubah makna.

## 6. Dashboard Design

### 6.1 Dashboard Overview

Dashboard menampilkan ringkasan operasional sesuai permission pengguna.

Komponen yang dapat digunakan:

- Summary cards.
- Data statistik.
- Recent activities.
- Operational overview.
- Quick actions.

Data dashboard harus berasal dari sumber data yang sah melalui query contract modul terkait.

### 6.2 Dashboard Berdasarkan Role

Dashboard dapat menampilkan informasi berbeda berdasarkan role dan permission.

Contoh area informasi:

- Registration Staff: ringkasan registrasi dan appointment.
- Doctor: ringkasan pekerjaan klinis yang dapat diakses.
- Nurse: ringkasan Encounter yang ditugaskan.
- Pharmacist: ringkasan aktivitas resep dan dispensing.
- Cashier: ringkasan invoice dan pembayaran sesuai permission.
- IT Administrator: informasi administratif teknis.
- Super Admin: ringkasan administrasi sistem sesuai permission.

Angka, statistik, dan informasi sensitif tidak boleh ditampilkan jika pengguna tidak memiliki permission yang sesuai.

## 7. Screen Inventory

### 7.1 Identity & Access

Halaman:

- Login.
- User List.
- User Detail.
- Create User.
- Edit User.
- Role Reference (read-only sesuai `GET /roles` sampai `OD-03` ditetapkan).
- Permission Reference (read-only sesuai `GET /permissions` sampai `OD-03` ditetapkan).

### 7.2 Patient Management

Halaman:

- Patient List.
- Create Patient (pendaftaran data master pasien baru).
- Patient Detail.
- Edit Patient.

Informasi pasien harus ditampilkan secara terstruktur dan hanya kepada pengguna yang memiliki akses.

### 7.3 Registration & Appointment

Halaman:

- Appointment List.
- Create Appointment.
- Appointment Detail (termasuk aksi Confirm, Check-in, Cancel, Mark No-show).
- Outpatient Registration Form (walk-in, termasuk penugasan awal Doctor dan Nurse).
- Registration Detail.
- Clinic List dan Form (termasuk `consultation_fee`).
- Doctor List dan Form.
- Doctor Schedule List dan Form.

Halaman master dokter, klinik, dan jadwal hanya tampil bagi role yang memiliki permission. Role tersebut belum ditetapkan pada M0 (`OD-03`).

Status appointment ditampilkan sesuai status yang telah ditetapkan pada PRD (`PLANNED`, `CONFIRMED`, `CHECKED_IN`, `CANCELLED`, `NO_SHOW`).

### 7.4 Queue Management

Halaman:

- Queue Dashboard.
- Queue List.
- Queue Detail.

Status antrean:

- WAITING
- CALLED
- SERVED
- SKIPPED
- NO_SHOW
- COMPLETED

Perubahan status harus mengikuti aturan bisnis dan permission dari backend.

### 7.5 Clinical / Encounter

Halaman:

- Encounter List.
- Encounter Detail (termasuk panel penugasan Doctor & Nurse untuk Registration Staff tanpa menampilkan isi klinis).
- Vital Signs (Nurse pada Encounter aktif yang ditugaskan).
- Nursing Notes (Catatan keperawatan & keluhan awal oleh Nurse pada Encounter aktif yang ditugaskan).
- Diagnosis (kode ICD-10 wajib saat/setelah `DIAGNOSED`).
- Medical Procedures (kode ICD-9-CM wajib).
- Medical Notes (SOAP oleh Doctor).

Tampilan Encounter harus mengutamakan keterbacaan informasi klinis, identitas pasien, dan status pemeriksaan.

### 7.6 Prescription & Pharmacy

Halaman:

- Medication List (termasuk `unit_price`).
- Medication Detail & Edit.
- Prescription List.
- Prescription Detail (termasuk alasan pembatalan sebelum `DISPENSED`).
- Inventory Overview (termasuk indikator stok di bawah `minimum_stock` dan form Stock-In).
- Stock Movement.

Status Prescription dan tindakan pembatalan harus mengikuti aturan bisnis pada PRD.

### 7.7 Billing & Payment

Halaman:

- Invoice List.
- Invoice Detail (termasuk aksi Issue `DRAFT → ISSUED`).
- Payment Form.
- Payment History (termasuk unduh/cetak kuitansi PDF untuk Payment `SUCCESS`).
- Refund History.
- Service Tariffs (hanya bagi role berwenang sesuai `OD-03`).

Informasi transaksi harus memperlihatkan hubungan antara Invoice, Payment, dan Refund.

Refund ditampilkan sebagai transaksi tersendiri yang merujuk pada Payment asal. UI tidak boleh menghapus atau mengubah riwayat Payment berhasil.

### 7.8 Audit & Logging

Halaman:

- Audit Log List.
- Audit Log Detail.
- Integration Log List (termasuk aksi Retry untuk log gagal).
- Integration Log Detail.

Data audit hanya ditampilkan kepada pengguna yang memperoleh permission. UI tidak boleh menyediakan tindakan untuk mengubah atau menghapus catatan audit melalui fitur operasional biasa.

### 7.9 Integration

Halaman:

- Integration Overview.
- BPJS Mock (Eligibility Check).
- SATUSEHAT Mock (Patient Sync & Clinical Encounter Sync).

Catatan: Daftar dan detail Integration Log dikelola pada §7.8 Audit & Logging (`L-03`). Seluruh integrasi pada MVP menggunakan adapter simulasi. UI harus memberikan penanda yang jelas bahwa layanan tersebut merupakan simulasi, bukan koneksi produksi.

### 7.10 Reporting & Dashboard

Halaman:

- Operational Report.
- Registration Report.
- Queue Report.
- Clinical Report.
- Pharmacy Report.
- Financial Report.

Setiap laporan mengikuti query contract modul pemilik data dan permission pengguna.

## 8. Design System

### 8.1 Visual Direction

Karakter visual:

- Minimalist.
- Professional.
- Clinical.
- Clean.
- Information-focused.

Antarmuka mengutamakan ruang kosong yang cukup, hierarki visual yang jelas, dan tipografi yang mudah dibaca.

### 8.2 Color System

Palet warna konseptual:

| Token | Penggunaan |
|---|---|
| Primary | Tombol utama dan elemen identitas aplikasi |
| Secondary | Elemen pendukung |
| Background | Latar halaman |
| Surface | Kartu, panel, dan kontainer |
| Text Primary | Teks utama |
| Text Secondary | Teks pendukung |
| Border | Garis pemisah |
| Success | Status berhasil |
| Warning | Status peringatan |
| Danger | Status berisiko atau gagal |
| Info | Informasi umum |

Warna final dan kode HEX akan ditetapkan pada tahap visual refinement.

Warna status tidak boleh menjadi satu-satunya penanda makna. Sertakan teks atau ikon yang sesuai.

### 8.3 Typography

Typography harus:

- Mudah dibaca.
- Memiliki hierarki heading yang konsisten.
- Menggunakan ukuran teks yang sesuai untuk informasi padat.
- Menjaga keterbacaan angka, tanggal, dan nominal uang.

Pilihan font final ditetapkan pada tahap visual refinement.

### 8.4 Spacing & Layout

Gunakan sistem spacing yang konsisten untuk:

- Page padding.
- Section spacing.
- Card padding.
- Form spacing.
- Table cell spacing.
- Modal spacing.

Layout harus menjaga konsistensi antarhalaman.

## 9. Reusable UI Components

Komponen yang direncanakan:

### 9.1 Navigation Components

- AppSidebar.
- SidebarItem.
- AppHeader.
- Breadcrumb.
- UserMenu.

### 9.2 Data Display Components

- DataTable.
- StatusBadge.
- SummaryCard.
- DetailCard.
- EmptyState.
- Pagination.
- SearchInput.
- FilterPanel.

### 9.3 Form Components

- TextInput.
- SelectInput.
- DateInput.
- TextArea.
- Checkbox.
- RadioGroup.
- FormField.
- FormError.
- FormActions.

### 9.4 Feedback Components

- Alert.
- Toast.
- ConfirmationDialog.
- LoadingIndicator.
- ErrorState.
- PermissionDenied.

### 9.5 Domain Components

- PatientSummary.
- AppointmentStatus.
- QueueStatus.
- EncounterStatus.
- PrescriptionStatus.
- InvoiceStatus.
- PaymentSummary.

Komponen domain harus menggunakan istilah dan status yang sama dengan aturan bisnis backend.

## 10. Form Design Pattern

Standar formulir:

1. Label harus jelas.
2. Field wajib harus ditandai.
3. Validasi dilakukan di frontend untuk pengalaman pengguna.
4. Backend tetap menjadi sumber validasi utama.
5. Pesan kesalahan harus menjelaskan cara memperbaiki input.
6. Tombol submit memiliki loading state.
7. Pengguna mendapat umpan balik setelah proses berhasil atau gagal.
8. Data yang sudah diisi tidak boleh hilang tanpa alasan yang jelas.
9. Form yang mengubah data penting harus memiliki konfirmasi sesuai tingkat risiko.

Untuk form klinis dan finansial, informasi yang akan disimpan harus terlihat sebelum pengguna mengonfirmasi tindakan.

## 11. Table Design Pattern

Tabel harus mendukung kebutuhan operasional.

Fitur standar:

- Search.
- Filter.
- Sorting apabila relevan.
- Pagination.
- Loading state.
- Empty state.
- Error state.

Ketentuan:

- Kolom harus relevan dengan kebutuhan pengguna.
- Data sensitif hanya ditampilkan sesuai permission.
- Status menggunakan badge dan label teks.
- Aksi per baris mengikuti permission.
- Data tidak boleh dihapus hanya karena pengguna tidak melihatnya pada halaman aktif.
- Filter dan pagination harus mempertahankan konteks halaman jika memungkinkan.

## 12. Dialog dan Confirmation Pattern

Confirmation dialog digunakan untuk tindakan yang memiliki dampak signifikan.

Contoh:

- Membatalkan appointment.
- Mengubah status antrean.
- Membatalkan Prescription sebelum DISPENSED.
- Melakukan transaksi pembayaran.
- Melakukan tindakan finansial lain yang telah diizinkan.

Dialog harus menjelaskan:

- Tindakan yang akan dilakukan.
- Objek yang terdampak.
- Konsekuensi tindakan.
- Tombol konfirmasi dan pembatalan.

UI tidak boleh menambahkan kewenangan Void, Refund, atau koreksi stok yang belum diputuskan dalam dokumen bisnis.

## 13. UI State Standards

Setiap halaman yang mengambil data harus menangani kondisi berikut:

### 13.1 Loading

- Menampilkan indikator proses.
- Mencegah submit berulang jika transaksi sedang diproses.
- Menghindari tampilan kosong yang membingungkan.

### 13.2 Empty

- Menjelaskan bahwa belum ada data.
- Menampilkan tindakan berikutnya jika pengguna memiliki permission.

### 13.3 Error

- Menampilkan pesan yang mudah dipahami.
- Tidak menampilkan stack trace atau detail internal sistem.
- Memberikan opsi mencoba kembali jika sesuai.

### 13.4 Forbidden

- Menampilkan pesan akses ditolak.
- Tidak menampilkan data yang tidak diizinkan.
- Tidak mengandalkan penyembunyian menu sebagai satu-satunya pengamanan.

### 13.5 Success

- Memberikan konfirmasi tindakan berhasil.
- Menampilkan data terbaru jika relevan.
- Tidak mengklaim transaksi berhasil sebelum backend memberikan hasil sukses.

## 14. Accessibility

Standar aksesibilitas:

- Semua kontrol interaktif dapat digunakan dengan keyboard.
- Focus indicator harus terlihat.
- Label form harus terhubung dengan input.
- Kontras teks dan latar harus memadai.
- Ikon penting memiliki label atau keterangan.
- Status tidak hanya dibedakan berdasarkan warna.
- Dialog harus memiliki fokus yang terkelola.
- Tabel memiliki struktur header yang jelas.

## 15. Security & Privacy Considerations

- UI hanya menampilkan data sesuai permission.
- Backend tetap melakukan authorization untuk setiap request.
- Data pasien tidak boleh muncul pada halaman yang tidak berwenang.
- Informasi sensitif tidak boleh dimasukkan ke pesan error.
- Data simulasi harus digunakan selama pengembangan dan demonstrasi.
- Session timeout dan logout mengikuti kebijakan autentikasi yang nantinya disepakati.
- Audit Log tidak dapat dimodifikasi melalui antarmuka operasional biasa.
- Tidak boleh menyimpan data sensitif secara tidak perlu di browser storage.

## 16. Frontend Implementation Constraints

Implementasi frontend nantinya mengikuti stack yang telah disepakati:

- React dengan JSX.
- Inertia.js.
- Tailwind CSS.
- Vite.
- npm.
- Laravel sebagai backend.

Ketentuan:

- Tidak menggunakan TypeScript.
- Komponen UI dibuat reusable.
- Logika otorisasi utama tetap berada di backend.
- Frontend tidak boleh menjadi sumber kebenaran status transaksi.
- Komunikasi dengan backend mengikuti rancangan API dan pola Inertia yang akan disepakati.
- Tidak menambahkan library UI tanpa persetujuan desain dan evaluasi kebutuhan.

### 16.1 Implementasi Bertahap

Atas instruksi Project Owner, implementasi UI dilanjutkan secara bertahap dengan tetap mengikuti RBAC dan keputusan bisnis yang telah disetujui.

Implementasi saat ini:

- Shell aplikasi responsif dengan menu berdasarkan policy backend.
- Dashboard berisi tindakan cepat tanpa angka operasional placeholder.
- Daftar dan formulir pasien memakai pola shell, loading, error, empty state, dan navigasi kembali yang konsisten.
- Halaman appointment, registrasi walk-in, dan antrean menggunakan API rawat jalan yang telah tersedia.
- Daftar encounter administratif dan pencatatan vital/catatan keperawatan tersedia dengan pembatasan akses berdasarkan penugasan; staf registrasi hanya melihat ringkasan kunjungan.
- Riwayat klinis ditampilkan tanpa aksi edit/koreksi historis pada irisan ini.
- Form appointment/registrasi mengambil opsi klinik dan penugasan aktif hanya setelah otorisasi create; halaman master klinik/dokter/jadwal belum tersedia sampai OD-03 diputuskan.
- Ketika belum ada klinik aktif, form menjelaskan hambatan dan menonaktifkan submit; sistem tidak membuat master klinik sintetis secara otomatis.

## 17. UI/UX Acceptance Criteria

| ID | Kriteria | Status |
|---|---|---|
| UI-001 | Navigasi mengikuti struktur modul yang disepakati | Approved |
| UI-002 | Menu ditampilkan berdasarkan role dan permission | Approved |
| UI-003 | Backend tetap memvalidasi seluruh akses | Approved |
| UI-004 | Layout mendukung desktop, tablet, dan mobile | Approved |
| UI-005 | Form memiliki validasi dan pesan kesalahan | Approved |
| UI-006 | Tabel mendukung pencarian dan pagination sesuai kebutuhan | Approved |
| UI-007 | Halaman menangani loading, empty, error, dan forbidden state | Approved |
| UI-008 | Tindakan penting memiliki konfirmasi yang sesuai | Approved |
| UI-009 | Data klinis dan finansial mengikuti pembatasan akses | Approved |
| UI-010 | Komponen UI konsisten antar modul | Approved |
| UI-011 | Integrasi mock diberi penanda simulasi | Approved |
| UI-012 | UI tidak menambahkan aturan bisnis yang belum disetujui | Approved |

## 18. Open Design Decisions

Hal-hal berikut masih memerlukan pembahasan:

1. Warna final dan kode HEX design system.
2. Font utama aplikasi.
3. Pilihan library komponen UI.
4. Strategi notifikasi dan notification center.
5. Format tampilan tabel pada mobile.
6. Format cetak dokumen dan bukti pembayaran.
7. Dashboard default untuk setiap role.
8. Detail tampilan alur Void dan Refund setelah SOP dan kewenangannya disepakati.
9. Detail tampilan koreksi stok setelah DISPENSED setelah kebijakan ditetapkan.
10. Detail akses Clinical Audit Log.
11. Detail informasi dan filter pada setiap laporan.

Daftar lengkap Open Decisions bisnis M0 dan M1 (termasuk permission master/laporan `OD-03` dan otorisasi Void/Refund) mengacu pada `M1_REVIEW_REPORT.md` §5. Keputusan yang belum disepakati tidak boleh dianggap sebagai requirement final.

## 19. Document Approval

| Item | Value |
|---|---|
| Document Status | Approved |
| Reviewed By | Project Owner & System Designer |
| Approved By | Project Owner |
| Approval Date | 12 Desember 2026 |

Dokumen ini menjadi acuan desain UI/UX M1; implementasi frontend berjalan bertahap berdasarkan instruksi Project Owner. Keputusan akses atau aturan bisnis yang masih terbuka tetap tidak diaktifkan secara otomatis.

## 20. Change Log

| Version | Date | Changes |
|---|---|---|
| 0.1 | 2026-12-12 | Initial UI/UX design draft |
| 0.2 | 2026-12-12 | Master klinik/dokter/jadwal (C-06) dan tindakan medis (C-07) |
| 0.3 | 2026-12-12 | Rename ke `UI_UX_DESIGN.md` (L-01), hapus duplikasi menu (L-03), tambah Nursing Notes (H-07), penugasan C-02, Service Tariffs (H-08), Global Search, Receipt PDF, SATUSEHAT Encounter Sync/Retry (H-09), dan persetujuan status menjadi Approved |
| 0.4 | 2026-12-12 | Catat otorisasi implementasi frontend bertahap, shell responsif, alur rawat jalan, empty/error states, dan batas master data OD-03 |
| 0.5 | 2026-12-12 | Catat daftar encounter administratif serta UI pencatatan vital dan catatan keperawatan dengan akses sesuai penugasan |