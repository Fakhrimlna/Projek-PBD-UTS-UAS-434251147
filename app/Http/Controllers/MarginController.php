<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller untuk mengelola data margin penjualan serta pengaturan status aktif tunggal.
 */
class MarginController extends Controller
{
    /**
     * Menampilkan daftar margin penjualan (JOIN user pembuat) dan daftar user untuk dropdown.
     */
    public function index()
    {
        // Ambil daftar user urut abjad untuk dropdown pembuat margin
        $daftarUser = DB::select('SELECT * FROM user ORDER BY username');

        // Ambil seluruh data margin penjualan beserta username pembuatnya via raw JOIN
        $data = DB::select(
            'SELECT m.idmargin_penjualan, m.created_at, m.persen, m.status, u.username, m.updated_at
             FROM margin_penjualan m
             JOIN user u ON u.iduser = m.iduser
             ORDER BY m.idmargin_penjualan'
        );

        return view('margin', compact('daftarUser', 'data'));
    }

    /**
     * Menambahkan margin penjualan baru; jika status dipilih Aktif (1),
     * semua margin sebelumnya otomatis dinonaktifkan dalam satu transaksi database.
     */
    public function store(Request $request)
    {
        // Validasi input persentase margin, status (0/1), dan iduser
        $d = $request->validate([
            'persen' => 'required|numeric|min:0',
            'status' => 'required|in:0,1',
            'iduser' => 'required|integer',
        ]);

        // Jalankan dalam transaksi agar penonaktifan margin lama & insert margin baru bersifat atomik
        return $this->jalankan(function () use ($d) {
            DB::transaction(function () use ($d) {
                if ((int) $d['status'] === 1) {
                    // Nonaktifkan semua margin lain agar hanya ada satu margin aktif
                    DB::update('UPDATE margin_penjualan SET status = 0');
                }
                // Simpan data margin penjualan baru dengan raw INSERT
                DB::insert(
                    'INSERT INTO margin_penjualan (persen, status, iduser) VALUES (?, ?, ?)',
                    [$d['persen'], $d['status'], $d['iduser']]
                );
            });
        }, 'Margin penjualan berhasil ditambahkan.', 'margin.index');
    }

    /**
     * Mengubah status Aktif/Nonaktif margin melalui tombol aksi;
     * saat diaktifkan, margin lain otomatis dinonaktifkan dalam transaksi.
     */
    public function ubahStatus(Request $request, $id)
    {
        // Validasi nilai status target (0 = Nonaktif, 1 = Aktif)
        $request->validate(['status' => 'required|in:0,1']);
        $aktif = (int) $request->status === 1;

        return $this->jalankan(function () use ($id, $aktif) {
            DB::transaction(function () use ($id, $aktif) {
                if ($aktif) {
                    // Nonaktifkan semua margin lain selain margin yang sedang dipilih
                    DB::update(
                        'UPDATE margin_penjualan SET status = 0 WHERE idmargin_penjualan <> ?',
                        [$id]
                    );
                }
                // Perbarui status margin yang dipilih menggunakan raw UPDATE
                DB::update(
                    'UPDATE margin_penjualan SET status = ? WHERE idmargin_penjualan = ?',
                    [$aktif ? 1 : 0, $id]
                );
            });
        }, $aktif ? 'Margin diaktifkan. Margin lainnya otomatis nonaktif.' : 'Margin dinonaktifkan.', 'margin.index');
    }

    /**
     * Menghapus margin penjualan berdasarkan idmargin_penjualan menggunakan raw DELETE.
     */
    public function destroy($id)
    {
        // Eksekusi raw DELETE pada tabel margin_penjualan
        return $this->jalankan(
            fn () => DB::delete('DELETE FROM margin_penjualan WHERE idmargin_penjualan = ?', [$id]),
            'Margin penjualan berhasil dihapus.',
            'margin.index'
        );
    }
}
