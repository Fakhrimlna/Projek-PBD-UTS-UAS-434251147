<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SatuanController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MarginController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Controllers\KartuStokController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

// CRUD data master: index (tampil + form), store (tambah), update (ubah), destroy (hapus)
foreach ([
    'satuan' => SatuanController::class,
    'role'   => RoleController::class,
    'vendor' => VendorController::class,
    'barang' => BarangController::class,
    'user'   => UserController::class,
] as $nama => $controller) {
    Route::resource($nama, $controller)->only(['index', 'store', 'update', 'destroy']);
}

// Margin penjualan: tanpa ubah, status diganti langsung lewat tombol Aktif / Nonaktif
Route::resource('margin', MarginController::class)->only(['index', 'store', 'destroy']);
Route::post('/margin/{id}/status', [MarginController::class, 'ubahStatus'])->name('margin.status');

// Pengadaan barang: pesan ke vendor (harga otomatis dari barang + PPN 11%)
Route::get('/pengadaan', [PengadaanController::class, 'index'])->name('pengadaan.index');
Route::post('/pengadaan', [PengadaanController::class, 'store'])->name('pengadaan.store');
Route::post('/pengadaan/detail', [PengadaanController::class, 'simpanDetail'])->name('pengadaan.detail');

// Penerimaan barang: terima barang dari pengadaan -> trigger menambah stok
Route::get('/penerimaan', [PenerimaanController::class, 'index'])->name('penerimaan.index');
Route::post('/penerimaan', [PenerimaanController::class, 'store'])->name('penerimaan.store');

// Penjualan (function, stored procedure, trigger)
Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
Route::post('/stok/penjualan', [StokController::class, 'simpanPenjualan'])->name('stok.penjualan');
Route::post('/stok/detail', [StokController::class, 'simpanDetail'])->name('stok.detail');

// Kartu Stok (terpisah dari Penjualan)
Route::get('/kartu-stok', [KartuStokController::class, 'index'])->name('kartu-stok.index');
