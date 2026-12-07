# AbsensiQR — Sistem Absensi Sekolah Berbasis QR

> Aplikasi web absensi sekolah berbasis QR Code. Siswa memiliki QR unik, petugas memindai saat datang, sistem otomatis mencatat status kehadiran, membuat rekap harian/mingguan/bulanan yang dapat diekspor, dan mengirim notifikasi ke orang tua.

[![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel)](https://laravel.com)
[![Vue 3](https://img.shields.io/badge/Vue-3-42B883?logo=vuedotjs)](https://vuejs.org)
[![TypeScript](https://img.shields.io/badge/TypeScript-5-3178C6?logo=typescript)](https://typescriptlang.org)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql)](https://postgresql.org)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker)](https://docker.com)

---

## ✨ Fitur

- 🔐 **Login berbasis role** — Admin, Wali Kelas, Petugas Scan
- 📋 **Manajemen data master** — Siswa (+ foto), kelas, tahun ajaran, hari libur
- 🪪 **Kartu siswa** — Generate & cetak (foto + nama + QR)
- 📷 **Scan QR via kamera** — Tampil foto + nama siswa untuk verifikasi visual
- ⏰ **Aturan waktu** — Jam masuk dan batas terlambat yang bisa diatur
- ✅ **Status absensi** — Hadir, Terlambat, Izin, Sakit, Alpa
- 🤖 **Alpa otomatis** — Job terjadwal menandai siswa yang tidak hadir
- 📊 **Rekap & ekspor** — Harian/mingguan/bulanan → Excel & PDF
- 📧 **Notifikasi email** — Orang tua diberitahu bila anak alpa
- 🔍 **Audit log** — Setiap koreksi tercatat lengkap

### Arsitektur Verifikasi (Pluggable)

```
Scan request → [VerificationPipeline]
  ├── QrPhotoDriver  (v1)   — QR token + tampil foto untuk petugas
  ├── DeviceDriver   (v1.5) — Perangkat scan terdaftar
  └── FaceDriver     (v2)   — Face scan sebagai faktor kedua
```

---

## 🛠️ Stack Teknologi

| Lapisan     | Teknologi                                      |
|-------------|------------------------------------------------|
| Backend     | Laravel 11, Inertia.js, Laravel Sanctum        |
| Frontend    | Vue 3, TypeScript, Pinia, shadcn-vue           |
| Database    | PostgreSQL 16                                  |
| Queue/Cache | Redis 7                                        |
| Ekspor      | Laravel Excel (xlsx), DomPDF (pdf)             |
| Email (dev) | Mailpit                                        |
| Infra       | Docker Compose                                 |

---

## 🚀 Cara Menjalankan (Development)

### Prasyarat
- Docker Desktop ≥ 4.x
- Git

### Langkah

```bash
# 1. Clone repo
git clone https://github.com/<username>/absensi-qr.git
cd absensi-qr

# 2. Salin file environment
cp backend/.env.example backend/.env

# 3. Build & jalankan container
docker compose up -d --build

# 4. Install dependensi PHP
docker compose exec app composer install

# 5. Generate app key
docker compose exec app php artisan key:generate

# 6. Jalankan migrasi & seeder (dengan data dummy)
docker compose exec app php artisan migrate --seed

# 7. Install dependensi Node & build frontend
docker compose exec app pnpm install
docker compose exec app pnpm run build
```

Akses aplikasi di **http://localhost:8000**
Email dev (Mailpit) di **http://localhost:8025**

### Akun Demo

| Role         | Email                    | Password  |
|--------------|--------------------------|-----------|
| Admin        | admin@demo.test          | password  |
| Wali Kelas   | walikelas@demo.test      | password  |
| Petugas Scan | petugas@demo.test        | password  |

---

## 📁 Struktur Proyek

```
absensi-qr/
├── backend/          # Laravel 11 app
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   ├── Requests/
│   │   │   └── Middleware/
│   │   ├── Models/
│   │   ├── Services/
│   │   │   └── Verification/   # Pipeline verifikasi (pluggable)
│   │   ├── Policies/
│   │   └── Jobs/
│   ├── resources/
│   │   └── js/                 # Vue 3 + TypeScript (Inertia)
│   │       ├── pages/
│   │       ├── components/
│   │       ├── stores/         # Pinia
│   │       └── layouts/
│   └── ...
├── docker/
│   ├── nginx/
│   └── php/
├── docker-compose.yml
└── README.md
```

---

## 🗺️ Roadmap

| Fase | Status | Deskripsi |
|------|--------|-----------|
| 0 | ✅ | Setup repo, Docker, struktur proyek |
| 1 | 🔄 | Auth + role + data master + foto siswa |
| 2 | ⏳ | QR + kartu + halaman scan + pipeline verifikasi |
| 3 | ⏳ | Alpa otomatis, izin/sakit, koreksi + audit log |
| 4 | ⏳ | Rekap + ekspor + dashboard |
| 5 | ⏳ | Email orang tua, hardening, test, dokumentasi |
| 6 | ⏳ | Perangkat scan terdaftar + deteksi anomali (v1.5) |
| 7 | ⏳ | Face scan / WebAuthn PoC (v2) |

---

## 🔒 Keamanan & Privasi

- Password di-hash dengan bcrypt/argon2
- QR berisi token acak (bukan NIS polos), bisa di-regenerate
- Foto siswa hanya bisa diakses pengguna terautentikasi
- Rate limiting pada endpoint login dan scan
- Proteksi CSRF, XSS, SQL injection
- Data biometrik (v2) hanya dibuat dengan persetujuan eksplisit orang tua, disimpan sebagai template terenkripsi

---

## 📄 Lisensi

MIT
