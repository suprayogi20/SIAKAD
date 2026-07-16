# Rancangan Aplikasi SIAKAD Universitas

> Dokumen rancangan sistem — disusun berdasarkan observasi terhadap regulasi Dikti (Permendikbudristek No. 53/2023, PDDIKTI), instrumen akreditasi BAN-PT/LAM 9 kriteria, praktik produk SIAKAD komersial (SEVIMA siAkadCloud, Suteki, Starkampus), serta best practice arsitektur Student Information System / ERP pendidikan tinggi internasional.

---

## 1. Ringkasan Eksekutif

SIAKAD (Sistem Informasi Akademik) adalah tulang punggung digital perguruan tinggi yang mengelola seluruh siklus hidup mahasiswa — dari pendaftaran (PMB), registrasi, KRS, perkuliahan, penilaian, hingga yudisium, wisuda, dan alumni — sekaligus memenuhi kewajiban pelaporan nasional ke **PDDIKTI melalui Neo Feeder** dan menyediakan data dukung **akreditasi BAN-PT/LAM**.

**Prinsip perancangan:**
1. **Single source of truth** — satu basis data akademik terpusat; semua modul membaca/menulis ke sana; tidak ada data ganda di spreadsheet.
2. **Feeder-first** — struktur data dirancang selaras skema Neo Feeder sejak awal, sehingga pelaporan PDDIKTI menjadi proses sinkronisasi, bukan input ulang.
3. **OBE-ready** — mendukung kurikulum Outcome-Based Education (pemetaan CPL–CPMK–penilaian) yang kini menjadi tuntutan akreditasi.
4. **Modular** — dibangun bertahap per modul, mulai dari inti akademik.
5. **Self-service** — mahasiswa, dosen, dan orang tua mengakses sendiri melalui portal/mobile, mengurangi beban BAAK.

---

## 2. Landasan Regulasi

| Regulasi | Implikasi terhadap sistem |
|---|---|
| UU No. 12/2012 tentang Pendidikan Tinggi | Kewajiban pelaporan penyelenggaraan pendidikan ke PDDIKTI |
| Permendikbudristek No. 53/2023 (Penjaminan Mutu Dikti) | 1 SKS = 45 jam/semester; penilaian boleh IP **atau** lulus/tidak-lulus (khusus MK luar kampus/uji kompetensi); syarat lulus IPK ≥ 2,00 (S1/Diploma), ≥ 3,00 (S2/S3); fleksibilitas standar kompetensi lulusan |
| PDDIKTI / Neo Feeder | Sinkronisasi wajib per semester: biodata, AKM (aktivitas kuliah mahasiswa), KRS, nilai, kelulusan, aktivitas dosen mengajar |
| Instrumen BAN-PT IAPS 4.0 / IAPT 3.0 (9 kriteria) | LKPS butuh data kuantitatif: profil mahasiswa, rasio dosen, IPK lulusan, masa studi, tracer study — sistem harus bisa menghasilkan rekap ini |
| UU No. 27/2022 (Pelindungan Data Pribadi) | NIK, biodata, nilai adalah data pribadi → enkripsi, kontrol akses, audit trail, persetujuan |
| Kampus Merdeka / MBKM | Konversi SKS kegiatan luar kampus (magang, pertukaran, dll.) hingga 20 SKS/semester harus tercatat & terlapor |

---

## 3. Aktor & Peran (Role-Based Access Control)

| Peran | Hak utama |
|---|---|
| **Mahasiswa** | Isi KRS, lihat jadwal/KHS/transkrip, tagihan & pembayaran, presensi, pengajuan cuti/surat, kuesioner EDOM |
| **Dosen (pengampu)** | Input nilai, presensi & berita acara perkuliahan (BAP), RPS, unggah materi |
| **Dosen PA (wali)** | Setujui/tolak KRS, monitoring IPS/IPK anak wali, catatan perwalian |
| **Dosen pembimbing/penguji TA** | Log bimbingan, nilai sidang |
| **Kaprodi** | Kelola kurikulum & CPL, penawaran MK, plotting dosen, monitoring prodi |
| **BAAK / Admin akademik** | Master data, kalender akademik, jadwal, status mahasiswa, yudisium, dokumen |
| **Bagian Keuangan** | Tarif & tagihan, rekonsiliasi pembayaran, blokir/buka blokir KRS |
| **Admin PMB** | Gelombang, seleksi, kelulusan, daftar ulang |
| **Operator PDDIKTI** | Sinkronisasi Feeder, monitor selisih data |
| **Pimpinan (Rektor/Dekan/LPM)** | Dashboard eksekutif, rekap akreditasi (read-only) |
| **Orang tua/wali** (opsional) | Lihat KHS, presensi, tagihan anak |
| **Super Admin TI** | Manajemen user, peran, konfigurasi, audit log |

---

## 4. Peta Modul

### A. Inti Akademik (prioritas tertinggi)

1. **Master Data Akademik**
   - Struktur institusi: fakultas → program studi (dengan kode PDDIKTI), jenjang.
   - Tahun akademik & semester (mengikuti kode periode Feeder: `20241`, `20242`), kalender akademik (rentang KRS, perkuliahan, UTS, UAS, input nilai).
   - Ruang kelas & kapasitas; gedung/kampus.
   - Data dosen (NIDN/NIDK/NUPTK, homebase) & tenaga kependidikan.

2. **Kurikulum & OBE**
   - Versi kurikulum per prodi (mahasiswa terikat pada satu versi).
   - Mata kuliah: kode, SKS (tatap muka/praktikum/lapangan — sesuai atribut Feeder), sifat (wajib/pilihan), semester paket, prasyarat.
   - Profil lulusan → **CPL** → pemetaan CPL–MK → **CPMK/Sub-CPMK** per MK → bobot komponen penilaian per CPMK.
   - RPS (Rencana Pembelajaran Semester) tersimpan per MK per semester.
   - Ekuivalensi/konversi MK antar versi kurikulum.

3. **Penerimaan Mahasiswa Baru (PMB)**
   - Pendaftaran online multi-jalur & multi-gelombang, unggah berkas, pembayaran formulir (VA/payment gateway).
   - Seleksi: nilai rapor/tes (dukungan CBT opsional), pengumuman kelulusan.
   - Daftar ulang → generate **NIM** otomatis → data mengalir ke modul akademik & tagihan pertama (tanpa input ulang).
   - Termasuk jalur mahasiswa pindahan/alih jenjang (RPL) dengan konversi nilai.

4. **Registrasi & Status Mahasiswa**
   - Herregistrasi per semester (terkunci oleh status pembayaran).
   - Status per semester = **AKM Feeder**: Aktif, Cuti, Non-aktif, Kampus Merdeka, dst. + IPS, IPK, SKS semester, SKS total.
   - Alur pengajuan & SK: cuti akademik, aktif kembali, pindah prodi, undur diri, drop-out.

5. **KRS & Perwalian**
   - Penawaran kelas per semester: MK → kelas paralel (A/B/…), dosen pengampu, kuota, jadwal.
   - Pengisian KRS oleh mahasiswa: validasi otomatis — batas SKS berdasarkan IPS sebelumnya, prasyarat, bentrok jadwal, kuota kelas, status keuangan.
   - Persetujuan dosen PA (approve/revisi) + catatan perwalian.
   - Periode KRS, perubahan KRS (batal-tambah), dan cetak KRS.
   - **Antisipasi "KRS war"**: desain kuota kelas harus aman dari race condition (locking di level database).

6. **Penjadwalan**
   - Generator/penyusun jadwal dengan deteksi bentrok (dosen, ruang, kelas mahasiswa).
   - Kalender per mahasiswa & per dosen; ekspor iCal.

7. **Perkuliahan & Presensi**
   - Berita Acara Perkuliahan (BAP)/jurnal: materi tiap pertemuan, realisasi RPS.
   - Presensi mahasiswa (input dosen, atau QR code/self check-in dengan batasan), rekap kehadiran & validasi syarat minimal kehadiran untuk ujian (mis. 75%).
   - Presensi/monitoring kehadiran dosen → dasar honor mengajar & laporan.

8. **Ujian & Penilaian**
   - Jadwal UTS/UAS, kartu ujian (tercetak hanya jika lunas & memenuhi kehadiran), daftar hadir ujian, plotting pengawas.
   - Input nilai per komponen (tugas, UTS, UAS, praktikum, …) dengan bobot per MK; skala konversi angka→huruf→mutu dapat dikonfigurasi per institusi.
   - Mode nilai **lulus/tidak-lulus** untuk MK MBKM/uji kompetensi (Permendikbudristek 53/2023).
   - Penilaian terhubung CPMK → otomatis menghasilkan **portofolio ketercapaian CPL** per mahasiswa & per prodi (kebutuhan akreditasi OBE).
   - Batas waktu input nilai + penguncian + berita acara perubahan nilai (audit).
   - KHS per semester, transkrip sementara & final.

9. **Tugas Akhir / Skripsi / Tesis**
   - Pengajuan judul, plotting pembimbing, log bimbingan online, pendaftaran seminar/sidang, penilaian sidang, revisi, unggah dokumen final (+ cek kelayakan yudisium).

10. **Yudisium, Wisuda, Ijazah**
    - Validasi kelulusan otomatis: total SKS, IPK minimal, MK wajib lengkap, bebas tanggungan (keuangan, perpustakaan, TA).
    - SK Yudisium, pendaftaran wisuda, penomoran ijazah (PIN — Penomoran Ijazah Nasional) & **SKPI** (Surat Keterangan Pendamping Ijazah), transkrip final; data lulusan tersinkron ke Feeder & SIVIL.

### B. Keuangan Mahasiswa

- Master tarif per prodi/angkatan/jalur (UKT/SPP, praktikum, wisuda, dll.), termasuk skema cicilan & dispensasi.
- Generate tagihan massal per semester; **virtual account** per mahasiswa via integrasi bank (H2H) atau payment gateway (Midtrans/Xendit/Flip).
- Rekonsiliasi otomatis; status lunas membuka akses KRS/kartu ujian.
- Beasiswa (KIP-Kuliah, internal, mitra) sebagai potongan tagihan + pelaporan penerima.
- Laporan penerimaan per periode/prodi untuk bagian keuangan & akreditasi (kriteria 5).

### C. Pelaporan & Integrasi Nasional

- **Konektor Neo Feeder (web service JSON)**: `GetToken` → mapping data lokal ↔ Feeder → `Insert/Update/Delete` untuk biodata mahasiswa, riwayat pendidikan, KRS (peserta kelas), kelas kuliah, aktivitas mengajar dosen, nilai, AKM, kelulusan.
  - Dashboard sinkronisasi: pembandingan jumlah baris lokal vs Feeder, log error per record, retry.
  - Jadwal sinkronisasi mengikuti masa pelaporan (2× per semester + pelaporan lulusan).
- **Dashboard Akreditasi (LKPS 9 kriteria)**: rekap otomatis tabel-tabel LKPS — profil & seleksi mahasiswa, rasio dosen:mahasiswa, IPK lulusan, rata-rata masa studi, kelulusan tepat waktu, keterserapan lulusan (dari tracer study).
- **MBKM**: pencatatan kegiatan (magang, pertukaran, KKN tematik, riset), konversi SKS/nilai, pelaporan sebagai aktivitas mahasiswa di Feeder.
- Integrasi opsional: SISTER (data dosen/BKD), LMS (Moodle via LTI / e-learning internal), SSO kampus (Google Workspace/OIDC), e-mail & WhatsApp gateway untuk notifikasi.

### D. Pendukung

- **Portal & dokumen self-service**: surat keterangan aktif kuliah, surat cuti, transkrip sementara — pengajuan online, persetujuan berjenjang, cetak ber-QR-code untuk verifikasi keaslian.
- **Kuesioner**: EDOM (evaluasi dosen oleh mahasiswa) tiap akhir semester per kelas — data kriteria SDM akreditasi; survey kepuasan layanan.
- **Alumni & Tracer Study**: basis data alumni otomatis dari lulusan, kuesioner tracer (format Dikti), career center/lowongan (opsional).
- **Notifikasi**: pengumuman, pengingat jadwal KRS/pembayaran/nilai via in-app, e-mail, WhatsApp.
- **Manajemen pengguna & audit**: RBAC granular, log aktivitas (siapa mengubah nilai apa dan kapan), impersonation aman untuk helpdesk.

---

## 5. Proses Bisnis Utama — Siklus Semester

```
Kalender akademik ditetapkan (BAAK)
   │
   ├─ Kaprodi: penawaran MK + kelas + plotting dosen + jadwal (cek bentrok)
   ├─ Keuangan: generate tagihan herregistrasi → mahasiswa bayar (VA)
   │
   ▼
Mahasiswa isi KRS (validasi SKS/prasyarat/kuota/keuangan)
   → Dosen PA menyetujui → KRS final → peserta kelas terbentuk
   │
   ▼
Perkuliahan 14–16 pertemuan (BAP + presensi tiap pertemuan)
   ├─ UTS (kartu ujian ← syarat kehadiran & keuangan)
   ├─ UAS
   ▼
Dosen input nilai per komponen (terikat bobot & deadline)
   → publikasi KHS → IPS/IPK terhitung → AKM semester terbentuk
   │
   ▼
Operator PDDIKTI sinkronisasi ke Neo Feeder (KRS, kelas, nilai, AKM)
   │
   └─ Mahasiswa tingkat akhir: TA → yudisium → wisuda → ijazah/SKPI
        → data lulusan ke Feeder → masuk basis alumni → tracer study
```

---

## 6. Rancangan Data (ERD Tingkat Tinggi)

Entitas inti (dirancang selaras skema Neo Feeder agar mapping 1:1):

```
fakultas ──< prodi ──< kurikulum ──< matkul ──< cpmk >── cpl
                │                      │
                │                      └──< kelas_kuliah >── dosen (ajar_dosen)
                │                              │
mahasiswa ──< riwayat_pendidikan (per prodi)   │
     │              │                          │
     │              └──< krs_header ──< krs_detail (peserta_kelas) ──< nilai_komponen
     │              └──< akm (status+IPS+IPK per semester)
     │              └──< aktivitas_mbkm / tugas_akhir / kelulusan
     │
     ├──< tagihan ──< pembayaran
     ├──< presensi_pertemuan >── pertemuan (BAP) >── kelas_kuliah
     └──< dokumen_pengajuan (surat, cuti, dll.)

periode (semester) — menjadi dimensi hampir semua transaksi
users ──< roles ──< permissions ; audit_log (append-only)
```

Catatan desain:
- Setiap tabel transaksional menyimpan `id_feeder` (UUID dari Neo Feeder) untuk kebutuhan update/delete saat sinkronisasi.
- Nilai disimpan dua lapis: **komponen mentah** (tugas/UTS/UAS per CPMK) dan **nilai final** (angka, huruf, mutu) — mendukung OBE dan audit perubahan.
- Status mahasiswa per semester (AKM) dihitung dari transaksi, bukan diketik manual.
- Soft-delete + audit trail untuk data akademik; nilai tidak pernah dihapus fisik.

---

## 7. Arsitektur Teknis (Rekomendasi)

**Pola: modular monolith** — satu aplikasi, modul terpisah rapi per domain. Microservices tidak disarankan untuk tahap awal (kompleksitas operasional tinggi, tim kampus umumnya kecil); modular monolith mudah dipecah nanti bila perlu.

```
┌────────────────────────────────────────────────┐
│  Klien: Web portal (mhs/dosen/admin) + Mobile   │
│  (responsive web dulu; app native menyusul)     │
├────────────────────────────────────────────────┤
│  Aplikasi (modular monolith)                    │
│  ├─ Modul: PMB │ Akademik │ Keuangan │ ...      │
│  ├─ REST API (untuk mobile & integrasi)         │
│  ├─ RBAC + audit middleware                     │
│  └─ Job queue: tagihan massal, sinkron Feeder,  │
│     notifikasi, hitung IPK massal               │
├────────────────────────────────────────────────┤
│  PostgreSQL (utama) + Redis (cache/antrian/     │
│  lock kuota KRS) + Object storage (berkas)      │
├────────────────────────────────────────────────┤
│  Integrasi: Neo Feeder WS │ Payment gateway/VA  │
│  │ WhatsApp/e-mail │ SSO │ LMS (LTI) │ SISTER   │
└────────────────────────────────────────────────┘
```

**Dua opsi stack yang wajar — pilih sesuai keahlian tim:**

| | Opsi A (rekomendasi umum PT Indonesia) | Opsi B (modern JS) |
|---|---|---|
| Backend | **Laravel 12 (PHP)** — ekosistem & SDM melimpah di lingkungan kampus, banyak referensi integrasi Feeder | **Next.js + NestJS/Node** (atau full Next.js App Router) |
| Frontend | Blade + Livewire/Inertia+Vue | React + shadcn/ui |
| Database | PostgreSQL | PostgreSQL (Neon jika serverless) |
| Deploy | VPS/on-premise kampus + Docker | Vercel/container |

**Non-fungsional penting:**
- **Beban puncak KRS**: ratusan–ribuan mahasiswa serentak di menit pertama. Wajib: transaksi berkuota dengan `SELECT … FOR UPDATE`/lock Redis, rate limiting, dan jadwal KRS bergelombang per angkatan.
- **Backup**: dump harian + point-in-time recovery; nilai & keuangan adalah data yang tidak boleh hilang.
- **Keamanan**: hashing kata sandi (argon2/bcrypt), 2FA untuk admin & dosen, enkripsi kolom sensitif (NIK), HTTPS, session hardening, proteksi IDOR (mahasiswa hanya melihat datanya sendiri) — kepatuhan UU PDP 27/2022.
- **Audit trail** append-only untuk nilai, status mahasiswa, dan keuangan.
- **Konfigurasi per institusi** (bukan hard-code): skala nilai, aturan SKS maksimum, format NIM, kop surat.

---

## 8. Roadmap Implementasi Bertahap

| Fase | Durasi (indikatif) | Cakupan | Kriteria sukses |
|---|---|---|---|
| **1 — Fondasi & Inti Akademik** | 3–4 bulan | Auth+RBAC, master data, kurikulum, kalender, KRS+perwalian, penjadwalan, penilaian, KHS/transkrip | 1 semester berjalan penuh di sistem untuk 1–2 prodi pilot |
| **2 — Keuangan & Feeder** | 2–3 bulan | Tagihan+VA/payment gateway, blokir KRS, konektor Neo Feeder + dashboard sinkron | Pelaporan PDDIKTI semester berjalan 100% dari sistem |
| **3 — PMB & Kelulusan** | 2–3 bulan | PMB online end-to-end, presensi+BAP, ujian & kartu ujian, TA/skripsi, yudisium-wisuda-SKPI | Angkatan baru masuk lewat PMB online; wisuda diproses dari sistem |
| **4 — Mutu & Ekosistem** | berkelanjutan | OBE/CPL dashboard, EDOM, MBKM, alumni+tracer, dashboard akreditasi LKPS, mobile app, integrasi LMS/SSO | LKPS 9 kriteria dapat ditarik dari sistem |

**Strategi migrasi data lama**: bersihkan & standarkan data (NIM, kode MK, nilai historis) sebelum impor; jalankan paralel 1 semester dengan sistem lama sebagai pembanding sebelum cut-over.

---

## 9. Risiko Utama & Mitigasi

| Risiko | Mitigasi |
|---|---|
| Data lama kotor/tersebar di Excel | Fase pembersihan data khusus + tool impor dengan validasi |
| Perubahan skema/versi Neo Feeder oleh Dikti | Konektor Feeder diisolasi sebagai adapter terpisah, mudah diganti |
| Resistensi pengguna (dosen senior, BAAK) | Pilot per prodi, pelatihan, masa paralel, UX sederhana |
| KRS down saat beban puncak | Load test sebelum periode KRS, kuota ber-lock, KRS bergelombang |
| Regulasi berubah (skala nilai, aturan SKS) | Semua aturan akademik sebagai konfigurasi, bukan kode |
