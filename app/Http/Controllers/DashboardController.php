<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/**
 * Controller untuk halaman utama (Dashboard) yang menampilkan ringkasan jumlah data master.
 */
class DashboardController extends Controller
{
    /**
     * Mengambil jumlah baris dari setiap tabel master menggunakan raw query COUNT(*)
     * lalu mengirimkannya ke view dashboard.
     */
    public function index()
    {
        // Menghitung total baris pada masing-masing tabel master melalui raw SQL SELECT COUNT(*)
        $jml = [
            'satuan' => (int) DB::selectOne('SELECT COUNT(*) AS total FROM satuan')->total,
            'role'   => (int) DB::selectOne('SELECT COUNT(*) AS total FROM role')->total,
            'vendor' => (int) DB::selectOne('SELECT COUNT(*) AS total FROM vendor')->total,
            'barang' => (int) DB::selectOne('SELECT COUNT(*) AS total FROM barang')->total,
            'user'   => (int) DB::selectOne('SELECT COUNT(*) AS total FROM user')->total,
            'margin' => (int) DB::selectOne('SELECT COUNT(*) AS total FROM margin_penjualan')->total,
        ];

        // Menampilkan halaman dashboard beserta array ringkasan jumlah data
        return view('dashboard', compact('jml'));
    }
}
