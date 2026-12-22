<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller untuk menampilkan halaman Kartu Stok (riwayat keluar-masuk stok per barang).
 */
class KartuStokController extends Controller
{
    /**
     * Mengambil daftar seluruh barang beserta stok saat ini (fn_stok_barang),
     * lalu menampilkan histori mutasi kartu stok barang terpilih via stored procedure sp_kartu_stok_barang.
     */
    public function index(Request $request)
    {
        // Ambil daftar seluruh barang beserta satuan dan stok akhirnya menggunakan stored function fn_stok_barang
        $barang = DB::select(
            "SELECT b.idbarang, b.nama, s.nama_satuan, b.harga,
                    fn_stok_barang(b.idbarang) AS stok
             FROM barang b
             JOIN satuan s ON s.idsatuan = b.idsatuan
             ORDER BY b.idbarang"
        );

        // Tentukan idbarang yang dicek dari query string ?idbarang, atau default ke barang pertama
        $idCek = $request->query('idbarang') ?? ($barang[0]->idbarang ?? null);
        $barangAktif = collect($barang)->firstWhere('idbarang', (int) $idCek);

        // Panggil stored procedure sp_kartu_stok_barang untuk mengambil histori mutasi stok barang terpilih
        $kartu = $idCek
            ? DB::select('CALL sp_kartu_stok_barang(?)', [$idCek])
            : [];

        // Hitung total akumulasi barang masuk dan barang keluar dari riwayat kartu stok
        $totalMasuk  = collect($kartu)->sum('masuk');
        $totalKeluar = collect($kartu)->sum('keluar');

        return view('kartu-stok', compact('barang', 'idCek', 'barangAktif', 'kartu', 'totalMasuk', 'totalKeluar'));
    }
}
