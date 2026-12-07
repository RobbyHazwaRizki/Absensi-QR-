# PRD: AbsensiQR (nama sementara)

Versi: 1.1 | Tanggal: 30 Nov 2026 | Status: Siap dikerjakan

## Riwayat Revisi

| Versi | Perubahan |
|---|---|
| 1.0 | Draft awal (QR, rekap, ekspor, email orang tua) |
| 1.1 | Tambah lapisan verifikasi yang bisa diganti (pluggable), foto siswa saat scan, lapis anti titip absen, roadmap face scan/sidik jari beserta pertimbangan privasi, fase v1/v1.5/v2 |

## 1. Ringkasan

Aplikasi web absensi sekolah berbasis QR. Siswa punya QR unik, petugas/guru memindai saat datang, sistem otomatis mencatat hadir/terlambat, menandai alpa untuk yang tidak terscan, lalu membuat rekap harian, mingguan, dan bulanan yang bisa diekspor.

Arsitektur verifikasi dirancang **pluggable**: v1 memakai QR + foto siswa, dan ke depan bisa ditambah face scan atau sidik jari sebagai faktor kedua untuk mencegah titip absen, tanpa membongkar logika absensi.

## 2. Masalah yang diselesaikan

- Guru/wali kelas merekap absensi manual, memakan waktu dan rawan salah.
- Tidak ada rekap instan per siswa/kelas/bulan.
- Orang tua baru tahu anak alpa belakangan.
- Titip absen: QR bisa dipinjamkan ke teman.

## 3. Tujuan dan Metrik Sukses

| Tujuan | Metrik |
|---|---|
| Absensi cepat | Scan sampai tercatat kurang dari 2 detik per siswa |
| Rekap otomatis | Rekap bulanan ter-generate tanpa input manual |
| Akurat | Tidak ada duplikat absen pada hari yang sama |
| Menekan titip absen | Setiap scan menampilkan foto siswa; scan mencurigakan ditandai |
| Siap berkembang | Menambah metode verifikasi baru tanpa mengubah logika inti absensi |
| Portofolio | Bisa didemokan live dengan data dummy |

## 4. Pengguna dan Role

| Role | Hak akses |
|---|---|
| Admin | Kelola semua data (siswa, kelas, guru, jadwal, perangkat scan, pengaturan), lihat semua rekap, audit log |
| Wali Kelas | Lihat dan koreksi absensi kelas sendiri, input izin/sakit, ekspor rekap kelas, lihat flag anomali kelasnya |
| Petugas Scan | Hanya halaman scan QR dan daftar scan hari ini |

Asumsi v1: satu sekolah (single tenant).

## 5. Roadmap Versi

| Versi | Fokus | Isi utama |
|---|---|---|
| **v1** | Inti absensi | QR + foto siswa, aturan waktu, alpa otomatis, rekap, ekspor, email orang tua |
| **v1.5** | Pengamanan | Perangkat scan terdaftar, deteksi anomali, laporan anomali, (opsional) mode offline |
| **v2 (stretch)** | Biometrik | Face scan sebagai faktor kedua dan/atau WebAuthn, dengan alur persetujuan dan perlindungan data |

## 6. Ruang Lingkup

**Termasuk (v1):**
- Manajemen siswa (termasuk foto), kelas, tahun ajaran, hari libur
- Generate QR siswa + cetak kartu (foto + nama + QR)
- Halaman scan QR lewat kamera (HP/laptop) dengan **tampilan foto dan nama siswa** untuk verifikasi visual petugas
- Lapisan verifikasi pluggable (implementasi pertama: `qr_foto`)
- Aturan jam masuk dan batas terlambat (bisa diatur)
- Status: Hadir, Terlambat, Izin, Sakit, Alpa
- Alpa otomatis lewat job terjadwal di akhir hari
- Rekap harian/mingguan/bulanan per siswa dan per kelas
- Ekspor Excel dan PDF
- Notifikasi email ke orang tua bila alpa
- Audit log koreksi data

**Termasuk (v1.5):**
- Pendaftaran perangkat scan (hanya perangkat/akun terdaftar yang boleh scan)
- Deteksi anomali dan penandaan (flag) scan mencurigakan
- Laporan anomali untuk wali kelas/admin
- Mode offline scan (Could)

**Roadmap (v2, stretch):**
- Face scan sebagai faktor kedua (opsional, dengan persetujuan)
- WebAuthn/passkey untuk jenjang yang siswanya memiliki perangkat sendiri
- Integrasi alat fingerprint hardware (kajian)

**Tidak termasuk (sekarang):**
- Notifikasi WhatsApp (butuh gateway)
- Absensi guru/staf
- Multi-sekolah/multi-tenant
- Aplikasi mobile native

## 7. Fitur dan User Story

| ID | Fitur | User story | Prioritas | Versi |
|---|---|---|---|---|
| F1 | Login + role | Sebagai pengguna, saya login sesuai role agar hanya melihat yang berhak | Must | v1 |
| F2 | Data master | Sebagai admin, saya mengelola siswa, kelas, tahun ajaran, foto siswa | Must | v1 |
| F3 | QR siswa + kartu | Sebagai admin, saya generate dan cetak kartu (foto + QR) | Must | v1 |
| F4 | Scan QR + foto | Sebagai petugas, saya scan QR dan langsung melihat foto/nama/kelas untuk dicocokkan dengan orangnya | Must | v1 |
| F5 | Aturan waktu | Sebagai admin, saya atur jam masuk dan batas terlambat | Must | v1 |
| F6 | Alpa otomatis | Sebagai wali kelas, siswa yang tidak scan otomatis tercatat alpa | Must | v1 |
| F7 | Izin/sakit | Sebagai wali kelas, saya input izin/sakit beserta keterangan | Must | v1 |
| F8 | Rekap | Sebagai wali kelas, saya lihat rekap per periode | Must | v1 |
| F9 | Lapisan verifikasi pluggable | Sebagai developer, saya menambah metode verifikasi baru tanpa mengubah logika inti | Must | v1 |
| F10 | Ekspor | Sebagai wali kelas, saya ekspor rekap ke Excel/PDF | Should | v1 |
| F11 | Email orang tua | Orang tua menerima email bila anak alpa | Should | v1 |
| F12 | Dashboard | Ringkasan hadir/terlambat/alpa hari ini + grafik tren | Should | v1 |
| F13 | Audit log | Semua koreksi tercatat (siapa, kapan, sebelum/sesudah) | Should | v1 |
| F14 | Perangkat scan terdaftar | Sebagai admin, saya batasi scan hanya dari perangkat/akun yang didaftarkan | Should | v1.5 |
| F15 | Deteksi anomali | Sistem menandai pola mencurigakan (lihat bagian 9) | Should | v1.5 |
| F16 | Laporan anomali | Wali kelas/admin melihat dan menindaklanjuti flag | Should | v1.5 |
| F17 | Mode offline scan | Scan tetap tercatat saat internet putus lalu sinkron | Could | v1.5 |
| F18 | Face scan (faktor kedua) | Siswa yang sudah memberi persetujuan diverifikasi wajahnya saat scan | Could | v2 |
| F19 | WebAuthn/passkey | Siswa memverifikasi lewat biometrik perangkat sendiri | Could | v2 |

## 8. Arsitektur Verifikasi (Pluggable)

Logika absensi tidak tahu *bagaimana* siswa diverifikasi; ia hanya meminta hasil verifikasi.

```
Scan request
   |
   v
[VerificationPipeline]  --> urutan driver sesuai pengaturan
   |-- QrPhotoDriver    (v1)   : validasi token QR, kembalikan foto/nama untuk dicek petugas
   |-- DeviceDriver     (v1.5) : pastikan scan dari perangkat terdaftar
   |-- FaceDriver       (v2)   : cocokkan wajah + liveness (faktor kedua)
   |-- WebAuthnDriver   (v2)   : verifikasi passkey/biometrik perangkat
   v
Hasil: lolos / gagal / perlu tinjauan  --> AttendanceService mencatat + isi metode_verifikasi
```

Prinsip desain:
- Antarmuka tunggal (`VerificationDriver`) dengan hasil terstandar (status, alasan, skor opsional).
- Pipeline dapat dikonfigurasi: satu metode (v1) atau beberapa metode berurutan (faktor ganda).
- Kolom `metode_verifikasi` pada catatan absensi merekam metode yang dipakai.
- Data biometrik **dipisah** dari tabel siswa dan hanya dibuat bila ada persetujuan.

## 9. Lapis Pencegahan Titip Absen

| Lapis | Cara kerja | Efektivitas | Versi |
|---|---|---|---|
| Foto saat scan | Petugas mencocokkan foto di layar dengan orang di depannya | Tinggi (sekolah dengan petugas) | v1 |
| Token QR acak + regenerate | QR bukan NIS polos; QR hilang/dibagi bisa diganti | Sedang | v1 |
| Perangkat scan terdaftar | Hanya perangkat/akun resmi yang boleh mencatat | Sedang | v1.5 |
| Deteksi anomali | Flag untuk: banyak scan dalam jeda sangat singkat dari satu perangkat, scan di luar jam, scan berulang ditolak berkali-kali, selisih jumlah scan vs jumlah siswa hadir | Sedang | v1.5 |
| QR dinamis (berubah tiap ~30 detik) | Mencegah QR difoto/dibagikan; hanya bila siswa membawa HP | Rendah-sedang | opsional |
| Faktor kedua biometrik | Face scan/WebAuthn | Tinggi | v2 |

Catatan jujur: QR saja tidak bisa sepenuhnya mencegah titip absen. Karena itu v1 bertumpu pada verifikasi visual petugas, dan perlindungan penuh baru datang dengan faktor kedua.

## 10. Alur Utama

1. Admin impor/menambah siswa dan foto, sistem membuat token QR unik per siswa.
2. Admin mencetak kartu siswa (foto + QR).
3. Pagi hari petugas membuka halaman scan, mengarahkan kamera ke QR siswa.
4. Sistem menjalankan pipeline verifikasi, menampilkan foto/nama, petugas mengonfirmasi.
5. Sistem mencatat jam dan status (hadir/terlambat) serta metode verifikasi.
6. Akhir hari, job terjadwal menandai siswa tanpa catatan sebagai Alpa (kecuali hari libur atau sudah izin/sakit).
7. Wali kelas mengoreksi bila perlu, lalu melihat/mengekspor rekap.

## 11. Aturan Bisnis

- Satu siswa hanya punya satu catatan per hari (unique siswa + tanggal).
- Scan kedua pada hari yang sama ditolak dengan pesan jelas.
- QR berisi token acak, bukan NIS polos. Token bisa di-regenerate bila kartu hilang.
- Hari libur dan akhir pekan tidak menghasilkan alpa.
- Koreksi status hanya oleh Wali Kelas (kelasnya) dan Admin, selalu tercatat di audit log.
- Setiap catatan menyimpan `metode_verifikasi` dan perangkat/petugas yang mencatat.
- Flag anomali tidak otomatis mengubah status absensi; ia hanya menandai untuk ditinjau manusia.

## 12. Privasi dan Biometrik (Wajib Dibaca Sebelum v2)

Data wajah dan sidik jari termasuk data pribadi yang sensitif, dan siswa umumnya anak-anak. Ketentuan desain bila v2 dikerjakan:

- **Persetujuan eksplisit** (orang tua/wali untuk siswa di bawah umur), bisa dicabut kapan saja.
- **Opt-in dan ada jalur alternatif** (QR + foto) bagi yang tidak setuju; absensi tidak boleh gagal hanya karena menolak biometrik.
- Simpan **template/embedding**, bukan foto mentah; terenkripsi saat disimpan; akses dibatasi.
- **Retensi** jelas: data dihapus saat siswa lulus/keluar atau persetujuan dicabut.
- Pemrosesan sebisa mungkin di perangkat/server sendiri, tanpa mengirim ke pihak ketiga.
- Catat penggunaan biometrik di audit log.
- Pelajari ketentuan perlindungan data pribadi yang berlaku (UU PDP) sebelum implementasi nyata di sekolah; untuk portofolio, cukup tunjukkan desain dan demo dengan data dummy/sukarelawan.

Catatan teknis:
- Face scan butuh liveness detection (anti foto/layar) dan diuji pada berbagai cahaya.
- Sidik jari tidak bisa dibaca langsung oleh browser: gunakan WebAuthn (biometrik perangkat milik siswa, lebih cocok SMA/kuliah) atau integrasi alat hardware lewat SDK vendor.

## 13. Kebutuhan Non-Fungsional

- **Keamanan:** hash password (bcrypt/argon2), validasi input, proteksi CSRF/XSS/SQL injection, rate limit pada login dan endpoint scan, HTTPS, otorisasi per role dan per kelas (policy), token QR tidak bisa ditebak, foto siswa hanya bisa diakses pengguna terautentikasi.
- **Privasi:** data siswa (anak) minimal; tidak menyimpan data yang tidak perlu.
- **Performa:** scan respon kurang dari 500 ms.
- **Kompatibilitas:** responsive, kamera berjalan di browser mobile modern.
- **Kualitas:** struktur rapi berstandar (controller tipis, service layer, form request, policy), test untuk logika absensi dan pipeline verifikasi.

## 14. Stack

| Lapisan | Pilihan |
|---|---|
| Backend | Laravel (REST API, Sanctum), scheduler + queue |
| Frontend | Vue 3 + TypeScript, Pinia |
| Database | PostgreSQL |
| QR | Generate: library QR (server/klien); Scan: library scanner kamera berbasis browser |
| Ekspor | Laravel Excel (xlsx), DomPDF (pdf, juga untuk kartu siswa) |
| Penyimpanan foto | Storage Laravel (privat, akses lewat endpoint terautentikasi) |
| Email | SMTP (Mailpit saat dev) |
| Infra | Docker Compose |
| v2 (kandidat) | Face: library deteksi/embedding wajah di browser atau layanan internal; WebAuthn: library WebAuthn untuk Laravel |

## 15. Model Data (garis besar)

- `users` (id, nama, email, password, role)
- `academic_years`, `classes` (id, nama, tahun ajaran, wali kelas)
- `students` (id, nis, nama, kelas, foto_path, email orang tua, qr_token, aktif)
- `attendance_rules` (jam masuk, batas terlambat, berlaku untuk)
- `holidays` (tanggal, keterangan)
- `scan_devices` (id, nama, token/perangkat, terdaftar_oleh, aktif) *[v1.5]*
- `attendances` (id, student_id, tanggal, jam_scan, status, **metode_verifikasi**, sumber [scan/manual/otomatis], device_id, keterangan, dibuat oleh) unik (student_id, tanggal)
- `attendance_flags` (id, attendance_id/device_id, jenis, detail, status_tinjauan, ditinjau_oleh) *[v1.5]*
- `audit_logs` (user, aksi, entitas, sebelum, sesudah, waktu)
- `student_biometrics` (student_id, jenis, template_terenkripsi, consent_id, dibuat, dicabut_pada) *[v2, dibuat hanya bila ada persetujuan]*
- `consents` (id, student_id, jenis, diberikan_oleh, waktu, dicabut_pada, dokumen) *[v2]*

## 16. Endpoint Utama (garis besar)

- `POST /auth/login`, `POST /auth/logout`
- `GET/POST/PUT/DELETE /students`, `/classes`, `POST /students/import`, `POST /students/{id}/photo`
- `POST /students/{id}/regenerate-qr`, `GET /students/cards/pdf?kelas=`
- `POST /scan` (body: token QR) mengembalikan data siswa (foto, nama, kelas) + status
- `PUT /attendances/{id}` (koreksi)
- `GET /reports/attendance?kelas=&dari=&sampai=`
- `GET /reports/attendance/export?format=xlsx|pdf`
- *(v1.5)* `GET/POST /scan-devices`, `GET /flags`, `PUT /flags/{id}`

## 17. Fase Pengerjaan (ringkas, detail di TIMELINE.md)

| Fase | Isi | Versi | Status |
|---|---|---|---|
| 0 | Setup repo, Docker, struktur proyek, CI dasar | v1 | Belum |
| 1 | Auth + role + data master + foto + impor siswa | v1 | Belum |
| 2 | QR + kartu + halaman scan + pipeline verifikasi (QrPhotoDriver) + aturan waktu | v1 | Belum |
| 3 | Alpa otomatis, izin/sakit, hari libur, koreksi + audit log | v1 | Belum |
| 4 | Rekap + ekspor + dashboard | v1 | Belum |
| 5 | Email orang tua, hardening, test, deploy demo, dokumentasi | v1 | Belum |
| 6 | Perangkat scan terdaftar + deteksi anomali + laporan anomali | v1.5 | Belum |
| 7 | Kajian + PoC face scan / WebAuthn dengan alur persetujuan | v2 | Belum |

## 18. Risiko

| Risiko | Mitigasi |
|---|---|
| Kamera browser tidak stabil di HP tertentu | Sediakan input manual NIS sebagai cadangan |
| Scan ganda/titip QR | Foto tampil saat scan, token unik, log waktu, deteksi anomali (v1.5) |
| Internet sekolah buruk | Mode offline scan (v1.5) |
| Biometrik melanggar privasi/regulasi | Opt-in, persetujuan, enkripsi, retensi; v2 hanya PoC dengan data sukarela |
| Scope melebar | Kunci v1 dulu; v1.5 dan v2 hanya setelah v1 rilis |
| Face scan tidak akurat (cahaya, liveness) | Jadikan faktor kedua opsional, bukan pengganti tunggal |

## 19. Catatan Portofolio

- Sertakan data dummy dan akun demo per role.
- Screenshot: halaman scan (dengan foto), kartu siswa, dashboard, rekap.
- Tulis di README: arsitektur pipeline verifikasi, keputusan keamanan, cara menjalankan dengan Docker.
- Tunjukkan bagian "Privasi dan Biometrik" sebagai bukti kesadaran etika dan regulasi data.
