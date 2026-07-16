# Formulir Konfigurasi Aturan Akademik (untuk BAAK)

> Fase 0 butir 0.6 — mohon dilengkapi & disahkan BAAK/Warek Akademik. Nilai default sudah terpasang di sistem (seeder); yang berbeda tinggal disesuaikan. Setiap butir merujuk `key` di tabel `pengaturan` atau tabel konfigurasi terkait.

## 1. Identitas institusi
| Butir | Default terpasang | Isian BAAK |
|---|---|---|
| Nama PT (kop dokumen) — `nama_institusi` | "Nama Perguruan Tinggi" | … |
| Kode PT di PDDIKTI — `kode_pt` | (kosong) | … |

## 2. Skala nilai (tabel `skala_nilai`)
Default terpasang: A=85–100 (4.00), A-=80–84 (3.70), B+=75–79 (3.30), B=70–74 (3.00), B-=65–69 (2.70), C+=60–64 (2.30), C=55–59 (2.00, lulus), D=40–54 (1.00, tidak lulus), E=0–39 (0.00).

- [ ] Sesuai, atau
- [ ] Berbeda — lampirkan tabel skala resmi (SK yang berlaku): …
- Apakah ada prodi dengan skala berbeda? (bisa di-override per prodi): …

## 3. Batas SKS per semester (tabel `aturan_sks`)
Default: IPS ≥ 3.00 → 24 SKS; 2.50–2.99 → 21; 2.00–2.49 → 18; < 2.00 → 15. Mahasiswa baru (belum punya IPS) → 20 SKS (`sks_baru_default`).

- [ ] Sesuai / [ ] Berbeda: …
- Semester 1–2 memakai paket MK tetap? (ya/tidak): …

## 4. Format NIM — `format_nim`
Default: `{tahun2}{kode_prodi}{urut4}` (contoh: `26` + `61201` + `0001` = `26612010001`).
- Format resmi institusi: …
- Nomor urut di-reset per (prodi/angkatan/global): …

## 5. KRS & perwalian
| Butir | Default | Isian |
|---|---|---|
| KRS wajib disetujui dosen PA — `krs_wajib_persetujuan_pa` | Ya | … |
| Lama periode KRS & perubahan KRS (diisi ke kalender akademik tiap semester) | — | … |
| KRS dibuka bergelombang per angkatan? (disarankan untuk beban server) | — | … |

## 6. Perkuliahan & ujian
| Butir | Default | Isian |
|---|---|---|
| Jumlah pertemuan per semester | 16 (termasuk UTS/UAS) | … |
| Syarat kehadiran minimal ikut UAS — `syarat_kehadiran_ujian` | 75% | … |
| IPK minimal lulus — `ipk_minimal_lulus` | S1/D3/D4: 2.00; S2/S3: 3.00 (Permendikbudristek 53/2023) | … |

## 7. Kalender akademik semester pertama di sistem
Mohon tanggal-tanggal berikut untuk periode …… (mis. 2026 Ganjil / kode `20261`):
herregistrasi, pengisian KRS, perubahan KRS, mulai–selesai perkuliahan, UTS, UAS, batas input nilai, yudisium.

## 8. Data master yang ditunggu (butir 0.4 — lihat `docs/templates/`)
- [ ] Daftar fakultas & prodi + kode PDDIKTI
- [ ] Daftar dosen + NIDN/NIDK + homebase (template `template-dosen.csv`)
- [ ] Kurikulum & mata kuliah per prodi (template `template-mata-kuliah.csv`)
- [ ] Mahasiswa aktif semua angkatan (template `template-mahasiswa.csv`)
- [ ] Riwayat nilai mahasiswa aktif (template `template-riwayat-nilai.csv`)
- [ ] Daftar ruang kelas + kapasitas
- [ ] Kredensial web service Neo Feeder (dipegang operator PDDIKTI, cukup konfirmasi siap)
