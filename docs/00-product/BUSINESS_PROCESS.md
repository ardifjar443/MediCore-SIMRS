# Business Process Documentation — MediCore SIMRS v1.0

## 1. Document Information
- **Version:** 1.0
- **Status:** Approved
- **Date:** 12 Desember 2026

## 2. Business Process Overview
MediCore SIMRS mengelola alur kerja rawat jalan dengan prinsip Modular Monolith. Proses bisnis mencakup pendaftaran, antrean, pemeriksaan klinis, farmasi, billing, pembayaran, dan simulasi integrasi eksternal.

MVP hanya mencakup satu rumah sakit umum dan layanan rawat jalan. Seluruh data pasien yang digunakan untuk pengembangan dan demonstrasi harus berupa data sintetis.

## 3. Patient Journey
Pasien membuat atau mengonfirmasi jadwal (Appointment) -> Pendaftaran -> Check-in -> Pembuatan Antrean -> Screening Awal (Nurse) -> Pemeriksaan dan Diagnosis (Doctor) -> Pembuatan Resep -> Dispensing Farmasi (jika ada resep) -> Penagihan -> Pembayaran -> Kunjungan Selesai.

Tidak semua kunjungan harus memiliki resep. Proses farmasi hanya dijalankan apabila dokter menerbitkan resep.

## 4. Detailed Operational Steps

### 4.1 Registration & Appointment
1. Registration Staff mencari pasien berdasarkan identitas atau nomor rekam medis.
2. Jika pasien belum terdaftar, Registration Staff membuat data pasien baru menggunakan data sintetis.
3. Jika pasien sudah terdaftar, petugas menggunakan data pasien yang tersedia dan melakukan pembaruan hanya pada data yang memang berwenang diperbarui.
4. Appointment dapat dibuat dengan status `PLANNED`.
5. Setelah jadwal dikonfirmasi, status Appointment berubah menjadi `CONFIRMED`.
6. Appointment yang dibatalkan berubah menjadi `CANCELLED`.
7. Appointment berstatus `CONFIRMED` dapat berubah menjadi `CHECKED_IN` ketika pasien datang dan menyelesaikan proses pendaftaran.
8. Appointment yang tidak dihadiri dapat ditandai `NO_SHOW` sesuai kebijakan yang berlaku.

### 4.2 Check-in, Queue & Encounter Creation
1. Setelah pasien check-in, Registration Staff membuat nomor antrean sesuai poli dan tanggal layanan.
2. Pembuatan nomor antrean harus aman terhadap permintaan bersamaan (concurrency-safe) sehingga tidak terjadi nomor duplikat.
3. Sistem membuat Outpatient Encounter yang terhubung dengan pasien, poli, tanggal, dan kunjungan terkait.
4. Encounter dimulai dengan status `REGISTERED`.
5. Queue dimulai dengan status `WAITING`.
6. Petugas memanggil pasien sehingga Queue berubah menjadi `CALLED`.
7. Ketika pasien mulai dilayani, Queue berubah menjadi `SERVED`.
8. Jika pasien sementara dilewati, Queue dapat berubah menjadi `SKIPPED`.
9. Queue `SKIPPED` hanya dapat diaktifkan kembali oleh petugas yang memiliki otorisasi. Reaktivasi harus mencatat aktor, waktu, dan alasan pada Audit Log.
10. Jika pasien tidak hadir setelah dipanggil, Queue dapat ditandai `NO_SHOW` sesuai kebijakan yang berlaku.
11. Setelah pelayanan antrean selesai, Queue berubah menjadi `COMPLETED`.

### 4.3 Nurse Screening
1. Nurse membuka daftar Encounter aktif yang ditugaskan kepadanya.
2. Nurse hanya dapat membaca data rekam medis yang diperlukan untuk pelayanan pada Encounter aktif tersebut.
3. Nurse melakukan screening awal, mencatat keluhan awal sesuai kewenangannya, dan memasukkan tanda vital pasien.
4. Encounter berpindah dari `REGISTERED` menjadi `EXAMINING` ketika pemeriksaan dimulai.
5. Data tanda vital harus terhubung langsung dengan Encounter yang aktif.
6. Akses Nurse ke Encounter yang tidak aktif atau tidak ditugaskan harus ditolak dengan respons `403 Forbidden`.
7. Aktivitas baca RME dan perubahan data klinis dicatat pada Audit Log.

### 4.4 Doctor Examination
1. Doctor membuka daftar Encounter yang menjadi tanggung jawabnya.
2. Doctor melakukan anamnesis dan pemeriksaan pasien.
3. Doctor mencatat diagnosis menggunakan referensi ICD-10.
4. Diagnosis dan catatan medis naratif harus terhubung dengan Encounter yang sedang dilayani.
5. Setelah diagnosis dicatat, Encounter berubah menjadi `DIAGNOSED`.
6. Doctor dapat membuat resep jika diperlukan.
7. Setelah seluruh pemeriksaan dan dokumentasi klinis selesai, Doctor menyelesaikan Encounter sehingga status berubah menjadi `COMPLETED`.
8. Perubahan data klinis dan akses baca RME dicatat dalam Audit Log.

### 4.5 Prescription & Pharmacy
1. Doctor membuat resep dalam status `DRAFT`.
2. Setelah resep selesai diperiksa dan difinalisasi, status berubah menjadi `FINALIZED`.
3. Resep `FINALIZED` yang belum diproses dispensing dapat dibatalkan atau dikoreksi oleh pihak yang berwenang.
4. Pembatalan resep harus mengubah status menjadi `CANCELLED`, mempertahankan histori sebelumnya, dan menghasilkan Audit Log.
5. Pharmacist hanya dapat membaca resep yang relevan dengan proses dispensing.
6. Pharmacist memeriksa ketersediaan obat dan memproses dispensing.
7. Jika stok mencukupi dan proses berhasil, resep berubah menjadi `DISPENSED` dan stok obat berkurang secara konsisten.
8. Sistem harus mencegah stok menjadi negatif.
9. Resep berstatus `DISPENSED` tidak dapat dihapus.
10. Sistem tidak boleh mengembalikan stok secara otomatis hanya karena ada permintaan koreksi atau pembatalan setelah dispensing.
11. Prosedur koreksi setelah dispensing harus mengikuti kebijakan khusus yang belum ditetapkan.

### 4.6 Billing Generation
1. Setelah layanan yang relevan selesai dicatat, sistem menghitung tagihan berdasarkan rincian layanan.
2. Invoice dibuat dalam status `DRAFT`.
3. Setelah validasi selesai, Invoice diterbitkan dan berubah menjadi `ISSUED`.
4. Sistem harus memastikan total tagihan sesuai dengan rincian layanan.
5. MVP hanya mendukung pembayaran penuh (Full Payment).
6. Pembayaran dengan jumlah melebihi total tagihan harus ditolak.
7. Invoice `ISSUED` yang belum dibayar dapat dibatalkan melalui proses Void oleh pihak yang nantinya ditetapkan memiliki otorisasi.
8. Invoice yang sudah memiliki Payment SUCCESS tidak boleh diubah menjadi `VOIDED` hanya karena proses Refund.

### 4.7 Payment Processing
1. Cashier membuka Invoice yang berstatus `ISSUED`.
2. Cashier memproses pembayaran penuh.
3. Sistem menggunakan Idempotency Key untuk mencegah transaksi ganda.
4. Pemrosesan pembayaran dilakukan dalam DB Transaction.
5. Jika transaksi berhasil, Payment berubah menjadi `SUCCESS` dan Invoice menjadi `PAID`.
6. Jika transaksi gagal, Invoice tetap berstatus `ISSUED` dan Payment tidak boleh berstatus `SUCCESS`. Sistem harus mempertahankan informasi kegagalan sebagai `FAILED` sesuai mekanisme pencatatan yang tidak merusak konsistensi transaksi.
7. Permintaan pembayaran berulang dengan Idempotency Key dan payload yang sama harus mengembalikan hasil transaksi sebelumnya tanpa membuat transaksi baru.
8. Penggunaan Idempotency Key yang sama dengan payload berbeda harus ditolak.
9. Payment yang sudah `SUCCESS` merupakan histori transaksi asli dan tidak boleh dihapus atau ditimpa.

### 4.8 Void & Refund
1. Void digunakan untuk membatalkan Invoice yang belum dibayar dan masih berstatus `ISSUED`.
2. Void tidak boleh digunakan untuk menghapus histori transaksi.
3. Refund hanya dapat berkaitan dengan Payment asli yang berstatus `SUCCESS`.
4. Refund dicatat sebagai transaksi terpisah yang menyimpan referensi ke Payment asli.
5. Payment asli tetap tersimpan dengan status `SUCCESS`.
6. Refund tidak otomatis mengubah Invoice menjadi `VOIDED`.
7. Cashier tidak memiliki hak untuk melakukan Void atau Refund secara mandiri.
8. Otorisasi pengajuan, persetujuan, dan eksekusi Void/Refund belum ditetapkan dan harus diputuskan dalam proses bisnis.
9. Setiap aktivitas Void dan Refund wajib memiliki histori dan Audit Log.
10. SOP Refund keuangan masih menjadi unresolved decision.

### 4.9 External Integration
1. Sistem menyediakan mock adapter untuk simulasi eligibility BPJS.
2. Sistem menyediakan mock adapter untuk simulasi pengiriman data klinis ke SATUSEHAT.
3. Setiap permintaan integrasi memiliki Correlation ID.
4. Kegagalan integrasi eksternal tidak boleh merusak transaksi internal yang telah valid.
5. IT Administrator dapat memantau Integration Logs sesuai kewenangannya.
6. MVP tidak melakukan integrasi produksi ke BPJS atau SATUSEHAT.

## 5. Lifecycle Status Transitions

Transisi status Appointment, Queue, Encounter, Prescription, Invoice, Payment, dan Refund mengikuti tabel lifecycle pada `PRD.md`.

Setiap implementasi proses bisnis harus konsisten dengan transisi yang ditetapkan di PRD. Transisi yang tidak tercantum atau tidak memenuhi kondisi tidak boleh dilakukan secara langsung.

## 6. Audit Trail & Data Integrity
- Akses baca RME wajib dicatat dalam Audit Log.
- Perubahan diagnosis, tanda vital, catatan medis, resep, dan data sensitif lainnya wajib memiliki jejak audit.
- Pembatalan atau koreksi data tidak boleh dilakukan dengan menghapus histori secara permanen.
- Reaktivasi Queue `SKIPPED` wajib mencatat aktor, waktu, dan alasan.
- Pembatalan Prescription wajib mempertahankan histori dan menghasilkan Audit Log.
- Refund wajib memiliki referensi ke Payment asli dan menghasilkan Audit Log.
- Log teknis integrasi harus dibedakan dari audit log klinis yang sensitif.
- Pengguna hanya dapat mengakses log sesuai kewenangannya.

## 7. Unresolved Decisions

- **Void/Refund Authorization:** Penentuan role yang berwenang mengajukan, menyetujui, dan mengeksekusi Void serta Refund.
- **DISPENSED Prescription Stock Correction:** Prosedur operasional dan otorisasi koreksi stok setelah dispensing.
- **Audit Log Archiving:** Mekanisme teknis penyimpanan, retensi, dan archiving Audit Log jangka panjang.
- **Financial Refund SOP:** SOP pengembalian dana, dokumentasi, dan rekonsiliasi keuangan.
- **NO_SHOW Policy:** Kriteria pasien dianggap NO_SHOW, konsekuensi operasional, dan kebijakan penjadwalan ulang.

Seluruh keputusan tersebut harus diselesaikan melalui persetujuan bisnis sebelum implementasi terkait dilakukan. Tidak boleh ada asumsi otorisasi atau prosedur yang dibuat sepihak oleh tim development.