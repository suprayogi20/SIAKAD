# Akun & Data Demo (Latihan)

Data latihan diisi lewat `DemoSeeder` — **langsung ke database** yang dipakai aplikasi (jalankan ulang: `php artisan db:seed --class=DemoSeeder`). Mencakup **seluruh 12 program studi** Universitas Islam Tazkia.

> ⚠️ Hanya untuk latihan/pengembangan. Jangan jalankan di server produksi (seeder menolak `APP_ENV=production`).

## Ringkasan isi
- **12 prodi** terisi penuh; per prodi: 4 dosen (2 sekaligus dosen PA), 8 mahasiswa (2 per angkatan 2022–2025), kurikulum + 19 mata kuliah, kelas periode aktif + jadwal + komponen nilai.
- **96 mahasiswa**, ~48 dosen, 396 kelas, riwayat nilai + IPK, 97 tagihan, 24 tugas akhir.
- Periode aktif **20261** (2026/2027 Ganjil) — masa **KRS dan input nilai dibuka** (bisa langsung dilatih).
- Periode lalu **20252** berisi nilai lengkap → transkrip & IPK mahasiswa senior terisi.

## Login (password default)

| Peran | Username | Password |
|---|---|---|
| Administrator | `admin` | `ganti-password-ini` |
| Dosen (semua) | NIDN, mis. `6121700001` | `dosen123` |
| Kaprodi per prodi | `kaprodi_<kodePDDIKTI>`, mis. `kaprodi_61217` (Manajemen Bisnis Syariah) | `kaprodi123` |
| Dekan per fakultas | `dekan_<kodeFakultas>`, mis. `dekan_febs` | `dekan123` |
| Mahasiswa | NIM, mis. `2261217001` | tanggal lahir `ddmmyyyy` |

Kode fakultas untuk dekan: `febs`, `fst`, `fh`, `fkom`, `fpend`, `pasca`.
Kode prodi (kaprodi) contoh: `61217` MBS, `60202` Ekonomi Syariah, `60218` Akuntansi Syariah, `57201` Sistem Informasi, `55201` Teknik Informatika, `74234` Hukum Ekonomi Syariah.

## Skenario latihan yang sudah disiapkan

- **Isi KRS**: sepertiga mahasiswa sengaja dibiarkan **belum mengisi KRS** — login sebagai mereka untuk melatih pengisian KRS.
- **Blokir KRS karena menunggak**: sepertiga mahasiswa tagihannya **belum lunas** → KRS mereka terblokir sampai keuangan mencatat pelunasan.
- **Persetujuan KRS**: sebagian mahasiswa KRS-nya sudah **disetujui** (login sebagai dosen PA untuk melihat/mengelola perwalian).
- **Input nilai**: kelas aktif punya peserta & komponen nilai siap — login sebagai dosen pengampu untuk input & publikasi nilai.
- **Transkrip & IPK**: mahasiswa angkatan 2022–2024 punya riwayat nilai periode lalu.
- **Tugas akhir**: mahasiswa angkatan 2022 punya TA berstatus bimbingan/selesai (login dosen PA untuk validasi bimbingan; BAAK untuk sidang/yudisium).
- **Scoping peran**: bandingkan `kaprodi_61217` (hanya MBS), `dekan_febs` (semua prodi FEBS), `rektor`/`admin` (semua) — dashboard & data menyesuaikan cakupan.

## Cara menemukan NIM/NIDN spesifik
```sql
-- mahasiswa suatu prodi (mis. MBS 61217), beserta password (tgl lahir)
SELECT nim, nama, angkatan, to_char(tanggal_lahir,'DDMMYYYY') AS password
FROM mahasiswa WHERE nim LIKE '%61217%' ORDER BY nim;
```
