# SIAKAD

Sistem Informasi Akademik perguruan tinggi — dibangun dengan **Laravel 12**, **PostgreSQL**, dan **Redis**.

Mencakup siklus akademik dari master data, KRS/KHS, perkuliahan & presensi, penilaian, hingga penjaminan mutu (OBE, EDOM, Tracer Study) dan integrasi PDDIKTI (Feeder).

## Teknologi

| Lapisan        | Teknologi                                                        |
| -------------- | ---------------------------------------------------------------- |
| Backend        | PHP 8.2+, Laravel 12                                             |
| Database       | PostgreSQL                                                       |
| Cache & Queue  | Redis (`predis` / `phpredis`)                                   |
| Frontend       | Blade + Tailwind CSS 4, Vite                                     |
| Autentikasi    | Laravel Fortify (2FA/QR via `bacon/bacon-qr-code`), Socialite (SSO Google Workspace) |
| Otorisasi      | `spatie/laravel-permission` (role & permission)                 |

## Modul

- **Master data** — fakultas, program studi, kurikulum, mata kuliah, ruang/kelas, jadwal & jadwal ujian.
- **KRS & KHS** — pengambilan mata kuliah, validasi dosen PA, kartu hasil studi.
- **Perkuliahan** — presensi mahasiswa & dosen, berita acara, komponen & input nilai.
- **OBE** — CPL, CPMK, pemetaan capaian, RPS (cetak), dan akreditasi.
- **EDOM** — evaluasi dosen oleh mahasiswa (kelola pertanyaan, pengisian, rekap hasil).
- **MBKM** — pengajuan kegiatan oleh mahasiswa & persetujuan dosen.
- **Tracer Study** — pengisian kuesioner alumni & rekap.
- **Keuangan, Surat, Tugas Akhir & Yudisium.**
- **Pengumuman & Notifikasi** — termasuk command pengingat terjadwal.
- **Integrasi PDDIKTI (Feeder)** — sinkronisasi data (driver `mock` untuk pengembangan).
- **Dashboard per peran** + **audit log**.

## Peran pengguna

`admin` · `baak` · `kaprodi` · `dekan` · `pimpinan` · `dosen` · `dosen_pa` · `mahasiswa` · `operator_pddikti`

Role & permission dipasang oleh `RolePermissionSeeder`. Akun demo tersedia di [`docs/AKUN-DEMO.md`](docs/AKUN-DEMO.md).

## Dokumentasi

- [Rancangan sistem](docs/RANCANGAN-SIAKAD.md)
- [Rencana kerja](docs/RENCANA-KERJA.md) (PMB ditunda — masuk backlog)
- [Skema database](docs/SKEMA-DATABASE.md)
- [Formulir konfigurasi akademik untuk BAAK](docs/KONFIGURASI-AKADEMIK.md)
- [Akun demo](docs/AKUN-DEMO.md)
- [Template impor data](docs/templates/README.md)

## Setup lokal

Prasyarat: PHP 8.2+, Composer, PostgreSQL, Redis, dan Node.js.

```bash
composer install
npm install
cp .env.example .env   # isi kredensial PostgreSQL & Redis
php artisan key:generate
createdb siakad
php artisan migrate --seed
```

Jalankan aplikasi (dua terminal, atau pakai `concurrently`):

```bash
php artisan serve      # backend
npm run dev            # Vite (asset frontend)
```

Seeder `KonfigurasiSeeder` memasang skala nilai, aturan SKS, dan pengaturan default — sesuaikan dengan isian BAAK di [`docs/KONFIGURASI-AKADEMIK.md`](docs/KONFIGURASI-AKADEMIK.md).
Gunakan `DemoSeeder` untuk data latihan end-to-end seluruh program studi.

### Konfigurasi penting (`.env`)

```dotenv
DB_CONNECTION=pgsql          # host, port, nama DB, user, password
QUEUE_CONNECTION=redis
CACHE_STORE=redis

FEEDER_DRIVER=mock           # driver integrasi PDDIKTI (mock untuk dev)

# SSO Google Workspace kampus
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
GOOGLE_WORKSPACE_DOMAIN=tazkia.ac.id
```

## Scheduler & queue

Pengingat harian dikirim oleh command terjadwal:

```bash
php artisan siakad:kirim-pengingat    # jalan otomatis tiap hari 07:00 via scheduler
```

Agar scheduler & antrian berjalan di produksi:

```bash
php artisan schedule:work   # atau cron: * * * * * php artisan schedule:run
php artisan queue:work redis
```

## Pengujian

```bash
php artisan test
```

Test fitur mencakup: autentikasi & SSO, role/permission, master data, kurikulum & mata kuliah, KRS, nilai, presensi & ujian, OBE, EDOM, MBKM, Tracer Study, keuangan, surat, tugas akhir & yudisium, feeder, dashboard eksekutif, notifikasi, dan audit log.
