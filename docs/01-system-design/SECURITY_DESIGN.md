# SECURITY DESIGN

**Project:** MediCore SIMRS  
**Document:** Security Design  
**Version:** 0.3  
**Status:** Approved  
**Architecture:** Modular Monolith  
**Backend:** Laravel 13  
**Frontend:** React + Inertia JSX  
**Database:** MySQL  
**Authentication:** Laravel Authentication  
**Authorization:** RBAC + Laravel Policies  
**Timezone:** Asia/Jakarta  
**Environment:** Local Development — Synthetic Data Only

---

## 1. Tujuan Dokumen

Dokumen ini mendefinisikan rancangan keamanan aplikasi MediCore SIMRS MVP.

Tujuan utama:
- Melindungi akun dan sesi pengguna.
- Membatasi akses berdasarkan role dan permission.
- Melindungi data pasien dan dokumentasi klinis.
- Menjaga integritas transaksi farmasi dan keuangan.
- Menyediakan audit trail untuk aktivitas penting.
- Mengurangi risiko akses tidak sah dan manipulasi data.
- Menetapkan standar keamanan sebelum aplikasi diimplementasikan.

Dokumen ini menjadi acuan implementasi keamanan pada tahap development dan pengujian.

## 2. Security Principles

Keamanan aplikasi mengikuti prinsip:

1. **Least Privilege:** Pengguna hanya memperoleh akses yang diperlukan.
2. **Defense in Depth:** Keamanan diterapkan pada beberapa lapisan aplikasi.
3. **Secure by Default:** Akses ditolak apabila tidak ada izin yang sesuai.
4. **Backend Enforcement:** Backend merupakan sumber keputusan otorisasi.
5. **Data Minimization:** Hanya data yang diperlukan yang ditampilkan dan diproses.
6. **Auditability:** Aktivitas penting dapat ditelusuri.
7. **Separation of Duties:** Kewenangan operasional dan persetujuan tidak boleh diasumsikan sama.
8. **Data Integrity:** Transaksi klinis, farmasi, dan keuangan harus terlindungi dari perubahan tidak sah.
9. **Synthetic Data:** MVP tidak menggunakan data pasien nyata.
10. **No Secret Exposure:** Password, token, dan credential tidak boleh terekspos.

## 3. Security Scope

### 3.1 In Scope

- Authentication.
- Session management.
- Authorization.
- Role dan permission management.
- Patient data protection.
- Clinical data protection.
- Pharmacy transaction protection.
- Financial transaction protection.
- Audit logging.
- API security.
- Input validation.
- Error handling.
- Backup security.
- Integration security.
- Security testing.

### 3.2 Out of Scope

- Integrasi keamanan dengan sistem produksi BPJS.
- Integrasi keamanan dengan SATUSEHAT produksi.
- Infrastruktur high availability.
- Security Operations Center.
- Enterprise Single Sign-On.
- Multi-facility access control.
- Penggunaan data pasien nyata.

---

## 4. Authentication Design

### 4.1 Authentication Mechanism

Aplikasi menggunakan **Laravel Session-based Authentication** (cookie session dengan perlindungan CSRF) yang selaras dengan React + Inertia.js (keputusan user 12 Desember 2026).

Rancangan:
- Login menggunakan email dan password.
- Password disimpan dalam bentuk hash.
- Pengguna harus memiliki akun aktif.
- Logout mengakhiri sesi pengguna dan meregenerasi token.
- Endpoint dan halaman terlindungi memerlukan autentikasi.
- Password tidak pernah dikembalikan melalui API.
- Pesan kegagalan login tidak boleh mengungkap apakah email terdaftar.
- **(Proposed) Pembatasan Percobaan Login:** Menerapkan rate limiting / throttling pada endpoint login (misalnya batas percobaan gagal per kombinasi email dan IP) untuk mencegah serangan brute-force (`M-06`).

### 4.2 Password Security

Ketentuan:
- Password harus di-hash menggunakan mekanisme hashing yang aman.
- Password tidak disimpan dalam bentuk plaintext.
- Password tidak ditulis ke log.
- Password tidak dikirim kembali ke frontend.
- Proses perubahan password harus memerlukan validasi identitas pengguna.
- Password reset menggunakan mekanisme yang aman apabila fitur tersebut termasuk dalam MVP.

Parameter kebijakan password seperti panjang minimum dan kompleksitas perlu disepakati sebelum implementasi.

### 4.3 Account Status

Akun pengguna memiliki status aktif/nonaktif.

| Condition | Expected Behavior |
|---|---|
| Active account | Dapat login jika credential valid |
| Inactive account | Login ditolak |
| Invalid password | Login ditolak |
| Unknown email | Login ditolak dengan pesan umum |
| Unauthenticated user | Akses resource terlindungi ditolak |

---

## 5. Session Management

Session digunakan untuk mempertahankan status autentikasi pengguna.

Ketentuan:
- Session harus dikelola oleh backend.
- Session ID tidak boleh terekspos dalam URL.
- Cookie session menggunakan pengaturan keamanan yang sesuai.
- Logout harus mengakhiri sesi.
- Session harus diperbarui setelah proses autentikasi.
- Session timeout perlu ditentukan berdasarkan kebutuhan operasional.
- Akses dari perangkat bersama harus mempertimbangkan risiko sesi tertinggal.
- Perlindungan CSRF diterapkan pada request yang menggunakan session cookie.

**Open Decision:** Durasi idle timeout dan absolute session lifetime belum ditentukan.

---

## 6. Authorization Design

### 6.1 Authorization Model

Sistem menggunakan Role-Based Access Control (RBAC) dan Laravel Policies.

Komponen:
- User.
- Role.
- Permission.
- Resource.
- Action.
- Policy.

Authorization dilakukan di backend pada setiap operasi yang dilindungi.

Frontend boleh menyembunyikan menu atau tombol yang tidak tersedia, tetapi hal tersebut bukan pengganti validasi permission backend.

### 6.2 Defined Roles

Role mengikuti hasil M0:

| Role | General Responsibility |
|---|---|
| Super Admin | Administrasi sistem sesuai permission |
| IT Administrator | Administrasi teknis sistem |
| Registration Staff | Registrasi pasien dan appointment |
| Doctor | Pelayanan dan dokumentasi klinis |
| Nurse | Pelayanan keperawatan sesuai penugasan |
| Pharmacist | Pengelolaan resep dan dispensing |
| Cashier | Operasional pembayaran |

Deskripsi ini bukan pemberian permission baru. Hak akses aktual tetap mengacu pada matriks RBAC M0.

### 6.3 Role Restrictions

Ketentuan khusus:
- Super Admin tidak otomatis memiliki akses klinis atau finansial.
- IT Administrator tidak memiliki akses klinis atau finansial secara default.
- Nurse hanya dapat mengakses Encounter aktif yang ditugaskan.
- Pharmacist hanya dapat mengakses resep yang relevan dengan proses dispensing.
- Cashier tidak memiliki kewenangan Void/Refund secara default.
- Akses audit log mengikuti kebijakan yang masih perlu diputuskan.

### 6.4 Permission Enforcement

Setiap operasi harus memeriksa:
1. Identitas pengguna.
2. Status akun.
3. Role dan permission.
4. Kepemilikan atau penugasan resource.
5. Status transaksi.
6. Aturan bisnis yang berlaku.

Jika salah satu syarat tidak terpenuhi, operasi ditolak.

---

## 7. Data Classification

Data dikelompokkan berdasarkan sensitivitas.

| Classification | Examples | Protection |
|---|---|---|
| Public | Informasi umum aplikasi | Dapat ditampilkan secara publik jika disetujui |
| Internal | Informasi operasional | Akses pengguna terautentikasi |
| Confidential | Identitas pasien dan transaksi | Akses terbatas sesuai permission |
| Restricted | Catatan klinis, informasi sensitif, credential | Akses sangat terbatas dan audit |

Data pasien, encounter, diagnosis, resep, pembayaran, dan refund tidak boleh dianggap sebagai data publik.

---

## 8. Patient Data Protection

Ketentuan:
- Data pasien hanya dapat diakses oleh pengguna yang memiliki permission.
- Informasi identitas tidak ditampilkan secara berlebihan.
- Pencarian pasien harus mengikuti authorization.
- Data pasien tidak boleh masuk ke log teknis tanpa sanitasi.
- Data pasien tidak boleh diekspos melalui URL atau parameter yang tidak diperlukan.
- Perubahan identitas pasien harus dapat ditelusuri.
- Data pasien tidak boleh digunakan untuk keperluan lain di luar ruang lingkup sistem.

MVP menggunakan data sintetis sehingga tidak boleh diisi dengan identitas pasien nyata.

---

## 9. Clinical Data Protection

Data klinis mencakup:
- Encounter.
- Vital signs.
- Nursing notes (catatan keperawatan & keluhan awal).
- Diagnosis.
- Tindakan/prosedur medis (termasuk audit akses baca dan perubahan).
- Medical notes.
- Prescription.

Ketentuan:
- Akses berdasarkan role, permission, dan konteks pelayanan.
- Nurse dibatasi pada Encounter aktif yang ditugaskan (`nurse_id`) untuk membaca RME yang relevan serta mencatat `vital_signs` dan `nursing_notes`.
- Registration Staff hanya berwenang menugaskan `doctor_id` dan `nurse_id` pada Encounter belum `COMPLETED` (`PATCH /encounters/{id}/assignment`), tanpa memperoleh akses baca isi klinis pada endpoint Encounter.
- Doctor mengakses data sesuai kewenangan pelayanan klinis.
- Pharmacist mengakses data resep yang relevan dengan dispensing.
- Perubahan data klinis harus tercatat.
- Catatan klinis tidak boleh dihapus sembarangan.
- Koreksi data harus mengikuti kebijakan perubahan dan audit.

**Open Decision:** Kebijakan akses Clinical Audit Log dan mekanisme koreksi catatan klinis belum ditetapkan.

---

## 10. Pharmacy Data Protection

Data farmasi mencakup:
- Master obat.
- Resep.
- Detail resep.
- Stok.
- Stock movements.

Ketentuan:
- Akses mengikuti permission Pharmacist dan role terkait.
- Finalisasi resep harus memeriksa status resep.
- Dispensing harus menjaga konsistensi resep dan stok.
- Stock movement harus dapat ditelusuri.
- Resep DISPENSED tidak boleh dihapus.
- Perubahan stok harus memiliki alasan dan histori.
- Koreksi stok tidak boleh dilakukan tanpa otorisasi.

**Open Decision:** Kewenangan koreksi stok setelah resep DISPENSED masih mengikuti keputusan bisnis M0.

---

## 11. Financial Data Protection

Data keuangan mencakup:
- Invoice.
- Invoice items.
- Payment.
- Refund.

Ketentuan:
- Akses mengikuti permission yang disepakati.
- Nominal transaksi harus divalidasi backend.
- Payment yang berhasil tidak boleh dihapus untuk memperbaiki kesalahan.
- Refund harus merujuk pada payment asal.
- Refund harus memiliki alasan.
- Perubahan transaksi harus dapat ditelusuri.
- Otorisasi Void dan Refund harus mengikuti kebijakan bisnis yang disetujui.

**Open Decision:** Pemisahan kewenangan pengajuan, persetujuan, dan pelaksanaan refund belum ditentukan.

---

## 12. API Security

Seluruh API mengikuti prinsip berikut:

1. Endpoint operasional memerlukan autentikasi.
2. Backend memeriksa permission.
3. Validasi input dilakukan di backend.
4. Mass assignment harus dibatasi.
5. Endpoint sensitif menggunakan rate limiting yang sesuai.
6. Response tidak boleh mengandung informasi internal.
7. Data hanya diberikan sesuai kebutuhan pengguna.
8. Status transaksi divalidasi sebelum perubahan.
9. Request yang gagal otorisasi tidak boleh mengubah data.
10. Operasi sensitif harus menghasilkan audit event.

### 12.1 HTTP Security & Transport/Storage Encryption

Untuk deployment:
- Gunakan HTTPS (usulan: **TLS 1.3** untuk komunikasi in-transit sesuai PRD §11).
- **(Proposed) Enkripsi At-Rest:** Data sensitif pada database/storage dan backup produksi dilindungi enkripsi **AES-256** atau mekanisme enkripsi disk/database yang setara (`M-06`).
- Gunakan secure cookie.
- Terapkan pengaturan CORS yang spesifik.
- Terapkan perlindungan CSRF sesuai mekanisme autentikasi session.
- Terapkan header keamanan HTTP yang sesuai.
- Hindari wildcard origin untuk aplikasi produksi.

---

## 13. Input Validation & Data Integrity

Semua input dari frontend dianggap tidak tepercaya.

Ketentuan:
- Validasi tipe data.
- Validasi panjang input.
- Validasi format.
- Validasi relasi database.
- Validasi status.
- Validasi otorisasi.
- Validasi batas nominal dan jumlah.
- Pencegahan SQL injection melalui mekanisme query yang aman.
- Pencegahan XSS melalui escaping dan sanitasi sesuai konteks.

Perubahan transaksi harus menggunakan mekanisme atomic transaction ketika beberapa perubahan saling bergantung.

---

## 14. Audit Logging

Aktivitas berikut wajib dapat ditelusuri:
- Login dan logout yang relevan untuk audit.
- Perubahan akun dan permission.
- Perubahan data pasien.
- Registrasi.
- Perubahan antrean (termasuk reaktivasi `SKIPPED` beserta alasan).
- Perubahan encounter (termasuk penugasan `doctor_id` / `nurse_id` dan transisi status).
- Perubahan catatan klinis (tanda vital, `nursing_notes`, diagnosis, tindakan medis, `medical_notes`).
- Finalisasi dan pembatalan resep.
- Dispensing.
- Pergerakan stok.
- Pembayaran.
- Refund.
- Operasi integrasi.
- Akses baca RME (detail dan riwayat encounter klinis, tanda vital, catatan keperawatan, diagnosis, tindakan medis, catatan klinis, dan resep).

Event akses baca RME mencatat User ID, Action, Resource ID, dan Timestamp tanpa menyalin isi klinis (FR-013). Pencatatan ini tidak menetapkan siapa yang boleh membaca atau meninjau Clinical Audit Log.

Audit record minimal:
- User ID.
- Action.
- Module.
- Entity type.
- Entity ID.
- Timestamp.
- Relevant before/after values jika diperlukan.

Ketentuan:
- Password tidak boleh masuk audit log.
- Token dan credential tidak boleh masuk audit log.
- Data sensitif harus diminimalkan.
- Audit log tidak menyediakan operasi edit atau delete umum.
- Akses audit log dibatasi.

**Open Decision:** Retensi, pengarsipan, dan kewenangan akses audit log masih menunggu keputusan bisnis.

---

## 15. Integration Security

Integrasi MVP menggunakan mock BPJS dan mock SATUSEHAT.

Ketentuan:
- Mock adapter tidak boleh menggunakan credential produksi.
- Payload harus divalidasi.
- Data yang dicatat ke integration log harus disanitasi.
- Error response tidak boleh mengungkap detail internal.
- Integrasi tidak boleh melewati authorization aplikasi.
- Setiap komunikasi penting harus dapat ditelusuri.
- Tidak ada koneksi produksi pada MVP.

---

## 16. Error & Exception Security

Informasi error yang ditampilkan kepada pengguna harus aman.

Tidak boleh mengekspos:
- Stack trace.
- SQL query.
- Password.
- Token.
- API key.
- Environment variable.
- File system path.
- Detail infrastruktur internal.

Kesalahan teknis dicatat melalui logging internal dengan informasi yang cukup untuk debugging tanpa membocorkan data sensitif.

---

## 17. Backup & Recovery Security

Backup database harus diperlakukan sebagai data sensitif.

Rancangan:
- Backup hanya dapat diakses pihak berwenang.
- File backup tidak disimpan pada direktori publik.
- Backup harus dilindungi dari akses tidak sah.
- Proses restore harus diuji.
- Backup tidak boleh dipindahkan tanpa kontrol akses.
- Backup production nantinya harus memiliki kebijakan retensi.

**Open Decision:** Jadwal backup, retensi, lokasi penyimpanan, dan target recovery belum ditentukan karena deployment belum masuk cakupan M1 ini.

---

## 18. Security Testing

Pengujian keamanan minimum:

| ID | Test Scenario | Expected Result |
|---|---|---|
| SEC-001 | Login menggunakan credential valid | Login berhasil |
| SEC-002 | Login dengan password salah | Login ditolak |
| SEC-003 | Akun nonaktif melakukan login | Login ditolak |
| SEC-004 | Pengguna tanpa autentikasi membuka endpoint terlindungi | HTTP 401 |
| SEC-005 | Pengguna tanpa permission mengakses resource | HTTP 403 |
| SEC-006 | Nurse membuka Encounter yang tidak ditugaskan | Akses ditolak |
| SEC-007 | Pharmacist membuka resource di luar kewenangan | Akses ditolak |
| SEC-008 | Cashier mencoba Refund tanpa otorisasi | Akses ditolak |
| SEC-009 | Request berisi input tidak valid | Validasi gagal |
| SEC-010 | Request mengandung payload berbahaya | Input ditolak atau diproses secara aman |
| SEC-011 | Pengguna mencoba menghapus Payment historis | Operasi ditolak |
| SEC-012 | Pengguna mencoba mengubah resep DISPENSED | Operasi ditolak sesuai aturan |
| SEC-013 | Pengguna mencoba mengakses audit log tanpa izin | Akses ditolak |
| SEC-014 | Error internal terjadi | Informasi internal tidak terekspos |
| SEC-015 | Payload integrasi mengandung credential | Credential tidak tersimpan dalam log |
| SEC-016 | Pengguna berwenang membaca RME | Audit event akses baca tercatat tanpa isi klinis |

---

## 19. Open Decisions

| ID | Item | Status | Notes |
|---|---|---|---|
| SEC-OD-001 | Session timeout | Open | Perlu durasi final |
| SEC-OD-002 | Password policy | Open | Panjang dan kompleksitas |
| SEC-OD-003 | Session-based vs token-based | Closed | Session-based authentication (Laravel session + CSRF untuk React/Inertia, keputusan user 12 Desember 2026) |
| SEC-OD-004 | MFA | To Confirm | Belum ditentukan untuk MVP |
| SEC-OD-005 | Clinical Audit Log access | Open | Mengikuti keputusan M0 |
| SEC-OD-006 | Audit retention | Open | Mengikuti keputusan M0 |
| SEC-OD-007 | Void/Refund authority | Open | Mengikuti keputusan M0 |
| SEC-OD-008 | Stock correction authority | Open | Mengikuti keputusan M0 |
| SEC-OD-009 | Backup policy | Open | Sebelum deployment |
| SEC-OD-010 | Security monitoring | To Confirm | Perlu disesuaikan dengan skala MVP |
| SEC-OD-011 | Permission tambahan M1 & makna "Assigned Billing/Payment" Cashier | Open | Mengikuti `M1_REVIEW_REPORT.md` §5 (`OD-02`, `OD-03`, `OD-06`) |

Daftar terpadu Open Decisions M0 dan M1 mengacu pada `M1_REVIEW_REPORT.md` §5.

---

## 20. Architecture Decision Records

### ADR-SEC-001 — Backend Authorization

**Status:** Approved (12 Desember 2026)

Seluruh authorization harus diperiksa di backend menggunakan RBAC dan Laravel Policies.

### ADR-SEC-002 — Least Privilege

**Status:** Approved (12 Desember 2026)

Pengguna hanya memperoleh akses berdasarkan role dan permission yang ditetapkan. Tidak ada akses klinis atau finansial otomatis untuk Super Admin dan IT Administrator.

### ADR-SEC-003 — Synthetic Data Only

**Status:** Approved (12 Desember 2026)

MVP hanya menggunakan data sintetis dan tidak boleh menggunakan data pasien nyata.

### ADR-SEC-004 — Auditability

**Status:** Approved (12 Desember 2026)

Aktivitas penting harus menghasilkan audit trail yang dapat ditelusuri. Detail retensi dan akses tetap menunggu keputusan bisnis.

---

## 21. Document Approval

| Reviewer | Status | Date | Notes |
|---|---|---|---|
| Product Owner | Approved | 2026-12-12 | Disetujui oleh Project Owner |
| System Designer | Approved | 2026-12-12 | Selaras lintas dokumen M1 |
| Technical Reviewer | Approved | 2026-12-12 | Siap sebagai acuan keamanan M1 |

**Final Status:** Approved

Dokumen ini telah disetujui sebagai rancangan keamanan M1; pelaksanaan implementasi security middleware, policy, dan konfigurasi tetap menunggu instruksi coding Project Owner.

---

## 22. Change Log

| Version | Date | Changes |
|---|---|---|
| 0.1 | 2026-12-12 | Initial security design draft |
| 0.2 | 2026-12-12 | Koreksi Group 1 (C-04) |
| 0.3 | 2026-12-12 | Tetapkan session-based auth (OD-01), tambah aturan C-02 & nursing notes (H-07), usulan rate limiting login & enkripsi AES-256/TLS 1.3 (M-06), selaraskan Open Decisions (M-07), dan persetujuan status menjadi Approved |