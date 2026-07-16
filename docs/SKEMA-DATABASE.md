# Skema Database SIAKAD

> Sumber kebenaran detail kolom = file migrasi di `database/migrations/`. Dokumen ini adalah peta: tabel apa, untuk apa, dan bagaimana relasinya — termasuk tabel fase mendatang yang belum dimigrasikan.

## Konvensi

- Nama tabel bahasa Indonesia, singular (`mahasiswa`, `kelas_kuliah`), PK `id` bigint.
- Semua entitas yang dilaporkan ke PDDIKTI punya kolom **`id_feeder` (UUID)** — kunci milik Neo Feeder, diisi saat sinkronisasi pertama, dipakai untuk update/delete berikutnya.
- Tabel akademik penting memakai **soft delete**; nilai & keuangan tidak pernah dihapus fisik.
- Aturan akademik (skala nilai, batas SKS, syarat kehadiran) hidup di tabel konfigurasi, bukan di kode.
- `audit_logs` append-only; diisi otomatis lewat observer untuk tabel sensitif (nilai, status mahasiswa, keuangan).

## Tabel Terimplementasi (Fase 0 — migrasi `2026_07_16_1000xx`)

### Struktur & referensi
| Tabel | Fungsi |
|---|---|
| `fakultas`, `program_studi` | Struktur institusi; prodi membawa `kode_pddikti`, jenjang, akreditasi |
| `periode` | Semester dengan kode format Feeder (`20251`); satu yang `is_aktif` |
| `kalender_akademik` | Rentang tanggal kegiatan per periode (KRS, kuliah, UTS/UAS, input nilai) — jadi gerbang validasi semua modul |
| `gedung`, `ruang` | Sarana + kapasitas untuk penjadwalan |
| `dosen` | NIDN/NIDK, homebase, jabatan fungsional; tautan opsional ke `users` |
| `pengaturan` | Key-value (jsonb) konfigurasi institusi |
| `skala_nilai` | Konversi angka→huruf→mutu, bisa di-override per prodi |
| `aturan_sks` | Batas SKS maksimum berdasarkan rentang IPS |

### Kurikulum
| Tabel | Fungsi |
|---|---|
| `kurikulum` | Versi kurikulum per prodi; mahasiswa terikat satu versi |
| `mata_kuliah` | SKS terpecah (tatap muka/praktikum/lapangan/simulasi — atribut Feeder), `metode_penilaian` huruf vs lulus_gagal (Permendikbudristek 53/2023) |
| `mata_kuliah_prasyarat` | Prasyarat (lulus / pernah ambil / bersamaan) + nilai minimal |
| `mata_kuliah_ekuivalensi` | Pemetaan MK antar versi kurikulum |

### Mahasiswa
| Tabel | Fungsi |
|---|---|
| `mahasiswa` | Biodata (kolom wajib Feeder: NIK, nama ibu), prodi+kurikulum, dosen PA, angkatan, status terkini. Dua kunci Feeder: `id_feeder` (biodata) & `id_registrasi_feeder` (riwayat pendidikan) |
| `mahasiswa_semester` | **AKM** — status, SKS, IPS, IPK per semester; dihitung sistem, dilaporkan ke Feeder |
| `mahasiswa_status_log` | Riwayat SK perubahan status (cuti, DO, undur diri, dsb.) |

### Kelas, KRS, nilai
| Tabel | Fungsi |
|---|---|
| `kelas_kuliah` | Kelas paralel per MK per periode; `jumlah_peserta` = counter ber-lock (anti race condition KRS) |
| `kelas_dosen` | Pengampu (team teaching, porsi SKS) = "aktivitas mengajar" Feeder |
| `kelas_jadwal` | Slot hari/jam/ruang — dasar deteksi bentrok |
| `krs` | Header per mahasiswa per periode; `sks_maks` dibekukan saat dibuat; workflow draft→diajukan→disetujui/revisi oleh PA |
| `krs_detail` | Peserta kelas + **nilai akhir** (angka/huruf/mutu/lulus-gagal) + kunci nilai = padanan "nilai perkuliahan" Feeder |
| `komponen_nilai` | Komponen (Tugas/UTS/UAS) + bobot per kelas, total 100% |
| `nilai_komponen` | Nilai mentah per mahasiswa per komponen |
| `perubahan_nilai` | Berita acara perubahan nilai pasca-kunci (workflow persetujuan) |

### Sistem
| Tabel | Fungsi |
|---|---|
| `users` (bawaan Laravel) | Akun login; ditautkan ke `mahasiswa`/`dosen`. Peran & permission memakai **spatie/laravel-permission** (dipasang Sprint 1) |
| `audit_logs` | Jejak append-only semua perubahan sensitif |

## Aturan Integritas Lintas-Tabel (ditegakkan di service layer)

1. **Kuota kelas**: pengambilan kelas di KRS harus `SELECT … FOR UPDATE` pada baris `kelas_kuliah` → cek `jumlah_peserta < kuota` → insert `krs_detail` + increment counter, dalam satu transaksi.
2. **Nilai akhir** di `krs_detail` hanya boleh ditulis oleh service penilaian (hasil hitung bobot × `nilai_komponen`, dikonversi via `skala_nilai`), tidak pernah oleh input langsung.
3. **IPS/IPK/AKM** di `mahasiswa_semester` selalu hasil hitung ulang dari `krs_detail`, tidak pernah diketik.
4. Satu `periode` `is_aktif` = true — ditegakkan dengan partial unique index (ditambahkan saat Sprint 2 bila diperlukan) atau di service.
5. `total bobot komponen_nilai per kelas = 100` divalidasi saat dosen menyimpan komponen.

## Tabel Fase Mendatang (dirancang, belum dimigrasikan)

**Fase 2 — Keuangan**: `tarif` (per prodi/angkatan/jenis biaya), `tagihan` + `tagihan_detail` (per mahasiswa per periode, status, VA number), `pembayaran` (callback gateway / manual, teraudit), `beasiswa` + `beasiswa_penerima` (potongan tagihan).

**Fase 2 — Feeder**: `feeder_sync_log` (per batch: aksi, jumlah baris, error per record, payload), `feeder_mapping_referensi` (mapping id lokal ↔ id Feeder untuk referensi yang tak punya tabel sendiri: agama, jenis tinggal, dll.).

**Fase 3 — Perkuliahan & kelulusan**: `pertemuan` (BAP: materi, tanggal, dosen pengganti), `presensi` (per mahasiswa per pertemuan: hadir/izin/sakit/alpa), `jadwal_ujian` + `pengawas_ujian`, `tugas_akhir` (judul, pembimbing, status) + `bimbingan_log` + `sidang` (penguji, nilai), `yudisium` (SK, IPK final) + `wisuda` + nomor ijazah/PIN + `skpi_item`, `dokumen_pengajuan` (surat aktif, cuti — workflow persetujuan + QR verifikasi).

**Fase 4 — Mutu**: `cpl`, `cpmk`, `cpl_mata_kuliah` (pemetaan), `cpmk_komponen` (tautan komponen nilai→CPMK), `edom_kuesioner` + `edom_jawaban`, `mbkm_aktivitas` + `mbkm_konversi`, `alumni` + `tracer_jawaban`.

Prinsip: setiap fase menambah migrasi baru; tabel yang sudah produksi tidak diubah strukturnya kecuali lewat migrasi ber-review.
