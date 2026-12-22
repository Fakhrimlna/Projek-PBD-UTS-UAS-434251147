<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;

/**
 * Controller induk yang menyediakan helper penanganan error database
 * dan eksekusi aksi database untuk seluruh controller turunan.
 */
abstract class Controller
{
    /**
     * Mengubah QueryException dari MySQL menjadi pesan error yang mudah dipahami pengguna
     * berdasarkan kode error MySQL (1451, 1452, 1062, dll).
     */
    protected function pesanError(QueryException $e): string
    {
        // Mengambil kode error numerik MySQL dari properti errorInfo
        $kode = $e->errorInfo[1] ?? 0;
        if ($kode == 1451) return 'Data tidak bisa dihapus karena masih dipakai di tabel lain.';
        if ($kode == 1452) return 'Data referensi (foreign key) tidak valid.';
        if ($kode == 1062) return 'Data sudah ada (duplikat).';
        return 'Terjadi kesalahan database: ' . ($e->errorInfo[2] ?? $e->getMessage());
    }

    /**
     * Menjalankan aksi database (insert/update/delete) di dalam blok try-catch,
     * lalu mengarahkan kembali ke rute tujuan dengan flash message sukses atau gagal.
     */
    protected function jalankan(callable $aksi, string $pesanOk, string $rute)
    {
        try {
            // Mengeksekusi callback aksi database yang dikirim oleh controller anak
            $aksi();
            return redirect()->route($rute)->with('tipe', 'ok')->with('pesan', $pesanOk);
        } catch (QueryException $e) {
            // Jika terjadi error SQL/constraint, tangkap dan tampilkan pesan yang sesuai
            return redirect()->route($rute)->with('tipe', 'err')->with('pesan', $this->pesanError($e));
        }
    }
}
