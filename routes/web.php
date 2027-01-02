<?php

/*
|--------------------------------------------------------------------------
| Rute BANUR (Banua Nutrition)
|--------------------------------------------------------------------------
| Rute GET hanya membaca data (PageController/ExportController). Rute POST
| mengubah data (ActionController). Middleware "auth" mewajibkan login dan
| "peran:..." membatasi aksi sesuai matriks akses di App\Services\Akses.
*/

use App\Http\Controllers\ActionController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HaccpController;
use App\Http\Controllers\HaccpExportController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// Halaman publik: Landing / Home, Penawaran, dan Pintu Masuk Demo Interaktif.
Route::get('/', [PublicController::class, 'root'])->name('root');
Route::get('/home', [PublicController::class, 'home'])->name('home');
Route::get('/demo', [PublicController::class, 'demo'])->name('demo');
Route::post('/demo/masuk', [PublicController::class, 'masukDemo'])->middleware('throttle:20,1')->name('demo.masuk');

// Autentikasi: tamu hanya boleh membuka form/login (dengan throttle anti brute-force); logout butuh sesi aktif.
Route::get('/login', [LoginController::class, 'form'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth');

Route::middleware(['auth', 'aktif'])->group(function () {
    // Halaman baca — semua peran yang sudah login boleh melihat ringkasan.
    Route::get('/beranda', [PageController::class, 'beranda'])->name('beranda');
    Route::get('/siklus', [PageController::class, 'siklus'])->name('siklus');
    Route::get('/siklus/{id}', [PageController::class, 'siklusDetail'])->name('siklus.detail');
    Route::get('/kebutuhan', [PageController::class, 'kebutuhan'])->name('kebutuhan');
    Route::get('/alergi', [PageController::class, 'alergi'])->name('alergi');
    Route::get('/varian', [PageController::class, 'varian'])->name('varian');
    Route::get('/stok', [PageController::class, 'stok'])->name('stok');
    Route::get('/haccp', [HaccpController::class, 'index'])->name('haccp');
    Route::get('/haccp/label-ompreng', [HaccpController::class, 'labelOmpreng'])->name('haccp.label');
    Route::get('/sisa', [PageController::class, 'sisa'])->name('sisa');
    Route::get('/cari', [PageController::class, 'cari'])->name('cari');
    Route::get('/profil', [PageController::class, 'profil'])->name('profil');
    Route::post('/profil/password', [ActionController::class, 'updateOwnPassword'])->name('profil.password');

    // Perhitungan gizi (Komposisi & Capaian AKG) — dinonaktifkan untuk Admin SPPG (wewenang Ahli Gizi & tim terkait).
    Route::middleware('peran:gizi,dapur,pengawas,akuntan')->group(function () {
        Route::get('/komposisi', [PageController::class, 'komposisi'])->name('komposisi');
        Route::get('/capaian', [PageController::class, 'capaian'])->name('capaian');
    });

    // Master penerima — admin & ahli gizi.
    Route::get('/master-penerima', [PageController::class, 'masterPenerima'])->middleware('peran:admin,gizi')->name('master-penerima');
    Route::get('/master-penerima/{id}', [PageController::class, 'penerimaDetail'])->middleware('peran:admin,gizi')->name('penerima.detail');

    // Master gizi (TKPI, kategori AKG/gramasi, alergen) — khusus Ahli Gizi (dinonaktifkan untuk Admin).
    Route::middleware('peran:gizi')->group(function () {
        Route::get('/master-bahan', [PageController::class, 'masterBahan'])->name('master-bahan');
        Route::get('/master-bahan/{id}', [PageController::class, 'bahanDetail'])->name('bahan.detail');
        Route::get('/master-kategori', [PageController::class, 'masterKategori'])->name('master-kategori');
        Route::get('/master-alergen', [PageController::class, 'masterAlergen'])->name('master-alergen');
    });
    Route::get('/sumber', [PageController::class, 'sumber'])->middleware('peran:admin,gizi,dapur,akuntan')->name('sumber');
    Route::get('/laporan', [PageController::class, 'laporan'])->name('laporan');
    Route::get('/pengguna', [PageController::class, 'pengguna'])->middleware('peran:admin')->name('pengguna');
    Route::get('/pengguna/{id}', [PageController::class, 'penggunaDetail'])->middleware('peran:admin')->name('pengguna.detail');
    Route::get('/pengaturan', [PageController::class, 'pengaturan'])->middleware('peran:admin,gizi')->name('pengaturan');
    Route::get('/audit', [PageController::class, 'audit'])->middleware('peran:admin,akuntan')->name('audit');

    // Ekspor laporan: PDF untuk dicetak, XLSX untuk diolah kembali (RBAC sesuai sensitivitas data).
    Route::get('/export/komposisi.pdf', [ExportController::class, 'komposisiPdf'])->name('export.komposisi.pdf');
    Route::get('/export/komposisi.xlsx', [ExportController::class, 'komposisiXlsx'])->name('export.komposisi.xlsx');
    Route::get('/export/capaian.pdf', [ExportController::class, 'capaianPdf'])->name('export.capaian.pdf');
    Route::get('/export/capaian.xlsx', [ExportController::class, 'capaianXlsx'])->name('export.capaian.xlsx');
    Route::get('/export/kebutuhan.pdf', [ExportController::class, 'kebutuhanPdf'])->name('export.kebutuhan.pdf');
    Route::get('/export/kebutuhan.xlsx', [ExportController::class, 'kebutuhanXlsx'])->name('export.kebutuhan.xlsx');
    Route::get('/export/stok.pdf', [ExportController::class, 'stokPdf'])->name('export.stok.pdf');
    Route::get('/export/stok.xlsx', [ExportController::class, 'stokXlsx'])->name('export.stok.xlsx');
    Route::get('/export/po/{id}.pdf', [ExportController::class, 'poPdf'])->name('export.po.pdf');
    Route::get('/export/sisa.pdf', [ExportController::class, 'sisaPdf'])->name('export.sisa.pdf');
    Route::get('/export/sisa.xlsx', [ExportController::class, 'sisaXlsx'])->name('export.sisa.xlsx');

    // Ekspor paket format BGN resmi (Harian SPPG & BAST) — terbuka pada paket Pro & Custom (serta mode Demo).
    Route::middleware('paket:laporan_bgn_resmi')->group(function () {
        Route::get('/export/harian-sppg.pdf', [ExportController::class, 'harianSppgPdf'])->name('export.harian-sppg.pdf');
        Route::get('/export/bast.pdf', [ExportController::class, 'bastPdf'])->name('export.bast.pdf');
    });

    // Ekspor sensitif kesehatan/alergi & HACCP — bukan peran akuntan.
    Route::middleware('peran:admin,gizi,dapur,pengawas')->group(function () {
        Route::get('/export/alergi.pdf', [ExportController::class, 'alergiPdf'])->name('export.alergi.pdf');
        Route::get('/export/alergi.xlsx', [ExportController::class, 'alergiXlsx'])->name('export.alergi.xlsx');
        Route::get('/export/haccp.pdf', [ExportController::class, 'haccpPdf'])->name('export.haccp.pdf');
        Route::get('/export/haccp.xlsx', [ExportController::class, 'haccpXlsx'])->name('export.haccp.xlsx');
        Route::get('/export/suhu-harian.pdf', [HaccpExportController::class, 'suhuHarianPdf'])->name('export.suhu-harian.pdf');
        Route::get('/export/suhu-ruang.pdf', [HaccpExportController::class, 'suhuRuangPdf'])->name('export.suhu-ruang.pdf');
        Route::get('/export/penerimaan-bahan.pdf', [HaccpExportController::class, 'penerimaanBahanPdf'])->name('export.penerimaan-bahan.pdf');
        Route::get('/export/rencana-haccp.pdf', [HaccpExportController::class, 'rencanaHaccpPdf'])
            ->middleware('paket:laporan_bgn_resmi')
            ->name('export.rencana-haccp.pdf');
    });

    // Ekspor SPJ Keuangan Banper — khusus Admin & Akuntan (paket Pro & Custom).
    Route::middleware(['peran:admin,akuntan', 'paket:laporan_bgn_resmi'])->group(function () {
        Route::get('/export/spj-keuangan.pdf', [ExportController::class, 'spjKeuanganPdf'])->name('export.spj.pdf');
        Route::get('/export/spj-keuangan.xlsx', [ExportController::class, 'spjKeuanganXlsx'])->name('export.spj.xlsx');
    });

    // Ekspor Laporan Pelaksanaan SPPG (Lampiran XVI, memuat daftar tim SPPG) — Admin, Gizi & Akuntan (paket Pro & Custom).
    Route::get('/export/pelaksanaan-sppg.pdf', [ExportController::class, 'pelaksanaanSppgPdf'])
        ->middleware(['peran:admin,gizi,akuntan', 'paket:laporan_bgn_resmi'])
        ->name('export.pelaksanaan.pdf');

    // Buat menu & kelola perhitungan gizi (TKPI, kategori AKG, alergen, siklus) — khusus Ahli Gizi (dinonaktifkan untuk Admin).
    Route::middleware('peran:gizi')->group(function () {
        Route::post('/bahan', [ActionController::class, 'storeBahan'])->name('bahan.store');
        Route::post('/menu', [ActionController::class, 'storeMenu'])->name('menu.store');
        Route::post('/menu-bahan', [ActionController::class, 'storeMenuBahan'])->name('menu-bahan.store');
        Route::post('/menu-tambahan-3b', [ActionController::class, 'storeTambahan3b'])->name('menu-tambahan.store');
        Route::post('/menu-tambahan-3b/{id}/hapus', [ActionController::class, 'deleteTambahan3b'])->name('menu-tambahan.delete');
        Route::post('/pm-alergi', [ActionController::class, 'storePmAlergi'])->name('pm.store');
        Route::post('/alergi/pengganti', [ActionController::class, 'storePenggantiAlergi'])->name('alergi.pengganti');
        Route::post('/pengaturan/siklus', [ActionController::class, 'updateSiklus'])->name('pengaturan.siklus');
        Route::post('/bahan/{id}', [ActionController::class, 'updateBahan'])->name('bahan.update');
        Route::post('/bahan/{id}/hapus', [ActionController::class, 'deleteBahan'])->name('bahan.delete');
        Route::post('/menu/{id}', [ActionController::class, 'updateMenu'])->name('menu.update');
        Route::post('/menu/{id}/hapus', [ActionController::class, 'deleteMenu'])->name('menu.delete');
        Route::post('/menu-bahan/{id}/hapus', [ActionController::class, 'deleteMenuBahan'])->name('menu-bahan.delete');
        Route::post('/kategori', [ActionController::class, 'storeKategori'])->name('kategori.store');
        Route::post('/kategori/{id}', [ActionController::class, 'updateKategori'])->name('kategori.update');
        Route::post('/kategori/{id}/hapus', [ActionController::class, 'deleteKategori'])->name('kategori.delete');
        Route::post('/alergen', [ActionController::class, 'storeAlergen'])->name('alergen.store');
        Route::post('/alergen/{id}', [ActionController::class, 'updateAlergen'])->name('alergen.update');
        Route::post('/alergen/{id}/hapus', [ActionController::class, 'deleteAlergen'])->name('alergen.delete');
    });

    // Kelola data penerima/sekolah & pengaturan identitas SPPG — admin & ahli gizi.
    Route::middleware('peran:admin,gizi')->group(function () {
        Route::post('/lokasi', [ActionController::class, 'storeLokasi'])->name('lokasi.store');
        Route::post('/lokasi/{id}', [ActionController::class, 'updateLokasi'])->name('lokasi.update');
        Route::post('/lokasi/{id}/hapus', [ActionController::class, 'deleteLokasi'])->name('lokasi.delete');
        Route::post('/penerima', [ActionController::class, 'storePenerima'])->name('penerima.store');
        Route::post('/pengaturan', [ActionController::class, 'updatePengaturan'])->name('pengaturan.update');
        Route::post('/penerima-kategori', [ActionController::class, 'storePenerimaKat'])->name('penerima-kat.store');
        Route::post('/penerima-kategori/{id}', [ActionController::class, 'updatePenerimaKat'])->name('penerima-kat.update');
        Route::post('/penerima-kategori/{id}/hapus', [ActionController::class, 'deletePenerimaKat'])->name('penerima-kat.delete');
        Route::post('/pengaturan/logo', [ActionController::class, 'uploadLogo'])->name('pengaturan.logo');
    });

    // tulis HACCP, Golden Hour, Suhu 4 Tahap, Ruang/Freezer, Kalibrasi, Sampel, Organoleptik & sisa makanan
    Route::middleware('peran:admin,gizi,dapur,pengawas')->group(function () {
        Route::post('/haccp', [ActionController::class, 'storeHaccp'])->name('haccp.store');
        Route::post('/haccp/checklist-batch', [HaccpController::class, 'storeChecklistBatch'])->name('haccp.checklist.batch');
        Route::post('/haccp/penerimaan', [HaccpController::class, 'storePenerimaan'])->name('haccp.penerimaan.store');
        Route::post('/haccp/penerimaan/{id}/hapus', [HaccpController::class, 'deletePenerimaan'])->name('haccp.penerimaan.delete');
        Route::post('/haccp/golden-hour', [HaccpController::class, 'storeGoldenHour'])->name('haccp.gh.store');
        Route::post('/haccp/golden-hour/{id}/hapus', [HaccpController::class, 'deleteGoldenHour'])->name('haccp.gh.delete');
        Route::post('/haccp/suhu-makanan', [HaccpController::class, 'storeSuhuMakanan'])->name('haccp.suhu.store');
        Route::post('/haccp/suhu-makanan/{id}/hapus', [HaccpController::class, 'deleteSuhuMakanan'])->name('haccp.suhu.delete');
        Route::post('/haccp/distribusi', [HaccpController::class, 'storeDistribusi'])->name('haccp.distribusi.store');
        Route::post('/haccp/catatan-harian', [HaccpController::class, 'storeCatatanHarian'])->name('haccp.catatan.store');
        Route::post('/haccp/suhu-ruang', [HaccpController::class, 'storeSuhuRuang'])->name('haccp.ruang.store');
        Route::post('/haccp/suhu-ruang/{id}/hapus', [HaccpController::class, 'deleteSuhuRuang'])->name('haccp.ruang.delete');
        Route::post('/haccp/kalibrasi', [HaccpController::class, 'storeKalibrasi'])->name('haccp.kalibrasi.store');
        Route::post('/haccp/sampel', [HaccpController::class, 'storeSampel'])->name('haccp.sampel.store');
        Route::post('/haccp/sampel/{id}/status', [HaccpController::class, 'updateStatusSampel'])->name('haccp.sampel.status');
        Route::post('/haccp/organoleptik', [HaccpController::class, 'storeOrganoleptik'])->name('haccp.organoleptik.store');
        Route::post('/sisa', [ActionController::class, 'storeSisa'])->name('sisa.store');
    });

    // tutup deviasi HACCP, edit kelengkapan Rencana HACCP 12 Langkah & template checklist SOP — admin, ahli gizi & pengawas
    Route::middleware('peran:admin,gizi,pengawas')->group(function () {
        Route::post('/haccp/{log}/tutup', [ActionController::class, 'tutupDeviasi'])->name('haccp.tutup');
        Route::post('/haccp/rencana-meta', [HaccpController::class, 'updateRencanaMeta'])->name('haccp.rencana.meta');
        Route::post('/haccp/template', [HaccpController::class, 'storeTemplate'])->name('haccp.template.store');
        Route::post('/haccp/template/{id}', [HaccpController::class, 'updateTemplate'])->name('haccp.template.update');
        Route::post('/haccp/template/{id}/toggle', [HaccpController::class, 'toggleTemplate'])->name('haccp.template.toggle');
    });

    // tulis operasional stok, PO, dan harga acuan
    Route::middleware('peran:admin,gizi,dapur,akuntan')->group(function () {
        Route::post('/stok/item', [ActionController::class, 'storeStokItem'])->name('stok.item.store');
        Route::post('/stok/item/{id}', [ActionController::class, 'updateStokItem'])->name('stok.item.update');
        Route::post('/stok/mutasi', [ActionController::class, 'storeMutasi'])->name('stok.mutasi');
        Route::post('/po', [ActionController::class, 'buatPo'])->name('po.store');
        Route::post('/po/manual', [ActionController::class, 'storePoManual'])->name('po.manual');
        Route::post('/harga-acuan/apply', [ActionController::class, 'applyHargaAcuan'])->name('harga.acuan.apply');
    });

    Route::post('/harga-acuan/tarik', [ActionController::class, 'tarikHargaAcuan'])
        ->middleware(['peran:admin,gizi', 'throttle:2,10'])
        ->name('harga.acuan.tarik');


    // persetujuan & penerimaan PO
    Route::middleware('peran:admin,akuntan')->group(function () {
        Route::post('/po/{id}/setujui', [ActionController::class, 'setujuiPo'])->name('po.setujui');
        Route::post('/po/{id}/tolak', [ActionController::class, 'tolakPo'])->name('po.tolak');
    });
    Route::middleware('peran:admin,dapur')->group(function () {
        Route::post('/po/{id}/terima', [ActionController::class, 'terimaPo'])->name('po.terima');
    });

    Route::middleware('peran:admin')->group(function () {
        Route::post('/pengaturan/regulasi', [ActionController::class, 'updateRegulasi'])
            ->middleware('paket:regulasi_toggle')
            ->name('pengaturan.regulasi');
        Route::post('/pengguna', [ActionController::class, 'storeUser'])->name('pengguna.store');
        Route::post('/pengguna/{id}', [ActionController::class, 'updateUser'])->name('pengguna.update');
        Route::post('/pengguna/{id}/toggle', [ActionController::class, 'toggleUser'])->name('pengguna.toggle');
        Route::post('/laporan/riwayat/bersihkan', [ActionController::class, 'clearRiwayatUnduhan'])->name('laporan.riwayat.clear');
        Route::middleware('paket:backup_harian')->group(function () {
            Route::post('/pengaturan/backup', [ActionController::class, 'createBackup'])->name('pengaturan.backup.create');
            Route::get('/pengaturan/backup/{file}', [ActionController::class, 'downloadBackup'])->name('pengaturan.backup.download');
        });
    });
});
