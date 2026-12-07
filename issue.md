# Code Review & Issue List — AbsensiQR

Tanggal Review: 6 Desember 2026  
Cakupan: Seluruh kode backend (`backend/app`, `backend/routes`, `backend/database`, `backend/config`, `backend/tests`) dan frontend (`backend/resources/js`, `backend/resources/views`, `backend/tsconfig.json`).

---

## Ringkasan Eksekutif

- Build TypeScript (`vue-tsc --noEmit`), Vite (`vite build`), dan seluruh 27 feature tests (`111 assertions`) saat ini **lulus**.
- Meski demikian, hasil review menemukan beberapa bug integrasi antara backend dan frontend, celah otorisasi di endpoint v1.5, serta bagian UI yang baru tersedia di backend (v1.5/v2) dan belum terpasang di halaman Vue.

---

## Daftar Issue

### 🔴 High Severity

#### 1. Mismatch nama field `before`/`after` vs `before_data`/`after_data` pada halaman Audit Log
- **Lokasi:**
  - [AuditLog.php](backend/app/Models/AuditLog.php#L16-L17)
  - [AuditLogService.php](backend/app/Services/AuditLogService.php#L22-L23)
  - [AuditLogs/Index.vue](backend/resources/js/pages/AuditLogs/Index.vue#L13-L14) & [baris 44-49](backend/resources/js/pages/AuditLogs/Index.vue#L44-L49)
- **Masalah:** Model `AuditLog` dan tabel `audit_logs` menyimpan kolom JSONB dengan nama `before` dan `after`, tetapi `AuditLogs/Index.vue` membaca `log.before_data` dan `log.after_data`. Akibatnya kolom **Sebelum** dan **Sesudah** di `/audit-logs` selalu tampil `-`.
- **Rekomendasi Perbaikan:** Ubah properti di `AuditLogs/Index.vue` dari `before_data`/`after_data` menjadi `before`/`after`.

#### 2. `FlagController::update` belum membatasi otorisasi `WaliKelas` per kelas
- **Lokasi:** [FlagController.php](backend/app/Http/Controllers/Admin/FlagController.php#L37-L50)
- **Masalah:** `FlagController::index()` memfilter flag hanya untuk kelas yang diampu `WaliKelas`, namun `FlagController::update()` (`PUT /flags/{flag}`) tidak memverifikasi apakah `$flag->attendance?->student?->class_id` merupakan kelas milik `WaliKelas` tersebut. `WaliKelas` dapat mengubah status flag milik kelas lain jika mengirim ID flag secara langsung.
- **Rekomendasi Perbaikan:** Tambahkan pengecekan di `FlagController::update()` (atau buat `AttendanceFlagPolicy`) agar `WaliKelas` mendapat HTTP `403` jika flag bukan berasal dari kelas yang diampunya.

#### 3. Integrasi `DeviceDriver` ke `ScanRequest`, `VerificationPipeline`, dan `AttendanceService` belum tersambung penuh
- **Lokasi:**
  - [DeviceDriver.php](backend/app/Services/Verification/DeviceDriver.php#L15-L38)
  - [ScanRequest.php](backend/app/Http/Requests/ScanRequest.php#L14-L20)
  - [VerificationPipeline.php](backend/app/Services/Verification/VerificationPipeline.php#L38-L65)
  - [AttendanceService.php](backend/app/Services/AttendanceService.php#L73-L78)
- **Masalah:**
  1. `ScanRequest` belum memvalidasi/mengizinkan `device_token` sehingga `$request->validated()` tidak meneruskan `device_token` ke `VerificationPipeline`.
  2. `VerificationPipeline::run()` hanya mengembalikan `$lastResult->metadata`, sehingga metadata dari driver sebelumnya (mis. `device_id` dari `DeviceDriver` jika ditaruh sebelum `QrPhotoDriver`) akan tertimpa.
  3. `AttendanceService::processScan()` membaca `$payload['device_id'] ?? null`, bukan `$result->metadata['device_id']`.
- **Rekomendasi Perbaikan:** Validasi `device_token` (nullable) di `ScanRequest`, gabungkan metadata antar-driver di `VerificationPipeline::run()`, dan ambil `device_id` dari `$result->metadata['device_id'] ?? $payload['device_id'] ?? null`.

---

### 🟡 Medium Severity

#### 4. Highlight menu aktif di Sidebar (`AppLayout.vue`) tidak pernah cocok
- **Lokasi:** [AppLayout.vue](backend/resources/js/layouts/AppLayout.vue#L106-L108)
- **Masalah:** Kelas aktif memakai `$page.url.startsWith(item.href)`. `item.href` dari `route(...)` adalah URL penuh (`http://localhost:8000/students`), sedangkan `$page.url` di Inertia adalah path relatif (`/students`), sehingga menu aktif tidak pernah ter-highlight.
- **Rekomendasi Perbaikan:** Bandingkan path relatif (mis. `new URL(item.href).pathname`) dengan `$page.url` atau gunakan `route().current(...)`.

#### 5. UI Mode Offline Scan (F17) dan UI Persetujuan Biometrik (F18/F19) baru ada di backend
- **Lokasi:**
  - [Scan/Index.vue](backend/resources/js/pages/Scan/Index.vue) vs [ScanController.php](backend/app/Http/Controllers/ScanController.php#L52-L89)
  - [Students/Show.vue](backend/resources/js/pages/Students/Show.vue) vs [ConsentController.php](backend/app/Http/Controllers/Admin/ConsentController.php)
- **Masalah:**
  - Endpoint `POST /scan/sync` sudah siap, tetapi `Scan/Index.vue` belum menyimpan antrean scan ke `localStorage`/IndexedDB saat offline dan belum memiliki tombol sinkronisasi.
  - Endpoint `POST/DELETE /students/{student}/consents` sudah siap, tetapi `Students/Show.vue` belum memiliki UI untuk mencatat atau mencabut persetujuan biometrik v2.
- **Rekomendasi Perbaikan:** Tambahkan antrean offline + tombol sinkronisasi di `Scan/Index.vue` dan kartu manajemen persetujuan biometrik di `Students/Show.vue`.

#### 6. Potensi `ValueError` pada `StudentController::import()` bila baris CSV punya kolom berlebih
- **Lokasi:** [StudentController.php](backend/app/Http/Controllers/Admin/StudentController.php#L209-L210)
- **Masalah:** `array_combine($header, array_pad($row, count($header), null))` akan melempar `ValueError` jika terdapat baris CSV dengan jumlah kolom lebih banyak daripada `$header`.
- **Rekomendasi Perbaikan:** Potong baris dengan `array_slice(array_pad($row, count($header), null), 0, count($header))` sebelum `array_combine()`.

#### 7. `ClassController` tidak memvalidasi bahwa `homeroom_teacher_id` memiliki role `wali_kelas`
- **Lokasi:** [ClassController.php](backend/app/Http/Controllers/Admin/ClassController.php#L47-L68)
- **Masalah:** Validasi `homeroom_teacher_id` hanya memeriksa `exists:users,id`, sehingga user ber-role `admin` atau `petugas_scan` dapat ditunjuk sebagai wali kelas lewat request API langsung.
- **Rekomendasi Perbaikan:** Gunakan `Rule::exists('users', 'id')->where('role', UserRole::WaliKelas->value)`.

#### 8. Parameter query tanggal tidak divalidasi di `AttendanceController::index` dan `ReportController`
- **Lokasi:**
  - [AttendanceController.php](backend/app/Http/Controllers/Admin/AttendanceController.php#L24-L33)
  - [ReportController.php](backend/app/Http/Controllers/ReportController.php#L56-L78)
- **Masalah:** Query string `date`, `from`/`dari`, dan `to`/`sampai` langsung masuk ke `whereDate(...)`. Pada PostgreSQL, string tanggal yang tidak valid (mis. `?date=abc`) memicu `QueryException` (HTTP 500).
- **Rekomendasi Perbaikan:** Parse/validasi tanggal dengan `Carbon` (atau `$request->validate(...)`) dengan fallback ke tanggal default jika format tidak valid.

---

### 🟢 Low Severity & Cleanup

#### 9. Deteksi anomali `repeated_failures` (PRD §9) belum dicatat
- **Lokasi:** [AnomalyDetectionService.php](backend/app/Services/AnomalyDetectionService.php#L10-L43)
- **Masalah:** Baru mendeteksi `outside_hours` dan `rapid_scans`. Kegagalan scan berulang kali dalam jeda singkat belum dicatat sebagai `AttendanceFlag`.
- **Rekomendasi Perbaikan:** Tambahkan pencatatan kegagalan scan (mis. via cache counter per perangkat/operator) untuk membuat flag `repeated_failures` saat melebihi ambang batas.

#### 10. Pengiriman MIME eksplisit untuk foto SVG di `StudentController::photo`
- **Lokasi:** [StudentController.php](backend/app/Http/Controllers/Admin/StudentController.php#L166-L175)
- **Masalah:** `DatabaseSeeder` menghasilkan avatar `.svg` di storage lokal. `response()->file(...)` mengandalkan deteksi MIME sistem; menyertakan header `Content-Type` eksplisit untuk `.svg` (`image/svg+xml`) lebih aman di berbagai OS/container.

#### 11. Duplikasi file test autentikasi
- **Lokasi:**
  - [AuthenticationAndRoleTest.php](backend/tests/Feature/Auth/AuthenticationAndRoleTest.php)
  - [AuthAndRoleTest.php](backend/tests/Feature/AuthAndRoleTest.php)
- **Masalah:** Kedua file menguji skenario yang sangat mirip (render login, login valid/invalid, logout, otorisasi role). Dapat digabung agar pemeliharaan test lebih ringkas.
