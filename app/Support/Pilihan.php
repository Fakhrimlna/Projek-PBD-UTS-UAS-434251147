<?php

namespace App\Support;

// Padanan variabel pilihan kode di koneksi.php versi native
class Pilihan
{
    public const STATUS_ANGKA = [1 => 'Aktif', 0 => 'Nonaktif'];          // satuan, barang, margin_penjualan
    public const STATUS_HURUF = ['A' => 'Aktif', 'N' => 'Nonaktif'];      // vendor
    public const BADAN_HUKUM  = ['P' => 'PT', 'C' => 'CV', 'U' => 'UD'];  // vendor
    public const STATUS_PENGADAAN  = ['P' => 'Dipesan', 'B' => 'Sebagian Diterima', 'S' => 'Selesai']; // pengadaan
    public const STATUS_PENERIMAAN = ['S' => 'Selesai', 'B' => 'Sebagian (Ada Sisa)', 'P' => 'Pending']; // penerimaan
    public const JENIS_BARANG      = ['A' => 'ATK', 'E' => 'Elektronik', 'L' => 'Lainnya']; // barang
    public const JENIS_TRANSAKSI   = ['P' => 'Masuk (Penerimaan)', 'J' => 'Keluar (Penjualan)']; // kartu_stok
}
