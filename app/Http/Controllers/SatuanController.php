<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller CRUD untuk mengelola data master tabel satuan.
 */
class SatuanController extends Controller
{
    /**
     * Mendefinisikan aturan validasi input form satuan (dipakai saat tambah dan ubah).
     */
    private function aturan(): array
    {
        return [
            'nama_satuan' => 'required|string|max:45',
            'status'      => 'required|in:0,1',
        ];
    }

    /**
     * Menampilkan daftar seluruh satuan dan data satuan yang sedang dipilih untuk mode edit.
     */
    public function index(Request $request)
    {
        // Jika ada parameter ?edit=id, ambil satu baris satuan yang akan diubah dengan raw query
        $edit = $request->query('edit')
            ? DB::selectOne('SELECT * FROM satuan WHERE idsatuan = ? LIMIT 1', [$request->query('edit')])
            : null;

        // Mengambil seluruh data satuan diurutkan berdasarkan idsatuan
        $data = DB::select('SELECT * FROM satuan ORDER BY idsatuan');

        return view('satuan', compact('edit', 'data'));
    }

    /**
     * Memvalidasi input lalu menyimpan data satuan baru ke database dengan raw INSERT.
     */
    public function store(Request $request)
    {
        // Validasi data masukan dari form
        $d = $request->validate($this->aturan());

        // Jalankan query INSERT menggunakan helper jalankan() agar error SQL tertangani otomatis
        return $this->jalankan(
            fn () => DB::insert(
                'INSERT INTO satuan (nama_satuan, status) VALUES (?, ?)',
                [$d['nama_satuan'], $d['status']]
            ),
            'Satuan berhasil ditambahkan.',
            'satuan.index'
        );
    }

    /**
     * Memvalidasi input lalu memperbarui data satuan berdasarkan idsatuan dengan raw UPDATE.
     */
    public function update(Request $request, $id)
    {
        // Validasi data perubahan dari form
        $d = $request->validate($this->aturan());

        // Jalankan query UPDATE untuk memperbarui kolom nama_satuan dan status
        return $this->jalankan(
            fn () => DB::update(
                'UPDATE satuan SET nama_satuan = ?, status = ? WHERE idsatuan = ?',
                [$d['nama_satuan'], $d['status'], $id]
            ),
            'Satuan berhasil diubah.',
            'satuan.index'
        );
    }

    /**
     * Menghapus data satuan berdasarkan idsatuan menggunakan raw DELETE.
     */
    public function destroy($id)
    {
        // Jalankan query DELETE; jika masih dipakai tabel barang akan ditolak oleh FK (kode 1451)
        return $this->jalankan(
            fn () => DB::delete('DELETE FROM satuan WHERE idsatuan = ?', [$id]),
            'Satuan berhasil dihapus.',
            'satuan.index'
        );
    }
}
