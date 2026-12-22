<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Controller CRUD untuk mengelola data master pengguna (user) beserta role-nya.
 */
class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna (JOIN role), pilihan role untuk dropdown,
     * serta data pengguna yang dipilih apabila mode edit aktif.
     */
    public function index(Request $request)
    {
        // Ambil iduser, username, dan idrole untuk form edit (password tidak ikut diambil)
        $edit = $request->query('edit')
            ? DB::selectOne('SELECT iduser, username, idrole FROM user WHERE iduser = ? LIMIT 1', [$request->query('edit')])
            : null;

        // Ambil seluruh daftar role untuk dropdown pilihan hak akses user
        $daftarRole = DB::select('SELECT * FROM role ORDER BY idrole');

        // Ambil daftar user beserta nama role-nya menggunakan raw SQL INNER JOIN
        $data = DB::select(
            'SELECT u.iduser, u.username, r.nama_role
             FROM user u
             JOIN role r ON r.idrole = u.idrole
             ORDER BY u.iduser'
        );

        return view('user', compact('edit', 'daftarRole', 'data'));
    }

    /**
     * Memvalidasi input, melakukan hashing password, lalu menyimpan user baru via raw INSERT.
     */
    public function store(Request $request)
    {
        // Validasi data user baru dari form
        $d = $request->validate([
            'username' => 'required|string|max:45',
            'password' => 'required|string|max:60',
            'idrole'   => 'required|integer',
        ]);

        // Enkripsi password sebelum disimpan ke database
        $passwordHash = Hash::make($d['password']);

        // Eksekusi raw INSERT ke tabel user
        return $this->jalankan(
            fn () => DB::insert(
                'INSERT INTO user (username, password, idrole) VALUES (?, ?, ?)',
                [$d['username'], $passwordHash, $d['idrole']]
            ),
            'User berhasil ditambahkan.',
            'user.index'
        );
    }

    /**
     * Memperbarui data user berdasarkan iduser; jika password kosong, password lama dipertahankan.
     */
    public function update(Request $request, $id)
    {
        // Validasi input ubah user (password bersifat opsional/nullable saat edit)
        $d = $request->validate([
            'username' => 'required|string|max:45',
            'password' => 'nullable|string|max:60',
            'idrole'   => 'required|integer',
        ]);

        // Jika password dikosongkan, update username dan idrole saja; jika diisi, hash password baru
        if (empty($d['password'])) {
            return $this->jalankan(
                fn () => DB::update(
                    'UPDATE user SET username = ?, idrole = ? WHERE iduser = ?',
                    [$d['username'], $d['idrole'], $id]
                ),
                'User berhasil diubah.',
                'user.index'
            );
        }

        $passwordHash = Hash::make($d['password']);
        return $this->jalankan(
            fn () => DB::update(
                'UPDATE user SET username = ?, password = ?, idrole = ? WHERE iduser = ?',
                [$d['username'], $passwordHash, $d['idrole'], $id]
            ),
            'User berhasil diubah.',
            'user.index'
        );
    }

    /**
     * Menghapus data user berdasarkan iduser menggunakan raw DELETE.
     */
    public function destroy($id)
    {
        // Eksekusi raw DELETE pada tabel user
        return $this->jalankan(
            fn () => DB::delete('DELETE FROM user WHERE iduser = ?', [$id]),
            'User berhasil dihapus.',
            'user.index'
        );
    }
}
