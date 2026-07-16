# Rencana Kerja Implementasi SIAKAD

> Turunan dari [RANCANGAN-SIAKAD.md](./RANCANGAN-SIAKAD.md). **Modul PMB di-skip** (masuk backlog — lihat §7); sebagai gantinya disediakan fitur impor data mahasiswa baru sehingga siklus akademik tetap berjalan penuh.

## 1. Asumsi Perencanaan

| Hal | Asumsi |
|---|---|
| Ritme kerja | Sprint 2 mingguan; setiap sprint menghasilkan fitur yang bisa didemokan |
| Tim inti | 1 pengembang utama + dukungan BAAK/prodi untuk data & UAT (jika tim lebih besar, durasi memendek — pekerjaan per sprint bisa paralel) |
| Pilot | 1–2 prodi menjadi pilot sebelum diberlakukan ke seluruh kampus |
| Mahasiswa baru | Masuk lewat **impor Excel/CSV** oleh BAAK (bukan PMB online) |
| Total durasi inti | ± 9 bulan (Fase 0–3); Fase 4 berkelanjutan |

Jika tanggal mulai bergeser, seluruh timeline bergeser mengikuti — acuan utamanya adalah **milestone harus jatuh sebelum momen kalender akademik** (periode KRS, masa pelaporan Feeder, yudisium).

---

## 2. Fase 0 — Persiapan (Minggu 1–2)

Tujuan: semua keputusan dan bahan mentah siap sebelum koding dimulai.

| # | Pekerjaan | Keluaran | PIC |
|---|---|---|---|
| 0.1 | Keputusan stack (rekomendasi: Laravel 12 + PostgreSQL + Redis; alternatif Next.js/Node) | Keputusan tertulis | Tim TI |
| 0.2 | Setup repo Git, lingkungan dev/staging, CI (test + lint otomatis), Docker | Repo & pipeline berjalan | Dev |
| 0.3 | Desain skema database detail (DDL) dari ERD rancangan, termasuk kolom `id_feeder` di semua tabel yang dilaporkan | DDL + diagram ERD final | Dev |
| 0.4 | Inventarisasi & pembersihan data master dari BAAK: prodi (kode PDDIKTI), kurikulum, mata kuliah, dosen (NIDN), ruang, mahasiswa aktif + riwayat nilainya | Spreadsheet bersih siap impor | BAAK + Dev |
| 0.5 | Minta kredensial web service Neo Feeder & pasang Neo Feeder di server uji | Akses WS Feeder tervalidasi (`GetToken` sukses) | Operator PDDIKTI |
| 0.6 | Definisikan aturan akademik institusi sebagai konfigurasi: skala nilai, SKS maks per IPS, format NIM, syarat kehadiran ujian, kalender akademik semester depan | Dokumen konfigurasi disahkan BAAK | BAAK |

**Milestone M0**: stack diputuskan, data master bersih, akses Feeder terbukti jalan.

---

## 3. Fase 1 — Inti Akademik (Minggu 3–16, ~3,5 bulan)

Tujuan: satu semester bisa berjalan penuh di sistem untuk prodi pilot — dari KRS sampai KHS.

### Sprint 1 (mg 3–4) — Fondasi aplikasi
- Autentikasi (login, reset password, argon2/bcrypt), manajemen user.
- RBAC: peran & permission sesuai rancangan §3 (mahasiswa, dosen, dosen PA, kaprodi, BAAK, keuangan, operator PDDIKTI, pimpinan, admin).
- Kerangka audit log append-only (siapa-mengubah-apa-kapan) yang dipakai semua modul berikutnya.
- Layout dasar portal per peran.

### Sprint 2 (mg 5–6) — Master data akademik
- CRUD fakultas, prodi, jenjang; periode semester (kode `20251` dst.) + kalender akademik (rentang KRS, kuliah, UTS/UAS, input nilai).
- Data dosen (NIDN/NIDK, homebase) & tenaga kependidikan; ruang kelas & kapasitas.
- Konfigurasi institusi (skala nilai, aturan SKS, format NIM) — tersimpan di DB, bukan hard-code.

### Sprint 3 (mg 7–8) — Kurikulum & data mahasiswa
- Versi kurikulum per prodi; mata kuliah (SKS tatap muka/praktikum, wajib/pilihan, semester paket, prasyarat); ekuivalensi antar kurikulum.
- **Impor mahasiswa** (pengganti PMB): unggah Excel/CSV dengan validasi + laporan error per baris; generate NIM; pembuatan akun massal. Dipakai untuk (a) migrasi mahasiswa aktif dan (b) angkatan baru tiap tahun.
- Impor riwayat nilai mahasiswa lama (transkrip berjalan) — kritis agar validasi prasyarat & IPK akurat.
- Profil mahasiswa + status per semester (aktif/cuti/non-aktif) versi dasar.

### Sprint 4 (mg 9–10) — Penawaran kelas & penjadwalan
- Penawaran MK per semester → kelas paralel (kuota, dosen pengampu).
- Penyusunan jadwal dengan **deteksi bentrok** dosen/ruang; kalender per dosen & per mahasiswa.
- Plotting dosen oleh kaprodi; rekap beban mengajar (SKS) per dosen.

### Sprint 5 (mg 11–12) — KRS & perwalian
- Pengisian KRS mahasiswa dengan validasi berlapis: periode aktif, batas SKS dari IPS, prasyarat, bentrok jadwal, kuota kelas.
- **Kuota kelas anti race condition** (`SELECT … FOR UPDATE`/lock Redis) + rate limiting — diuji dengan load test sejak sprint ini, bukan nanti.
- Persetujuan/revisi KRS oleh dosen PA + catatan perwalian; perubahan KRS (batal-tambah); cetak KRS PDF.
- Daftar peserta kelas & presensi kosong otomatis terbentuk dari KRS final.

### Sprint 6 (mg 13–14) — Penilaian, KHS, transkrip
- Definisi komponen nilai per kelas (tugas/UTS/UAS/praktikum) + bobot; input nilai oleh dosen (form & impor Excel); konversi angka→huruf→mutu dari konfigurasi.
- Mode lulus/tidak-lulus (untuk MK konversi MBKM — Permendikbudristek 53/2023).
- Deadline + penguncian nilai; perubahan setelah kunci lewat berita acara (teraudit).
- KHS per semester, transkrip sementara; perhitungan IPS/IPK/SKS kumulatif → catatan AKM per semester otomatis.

### Sprint 7 (mg 15–16) — Stabilisasi & UAT pilot
- Load test skenario KRS serentak; perbaikan performa.
- UAT bersama BAAK + prodi pilot dengan data riil hasil impor; perbaikan temuan.
- Pelatihan pengguna pilot (BAAK, kaprodi, dosen PA, perwakilan mahasiswa) + panduan singkat.

**Milestone M1** (harus jatuh **sebelum periode KRS semester berikutnya**): prodi pilot menjalankan KRS → perkuliahan → nilai → KHS sepenuhnya di SIAKAD.

---

## 4. Fase 2 — Keuangan & Pelaporan PDDIKTI (Minggu 17–26, ~2,5 bulan)

Tujuan: pembayaran mengunci/membuka KRS secara otomatis, dan pelaporan Feeder ditarik dari sistem.

### Sprint 8 (mg 17–18) — Tarif & tagihan
- Master tarif per prodi/angkatan (UKT/SPP, praktikum, dll.), skema cicilan & dispensasi, beasiswa sebagai potongan.
- Generate tagihan massal per semester (job queue); status tagihan per mahasiswa.

### Sprint 9 (mg 19–20) — Pembayaran & blokir
- Integrasi payment gateway/VA (Midtrans/Xendit/Flip atau H2H bank — keputusan di awal sprint, tergantung perjanjian bank kampus).
- Callback pembayaran → rekonsiliasi otomatis; input manual pembayaran tunai/transfer oleh keuangan (teraudit).
- Status lunas ↔ buka/blokir KRS & kartu ujian; laporan penerimaan per periode/prodi.

### Sprint 10 (mg 21–22) — Konektor Neo Feeder (tahap 1)
- Adapter WS Feeder terisolasi: `GetToken`, mapping referensi (prodi, MK, dosen, periode ↔ id Feeder).
- Sinkron data mahasiswa: biodata + riwayat pendidikan (insert/update, simpan `id_feeder`).

### Sprint 11 (mg 23–24) — Konektor Neo Feeder (tahap 2)
- Sinkron transaksi semester: kelas kuliah, ajar dosen, peserta kelas (KRS), nilai, AKM.
- **Dashboard sinkronisasi**: banding jumlah baris lokal vs Feeder, log error per record, retry per batch.

### Sprint 12 (mg 25–26) — Gladi pelaporan
- Uji sinkron penuh ke Neo Feeder lingkungan uji → validasi oleh operator PDDIKTI → jalankan pelaporan resmi semester berjalan dari sistem.

**Milestone M2** (harus jatuh **sebelum masa pelaporan Feeder**): pelaporan PDDIKTI 100% bersumber dari SIAKAD; keuangan mahasiswa berjalan online.

---

## 5. Fase 3 — Perkuliahan Lengkap & Kelulusan (Minggu 27–36, ~2,5 bulan)

### Sprint 13 (mg 27–28) — Presensi & BAP
- Berita Acara Perkuliahan per pertemuan (materi, realisasi RPS); presensi mahasiswa (input dosen / QR self check-in).
- Rekap kehadiran → validasi syarat ujian (mis. 75%); monitoring kehadiran dosen untuk honor & laporan.

### Sprint 14 (mg 29–30) — Ujian
- Jadwal UTS/UAS + plotting pengawas + deteksi bentrok; kartu ujian (syarat: lunas + kehadiran); daftar hadir ujian.

### Sprint 15 (mg 31–32) — Tugas akhir
- Pengajuan judul, plotting pembimbing, log bimbingan online, pendaftaran & penilaian seminar/sidang, unggah dokumen final.

### Sprint 16 (mg 33–34) — Yudisium, wisuda, ijazah
- Validasi kelulusan otomatis (SKS, IPK, MK wajib, bebas tanggungan); SK yudisium; pendaftaran wisuda.
- Nomor ijazah (PIN), SKPI, transkrip final; sinkron kelulusan ke Feeder; lulusan otomatis masuk basis alumni.

### Sprint 17 (mg 35–36) — Layanan mahasiswa & status
- Pengajuan online: surat aktif kuliah, cuti akademik, aktif kembali, pindah prodi, undur diri — persetujuan berjenjang + cetak ber-QR untuk verifikasi.
- UAT fase 3 + pelatihan; evaluasi kesiapan rollout seluruh kampus.

**Milestone M3**: satu siklus hidup mahasiswa (kuliah → lulus → ijazah) diproses penuh di sistem; **go-live seluruh prodi**.

---

## 6. Fase 4 — Mutu & Ekosistem (Minggu 37+, berkelanjutan)

Urutan berdasarkan nilai untuk akreditasi:

1. **OBE**: pemetaan CPL–CPMK per MK, penilaian per CPMK, dashboard ketercapaian CPL per mahasiswa/prodi.
2. **EDOM** (kuesioner evaluasi dosen) tiap akhir semester + rekapnya.
3. **Dashboard akreditasi LKPS 9 kriteria**: rasio dosen:mahasiswa, IPK & masa studi lulusan, kelulusan tepat waktu, dsb.
4. **MBKM**: pencatatan kegiatan, konversi SKS/nilai, pelaporan aktivitas ke Feeder.
5. **Alumni & tracer study** (format Dikti).
6. **Notifikasi** WhatsApp/e-mail (pengingat KRS, tagihan, nilai terbit) & pengumuman.
7. Integrasi lanjutan: SSO kampus, LMS (LTI), SISTER; aplikasi mobile.

---

## 7. Backlog: Modul PMB (ditunda)

- Selama ditunda, alur mahasiswa baru: seleksi dilakukan di luar sistem → BAAK impor hasil akhirnya via fitur impor (Sprint 3) → NIM & akun ter-generate → tagihan pertama dibuat dari modul keuangan.
- Saat diangkat dari backlog (disarankan setelah M3, sebelum siklus penerimaan berikutnya): pendaftaran online multi-jalur/gelombang, pembayaran formulir, seleksi & pengumuman, daftar ulang yang menyambung langsung ke impor mahasiswa yang sudah ada — sehingga PMB tinggal "menyuapi" pintu masuk yang telah dibangun.

---

## 8. Ringkasan Milestone & Ketergantungan Eksternal

| Milestone | Target | Gerbang kalender akademik |
|---|---|---|
| M0 — Persiapan tuntas | akhir minggu 2 | — |
| M1 — Inti akademik live (pilot) | akhir minggu 16 | Sebelum periode KRS |
| M2 — Keuangan + pelaporan Feeder | akhir minggu 26 | Sebelum masa pelaporan PDDIKTI |
| M3 — Siklus lengkap, go-live semua prodi | akhir minggu 36 | Sebelum yudisium/wisuda |

**Ketergantungan eksternal yang harus dikawal sejak awal** (bukan pekerjaan koding, tapi paling sering jadi penghambat):
1. Data master & riwayat nilai bersih dari BAAK (Fase 0) — mulai paling awal.
2. Kredensial web service Neo Feeder dari operator PDDIKTI.
3. Perjanjian bank/payment gateway untuk VA (butuh proses administratif berminggu-minggu — mulai urus di Fase 1, bukan Fase 2).
4. SK pimpinan tentang pemberlakuan sistem & konfigurasi aturan akademik.
