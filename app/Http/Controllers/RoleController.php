<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller CRUD untuk mengelola data master tabel role pengguna.
 */
class RoleController extends Controller
{
    /**
     * Mendefinisikan aturan validasi input nama_role untuk proses tambah dan ubah.
     */
    private function aturan(): array
    {
        return ['nama_role' => 'required|string|max:100'];
    }

    /**
     * Menampilkan daftar seluruh role dan mengambil data role tertentu jika mode edit aktif.
     */
    public function index(Request $request)
    {
        // Ambil satu baris role berdasarkan query string ?edit=id jika ada
        $edit = $request->query('edit')
            ? DB::selectOne('SELECT * FROM role WHERE idrole = ? LIMIT 1', [$request->query('edit')])
            : null;

        // Ambil seluruh daftar role urut dari idrole terkecil
        $data = DB::select('SELECT * FROM role ORDER BY idrole');

        return view('role', compact('edit', 'data'));
    }

    /**
     * Menyimpan role baru ke tabel role menggunakan raw INSERT.
     */
    public function store(Request $request)
    {
        // Validasi input form role
        $d = $request->validate($this->aturan());

        // Eksekusi raw INSERT ke tabel role
        return $this->jalankan(
            fn () => DB::insert('INSERT INTO role (nama_role) VALUES (?)', [$d['nama_role']]),
            'Role berhasil ditambahkan.',
            'role.index'
        );
    }

    /**
     * Memperbarui nama_role berdasarkan idrole menggunakan raw UPDATE.
     */
    public function update(Request $request, $id)
    {
        // Validasi input form role
        $d = $request->validate($this->aturan());

        // Eksekusi raw UPDATE pada baris role yang dipilih
        return $this->jalankan(
            fn () => DB::update('UPDATE role SET nama_role = ? WHERE idrole = ?', [$d['nama_role'], $id]),
            'Role berhasil diubah.',
            'role.index'
        );
    }

    /**
     * Menghapus role berdasarkan idrole menggunakan raw DELETE.
     */
    public function destroy($id)
    {
        // Eksekusi raw DELETE pada tabel role
        return $this->jalankan(
            fn () => DB::delete('DELETE FROM role WHERE idrole = ?', [$id]),
            'Role berhasil dihapus.',
            'role.index'
        );
    }
}
