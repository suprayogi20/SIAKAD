# SIAKAD

Sistem Informasi Akademik perguruan tinggi — Laravel 12 + PostgreSQL + Redis.

## Dokumentasi
- [Rancangan sistem](docs/RANCANGAN-SIAKAD.md)
- [Rencana kerja](docs/RENCANA-KERJA.md) (PMB ditunda — masuk backlog)
- [Skema database](docs/SKEMA-DATABASE.md)
- [Formulir konfigurasi akademik untuk BAAK](docs/KONFIGURASI-AKADEMIK.md)
- [Template impor data](docs/templates/README.md)

## Setup lokal
```bash
composer install
cp .env.example .env   # isi kredensial PostgreSQL & Redis
php artisan key:generate
createdb siakad
php artisan migrate --seed
php artisan serve
```

Seeder `KonfigurasiSeeder` memasang skala nilai, aturan SKS, dan pengaturan default — sesuaikan dengan isian BAAK di `docs/KONFIGURASI-AKADEMIK.md`.
