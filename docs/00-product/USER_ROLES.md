# User Roles and Authorization (RBAC) — MediCore SIMRS v1.0

## 1. Document Information
- **Version:** 1.1
- **Status:** Approved
- **Date:** 12 Desember 2026

## 2. Role Overview & Responsibilities

- **Super Admin:** Manajemen konfigurasi dan administrasi global sistem. Tidak memiliki akses klinis maupun finansial secara default.
- **IT Administrator:** Manajemen teknis pengguna, monitoring integrasi, dan pemantauan log teknis. Tidak memiliki akses klinis maupun finansial.
- **Registration Staff:** Pengelolaan pendaftaran pasien, data demografi sesuai kebutuhan pendaftaran, kunjungan, dan nomor antrean.
- **Doctor:** Pemeriksaan medis, diagnosis, catatan medis, dan pembuatan resep pada Encounter yang menjadi tanggung jawabnya.
- **Nurse:** Screening awal, tanda vital, dan catatan keperawatan pada Encounter aktif yang ditugaskan.
- **Pharmacist:** Pengelolaan inventaris obat dan dispensing resep. Akses resep dibatasi pada resep yang relevan dengan proses dispensing.
- **Cashier:** Pengelolaan penagihan dan pencatatan pembayaran penuh. Tidak memiliki hak Void atau Refund.

## 3. Permission Matrix (Resource-based)

Keterangan:
- **Create:** Membuat resource baru.
- **Read:** Membaca resource sesuai batasan konteks.
- **Update:** Memperbarui resource sesuai kewenangan.
- **-:** Tidak memiliki izin secara default.
- Izin yang memiliki keterangan dalam tanda kurung wajib mengikuti pembatasan konteks pada bagian Authorization Rules.

| Resource | Super Admin | IT Administrator | Registration Staff | Doctor | Nurse | Pharmacist | Cashier |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Patient Data** | - | - | Create, Read, Update | Read (Assigned Encounter) | Read (Assigned Active Encounter) | - | - |
| **Queue** | - | - | Create, Read, Update | Read (Assigned Encounter) | Read (Assigned Active Encounter) | - | - |
| **Encounter** | - | - | Create, Read, Update | Read, Update (Assigned Encounter) | Read, Update (Assigned Active Encounter) | - | - |
| **Diagnosis** | - | - | - | Create, Read, Update (Assigned Encounter) | - | - | - |
| **Vital Signs** | - | - | - | Read (Assigned Encounter) | Create, Read, Update (Assigned Active Encounter) | - | - |
| **Nursing Notes** | - | - | - | Read (Assigned Encounter) | Create, Read, Update (Assigned Active Encounter) | - | - |
| **Prescription** | - | - | - | Create, Read, Update (Assigned Encounter) | - | Read (Dispensing Scope) | - |
| **Medication** | - | - | - | Read (Clinical Reference) | - | Create, Read, Update | - |
| **Billing** | - | - | - | - | - | - | Read (Assigned Billing) |
| **Payment** | - | - | - | - | - | - | Create, Read (Assigned Payment) |
| **Audit Log** | - | Read (Technical Logs Only) | - | - | - | - | - |
| **User Management** | Read, Update (Administrative Configuration) | Create, Read, Update (User Administration) | - | - | - | - | - |
| **Integration Logs** | - | Read | - | - | - | - | - |

### 3.1 Permission Matrix Notes

1. Permission matrix merupakan batas akses dasar, bukan izin tanpa batas terhadap seluruh data.
2. Hak Read pada Patient Data, Queue, Encounter, Diagnosis, Vital Signs, dan Prescription tetap dibatasi oleh hubungan tugas, status Encounter, serta kebutuhan pekerjaan.
3. Super Admin tidak mendapatkan akses klinis atau finansial melalui status administratifnya.
4. IT Administrator hanya dapat membaca log teknis. Hak tersebut tidak mencakup audit log klinis yang sensitif.
5. IT Administrator tidak boleh membaca Patient Data, Encounter, Diagnosis, Vital Signs, Prescription, Billing, atau Payment.
6. Nurse hanya dapat membaca atau memperbarui data klinis yang menjadi bagian dari Encounter aktif yang ditugaskan.
7. Pharmacist hanya dapat membaca resep yang diperlukan untuk proses dispensing dan tidak mendapatkan akses ke seluruh rekam medis pasien.
8. Cashier hanya dapat membaca informasi billing yang diperlukan untuk pembayaran dan membuat atau membaca transaksi pembayaran sesuai penugasannya.
9. Tidak ada role yang memiliki hak hard delete terhadap data klinis, finansial, atau audit log melalui operasi aplikasi biasa.
10. Hak Void dan Refund tidak diberikan kepada role mana pun sebelum otorisasi bisnis ditetapkan.

## 4. Authorization Rules & Context Restrictions

### 4.1 Least Privilege
- Setiap role hanya memperoleh izin minimum yang diperlukan untuk menjalankan tugasnya.
- Super Admin dan IT Administrator tidak memiliki akses otomatis ke rekam medis atau data klinis pasien.
- Super Admin tidak memiliki akses klinis dan finansial secara default.
- IT Administrator tidak memiliki akses klinis dan finansial.
- Hak administratif tidak boleh digunakan untuk melewati Laravel Policies atau pembatasan akses data.

### 4.2 Clinical Access Context
- Doctor hanya dapat mengakses data klinis pasien yang terkait dengan Encounter yang menjadi tanggung jawabnya.
- Nurse hanya dapat membaca dan memperbarui data RME yang diperlukan pada Encounter aktif yang ditugaskan kepadanya.
- Akses Nurse ke Encounter yang tidak aktif atau tidak ditugaskan harus ditolak dengan `403 Forbidden`.
- Akses ke data klinis harus diperiksa pada setiap permintaan, bukan hanya pada saat login.
- Akses baca RME dan perubahan data klinis wajib menghasilkan Audit Log.

### 4.3 Pharmacy Scope
- Pharmacist hanya dapat membaca resep yang relevan dengan proses dispensing.
- Pharmacist dapat mengelola data Medication dan stok obat sesuai kewenangannya.
- Pharmacist tidak mendapatkan akses umum ke seluruh Patient Data, Encounter, Diagnosis, atau Vital Signs.
- Resep yang sudah DISPENSED tidak dapat dihapus melalui operasi aplikasi biasa.
- Koreksi stok setelah dispensing harus mengikuti prosedur khusus yang belum ditetapkan.

### 4.4 Financial Restriction
- Cashier hanya dapat membaca informasi Billing yang diperlukan untuk proses pembayaran.
- Cashier dapat membuat dan membaca Payment sesuai penugasannya.
- Cashier tidak memiliki izin Void atau Refund.
- Super Admin dan IT Administrator tidak memiliki akses finansial secara default.
- Hak Void dan Refund tidak diberikan kepada role mana pun sebelum keputusan bisnis disetujui.
- Payment asli yang telah SUCCESS harus tetap tersimpan sebagai histori transaksi.

### 4.5 Audit Log Separation
- Audit Log teknis dan audit log klinis merupakan kategori akses yang berbeda.
- IT Administrator hanya dapat membaca log teknis yang diperlukan untuk pemeliharaan sistem dan troubleshooting.
- Akses IT Administrator terhadap log teknis tidak memberikan akses terhadap isi klinis atau data sensitif pasien.
- Tidak ada izin default bagi Super Admin untuk membaca audit log klinis.
- Akses terhadap audit log klinis memerlukan keputusan role dan kebijakan khusus yang belum ditetapkan.
- Audit Log tidak boleh diubah atau dihapus secara langsung oleh pengguna aplikasi biasa.

### 4.6 User Management
- IT Administrator dapat membuat, membaca, dan memperbarui akun pengguna sesuai kewenangan.
- Penonaktifan akun dilakukan melalui mekanisme perubahan status akun, bukan hard delete.
- Super Admin dapat mengelola konfigurasi administratif sesuai batas kewenangannya.
- Perubahan role, status akun, dan hak akses harus dicatat dalam Audit Log.
- User tidak boleh memberikan hak akses kepada dirinya sendiri untuk melewati proses otorisasi.

### 4.7 No Hard Delete
- Penghapusan permanen data klinis, finansial, dan audit log dilarang melalui operasi aplikasi biasa.
- Koreksi data dilakukan melalui mekanisme pembatalan, koreksi, atau perubahan status yang mempertahankan histori.
- Prescription FINALIZED yang belum DISPENSED dapat dibatalkan dengan mempertahankan histori dan Audit Log.
- Prescription DISPENSED tidak dapat dihapus dan tidak boleh otomatis mengembalikan stok.
- Refund harus dicatat sebagai transaksi terpisah dan tidak menghapus Payment asli.

### 4.8 Access Denial
- Setiap permintaan akses yang tidak sesuai role atau batasan konteks harus ditolak.
- Sistem mengembalikan `403 Forbidden` untuk pengguna yang telah terautentikasi tetapi tidak memiliki izin.
- Pemeriksaan otorisasi harus dilakukan pada backend melalui RBAC dan Laravel Policies.
- Menyembunyikan menu atau tombol pada frontend tidak dianggap sebagai mekanisme otorisasi yang memadai.

## 5. Unresolved Decisions
- **Void/Refund Authorization:** Penentuan role yang berwenang mengajukan, menyetujui, dan mengeksekusi Void serta Refund.
- **Clinical Audit Log Access:** Penentuan role yang boleh membaca audit log klinis yang sensitif dan mekanisme persetujuannya.
- **Audit Log Archiving:** Kebijakan retensi, penyimpanan jangka panjang, dan archiving Audit Log.
- **DISPENSED Prescription Stock Correction:** Prosedur dan otorisasi koreksi stok setelah resep diserahkan.
- **Financial Refund SOP:** Prosedur pengembalian dana dan dokumentasi transaksi Refund.
- **NO_SHOW Policy:** Kebijakan penanganan pasien yang tidak hadir.

## 6. Change Log

| Version | Date | Changes |
|---|---|---|
| 1.1 | 12 Desember 2026 | Perjelas hak baca Nursing Notes untuk Doctor yang ditugaskan |