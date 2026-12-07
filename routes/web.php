<?php

use App\Http\Controllers\Akademik\AkreditasiController;
use App\Http\Controllers\Akademik\CapaianController;
use App\Http\Controllers\Akademik\CplController;
use App\Http\Controllers\Akademik\CpmkController;
use App\Http\Controllers\Akademik\DokumenController;
use App\Http\Controllers\Akademik\ImporMahasiswaController;
use App\Http\Controllers\Akademik\JadwalUjianController;
use App\Http\Controllers\Akademik\KelasDosenController;
use App\Http\Controllers\Akademik\KelasJadwalController;
use App\Http\Controllers\Akademik\KelasKuliahController;
use App\Http\Controllers\Akademik\KurikulumController;
use App\Http\Controllers\Akademik\MahasiswaController;
use App\Http\Controllers\Akademik\MataKuliahController;
use App\Http\Controllers\Akademik\MbkmController as MbkmAkademikController;
use App\Http\Controllers\Akademik\RpsController;
use App\Http\Controllers\Akademik\TracerStudyController as TracerStudyAkademikController;
use App\Http\Controllers\Akademik\TugasAkhirController;
use App\Http\Controllers\Akademik\YudisiumController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dosen\BimbinganController;
use App\Http\Controllers\Dosen\EdomHasilController;
use App\Http\Controllers\Dosen\JadwalMengajarController;
use App\Http\Controllers\Dosen\MbkmPersetujuanController;
use App\Http\Controllers\Dosen\NilaiKelasController;
use App\Http\Controllers\Dosen\PerwalianController;
use App\Http\Controllers\Dosen\PresensiController;
use App\Http\Controllers\Keuangan\TagihanController;
use App\Http\Controllers\Keuangan\TarifController;
use App\Http\Controllers\Mahasiswa\AbsensiController;
use App\Http\Controllers\Mahasiswa\EdomController;
use App\Http\Controllers\Mahasiswa\JadwalController;
use App\Http\Controllers\Mahasiswa\KhsController;
use App\Http\Controllers\Mahasiswa\KrsController;
use App\Http\Controllers\Mahasiswa\MbkmController as MbkmSayaController;
use App\Http\Controllers\Mahasiswa\SuratController;
use App\Http\Controllers\Mahasiswa\TagihanSayaController;
use App\Http\Controllers\Mahasiswa\TracerStudyController as TracerStudySayaController;
use App\Http\Controllers\Mahasiswa\TugasAkhirSayaController;
use App\Http\Controllers\Master\DosenController;
use App\Http\Controllers\Master\EdomPertanyaanController;
use App\Http\Controllers\Master\FakultasController;
use App\Http\Controllers\Master\GedungController;
use App\Http\Controllers\Master\KalenderAkademikController;
use App\Http\Controllers\Master\PengumumanController;
use App\Http\Controllers\Master\PeriodeController;
use App\Http\Controllers\Master\ProgramStudiController;
use App\Http\Controllers\Master\RuangController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\Sistem\AuditController;
use App\Http\Controllers\Sistem\FeederController;
use App\Http\Controllers\Sistem\PenggunaController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Verifikasi keaslian surat — publik, tanpa login
Route::get('/verifikasi/{kode}', [VerifikasiController::class, 'show'])->name('verifikasi');

// SSO Google Workspace kampus
Route::middleware('guest')->prefix('auth/google')->name('sso.google.')->group(function () {
    Route::get('redirect', [SsoController::class, 'redirect'])->name('redirect');
    Route::get('callback', [SsoController::class, 'callback'])->name('callback');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifikasi — semua pengguna
    Route::prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/', [NotifikasiController::class, 'index'])->name('index');
        Route::get('{id}/baca', [NotifikasiController::class, 'baca'])->name('baca');
        Route::post('tandai-semua', [NotifikasiController::class, 'bacaSemua'])->name('baca-semua');
    });

    // KRS — mahasiswa
    Route::middleware('permission:krs.isi')->prefix('krs')->name('krs.')->group(function () {
        Route::get('/', [KrsController::class, 'index'])->name('index');
        Route::post('ambil', [KrsController::class, 'ambil'])->name('ambil');
        Route::delete('detail/{detail}', [KrsController::class, 'batal'])->name('batal');
        Route::post('ajukan', [KrsController::class, 'ajukan'])->name('ajukan');
    });

    // KHS & transkrip + jadwal + tagihan — mahasiswa
    Route::middleware('permission:krs.isi')->group(function () {
        Route::get('khs', [KhsController::class, 'index'])->name('khs.index');
        Route::get('jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
        Route::get('tagihan-saya', [TagihanSayaController::class, 'index'])->name('tagihan-saya.index');
        Route::get('absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::get('tugas-akhir', [TugasAkhirSayaController::class, 'index'])->name('tugas-akhir.index');
        Route::post('tugas-akhir', [TugasAkhirSayaController::class, 'store'])->name('tugas-akhir.store');
        Route::post('tugas-akhir/bimbingan', [TugasAkhirSayaController::class, 'catatBimbingan'])->name('tugas-akhir.bimbingan');
        Route::get('surat', [SuratController::class, 'index'])->name('surat.index');
        Route::post('surat', [SuratController::class, 'store'])->name('surat.store');
        Route::get('surat/{dokumen}/cetak', [SuratController::class, 'cetak'])->name('surat.cetak');
        Route::get('edom', [EdomController::class, 'index'])->name('edom.index');
        Route::post('edom/{detail}', [EdomController::class, 'store'])->name('edom.store');
        Route::get('mbkm', [MbkmSayaController::class, 'index'])->name('mbkm.index');
        Route::post('mbkm', [MbkmSayaController::class, 'store'])->name('mbkm.store');
        Route::delete('mbkm/{kegiatan}', [MbkmSayaController::class, 'batal'])->name('mbkm.batal');
        Route::get('tracer-study', [TracerStudySayaController::class, 'index'])->name('tracer-study.index');
        Route::post('tracer-study', [TracerStudySayaController::class, 'store'])->name('tracer-study.store');
    });

    // Proses surat/dokumen — BAAK
    Route::middleware('permission:mahasiswa.kelola')->prefix('akademik')->name('akademik.')->group(function () {
        Route::get('dokumen', [DokumenController::class, 'index'])->name('dokumen.index');
        Route::patch('dokumen/{dokumen}/setujui', [DokumenController::class, 'setujui'])->name('dokumen.setujui');
        Route::patch('dokumen/{dokumen}/tolak', [DokumenController::class, 'tolak'])->name('dokumen.tolak');
        Route::get('mbkm', [MbkmAkademikController::class, 'index'])->name('mbkm.index');
        Route::post('mbkm/{kegiatan}/konversi', [MbkmAkademikController::class, 'konversi'])->name('mbkm.konversi');
    });

    // Bimbingan TA — dosen pembimbing
    Route::middleware('permission:nilai.input')->group(function () {
        Route::get('bimbingan', [BimbinganController::class, 'index'])->name('bimbingan.index');
        Route::patch('bimbingan/log/{log}/validasi', [BimbinganController::class, 'validasi'])->name('bimbingan.validasi');
    });

    // Kelola TA & yudisium — BAAK/kaprodi
    Route::middleware('permission:ta.kelola')->prefix('akademik')->name('akademik.')->group(function () {
        Route::get('tugas-akhir', [TugasAkhirController::class, 'index'])->name('ta.index');
        Route::patch('tugas-akhir/{ta}/setujui', [TugasAkhirController::class, 'setujui'])->name('ta.setujui');
        Route::patch('tugas-akhir/{ta}/sidang', [TugasAkhirController::class, 'jadwalkanSidang'])->name('ta.sidang');
        Route::patch('tugas-akhir/{ta}/hasil', [TugasAkhirController::class, 'hasilSidang'])->name('ta.hasil');
    });
    Route::middleware('permission:yudisium.kelola')->prefix('akademik')->name('akademik.')->group(function () {
        Route::get('yudisium', [YudisiumController::class, 'index'])->name('yudisium.index');
        Route::post('yudisium/usulkan/{mahasiswa}', [YudisiumController::class, 'usulkan'])->name('yudisium.usulkan');
        Route::patch('yudisium/{yudisium}/tetapkan', [YudisiumController::class, 'tetapkan'])->name('yudisium.tetapkan');
        Route::patch('yudisium/{yudisium}/wisuda', [YudisiumController::class, 'wisuda'])->name('yudisium.wisuda');
    });

    // Presensi & BAP — dosen pengampu
    Route::middleware('permission:nilai.input')->prefix('presensi-kelas')->name('presensi.')->group(function () {
        Route::get('{kelas}', [PresensiController::class, 'index'])->name('index');
        Route::post('{kelas}/pertemuan', [PresensiController::class, 'store'])->name('store');
        Route::get('{kelas}/pertemuan/{pertemuan}', [PresensiController::class, 'show'])->name('show');
        Route::post('{kelas}/pertemuan/{pertemuan}', [PresensiController::class, 'simpan'])->name('simpan');
        Route::delete('{kelas}/pertemuan/{pertemuan}', [PresensiController::class, 'destroy'])->name('hapus');
    });

    // Keuangan — bagian keuangan/admin
    Route::middleware('permission:keuangan.kelola')->prefix('keuangan')->name('keuangan.')->group(function () {
        Route::get('tarif', [TarifController::class, 'index'])->name('tarif.index');
        Route::post('tarif', [TarifController::class, 'store'])->name('tarif.store');
        Route::post('jenis-biaya', [TarifController::class, 'storeJenis'])->name('jenis-biaya.store');
        Route::put('tarif/{tarif}', [TarifController::class, 'update'])->name('tarif.update');
        Route::delete('tarif/{tarif}', [TarifController::class, 'destroy'])->name('tarif.destroy');

        Route::get('tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
        Route::post('tagihan/generate', [TagihanController::class, 'generate'])->name('tagihan.generate');
        Route::get('tagihan/{tagihan}', [TagihanController::class, 'show'])->name('tagihan.show');
        Route::post('tagihan/{tagihan}/bayar', [TagihanController::class, 'bayar'])->name('tagihan.bayar');
        Route::post('tagihan/{tagihan}/potongan', [TagihanController::class, 'potongan'])->name('tagihan.potongan');
    });

    // Jadwal mengajar — dosen
    Route::middleware('permission:nilai.input')
        ->get('jadwal-mengajar', [JadwalMengajarController::class, 'index'])->name('jadwal-mengajar.index');

    // Hasil EDOM (anonim) — dosen
    Route::middleware('permission:nilai.input')
        ->get('edom-hasil', [EdomHasilController::class, 'index'])->name('edom-hasil.index');

    // Bank pertanyaan EDOM — BAAK/admin
    Route::middleware('permission:edom.kelola')->prefix('master')->name('master.')->group(function () {
        Route::resource('edom-pertanyaan', EdomPertanyaanController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });

    // Pengumuman — BAAK/admin
    Route::middleware('permission:pengumuman.kelola')->prefix('master')->name('master.')->group(function () {
        Route::resource('pengumuman', PengumumanController::class)
            ->only(['index', 'store', 'update', 'destroy']);
    });

    // Sistem — admin
    Route::middleware('permission:user.kelola')->group(function () {
        Route::resource('pengguna', PenggunaController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['pengguna' => 'pengguna']);
    });
    Route::middleware('permission:audit.lihat')
        ->get('audit', [AuditController::class, 'index'])->name('audit.index');

    // Sinkronisasi PDDIKTI Neo Feeder — operator PDDIKTI/admin
    Route::middleware('permission:feeder.sinkron')->prefix('feeder')->name('feeder.')->group(function () {
        Route::get('/', [FeederController::class, 'index'])->name('index');
        Route::post('sinkron', [FeederController::class, 'sinkron'])->name('sinkron');
    });

    // Input nilai — dosen pengampu
    Route::middleware('permission:nilai.input')->prefix('nilai-kelas')->name('nilai.')->group(function () {
        Route::get('/', [NilaiKelasController::class, 'index'])->name('index');
        Route::get('{kelas}', [NilaiKelasController::class, 'show'])->name('show');
        Route::post('{kelas}/komponen', [NilaiKelasController::class, 'simpanKomponen'])->name('komponen');
        Route::post('{kelas}/nilai', [NilaiKelasController::class, 'simpanNilai'])->name('simpan');
        Route::post('{kelas}/publikasi', [NilaiKelasController::class, 'publikasi'])->name('publikasi');
    });

    // Perwalian — dosen PA
    Route::middleware('permission:krs.setujui')->prefix('perwalian')->name('perwalian.')->group(function () {
        Route::get('/', [PerwalianController::class, 'index'])->name('index');
        Route::get('{krs}', [PerwalianController::class, 'show'])->name('show');
        Route::patch('{krs}/setujui', [PerwalianController::class, 'setujui'])->name('setujui');
        Route::patch('{krs}/revisi', [PerwalianController::class, 'revisi'])->name('revisi');
    });

    // Persetujuan MBKM — dosen PA
    Route::middleware('permission:krs.setujui')->prefix('mbkm-persetujuan')->name('mbkm-persetujuan.')->group(function () {
        Route::get('/', [MbkmPersetujuanController::class, 'index'])->name('index');
        Route::patch('{kegiatan}/setujui', [MbkmPersetujuanController::class, 'setujui'])->name('setujui');
        Route::patch('{kegiatan}/tolak', [MbkmPersetujuanController::class, 'tolak'])->name('tolak');
    });

    // Master data — hanya pemegang izin master.kelola (BAAK & admin)
    Route::middleware('permission:master.kelola')->prefix('master')->name('master.')->group(function () {
        Route::resource('fakultas', FakultasController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['fakultas' => 'fakultas']);
        Route::resource('program-studi', ProgramStudiController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('periode', PeriodeController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::patch('periode/{periode}/aktifkan', [PeriodeController::class, 'aktifkan'])
            ->name('periode.aktifkan');
        Route::resource('kalender-akademik', KalenderAkademikController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::resource('gedung', GedungController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['gedung' => 'gedung']);
        Route::resource('ruang', RuangController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['ruang' => 'ruang']);
        Route::resource('dosen', DosenController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['dosen' => 'dosen']);
    });

    // Kurikulum & mata kuliah — kaprodi dan admin
    Route::middleware('permission:kurikulum.kelola')->prefix('akademik')->name('akademik.')->group(function () {
        Route::resource('kurikulum', KurikulumController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kurikulum' => 'kurikulum']);
        Route::resource('mata-kuliah', MataKuliahController::class)
            ->only(['index', 'store', 'update', 'destroy']);
        Route::post('mata-kuliah/{mata_kuliah}/prasyarat', [MataKuliahController::class, 'tambahPrasyarat'])
            ->name('mata-kuliah.prasyarat.tambah');
        Route::delete('mata-kuliah/{mata_kuliah}/prasyarat/{prasyarat}', [MataKuliahController::class, 'hapusPrasyarat'])
            ->name('mata-kuliah.prasyarat.hapus');

        // OBE — CPL per kurikulum; CPMK, pemetaan CPL, dan RPS per mata kuliah
        Route::resource('cpl', CplController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('mata-kuliah/{mata_kuliah}/obe', [CpmkController::class, 'index'])->name('mata-kuliah.obe');
        Route::post('mata-kuliah/{mata_kuliah}/cpmk', [CpmkController::class, 'store'])->name('cpmk.store');
        Route::put('mata-kuliah/{mata_kuliah}/cpmk/{cpmk}', [CpmkController::class, 'update'])->name('cpmk.update');
        Route::delete('mata-kuliah/{mata_kuliah}/cpmk/{cpmk}', [CpmkController::class, 'destroy'])->name('cpmk.destroy');
        Route::post('mata-kuliah/{mata_kuliah}/cpmk/{cpmk}/cpl', [CpmkController::class, 'attachCpl'])->name('cpmk.cpl.tambah');
        Route::delete('mata-kuliah/{mata_kuliah}/cpmk/{cpmk}/cpl/{cpl}', [CpmkController::class, 'detachCpl'])->name('cpmk.cpl.hapus');
        Route::post('mata-kuliah/{mata_kuliah}/rps', [RpsController::class, 'store'])->name('rps.store');
        Route::put('mata-kuliah/{mata_kuliah}/rps/{rps}', [RpsController::class, 'update'])->name('rps.update');
        Route::delete('mata-kuliah/{mata_kuliah}/rps/{rps}', [RpsController::class, 'destroy'])->name('rps.destroy');
        Route::get('capaian', [CapaianController::class, 'index'])->name('capaian.index');
    });

    // Dokumen RPS — boleh dilihat kaprodi ATAU dosen pengampu MK-nya (dicek di controller, bukan permission tunggal)
    Route::prefix('akademik')->name('akademik.')->group(function () {
        Route::get('mata-kuliah/{mata_kuliah}/rps-cetak', [RpsController::class, 'cetak'])->name('mata-kuliah.rps-cetak');
    });

    // Dashboard monitoring kesiapan akreditasi — kaprodi/dekan/BAAK/pimpinan/operator PDDIKTI
    Route::middleware('permission:laporan.akademik')->prefix('akademik')->name('akademik.')->group(function () {
        Route::get('akreditasi', [AkreditasiController::class, 'index'])->name('akreditasi.index');
        Route::get('tracer-study', [TracerStudyAkademikController::class, 'index'])->name('tracer-study.index');
    });

    // Penawaran kelas, plotting dosen, jadwal — kaprodi/BAAK
    Route::middleware('permission:kelas.kelola')->prefix('akademik')->name('akademik.')->group(function () {
        Route::resource('kelas', KelasKuliahController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kelas' => 'kelas']);
        Route::post('kelas/{kelas}/dosen', [KelasDosenController::class, 'store'])->name('kelas.dosen.tambah');
        Route::delete('kelas/{kelas}/dosen/{pengampu}', [KelasDosenController::class, 'destroy'])->name('kelas.dosen.hapus');
        Route::post('kelas/{kelas}/jadwal', [KelasJadwalController::class, 'store'])->name('kelas.jadwal.tambah');
        Route::delete('kelas/{kelas}/jadwal/{jadwal}', [KelasJadwalController::class, 'destroy'])->name('kelas.jadwal.hapus');
        Route::get('beban-dosen', [KelasDosenController::class, 'rekap'])->name('beban-dosen');
        Route::post('kelas/{kelas}/ujian', [JadwalUjianController::class, 'store'])->name('kelas.ujian.simpan');
        Route::delete('kelas/{kelas}/ujian/{ujian}', [JadwalUjianController::class, 'destroy'])->name('kelas.ujian.hapus');
    });

    // Kunci nilai — BAAK/admin
    Route::middleware('permission:nilai.kunci')
        ->post('akademik/kelas/{kelas}/kunci-nilai', [KelasKuliahController::class, 'kunciNilai'])
        ->name('akademik.kelas.kunci-nilai');

    // Mahasiswa — BAAK dan admin
    Route::prefix('akademik')->name('akademik.')->group(function () {
        Route::middleware('permission:mahasiswa.impor')->group(function () {
            Route::get('mahasiswa/impor', [ImporMahasiswaController::class, 'index'])->name('mahasiswa.impor');
            Route::get('mahasiswa/impor/template', [ImporMahasiswaController::class, 'template'])->name('mahasiswa.impor.template');
            Route::post('mahasiswa/impor', [ImporMahasiswaController::class, 'store'])->name('mahasiswa.impor.store');
        });
        Route::patch('mahasiswa/{mahasiswa}/status', [MahasiswaController::class, 'ubahStatus'])
            ->middleware('permission:mahasiswa.ubah-status')
            ->name('mahasiswa.status');
        Route::resource('mahasiswa', MahasiswaController::class)
            ->only(['index', 'store', 'update'])
            ->parameters(['mahasiswa' => 'mahasiswa'])
            ->middleware('permission:mahasiswa.kelola');
    });
});
