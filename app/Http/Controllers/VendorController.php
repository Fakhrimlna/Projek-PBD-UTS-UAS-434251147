<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller CRUD untuk mengelola data master vendor (pemasok barang).
 */
class VendorController extends Controller
{
    /**
     * Mendefinisikan aturan validasi input vendor (nama, badan hukum P/C/U, dan status A/N).
     */
    private function aturan(): array
    {
        return [
            'nama_vendor' => 'required|string|max:100',
            'badan_hukum' => 'required|in:P,C,U',
            'status'      => 'required|in:A,N',
        ];
    }

    /**
     * Menampilkan daftar vendor dan mengambil data vendor tertentu saat mode edit dipilih.
     */
    public function index(Request $request)
    {
        // Ambil 1 data vendor jika terdapat parameter ?edit=id pada URL
        $edit = $request->query('edit')
            ? DB::selectOne('SELECT * FROM vendor WHERE idvendor = ? LIMIT 1', [$request->query('edit')])
            : null;

        // Ambil semua data vendor diurutkan berdasarkan idvendor
        $data = DB::select('SELECT * FROM vendor ORDER BY idvendor');

        return view('vendor', compact('edit', 'data'));
    }

    /**
     * Menyimpan data vendor baru ke tabel vendor menggunakan raw INSERT.
     */
    public function store(Request $request)
    {
        // Validasi data input dari form vendor
        $d = $request->validate($this->aturan());

        // Jalankan query INSERT dengan parameter binding untuk keamanan
        return $this->jalankan(
            fn () => DB::insert(
                'INSERT INTO vendor (nama_vendor, badan_hukum, status) VALUES (?, ?, ?)',
                [$d['nama_vendor'], $d['badan_hukum'], $d['status']]
            ),
            'Vendor berhasil ditambahkan.',
            'vendor.index'
        );
    }

    /**
     * Memperbarui data vendor berdasarkan idvendor menggunakan raw UPDATE.
     */
    public function update(Request $request, $id)
    {
        // Validasi data perubahan vendor
        $d = $request->validate($this->aturan());

        // Jalankan query UPDATE untuk menyimpan perubahan vendor
        return $this->jalankan(
            fn () => DB::update(
                'UPDATE vendor SET nama_vendor = ?, badan_hukum = ?, status = ? WHERE idvendor = ?',
                [$d['nama_vendor'], $d['badan_hukum'], $d['status'], $id]
            ),
            'Vendor berhasil diubah.',
            'vendor.index'
        );
    }

    /**
     * Menghapus data vendor berdasarkan idvendor menggunakan raw DELETE.
     */
    public function destroy($id)
    {
        // Jalankan query DELETE pada tabel vendor
        return $this->jalankan(
            fn () => DB::delete('DELETE FROM vendor WHERE idvendor = ?', [$id]),
            'Vendor berhasil dihapus.',
            'vendor.index'
        );
    }
}
