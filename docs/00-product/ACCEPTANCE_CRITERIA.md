# Acceptance Criteria — MediCore SIMRS v1.0

## 1. Document Information

- **Version:** 1.0
- **Status:** Approved
- **Date:** 12 Desember 2026
- **Related Documents:**
  - `docs/00-product/PRD.md`
  - `docs/00-product/BUSINESS_PROCESS.md`
  - `docs/00-product/USER_ROLES.md`

## 2. Functional Acceptance Criteria (FR-001 s/d FR-020)

| ID | FR ID | Scenario Description | GIVEN | WHEN | THEN |
| :--- | :--- | :--- | :--- | :--- | :--- |
| AC-001 | FR-001 | Pendaftaran Pasien | Registration Staff telah login dan data demografi sintetis valid belum terdaftar | Staff melakukan registrasi pasien baru | Sistem menyimpan record pasien dan menghasilkan identitas rekam medis sesuai aturan sistem |
| AC-002 | FR-002 | Antrean Concurrent | Dua petugas melakukan pendaftaran pasien pada poli dan tanggal yang sama secara bersamaan | Sistem men-generate nomor antrean | Sistem menghasilkan nomor antrean unik tanpa duplikasi |
| AC-003 | FR-003 | Outpatient Encounter | Pasien telah terdaftar dan memenuhi syarat pendaftaran kunjungan | Registration Staff membuka Encounter rawat jalan | Encounter tercipta dan terikat pada pasien, tanggal, serta poli |
| AC-004 | FR-004 | Vital Signs Entry | Nurse ditugaskan pada Encounter aktif pasien | Nurse memasukkan tanda vital | Data vital tersimpan dan terhubung dengan Encounter aktif tersebut |
| AC-005 | FR-005 | Diagnosis Recording | Doctor memiliki akses ke Encounter yang sedang dilayani | Doctor memilih dan menyimpan diagnosis ICD-10 | Diagnosis tersimpan dan terhubung dengan Encounter yang sesuai |
| AC-006 | FR-006 | Medical Notes | Doctor memiliki akses ke Encounter yang sedang dilayani | Doctor menyimpan catatan medis naratif | Catatan medis tersimpan dan terhubung dengan Encounter yang sesuai |
| AC-007 | FR-007 | Prescription Creation | Doctor memiliki akses ke Encounter pasien dan data obat tersedia | Doctor membuat dan memfinalisasi resep | Resep tersimpan dengan status FINALIZED setelah validasi berhasil |
| AC-008 | FR-008 | Drug Dispensing | Resep berstatus FINALIZED dan stok obat mencukupi | Pharmacist memproses dispensing | Resep berubah menjadi DISPENSED dan stok berkurang secara konsisten |
| AC-009 | FR-009 | Billing Generation | Layanan yang menjadi dasar penagihan telah selesai dan tercatat | Sistem menghitung total tagihan | Invoice dibuat dengan rincian dan total yang sesuai |
| AC-010 | FR-010 | Payment Processing | Invoice berstatus ISSUED dan jumlah pembayaran sesuai total tagihan | Cashier memproses pembayaran penuh | Payment berhasil dan Invoice berubah menjadi PAID |
| AC-011 | FR-011 | Receipt Printing | Invoice berstatus PAID dan Payment SUCCESS tersedia | Cashier mencetak kuitansi | Sistem menghasilkan kuitansi PDF dengan rincian pembayaran yang sesuai |
| AC-012 | FR-012 | Inventory Control | Stok obat kosong atau lebih rendah dari jumlah yang diresepkan | Pharmacist mencoba dispensing | Sistem menolak dispensing dan tidak membuat stok menjadi negatif |
| AC-013 | FR-013 | Audit Logging | User melakukan aksi penting atau mengakses RME | Sistem memproses aksi tersebut | Audit Log mencatat UserID, Action, ResourceID, dan Timestamp sesuai jenis aktivitas |
| AC-014 | FR-014 | BPJS Mock | Mock BPJS tersedia dengan skenario respons yang telah dikonfigurasi | Sistem melakukan pemeriksaan eligibility | Sistem mengembalikan status sesuai skenario mock, termasuk active, inactive, timeout, atau failure |
| AC-015 | FR-015 | SATUSEHAT Mock | Data klinis sintetis siap dikirim dan mock adapter tersedia | Sistem mengirim data ke mock SATUSEHAT | Sistem mencatat hasil success atau failure dan mendukung retry sesuai skenario |
| AC-016 | FR-016 | User Management | IT Administrator memiliki kewenangan administrasi pengguna | IT Administrator membuat atau memperbarui akun | Sistem menyimpan perubahan sesuai hak akses dan mencatat aktivitas penting |
| AC-017 | FR-017 | RBAC Enforcement | User telah login tetapi tidak memiliki izin terhadap resource | User mencoba mengakses resource terlarang melalui backend | Sistem menolak permintaan dengan respons 403 Forbidden |
| AC-018 | FR-018 | Integration Monitor | IT Administrator memiliki akses ke Integration Logs | IT Administrator membuka log integrasi | Sistem menampilkan informasi teknis dan Correlation ID tanpa membuka data klinis yang tidak diperlukan |
| AC-019 | FR-019 | Operational Dashboard | User memiliki izin untuk melihat statistik operasional | User membuka dashboard | Sistem menampilkan statistik harian sesuai role dan batasan akses |
| AC-020 | FR-020 | Global Search | User memiliki hak akses terhadap jenis data yang dicari | User mencari nama atau nomor rekam medis | Sistem menampilkan hasil yang sesuai dan hanya data yang boleh diakses user |

## 3. Advanced Transaction & Security Scenarios

### 3.1 Payment & Transaction Integrity

#### AC-PAY-001 — Idempotency: Same Payload

- **TRACEABILITY:** FR-010; PRD §11 (Reliability), §12.6 (Payment); Business Process §4.7 (Payment Processing).
- **GIVEN:** Sistem menerima permintaan pembayaran dengan Idempotency Key tertentu dan payload valid.
- **WHEN:** Permintaan yang sama dikirim kembali dengan Idempotency Key dan payload yang identik.
- **THEN:** Sistem mengembalikan hasil transaksi sebelumnya tanpa membuat Payment baru.

#### AC-PAY-002 — Idempotency: Different Payload

- **TRACEABILITY:** FR-010; PRD §11 (Reliability), §12.6 (Payment); Business Process §4.7 (Payment Processing).
- **GIVEN:** Sebuah Idempotency Key telah digunakan untuk transaksi pembayaran dengan payload tertentu.
- **WHEN:** Permintaan baru menggunakan Idempotency Key yang sama tetapi payload berbeda.
- **THEN:** Sistem menolak permintaan dengan conflict error dan tidak membuat transaksi tambahan.

#### AC-PAY-003 — Payment Failure Rollback

- **TRACEABILITY:** FR-010; PRD §12.6 (Payment); Business Process §4.7 (Payment Processing).
- **GIVEN:** Pembayaran sedang diproses untuk Invoice berstatus ISSUED.
- **WHEN:** Terjadi kegagalan pada proses penyimpanan atau pembaruan database.
- **THEN:** DB Transaction di-rollback, Payment tidak dinyatakan SUCCESS, dan Invoice tetap ISSUED.

#### AC-PAY-004 — Refund Authorization

- **TRACEABILITY:** FR-010, FR-017; PRD §7 (User Roles Overview), §12.7 (Refund), §15 (Security & Privacy).
- **GIVEN:** User memiliki role Cashier.
- **WHEN:** Cashier mencoba mengeksekusi Refund.
- **THEN:** Sistem menolak permintaan dengan 403 Forbidden dan tidak membuat transaksi Refund yang berhasil.

#### AC-PAY-005 — Overpayment Rejection

- **TRACEABILITY:** FR-010; PRD §13 (Business Rules).
- **GIVEN:** Invoice berstatus ISSUED dengan total tagihan tertentu.
- **WHEN:** Cashier mengirim pembayaran dengan jumlah melebihi total tagihan.
- **THEN:** Sistem menolak pembayaran dan tidak mengubah Invoice menjadi PAID.

#### AC-PAY-006 — Refund History Retention

- **TRACEABILITY:** FR-010, FR-013; PRD §12.5 (Invoice), §12.6 (Payment), §12.7 (Refund), §13 (Business Rules).
- **GIVEN:** Payment asli telah berstatus SUCCESS dan proses Refund telah dicatat.
- **WHEN:** Sistem menampilkan histori transaksi.
- **THEN:** Payment asli tetap tersimpan dengan status SUCCESS, Refund tercatat sebagai transaksi terpisah, dan Invoice tidak otomatis berubah menjadi VOIDED.

#### AC-PAY-007 — Refund Audit Trail

- **TRACEABILITY:** FR-013; PRD §12.7 (Refund), §15 (Security & Privacy).
- **GIVEN:** Terdapat proses pengajuan atau eksekusi Refund yang dilakukan oleh user yang memiliki otorisasi sesuai kebijakan yang telah ditetapkan.
- **WHEN:** Sistem memproses aktivitas Refund.
- **THEN:** Sistem mencatat aktor, waktu, referensi Payment asli, tindakan, dan hasil proses pada Audit Log.

### 3.2 RME & Clinical Access

#### AC-RME-NURSE-001 — Nurse Active Encounter

- **TRACEABILITY:** FR-004, FR-013, FR-017; PRD §7 (User Roles Overview), §15 (Security & Privacy).
- **GIVEN:** Nurse ditugaskan pada Encounter aktif seorang pasien.
- **WHEN:** Nurse mengakses RME pasien tersebut untuk kebutuhan pelayanan.
- **THEN:** Sistem memberikan akses sesuai kewenangan dan mencatat aktivitas baca pada Audit Log.

#### AC-RME-NURSE-002 — Nurse Inactive or Unassigned Encounter

- **TRACEABILITY:** FR-004, FR-013, FR-017; PRD §7 (User Roles Overview), §15 (Security & Privacy).
- **GIVEN:** Nurse tidak ditugaskan pada Encounter pasien atau Encounter tersebut tidak lagi aktif.
- **WHEN:** Nurse mencoba mengakses RME melalui backend.
- **THEN:** Sistem menolak akses dengan 403 Forbidden dan tidak mengembalikan isi rekam medis.

#### AC-SEC-001 — Super Admin Clinical Access Denial

- **TRACEABILITY:** FR-017; PRD §7 (User Roles Overview), §15 (Security & Privacy).
- **GIVEN:** User memiliki role Super Admin tanpa permission klinis eksplisit.
- **WHEN:** Super Admin mencoba membaca Diagnosis, Vital Signs, Prescription, atau data klinis lainnya melalui backend.
- **THEN:** Sistem menolak permintaan dengan 403 Forbidden dan tidak mengembalikan data klinis.

#### AC-SEC-002 — IT Administrator Clinical Access Denial

- **TRACEABILITY:** FR-017; PRD §7 (User Roles Overview), §15 (Security & Privacy).
- **GIVEN:** User memiliki role IT Administrator.
- **WHEN:** IT Administrator mencoba mengakses Patient Data atau resource klinis melalui backend.
- **THEN:** Sistem menolak permintaan dengan 403 Forbidden.

#### AC-SEC-003 — IT Administrator Financial Access Denial

- **TRACEABILITY:** FR-017; PRD §7 (User Roles Overview), §15 (Security & Privacy).
- **GIVEN:** User memiliki role IT Administrator.
- **WHEN:** IT Administrator mencoba mengakses Billing atau Payment melalui backend.
- **THEN:** Sistem menolak permintaan dengan 403 Forbidden dan tidak mengembalikan data finansial.

### 3.3 Lifecycle & Prescription

#### AC-LC-001 — Appointment Cancellation

- **TRACEABILITY:** FR-003; PRD §12.1 (Appointment), Business Process §4.1 (Registration & Appointment).
- **GIVEN:** Appointment berada pada status PLANNED atau CONFIRMED.
- **WHEN:** Petugas yang memiliki kewenangan membatalkan Appointment.
- **THEN:** Status Appointment berubah menjadi CANCELLED dan aktivitas pembatalan tercatat.

#### AC-LC-002 — Appointment No-show

- **TRACEABILITY:** FR-003; PRD §12.1 (Appointment), §16 (Unresolved Decisions), Business Process §7 (Unresolved Decisions).
- **GIVEN:** Appointment berstatus CONFIRMED dan pasien tidak hadir sesuai kriteria NO_SHOW yang berlaku.
- **WHEN:** Petugas atau proses sistem yang berwenang menandai pasien tidak hadir.
- **THEN:** Appointment berubah menjadi NO_SHOW dan perubahan status tercatat.

#### AC-LC-003 — Queue No-show

- **TRACEABILITY:** FR-002, FR-003; PRD §12.2 (Queue), §16 (Unresolved Decisions), Business Process §5 (Lifecycle Status Transitions).
- **GIVEN:** Queue berstatus WAITING atau CALLED dan pasien tidak hadir sesuai kriteria NO_SHOW.
- **WHEN:** Petugas yang berwenang menandai antrean sebagai tidak hadir.
- **THEN:** Queue berubah menjadi NO_SHOW dan perubahan tercatat.

#### AC-LC-004 — Queue Skip

- **TRACEABILITY:** FR-002; PRD §12.2 (Queue), Business Process §5 (Lifecycle Status Transitions).
- **GIVEN:** Queue berada pada status WAITING atau CALLED.
- **WHEN:** Petugas yang berwenang melewati antrean.
- **THEN:** Queue berubah menjadi SKIPPED dan aktivitas tercatat.

#### AC-LC-005 — Queue Reactivation

- **TRACEABILITY:** FR-002, FR-013, FR-017; PRD §12.2 (Queue), §15 (Security & Privacy).
- **GIVEN:** Queue berstatus SKIPPED.
- **WHEN:** Petugas yang memiliki otorisasi melakukan reaktivasi dengan alasan yang dicatat.
- **THEN:** Queue berubah kembali menjadi WAITING atau CALLED sesuai kondisi antrean dan sistem mencatat aktor, waktu, serta alasan pada Audit Log.

#### AC-LC-006 — Queue Reactivation Authorization Denial

- **TRACEABILITY:** FR-002, FR-017; PRD §12.2 (Queue), §15 (Security & Privacy).
- **GIVEN:** User tidak memiliki kewenangan untuk melakukan reaktivasi Queue.
- **WHEN:** User mencoba mengaktifkan kembali Queue berstatus SKIPPED.
- **THEN:** Sistem menolak permintaan dan status Queue tidak berubah.

#### AC-LC-007 — Queue Completion

- **TRACEABILITY:** FR-002, FR-003; PRD §12.2 (Queue), Business Process §5 (Lifecycle Status Transitions).
- **GIVEN:** Queue berstatus SERVED.
- **WHEN:** Proses pelayanan antrean diselesaikan.
- **THEN:** Queue berubah menjadi COMPLETED.

#### AC-LC-008 — Encounter Completion

- **TRACEABILITY:** FR-003, FR-005, FR-006; PRD §12.3 (Encounter), Business Process §5 (Lifecycle Status Transitions).
- **GIVEN:** Encounter berstatus DIAGNOSED dan seluruh proses pemeriksaan yang diwajibkan telah diselesaikan.
- **WHEN:** Doctor menyelesaikan Encounter.
- **THEN:** Encounter berubah menjadi COMPLETED dan tidak lagi dianggap sebagai Encounter aktif.

#### AC-RX-001 — Cancel Finalized Prescription

- **TRACEABILITY:** FR-007, FR-013, FR-017; PRD §12.4 (Prescription), §15 (Security & Privacy).
- **GIVEN:** Prescription berstatus FINALIZED dan belum berstatus DISPENSED.
- **WHEN:** User yang memiliki kewenangan membatalkan Prescription.
- **THEN:** Prescription berubah menjadi CANCELLED, histori sebelumnya tetap tersimpan, dan Audit Log dibuat.

#### AC-RX-002 — Dispensed Prescription Cannot Be Deleted

- **TRACEABILITY:** FR-008, FR-012, FR-013; PRD §12.4 (Prescription), §13 (Business Rules), §16 (Unresolved Decisions).
- **GIVEN:** Prescription telah berstatus DISPENSED.
- **WHEN:** User mencoba menghapus Prescription atau melakukan pembatalan yang menghilangkan histori dispensing.
- **THEN:** Sistem menolak tindakan tersebut, mempertahankan histori Prescription, dan tidak otomatis mengembalikan stok obat.

#### AC-RX-003 — Prescription Cancellation Audit

- **TRACEABILITY:** FR-007, FR-013; PRD §12.4 (Prescription), §15 (Security & Privacy).
- **GIVEN:** Prescription berstatus FINALIZED dan belum DISPENSED.
- **WHEN:** User yang berwenang membatalkan Prescription.
- **THEN:** Audit Log mencatat aktor, waktu, identitas Prescription, tindakan pembatalan, dan status hasilnya.

### 3.4 Invoice Void

#### AC-VOID-001 — Void Issued Invoice

- **TRACEABILITY:** FR-009, FR-013, FR-017; PRD §12.5 (Invoice), §15 (Security & Privacy), §16 (Unresolved Decisions).
- **GIVEN:** Invoice berstatus ISSUED dan belum memiliki Payment SUCCESS.
- **WHEN:** Proses Void dilakukan oleh pihak yang telah ditetapkan berwenang.
- **THEN:** Invoice berubah menjadi VOIDED dan aktivitas Void dicatat pada Audit Log.

#### AC-VOID-002 — Prevent Void Paid Invoice

- **TRACEABILITY:** FR-009, FR-010, FR-013; PRD §12.5 (Invoice), §12.6 (Payment), §13 (Business Rules).
- **GIVEN:** Invoice telah berstatus PAID dan memiliki Payment SUCCESS.
- **WHEN:** User mencoba mengubah Invoice menjadi VOIDED melalui proses Void.
- **THEN:** Sistem menolak perubahan tersebut dan mempertahankan histori Invoice serta Payment.

### 3.5 Queue Concurrency

#### AC-QUEUE-001 — Concurrent Queue Generation

- **TRACEABILITY:** FR-002; PRD §10 (Functional Requirements), §13 (Business Rules).
- **GIVEN:** Terdapat 10 permintaan pendaftaran bersamaan untuk poli dan tanggal yang sama.
- **WHEN:** Sistem menghasilkan nomor antrean secara bersamaan.
- **THEN:** Sistem menghasilkan 10 nomor antrean unik tanpa race condition atau duplikasi.

## 4. Unresolved Decisions

Keputusan berikut belum ditetapkan dan tidak boleh diasumsikan sebagai aturan final sebelum disepakati oleh stakeholder.

1. **Void/Refund Authorization:** Role yang berwenang mengajukan, menyetujui, dan mengeksekusi Void serta Refund.
2. **DISPENSED Prescription Stock Correction:** Prosedur koreksi stok dan otorisasi setelah resep berstatus DISPENSED.
3. **Audit Log Archiving:** Kebijakan retensi, penyimpanan jangka panjang, dan archiving Audit Log.
4. **Financial Refund SOP:** SOP pengembalian dana, dokumentasi, dan rekonsiliasi keuangan.
5. **NO_SHOW Policy:** Kriteria NO_SHOW, konsekuensi operasional, dan kebijakan penjadwalan ulang.
6. **Clinical Audit Log Access:** Role yang diperbolehkan membaca audit log klinis yang sensitif.

## 5. Traceability & Validation Notes

### 5.1 Traceability Rules

- Setiap Functional Acceptance Criteria pada bagian 2 harus mengacu pada Functional Requirement (FR) yang sesuai di PRD.
- Setiap Advanced Scenario pada bagian 3 harus mencantumkan referensi FR dan/atau bagian PRD atau Business Process yang menjadi dasar skenario.
- Referensi bagian dokumen menggunakan nomor bagian agar dapat ditelusuri tanpa membuat ID Business Rule baru yang belum disepakati.
- Jika Business Rule nantinya diberi ID khusus, referensi pada dokumen ini dapat diperbarui melalui revisi dokumentasi yang disetujui.
- Acceptance Criteria tidak boleh digunakan untuk menetapkan kewenangan bisnis yang masih berstatus Unresolved Decision.

### 5.2 Test Execution Expectations

- Seluruh pengujian menggunakan data pasien sintetis atau demo.
- Pengujian otorisasi harus dilakukan melalui backend/API, bukan hanya menyembunyikan menu pada frontend.
- Pengujian transaksi harus memeriksa konsistensi data sebelum dan sesudah proses.
- Pengujian concurrency harus memastikan tidak terjadi duplikasi nomor antrean atau transaksi.
- Pengujian Audit Log harus memeriksa aktor, waktu, resource, tindakan, dan hasil aktivitas sesuai kebutuhan.
- Pengujian lifecycle harus memastikan transisi hanya dapat dilakukan dari status awal yang diizinkan.
- Pengujian integrasi BPJS dan SATUSEHAT menggunakan mock adapter, bukan koneksi produksi.

### 5.3 Document Approval

- **Document Status:** Approved
- **M0 Status:** Approved
- Seluruh Acceptance Criteria telah disetujui sebagai dasar validasi implementasi MVP.
- Perubahan terhadap Acceptance Criteria wajib melalui proses revisi dan persetujuan dokumentasi.
- Persetujuan M0 tidak otomatis memberikan izin untuk memulai implementasi coding tanpa persetujuan tahap berikutnya..
