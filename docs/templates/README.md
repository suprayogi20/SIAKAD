# Template Impor Data (Fase 0 → dipakai fitur impor Sprint 3)

Aturan umum:
- Format CSV UTF-8, baris pertama = header (jangan diubah), contoh 1 baris data disertakan.
- Tanggal format `YYYY-MM-DD`. Jenis kelamin `L`/`P`.
- `kode_prodi` = kode PDDIKTI prodi; `kode_periode` = format Feeder (mis. `20241` = 2024 ganjil).
- Kolom kosong dibiarkan kosong (jangan diisi "-").
- `template-riwayat-nilai.csv`: satu baris per MK per mahasiswa per semester — dipakai membangun transkrip berjalan mahasiswa lama; `nama_kelas` boleh kosong jika data lama tidak mencatatnya.
- NIK wajib untuk pelaporan Feeder — bila belum lengkap, impor tetap bisa jalan tapi mahasiswa ybs. ditandai "belum siap sinkron".
