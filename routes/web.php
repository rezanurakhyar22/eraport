<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\WalasController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\NilaiController;
use App\Http\Controllers\SiswaNilaiController;
use App\Http\Controllers\MapelController;

Route::middleware('web')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');

    Route::middleware('auth')->group(function () {
        Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Semua route untuk admin dan guru (tanpa batasan)
        Route::get('/walas', [WalasController::class, 'index']);
        Route::get('/walas/create', [WalasController::class, 'create']);
        Route::post('/walas/store', [WalasController::class, 'store']);
        Route::get('/walas/{walas}/edit', [WalasController::class, 'edit']);
        Route::put('/walas/{walas}', [WalasController::class, 'update']);
        Route::delete('/walas/{walas}', [WalasController::class, 'delete']);
        Route::get('/walas/{id}/mapel-kelas', [WalasController::class, 'mapelKelas']);
        Route::post('/walas/{id}/mapel-kelas', [WalasController::class, 'storeMapelKelas']);
        Route::get('/walas/{id}/mapel-kelas/{idKelas}/edit', [WalasController::class, 'editMapelKelas']);
        Route::put('/walas/{id}/mapel-kelas/{idKelas}', [WalasController::class, 'updateMapelKelas']);
        Route::delete('/walas/{id}/mapel-kelas/{mapelKelasId}', [WalasController::class, 'deleteMapelKelas']);

        Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
        Route::get('/kelas/create', [KelasController::class, 'create']);
        Route::post('/kelas/store', [KelasController::class, 'store']);
        Route::get('/kelas/{kelas}/edit', [KelasController::class, 'edit']);
        Route::put('/kelas/{kelas}', [KelasController::class, 'update']);
        Route::delete('/kelas/{kelas}', [KelasController::class, 'delete']);

        Route::get('/mapel', [MapelController::class, 'index']);
        Route::get('/mapel/create', [MapelController::class, 'create']);
        Route::post('/mapel/store', [MapelController::class, 'store']);
        Route::get('/mapel/{mapel}/edit', [MapelController::class, 'edit']);
        Route::put('/mapel/{mapel}', [MapelController::class, 'update']);
        Route::delete('/mapel/{mapel}', [MapelController::class, 'delete']);

        Route::get('/siswa', [SiswaController::class, 'index']);
        Route::get('/siswa/semua', [SiswaController::class, 'semua']);
        Route::get('/siswa/create', [SiswaController::class, 'create']);
        Route::post('/siswa/store', [SiswaController::class, 'store']);
        Route::get('/siswa/{siswa}/edit', [SiswaController::class, 'edit']);
        Route::put('/siswa/{siswa}', [SiswaController::class, 'update']);
        Route::delete('/siswa/{siswa}', [SiswaController::class, 'delete']);
        Route::get('/carisiswa', [SiswaController::class, 'cari']);
        
        // Route untuk admin - riwayat kelas semester siswa
        Route::middleware('role:admin')->group(function () {
            Route::get('/admin/siswa/{id}/riwayat-kelas-semester', [SiswaController::class, 'adminRiwayatKelasSemester'])->name('admin.riwayat.kelas.semester');
            Route::get('/admin/riwayat-kelas-semester/{id}/edit', [SiswaController::class, 'editRiwayatKelasSemester'])->name('admin.riwayat.kelas.semester.edit');
            Route::put('/admin/riwayat-kelas-semester/{id}', [SiswaController::class, 'updateRiwayatKelasSemester'])->name('admin.riwayat.kelas.semester.update');
            Route::delete('/admin/riwayat-kelas-semester/{id}', [SiswaController::class, 'destroyRiwayatKelasSemester'])->name('admin.riwayat.kelas.semester.destroy');
            Route::get('/alumni', [SiswaController::class, 'alumni'])->name('alumni.index');
        });

        // Aksi lulus: cukup auth, validasi detail role dilakukan di controller
        Route::post('/admin/siswa/{id}/lulus', [SiswaController::class, 'markLulus'])->name('admin.siswa.lulus');

        Route::get('/nilai', [NilaiController::class, 'index']);
        Route::get('/nilai-mapel-diajar', [NilaiController::class, 'indexMapelDiajar']);
        Route::get('/nilai-mapel-diajar/create', [NilaiController::class, 'createMapelDiajar']);
        Route::get('/datanilai', [NilaiController::class, 'datanilai']);
        Route::get('/siswa/datanilai', [SiswaNilaiController::class, 'datanilai'])->name('siswa.datanilai');
        Route::get('/nilai/create', [NilaiController::class, 'create']);
        Route::post('/nilai/store', [NilaiController::class, 'store']);
        Route::middleware('role:admin')->group(function () {
            Route::delete('/nilai/delete-all', [NilaiController::class, 'deleteAllNilai'])->name('nilai.delete-all');
            Route::delete('/nilai/delete-by-filter', [NilaiController::class, 'deleteByFilter'])->name('nilai.delete-by-filter');
        });
        Route::get('/nilai/{id}/edit', [NilaiController::class, 'edit']);
        Route::put('/nilai/{id}', [NilaiController::class, 'update']);
        Route::delete('/nilai/{id}', [NilaiController::class, 'delete']);
        Route::get('/carinilai', [NilaiController::class, 'datanilai']);

    Route::post('/import', [NilaiController::class, 'import']);
    Route::post('/importabsen', [NilaiController::class, 'importAbsen']);
    Route::post('/importekskul', [NilaiController::class, 'importEkskul']);

            Route::get('/absen', [NilaiController::class, 'Absen']);
            Route::middleware('role:admin')->group(function () {
                Route::delete('/absen/delete-all', [NilaiController::class, 'deleteAllAbsen'])->name('absen.delete-all');
                Route::delete('/absen/delete-by-filter', [NilaiController::class, 'deleteAbsenByFilter'])->name('absen.delete-by-filter');
            });
            Route::get('/absen/{id}/edit', [NilaiController::class, 'editAbsen']);
            Route::put('/absen/{id}', [NilaiController::class, 'updateAbsen']);
            Route::delete('/absen/{id}', [NilaiController::class, 'deleteAbsen']);
            
            Route::get('/ekskul', [NilaiController::class, 'Ekskul']);
            Route::middleware('role:admin')->group(function () {
                Route::delete('/ekskul/delete-all', [NilaiController::class, 'deleteAllEkskul'])->name('ekskul.delete-all');
                Route::delete('/ekskul/delete-by-filter', [NilaiController::class, 'deleteEkskulByFilter'])->name('ekskul.delete-by-filter');
            });
            Route::get('/ekskul/{id}/edit', [NilaiController::class, 'editEkskul']);
            Route::put('/ekskul/{id}', [NilaiController::class, 'updateEkskul']);
            Route::delete('/ekskul/{id}', [NilaiController::class, 'deleteEkskul']);
        
        Route::get('/formatnilai/{id}', [NilaiController::class, 'formatnilai']);
        Route::get('/formatabsen', [NilaiController::class, 'formatabsen']);
        Route::get('/formatekskul', [NilaiController::class, 'formatekskul']);

        Route::get('/raport', [NilaiController::class, 'raport']);
        Route::get('/raport/kelas/{id}', [NilaiController::class, 'raportKelas'])->name('raport.kelas');
        Route::get('/raport/{id}/select', [NilaiController::class, 'selectRaportSiswa'])->name('raport.select');
        Route::middleware('role:admin')->group(function () {
            Route::get('/raport/download-all/{id}', [NilaiController::class, 'downloadAllRaport'])->name('raport.download-all');
        });
        Route::get('/raport/{raport}/pdf', [NilaiController::class, 'print']);
        Route::get('/ledger', [NilaiController::class, 'ledgerindex']);
        Route::get('/ledger/{id}', [NilaiController::class, 'ledger']);
        Route::get('/ledger/print/{id}', [NilaiController::class, 'ledger']);
        
        // Route laporan hanya untuk admin
        Route::middleware('role:admin')->group(function () {
            Route::get('/laporan', [NilaiController::class, 'laporan'])->name('laporan.index');
        });

        // Route khusus untuk siswa
        Route::middleware('role:siswa')->group(function () {
            Route::get('/siswa/nilai', [SiswaNilaiController::class, 'siswaNilai']);
            Route::get('/siswa/raport/{id}/select', [SiswaNilaiController::class, 'selectRaportSiswa'])->name('siswa.raport.select');
            Route::get('/siswa/raport/{raport}/pdf', [SiswaNilaiController::class, 'printRaport'])->name('siswa.raport.pdf');
            Route::get('/siswa/riwayat-kelas-semester', [SiswaController::class, 'riwayatKelasSemester'])->name('siswa.riwayat');
        });
    });
});
