# System Architecture — MediCore SIMRS

## 1. Document Information

- **Project:** MediCore SIMRS
- **Document:** System Architecture
- **Version:** 0.2
- **Status:** Approved
- **Date:** 12 December 2026
- **Parent Phase:** M1 — System Design
- **Related Documents:**
  - `docs/00-product/PRD.md`
  - `docs/00-product/BUSINESS_PROCESS.md`
  - `docs/00-product/USER_ROLES.md`
  - `docs/00-product/ACCEPTANCE_CRITERIA.md`
  - `docs/01-system-design/MODULE_DESIGN.md`
  - `docs/01-system-design/DATABASE_DESIGN.md`
  - `docs/01-system-design/API_DESIGN.md`
  - `docs/01-system-design/SECURITY_DESIGN.md`
  - `docs/01-system-design/UI_UX_DESIGN.md`

## 2. Purpose

Dokumen ini mendefinisikan arsitektur tingkat tinggi MediCore SIMRS sebagai dasar perancangan teknis dan implementasi.

Dokumen mencakup:

- Architectural style.
- Technology stack.
- Application layers.
- System modules.
- Data access architecture.
- Authentication and authorization boundary.
- Integration boundary.
- Deployment boundary.
- Architectural constraints.

Dokumen ini belum mendefinisikan detail implementasi seperti migration, model, controller, source code, atau konfigurasi deployment.

## 3. System Overview

MediCore SIMRS merupakan aplikasi Sistem Informasi Manajemen Rumah Sakit berbasis web untuk satu rumah sakit umum dan satu lokasi fasilitas.

Ruang lingkup MVP berfokus pada pelayanan rawat jalan, dengan dukungan proses:

1. Registrasi pasien.
2. Appointment dan antrean.
3. Outpatient Encounter.
4. Pencatatan tanda vital.
5. Diagnosis dan catatan medis.
6. Prescription dan dispensing obat.
7. Billing dan Invoice.
8. Payment dan kuitansi.
9. Monitoring operasional.
10. Audit Log.
11. Mock integration BPJS.
12. Mock integration SATUSEHAT.

Aplikasi menggunakan data sintetis atau demo selama tahap pengembangan dan pengujian. Integrasi eksternal pada MVP tidak menggunakan koneksi produksi.

## 4. Architectural Style

### 4.1 Primary Architecture

**Modular Monolith**

MediCore SIMRS menggunakan pendekatan Modular Monolith.

Seluruh modul berada dalam satu aplikasi dan satu deployment unit, tetapi memiliki batas tanggung jawab yang jelas.

Setiap modul bertanggung jawab atas domain bisnisnya sendiri. Interaksi antar-modul dilakukan melalui kontrak internal yang terdefinisi, bukan dengan mengakses detail internal modul lain secara sembarangan.

### 4.2 Architectural Principles

1. **Separation of Concerns:** setiap layer memiliki tanggung jawab yang jelas.
2. **High Cohesion:** fungsi yang berkaitan ditempatkan dalam modul yang sama.
3. **Controlled Coupling:** dependensi antar-modul dibatasi dan dibuat eksplisit.
4. **Single Source of Truth:** setiap domain memiliki sumber data utama yang jelas.
5. **Least Privilege:** akses diberikan sesuai kebutuhan pekerjaan.
6. **Auditability:** aktivitas penting dapat ditelusuri.
7. **Consistency:** operasi transaksi harus menjaga konsistensi data.
8. **Maintainability:** struktur dirancang agar mudah diuji, dikembangkan, dan dipelihara.
9. **API First for External Consumers:** integrasi eksternal menggunakan kontrak API yang terdefinisi.
10. **No Premature Microservices:** pemisahan menjadi microservices tidak dilakukan pada MVP tanpa kebutuhan yang telah dibuktikan.

### 4.3 Architecture Decision

| Decision | Selected Approach | Reason |
|---|---|---|
| Application Architecture | Modular Monolith | Mempermudah pengembangan dan pemeliharaan MVP |
| Deployment Unit | Single Application | Sesuai kebutuhan satu fasilitas |
| Database | MySQL | Sesuai fondasi teknologi M0 |
| Frontend Integration | Inertia.js | Integrasi React dengan Laravel |
| API Style | REST API v1 | Kontrak komunikasi yang konsisten |
| Authentication | Laravel Authentication | Menggunakan mekanisme autentikasi Laravel |
| Authorization | RBAC + Policies | Kontrol akses berdasarkan role dan konteks resource |

## 5. Technology Stack

| Layer | Technology | Responsibility |
|---|---|---|
| Backend | Laravel 13 | Business logic, application services, API, authentication |
| Runtime | PHP 8.3+ | Backend runtime |
| Frontend | React with JSX | User interface |
| Frontend Bridge | Inertia.js | Server-driven page navigation and data transfer |
| Styling | Tailwind CSS | UI styling |
| Build Tool | Vite | Frontend asset development and build |
| Package Manager | npm | JavaScript dependency management |
| Database | MySQL | Persistent relational data |
| API | REST API v1 | External and system API contract |
| Authentication | Laravel Authentication | User authentication |
| Authorization | RBAC + Laravel Policies | Access control |
| Testing | Pest / PHPUnit | Automated testing |
| Version Control | Git / GitHub | Source control and collaboration |

### 5.1 Technology Constraints

- Frontend menggunakan React JSX, bukan TypeScript.
- Dependency JavaScript dikelola menggunakan npm, bukan Yarn.
- Backend menggunakan Laravel 13 dan PHP 8.3+.
- Database utama menggunakan MySQL.
- Tidak menggunakan microservices pada MVP.
- Tidak menambahkan teknologi baru tanpa alasan teknis dan persetujuan.
- Tidak melakukan fine-grained infrastructure optimization sebelum kebutuhan performa diketahui.

## 6. High-Level Architecture

### 6.1 Logical Architecture

```mermaid
flowchart TB
    U[Hospital Staff / Users]

    subgraph Presentation["Presentation Layer"]
        UI[React JSX + Inertia]
        WEB[Laravel Web Routes]
    end

    subgraph Application["Application Layer"]
        AUTH[Authentication]
        ACCESS[Authorization / Policies]
        API[REST API v1]
        APP[Application Services]
    end

    subgraph Domain["Domain / Module Layer"]
        IA[Identity & Access]
        PAT[Patient Management]
        REG[Registration & Appointment]
        QUE[Queue Management]
        EMR[Clinical / Encounter]
        RX[Prescription & Pharmacy]
        BILL[Billing & Payment]
        AUD[Audit & Logging]
        INT[Integration]
        REP[Reporting & Dashboard]
    end

    subgraph Infrastructure["Infrastructure Layer"]
        DB[(MySQL)]
        FILE[File Storage]
        LOG[Application Logging]
        ADAPTER[External Integration Adapters]
    end

    EXT[Mock BPJS / Mock SATUSEHAT]

    U --> UI
    UI --> WEB
    WEB --> AUTH
    WEB --> ACCESS
    WEB --> APP
    API --> AUTH
    API --> ACCESS
    API --> APP

    APP --> IA
    APP --> PAT
    APP --> REG
    APP --> QUE
    APP --> EMR
    APP --> RX
    APP --> BILL
    APP --> AUD
    APP --> INT
    APP --> REP

    IA --> DB
    PAT --> DB
    REG --> DB
    QUE --> DB
    EMR --> DB
    RX --> DB
    BILL --> DB
    AUD --> DB
    INT --> DB
    REP --> DB

    APP --> FILE
    APP --> LOG
    INT --> ADAPTER
    ADAPTER --> EXT
```

### 6.2 Architecture Interpretation

Diagram di atas menggambarkan logical boundary, bukan struktur folder atau urutan pemanggilan class secara detail.

- Presentation Layer menangani interaksi pengguna.
- Application Layer mengatur alur use case dan otorisasi.
- Domain/Module Layer menangani tanggung jawab bisnis.
- Infrastructure Layer menyediakan akses database, storage, logging, dan adapter integrasi.
- Mock BPJS dan Mock SATUSEHAT berada di luar domain inti aplikasi.

## 7. Application Layers

### 7.1 Presentation Layer

Tanggung jawab:

- Menampilkan halaman dan komponen UI.
- Mengelola interaksi pengguna.
- Mengirim input ke backend.
- Menampilkan hasil proses dan validasi.
- Menangani navigasi menggunakan Inertia.
- Mengonsumsi API sesuai kebutuhan.

Presentation Layer tidak boleh menjadi tempat utama business rules.

### 7.2 Application Layer

Tanggung jawab:

- Mengorkestrasi use case.
- Mengatur alur antar-modul.
- Memastikan proses bisnis berjalan sesuai urutan.
- Menjalankan validasi aplikasi.
- Mengelola transaction boundary.
- Memanggil domain services atau module services.
- Memastikan authorization dijalankan sebelum operasi yang dilindungi.

Application Layer tidak boleh mengambil alih seluruh tanggung jawab domain.

### 7.3 Domain / Module Layer

Tanggung jawab:

- Memuat aturan bisnis.
- Menjaga validitas lifecycle.
- Mengatur perubahan status resource.
- Menentukan aturan transaksi domain.
- Menjaga konsistensi proses antar-entitas dalam domain.

Setiap modul harus memiliki tanggung jawab yang jelas dan tidak boleh memodifikasi data internal modul lain secara langsung tanpa kontrak yang disepakati.

### 7.4 Infrastructure Layer

Tanggung jawab:

- Database persistence.
- File storage.
- Logging.
- Integration adapters.
- Infrastruktur teknis lain yang diperlukan aplikasi.

Infrastructure Layer tidak boleh menjadi tempat utama penentuan aturan bisnis.

## 8. High-Level Module Boundaries

Daftar berikut merupakan batas modul awal. Detail tanggung jawab, dependensi, entitas, dan kontrak antar-modul akan ditentukan pada `MODULE_DESIGN.md`.

| Module | Primary Responsibility |
|---|---|
| Identity & Access | Authentication, users, roles, permissions |
| Patient Management | Patient demographic and patient identity |
| Registration & Appointment | Registration, appointment, and doctor, clinic, and doctor schedule master data |
| Queue Management | Queue generation and lifecycle |
| Clinical / Encounter | Encounter, vital signs, nursing notes, diagnosis, medical procedures, medical notes |
| Prescription & Pharmacy | Prescription, medication catalog, dispensing, inventory |
| Billing & Payment | Invoice, payment, receipt, refund-related transaction |
| Audit & Logging | Audit trail and activity traceability |
| Integration | Mock BPJS and mock SATUSEHAT |
| Reporting & Dashboard | Operational statistics and dashboard |

Modul tidak harus memiliki jumlah tabel yang sama. Batas modul ditentukan berdasarkan domain bisnis, bukan berdasarkan jumlah tabel atau halaman UI.

## 9. Data Architecture

### 9.1 Primary Database

MySQL menjadi database relasional utama MediCore SIMRS.

Database menyimpan data operasional seperti:

- User dan authorization.
- Patient.
- Appointment dan registration.
- Queue.
- Encounter.
- Vital signs.
- Diagnosis.
- Medical notes.
- Prescription.
- Medication dan inventory.
- Invoice.
- Payment.
- Refund record.
- Audit Log.
- Integration logs.

### 9.2 Data Ownership

Setiap modul memiliki ownership terhadap data domainnya.

Aturan:

1. Modul pemilik bertanggung jawab atas perubahan data domain.
2. Modul lain mengakses data melalui interface atau kontrak yang ditentukan.
3. Foreign key dan relasi lintas domain harus didefinisikan pada Database Design.
4. Penghapusan data tidak boleh merusak histori transaksi atau rekam medis.
5. Operasi keuangan dan klinis harus mempertahankan konsistensi dan auditability.

### 9.3 Transaction Management

Operasi yang memerlukan konsistensi beberapa perubahan data harus menggunakan transaction boundary yang jelas.

Contoh:

- Pembuatan antrean.
- Penyelesaian dispensing obat.
- Pembuatan Invoice.
- Pemrosesan Payment.
- Pencatatan Refund.

Aturan detail dan skenario kegagalan akan ditentukan pada desain modul dan database.

## 10. Authentication & Authorization Architecture

### 10.1 Authentication

Laravel Authentication berbasis **session (cookie + CSRF protection)** digunakan untuk memverifikasi identitas pengguna pada aplikasi web React + Inertia.js (keputusan user 12 Desember 2026).

Authentication menjawab pertanyaan:

**Siapa pengguna yang sedang mengakses sistem?**

### 10.2 Authorization

RBAC dan Laravel Policies digunakan untuk mengatur izin akses.

Authorization menjawab pertanyaan:

**Apakah pengguna tersebut memiliki hak untuk melakukan tindakan pada resource tertentu?**

Penerapan authorization harus berada di backend. Menyembunyikan menu pada frontend tidak dianggap sebagai pengamanan akses.

### 10.3 Authorization Constraints

- Role tidak otomatis memberikan akses di luar permission yang ditetapkan.
- Super Admin tidak otomatis mendapatkan akses ke data klinis dan finansial.
- IT Administrator tidak memiliki akses klinis dan finansial.
- Nurse hanya mengakses Encounter sesuai penugasan dan status aktif.
- Pharmacist mengakses Prescription sesuai kebutuhan dispensing.
- Cashier tidak otomatis memiliki kewenangan Void dan Refund.
- Audit Log klinis dan teknis harus memiliki pembatasan akses yang sesuai.

Detail matriks permission dan aturan contextual authorization mengacu pada `USER_ROLES.md` dan `SECURITY_DESIGN.md` (pembahasan detail permission tambahan di luar matriks M0 dicatat pada daftar Open Decisions).

## 11. Integration Architecture

### 11.1 Integration Approach

Integrasi eksternal menggunakan adapter pattern agar domain inti tidak bergantung langsung pada implementasi provider.

MVP menggunakan:

- Mock BPJS adapter.
- Mock SATUSEHAT adapter.

### 11.2 Integration Boundary

Domain inti berkomunikasi dengan integration adapter melalui kontrak internal yang terdefinisi.

Adapter bertanggung jawab atas:

- Mapping request dan response.
- Simulasi skenario provider.
- Penanganan timeout dan error.
- Retry sesuai kebijakan.
- Pencatatan Integration Logs.
- Correlation ID untuk traceability.

### 11.3 Integration Constraints

- Tidak menggunakan credential produksi.
- Tidak mengirim data pasien nyata.
- Tidak menganggap mock response sebagai validasi provider sesungguhnya.
- Perubahan provider tidak boleh memaksa perubahan besar pada domain inti.

Detail kontrak integrasi saat ini didefinisikan pada `MODULE_DESIGN.md` dan `API_DESIGN.md` (dokumen `INTEGRATION_DESIGN.md` terpisah bersifat direncanakan apabila diperlukan spesifikasi payload mock yang lebih rinci).

## 12. Security & Auditability

Keamanan menjadi tanggung jawab seluruh layer aplikasi.

Prinsip utama:

1. Authentication wajib untuk resource yang dilindungi.
2. Authorization dijalankan di backend.
3. Data klinis dibatasi berdasarkan role dan konteks pelayanan.
4. Data finansial dibatasi berdasarkan kewenangan.
5. Aktivitas sensitif dicatat pada Audit Log.
6. Data sensitif tidak boleh muncul tanpa kebutuhan pada application log.
7. Integration Logs tidak boleh mengekspos data klinis yang tidak diperlukan.
8. Operasi penting harus dapat ditelusuri berdasarkan aktor, waktu, resource, dan tindakan.

Detail kontrol keamanan akan didefinisikan pada `SECURITY_DESIGN.md`.

## 13. Deployment Architecture

### 13.1 Development Environment

Tahap awal menggunakan lingkungan pengembangan lokal.

Karakteristik:

- Satu aplikasi Laravel.
- React + Inertia.
- MySQL lokal.
- Mock integration.
- Data sintetis.
- Git sebagai version control.

### 13.2 Deployment Scope

MVP ditargetkan untuk satu rumah sakit umum dan satu lokasi fasilitas.

Deployment produksi, infrastruktur server, reverse proxy, SSL, backup, monitoring, dan disaster recovery belum ditetapkan secara teknis dalam dokumen ini.

Detail arsitektur deployment produksi akan didefinisikan pada `DEPLOYMENT_ARCHITECTURE.md` (direncanakan sebelum deployment produksi; belum dibuat pada fase M1).

## 14. Testing Architecture

Strategi pengujian mengikuti tanggung jawab setiap layer dan domain.

Kategori:

- Unit Test: menguji aturan bisnis dan fungsi secara terisolasi.
- Feature Test: menguji use case dan endpoint aplikasi.
- Authorization Test: menguji RBAC dan contextual access.
- Integration Test: menguji interaksi modul dan mock adapter.
- Transaction Test: menguji konsistensi transaksi dan rollback.
- Acceptance Test: menguji kesesuaian implementasi dengan Acceptance Criteria M0.

Pest/PHPUnit menjadi fondasi testing backend.

Detail strategi pengujian lanjutan dapat dilengkapi pada `TESTING_STRATEGY.md` (direncanakan; acuan skenario pengujian MVP saat ini mengacu pada `ACCEPTANCE_CRITERIA.md` dan `SECURITY_DESIGN.md` §18).

## 15. Architectural Constraints

Batasan berikut wajib dipertahankan:

1. MVP hanya mencakup rawat jalan.
2. Satu rumah sakit dan satu lokasi fasilitas.
3. Data pasien hanya data sintetis/demo.
4. Pembayaran umum dan simulasi BPJS.
5. Integrasi BPJS dan SATUSEHAT hanya mock.
6. Arsitektur Modular Monolith.
7. Backend Laravel 13 dan PHP 8.3+.
8. Frontend React JSX + Inertia.
9. Tailwind CSS, Vite, dan npm.
10. Database MySQL.
11. REST API v1.
12. RBAC + Policies.
13. Tidak menggunakan microservices pada MVP.
14. Tidak mengimplementasikan keputusan bisnis yang masih unresolved tanpa persetujuan stakeholder.

## 16. Architecture Risks & Considerations

| Risk | Impact | Design Consideration |
|---|---|---|
| Cross-module coupling | Perubahan satu modul berdampak pada modul lain | Definisikan module boundary dan internal contract |
| Inconsistent transaction | Data transaksi tidak konsisten | Tentukan transaction boundary dan rollback behavior |
| Unauthorized clinical access | Paparan data klinis | Backend authorization dan contextual policies |
| Financial history alteration | Hilangnya histori transaksi | Immutable transaction history dan audit trail |
| Integration failure | Proses integrasi tidak selesai | Adapter, timeout, retry, dan integration logs |
| Unclear module ownership | Duplikasi business rules | Tetapkan data ownership dalam Module Design |
| Premature infrastructure complexity | Biaya dan kompleksitas meningkat | Mulai dari deployment sederhana dan evaluasi berdasarkan kebutuhan |

## 17. Open Design Decisions

Hal-hal berikut belum diputuskan pada dokumen ini:

1. Struktur folder dan namespace final setiap modul.
2. Apakah proses asynchronous memerlukan queue worker pada MVP.
3. Strategi file storage untuk dokumen dan lampiran (termasuk penyimpanan/rendering kuitansi PDF).
4. Strategi caching dan invalidation.
5. Durasi idle timeout dan absolute session lifetime untuk mekanisme session-based authentication.
6. Detail observability dan monitoring.
7. Infrastruktur deployment produksi.
8. Strategi backup dan disaster recovery.
9. Kebijakan retensi teknis untuk log dan data operasional.

Catatan: Pola komunikasi antar-modul telah ditetapkan melalui Application Services dan kontrak internal (`MODULE_DESIGN.md` ADR-MOD-002), dan mekanisme autentikasi MVP telah ditetapkan menggunakan session-based authentication.

Daftar lengkap Open Decisions bisnis dari M0 (otorisasi Void/Refund, koreksi stok pasca-`DISPENSED`, retensi/archiving Audit Log, SOP refund keuangan, kebijakan `NO_SHOW`, dan akses Clinical Audit Log) serta Open Decisions teknis M1 mengacu pada satu daftar terpadu di `M1_REVIEW_REPORT.md` §5 (dan `PRD.md` §16, `USER_ROLES.md` §5, `ACCEPTANCE_CRITERIA.md` §4).

Keputusan akan dibuat pada dokumen M1 yang relevan dan tidak boleh diasumsikan sebagai keputusan final sebelum direview.

## 18. Approval

| Role | Responsibility | Status |
|---|---|---|
| Product Owner / Stakeholder | Validasi kesesuaian dengan kebutuhan produk | Approved (12 Desember 2026) |
| System Architect / Technical Reviewer | Validasi arsitektur dan konsistensi teknis | Approved (12 Desember 2026) |
| Development Lead | Validasi kelayakan implementasi | Approved (12 Desember 2026) |

- **Document Status:** Approved
- **M1 Status:** Approved
- **Implementation Status:** Not Started
- M1 System Design telah disetujui oleh Project Owner pada 12 Desember 2026. Implementasi coding tetap menunggu instruksi eksplisit Project Owner.

## 19. Change Log

| Version | Date | Changes |
|---|---|---|
| 0.1 | 2026-12-12 | Initial system architecture draft |
| 0.2 | 2026-12-12 | Sinkronisasi 10 modul di diagram §6.1, perbaiki rujukan dokumen M1 (M-03, L-01), tetapkan session-based auth (OD-01), selaraskan Open Decisions (M-04, M-07), dan persetujuan status menjadi Approved |
