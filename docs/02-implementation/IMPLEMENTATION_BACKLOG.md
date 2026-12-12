# Backlog Implementasi Fitur — MediCore SIMRS

## Informasi Dokumen

- **Versi:** 1.0
- **Tanggal pembaruan:** 12 Desember 2026
- **Status:** Backlog kerja; tidak mengubah keputusan bisnis yang sudah disetujui
- **Cakupan:** Fitur MVP rawat jalan yang belum lengkap atau belum diimplementasikan

Dokumen ini merangkum selisih antara dokumentasi produk/desain yang disetujui dan implementasi yang tersedia di repository saat diperiksa. Gunakan bersama [Acceptance Criteria](../00-product/ACCEPTANCE_CRITERIA.md), [API Design](../01-system-design/API_DESIGN.md), [Database Design](../01-system-design/DATABASE_DESIGN.md), [Module Design](../01-system-design/MODULE_DESIGN.md), dan [User Roles](../00-product/USER_ROLES.md).

Status:

- **Sebagian:** alur dasar tersedia, namun kemampuan MVP yang tercantum di bawah belum lengkap.
- **Belum:** implementasi aplikasi belum tersedia.
- **Tertahan keputusan:** pekerjaan tidak boleh mengaktifkan aturan atau hak akses sebelum keputusan terkait disetujui pemilik.
- **Validasi:** implementasi ada, tetapi perlu dibuktikan terhadap acceptance criteria dan kondisi penggunaan yang ditentukan.

## Baseline Implementasi

Fitur berikut sudah memiliki implementasi lokal: autentikasi dan RBAC, pengelolaan pasien, appointment dan registrasi rawat jalan, antrean dasar, encounter, tanda vital dan catatan keperawatan, katalog/inventaris obat, serta resep sampai dispensing. Perubahan resep dan dispensing tersedia di worktree lokal saat backlog ini dibuat; pastikan perubahan tersebut sudah di-commit sebelum menjadikannya baseline branch bersama.

Dashboard saat ini menyediakan navigasi tindakan cepat, bukan laporan operasional. Ada model/tabel master klinik, dokter, jadwal, dan resep, tetapi keberadaan model atau tabel tidak berarti halaman dan API pengelolaannya sudah tersedia.

## Fitur yang Belum Lengkap

| ID | Fitur | Status | Prioritas |
|---|---|---|---|
| CLIN-01 | Penyelesaian dokumentasi klinis dan lifecycle Encounter | Sebagian | P1 |
| MASTER-01 | Pengelolaan master klinik, dokter, dan jadwal | Tertahan keputusan | P1 |
| BILL-01 | Tarif layanan, invoice, pembayaran, dan kuitansi | Belum | P1 |
| IAM-01 | Administrasi akun pengguna melalui aplikasi | Sebagian | P1 |
| INT-01 | Simulasi integrasi BPJS dan SATUSEHAT | Belum | P2 |
| OPS-01 | Dashboard operasional, pencarian global, dan akses laporan/audit | Sebagian | P2 |
| LIFE-01 | NO_SHOW dan reaktivasi antrean | Tertahan keputusan | P2 |
| DATA-01 | Kebijakan koreksi catatan klinis dan stok pasca-dispensing | Tertahan keputusan | P2 |
| QA-01 | Validasi MVP end-to-end dan concurrency | Belum | P1 |
| PROD-01 | Kesiapan operasional sebelum deployment produksi | Belum | Pra-produksi |

### CLIN-01 — Penyelesaian Dokumentasi Klinis dan Lifecycle Encounter

**Yang belum tersedia:**

- CRUD diagnosis pada Encounter dengan kode ICD-10 dan validasi katalog/kode yang disetujui.
- Perintah transisi Encounter `EXAMINING → DIAGNOSED → COMPLETED`, termasuk prasyarat diagnosis dan penolakan transisi tidak sah.
- Pembuatan, pembacaan, dan perubahan catatan medis dokter; perubahan harus menunggu kebijakan koreksi klinis.
- Pencatatan dan riwayat tindakan medis menggunakan kode ICD-9-CM.
- Endpoint dan UI perubahan penugasan dokter/perawat sebelum Encounter selesai, termasuk audit perubahan penugasan.
- Riwayat dan UI yang menggabungkan diagnosis, catatan medis, tindakan, tanda vital, catatan perawat, serta resep dengan akses sesuai penugasan.

**Batas yang harus dipertahankan:** Dokter hanya mengakses Encounter yang ditugaskan; Nurse hanya mengakses Encounter aktif yang ditugaskan. Akses baca RME dan perubahan klinis harus diaudit tanpa menyalin isi klinis ke audit log. Jangan mengimplementasikan koreksi catatan sampai DB-OD-012 diputuskan.

**Acuan:** FR-005, FR-006, FR-013; API Design §8.5; Database Design §5.5.

### MASTER-01 — Pengelolaan Master Klinik, Dokter, dan Jadwal

Tabel/model `clinics`, `doctors`, dan `doctor_schedules` sudah ada, tetapi belum ada UI/API CRUD untuk mengelolanya. Tanpa master aktif, pengguna tidak dapat menyiapkan opsi klinik dan dokter melalui alur administrasi aplikasi.

**Prasyarat:** Pemilik menetapkan role dan permission pengelola master serta master tarif sesuai OD-03 / API-OD-011. Sampai disetujui, jangan memberikan hak tulis baru atau membuat klinik/dokter sintetis otomatis.

**Pekerjaan setelah keputusan:** Buat alur pengelolaan klinik, profil dokter, jadwal, status aktif, validasi jadwal, audit perubahan, dan tampilan pilihan aktif pada appointment/registrasi.

**Acuan:** Module Design §5.3; UI_UX_DESIGN §10; DB-OD-009.

### BILL-01 — Tarif, Invoice, Pembayaran, dan Kuitansi

Belum ada implementasi modul billing dan payment.

**Cakupan:**

- Master tarif tindakan ICD-9-CM dan pengelolaan tarif sesuai kewenangan yang disetujui.
- Pembuatan invoice berdasarkan layanan rawat jalan, tarif konsultasi, tindakan, dan obat yang telah didispensing; simpan snapshot harga agar perubahan master tidak mengubah histori tagihan.
- Lifecycle invoice `DRAFT → ISSUED → PAID`, rincian tagihan, total IDR, dan tampilan untuk Cashier.
- Full payment dengan `Idempotency-Key`, validasi invoice `ISSUED`, penolakan jumlah yang tidak sama dengan total, serta transaksi atomik.
- Kuitansi PDF untuk payment `SUCCESS`.
- Riwayat invoice/payment dan audit untuk pembuatan, penerbitan, dan pembayaran.

**Tertahan keputusan:** Otorisasi Void/Refund dan SOP refund (DB-OD-001/004); makna dan mekanisme penugasan “Assigned Billing/Payment” bagi Cashier (DB-OD-014, terkait OD-02 dan API-OD-012); role pengelola tarif (OD-03). Void dan Refund tetap deny-by-default sampai keputusan disetujui.

**Acuan:** FR-009–FR-011, FR-013; API Design §8.7; Database Design §5.7.

### IAM-01 — Administrasi Akun Pengguna

Pembuatan akun awal tersedia melalui command Artisan, tetapi UI/API administrasi belum tersedia.

**Pekerjaan yang tersisa:** Daftar dan detail pengguna; pembuatan/perubahan profil; aktivasi/nonaktivasi; penetapan role sesuai kewenangan; validasi akun; audit perubahan akun dan role; UI berbahasa Indonesia. Jangan menambahkan hak akses klinis/finansial pada Super Admin atau IT Administrator di luar matriks RBAC. Pengelolaan permission tetap mengikuti keputusan otorisasi yang berlaku.

**Acuan:** FR-016, FR-017; User Roles §3 dan §4.6; API Design §8.1.

### INT-01 — Simulasi Integrasi Eksternal

Belum ada implementasi adapter/mock dan monitoring integrasi.

- **BPJS simulasi:** Skenario eligible/active, inactive, timeout, dan failure. Detail identitas/payload simulasi perlu dikonfirmasi terlebih dahulu.
- **SATUSEHAT simulasi:** Pengiriman encounter sintetis, hasil sukses/gagal, retry, dan correlation ID. Payload mock perlu diselaraskan sebelum implementasi.
- **Monitoring:** Log teknis, status, waktu, correlation ID, dan retry yang dapat dilihat role berwenang tanpa mengekspos data klinis yang tidak dibutuhkan.
- **Batasan:** Tidak menggunakan kredensial atau endpoint produksi; kegagalan integrasi tidak boleh membatalkan transaksi internal yang valid.

**Acuan:** FR-014, FR-015, FR-018; API-OD-005/006; SYSTEM_ARCHITECTURE §11.

### OPS-01 — Dashboard, Pencarian, dan Akses Audit/Laporan

**Yang belum lengkap:**

- Dashboard saat ini hanya menampilkan tindakan cepat; belum ada metrik operasional rawat jalan yang dihitung dari data.
- Pencarian nama/nomor rekam medis yang terintegrasi lintas modul dan tetap memfilter hasil berdasarkan hak akses.
- Laporan operasional antrean, kunjungan, klinis, farmasi, dan billing sesuai role, dengan agregasi yang tidak membocorkan data yang tidak berwenang.
- Halaman pembacaan audit log dan integration log, filter/paginasi, serta pemisahan log teknis dari audit klinis.

**Tertahan keputusan:** Permission dashboard/laporan/master mengikuti OD-03/API-OD-011. Akses Clinical Audit Log dan kebijakan retensi/pengarsipan belum ditetapkan (DB-OD-003/006). Jangan membuka audit klinis kepada Super Admin atau IT Administrator secara otomatis.

**Acuan:** FR-013, FR-018–FR-020; API Design §8.8 dan §8.9; UI/UX Design §10.

### LIFE-01 — NO_SHOW dan Reaktivasi Antrean

Endpoint appointment/queue terkait saat ini ditolak secara default. Implementasi menunggu keputusan kebijakan NO_SHOW dan wewenang reaktivasi antrean `SKIPPED`.

**Pekerjaan setelah keputusan:** Tentukan kriteria dan aktor untuk appointment/queue NO_SHOW, transisi yang diizinkan, alasan reaktivasi, audit aktor/waktu/alasan, serta tampilan tindakan yang sesuai role. Jangan mengubah penolakan default menjadi izin sebelum aturan disetujui.

**Acuan:** AC-LC-002–AC-LC-006; DB-OD-005; API-OD-012.

### DATA-01 — Kebijakan Koreksi Data

- **Catatan klinis:** Tetapkan siapa yang dapat mengoreksi, status Encounter yang mengizinkan koreksi, metode addendum atau revisi, histori nilai, dan audit (DB-OD-012 / API-OD-010).
- **Stok setelah dispensing:** Tetapkan proses, role, alasan wajib, dan histori koreksi. Jangan menambah endpoint `ADJUSTMENT` sampai DB-OD-002 diputuskan.

### QA-01 — Validasi MVP End-to-End

- Petakan setiap FR/AC ke implementasi dan tes; prioritaskan AC yang belum punya tes.
- Uji alur penuh appointment/registrasi → antrean → Encounter → diagnosis/catatan → resep/dispensing → invoice/payment/kuitansi.
- Uji penolakan role/konteks dan memastikan respons tidak membocorkan data pasien/klinis.
- Uji concurrency pembuatan nomor antrean dan idempotensi pembayaran.
- Jalankan suite PHP, Pint, build frontend, migrasi MySQL, serta walkthrough browser untuk tiap role dengan data sintetis.
- Catat hasil, blocker, dan regresi tanpa menggunakan data pasien nyata.

**Baseline pemeriksaan terakhir saat backlog disusun:** 39 tes / 428 assertions, Pint, dan Vite build lulus. Ini belum menggantikan validasi acceptance penuh untuk fitur yang belum dibuat.

### PROD-01 — Kesiapan Operasional Pra-Produksi

Sebelum deployment produksi, tetapkan dan verifikasi password policy, session timeout, rate limiting, backup/recovery, retensi audit, monitoring keamanan, konfigurasi TLS, serta deployment architecture. Ini bukan izin untuk mengaktifkan BPJS atau SATUSEHAT produksi; integrasi tersebut dikecualikan dari MVP.

## Keputusan yang Harus Diminta Sebelum Mengaktifkan Fitur Terkait

1. **OD-03 / API-OD-011:** Role/permission untuk master klinik, dokter, jadwal, tarif, dashboard, dan laporan.
2. **DB-OD-014 (OD-02) / API-OD-012:** Definisi penugasan billing/payment untuk Cashier.
3. **DB-OD-001/004:** Otorisasi Void/Refund dan SOP keuangan.
4. **DB-OD-005 / API-OD-012:** NO_SHOW, reaktivasi queue, dan aktor yang berwenang.
5. **DB-OD-002:** Koreksi stok setelah dispensing.
6. **DB-OD-003/006:** Retensi audit serta role yang boleh membaca Clinical Audit Log.
7. **DB-OD-012 / API-OD-010:** Koreksi catatan klinis.
8. **DB-OD-011 dan API-OD-005/006:** Identitas/payload mock BPJS dan SATUSEHAT.

Keputusan di atas tetap menjadi wewenang pemilik proyek; backlog ini tidak menetapkan keputusan bisnis baru. Dokumen lain merujuk `M1_REVIEW_REPORT.md`, tetapi file tersebut belum tersedia di pohon dokumentasi yang diperiksa. Sampai dokumen itu dibuat, gunakan daftar Open Decisions pada PRD, API Design, Database Design, dan Security Design sebagai rujukan.

## Bukan Cakupan Backlog MVP Ini

Jangan menambahkan layanan rawat inap, ICU, operasi, laboratorium, radiologi, aplikasi mobile, multi-rumah-sakit, klaim BPJS nyata, integrasi SATUSEHAT produksi, atau sistem akuntansi penuh tanpa persetujuan perubahan scope.
