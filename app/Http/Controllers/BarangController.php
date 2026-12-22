<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller CRUD untuk mengelola data master barang beserta relasinya ke tabel satuan.
 */
class BarangController extends Controller
{
    /**
     * Mendefinisikan aturan validasi input form barang (jenis, nama, idsatuan, status, harga).
     */
    private function aturan(): array
    {
        return [
            'jenis'    => 'required|in:A,E,L',
            'nama'     => 'required|string|max:45',
            'idsatuan' => 'required|integer',
            'status'   => 'required|in:0,1',
            'harga'    => 'required|integer|min:0',
        ];
    }

    /**
     * Menampilkan halaman barang berisi daftar barang (JOIN satuan), daftar pilihan satuan,
     * serta data barang yang sedang diedit jika parameter ?edit tersedia.
     */
    public function index(Request $request)
    {
        // Ambil 1 data barang berdasarkan idbarang untuk mengisi form ubah data
        $edit = $request->query('edit')
            ? DB::selectOne('SELECT * FROM barang WHERE idbarang = ? LIMIT 1', [$request->query('edit')])
            : null;

        // Ambil daftar satuan untuk dropdown pilihan satuan pada form barang
        $daftarSatuan = DB::select('SELECT * FROM satuan ORDER BY nama_satuan');

        // Ambil daftar barang beserta nama satuannya menggunakan raw SQL INNER JOIN
        $data = DB::select(
            'SELECT b.idbarang, b.jenis, b.nama, s.nama_satuan, b.status, b.harga
             FROM barang b
             JOIN satuan s ON s.idsatuan = b.idsatuan
             ORDER BY b.idbarang'
        );

        return view('barang', compact('edit', 'daftarSatuan', 'data'));
    }

    /**
     * Menyimpan data barang baru ke tabel barang menggunakan raw INSERT.
     */
    public function store(Request $request)
    {
        // Validasi input form barang
        $d = $request->validate($this->aturan());

        // Eksekusi raw INSERT ke tabel barang
        return $this->jalankan(
            fn () => DB::insert(
                'INSERT INTO barang (jenis, nama, idsatuan, status, harga) VALUES (?, ?, ?, ?, ?)',
                [$d['jenis'], $d['nama'], $d['idsatuan'], $d['status'], $d['harga']]
            ),
            'Barang berhasil ditambahkan.',
            'barang.index'
        );
    }

    /**
     * Memperbarui data barang berdasarkan idbarang menggunakan raw UPDATE.
     */
    public function update(Request $request, $id)
    {
        // Validasi input perubahan barang
        $d = $request->validate($this->aturan());

        // Eksekusi raw UPDATE untuk mengubah kolom barang
        return $this->jalankan(
            fn () => DB::update(
                'UPDATE barang SET jenis = ?, nama = ?, idsatuan = ?, status = ?, harga = ? WHERE idbarang = ?',
                [$d['jenis'], $d['nama'], $d['idsatuan'], $d['status'], $d['harga'], $id]
            ),
            'Barang berhasil diubah.',
            'barang.index'
        );
    }

    /**
     * Menghapus data barang berdasarkan idbarang menggunakan raw DELETE.
     */
    public function destroy($id)
    {
        // Eksekusi raw DELETE pada tabel barang
        return $this->jalankan(
            fn () => DB::delete('DELETE FROM barang WHERE idbarang = ?', [$id]),
            'Barang berhasil dihapus.',
            'barang.index'
        );
    }
}
