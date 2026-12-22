<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

/**
 * Controller untuk mengelola transaksi penjualan barang ke pelanggan
 * beserta pengecekan stok menggunakan stored function dan stored procedure.
 */
class StokController extends Controller
{
    /**
     * Menampilkan halaman Penjualan & Stok Barang: daftar barang aktif + stok terkini (fn_stok_barang),
     * daftar user kasir, margin aktif, nota penjualan, dan riwayat transaksi beserta detail itemnya.
     */
    public function index()
    {
        // Ambil daftar barang aktif beserta stok terkini dari stored function fn_stok_barang
        $barang = DB::select(
            "SELECT b.idbarang, b.nama, s.nama_satuan, b.harga,
                    fn_stok_barang(b.idbarang) AS stok
             FROM barang b
             JOIN satuan s ON s.idsatuan = b.idsatuan
             WHERE b.status = 1
             ORDER BY b.idbarang"
        );

        // Ambil data kasir (user), margin penjualan yang sedang aktif (status = 1), dan daftar nota penjualan
        $users     = DB::select('SELECT iduser, username FROM user ORDER BY iduser');
        $margins   = DB::select('SELECT idmargin_penjualan, persen FROM margin_penjualan WHERE status = 1 ORDER BY idmargin_penjualan');
        $penjualan = DB::select(
            'SELECT p.idpenjualan, p.created_at, m.persen
             FROM penjualan p
             JOIN margin_penjualan m ON m.idmargin_penjualan = p.idmargin_penjualan
             ORDER BY p.idpenjualan DESC'
        );

        // Ambil riwayat header penjualan beserta nama kasirnya
        $transaksi = DB::select(
            "SELECT p.idpenjualan, p.created_at, u.username, p.subtotal_nilai, p.total_nilai
             FROM penjualan p
             JOIN user u ON u.iduser = p.iduser
             ORDER BY p.idpenjualan DESC"
        );

        // Ambil detail item penjualan lalu kelompokkan berdasarkan penjualan_idpenjualan
        $detail = collect(DB::select(
            "SELECT d.penjualan_idpenjualan, b.nama, d.harga_satuan, d.jumlah, d.subtotal
             FROM detail_penjualan d
             JOIN barang b ON b.idbarang = d.idbarang
             ORDER BY d.iddetail_penjualan"
        ))->groupBy('penjualan_idpenjualan');

        return view('stok', compact('barang', 'users', 'margins', 'penjualan', 'transaksi', 'detail'));
    }

    /**
     * Membuat header nota penjualan baru menggunakan raw INSERT setelah memvalidasi kasir & margin aktif.
     */
    public function simpanPenjualan(Request $request)
    {
        // Validasi id kasir dan id margin dari form pembuatan nota penjualan
        $request->validate([
            'iduser'   => 'required|integer',
            'idmargin' => 'required|integer',
        ]);

        // Cek keberadaan user kasir menggunakan raw query
        if (! DB::selectOne('SELECT 1 FROM user WHERE iduser = ? LIMIT 1', [$request->iduser])) {
            return $this->gagalPesan('User kasir tidak ditemukan.');
        }

        // Cek apakah margin ditemukan dan berstatus Aktif (1) menggunakan raw query
        $margin = DB::selectOne('SELECT * FROM margin_penjualan WHERE idmargin_penjualan = ? LIMIT 1', [$request->idmargin]);
        if (! $margin || (int) $margin->status !== 1) {
            return $this->gagalPesan('Margin penjualan tidak ditemukan atau tidak aktif.');
        }

        try {
            // Simpan header penjualan via raw INSERT lalu ambil ID auto-increment-nya
            DB::insert(
                'INSERT INTO penjualan (iduser, idmargin_penjualan) VALUES (?, ?)',
                [$request->iduser, $request->idmargin]
            );
            $id = (int) DB::getPdo()->lastInsertId();

            return redirect()->route('stok.index')
                ->with('tipe', 'ok')
                ->with('pesan', "Penjualan #$id berhasil dibuat.");
        } catch (QueryException $e) {
            return $this->gagalPesan($e->errorInfo[2] ?? $e->getMessage());
        }
    }

    /**
     * Menambahkan item barang ke nota penjualan melalui stored procedure sp_tambah_detail_penjualan
     * setelah memastikan stok barang mencukupi; trigger otomatis mencatat pengurangan ke kartu_stok.
     */
    public function simpanDetail(Request $request)
    {
        // Validasi input nota penjualan, barang, dan jumlah beli minimal 1
        $request->validate([
            'idpenjualan' => 'required|integer',
            'idbarang'    => 'required|integer',
            'jumlah'      => 'required|integer|min:1',
        ]);

        // Pastikan nota penjualan tujuan ada di tabel penjualan via raw query
        if (! DB::selectOne('SELECT 1 FROM penjualan WHERE idpenjualan = ? LIMIT 1', [$request->idpenjualan])) {
            return $this->gagalPesan('Penjualan tidak ditemukan.');
        }

        // Pastikan barang ditemukan dan berstatus aktif (1) via raw query
        $barang = DB::selectOne('SELECT * FROM barang WHERE idbarang = ? LIMIT 1', [$request->idbarang]);
        if (! $barang || (int) $barang->status !== 1) {
            return $this->gagalPesan('Barang tidak ditemukan atau tidak aktif.');
        }

        // Cek ketersediaan stok terkini menggunakan stored function fn_stok_barang
        $stokSaatIni = (int) (DB::selectOne('SELECT fn_stok_barang(?) AS stok', [$request->idbarang])->stok ?? 0);
        if ($stokSaatIni < (int) $request->jumlah) {
            return $this->gagalPesan("Stok {$barang->nama} tidak mencukupi (tersedia: {$stokSaatIni}).");
        }

        try {
            // Panggil stored procedure untuk menambah detail penjualan (memicu trigger kurangi stok)
            DB::statement('CALL sp_tambah_detail_penjualan(?, ?, ?)', [
                $request->idpenjualan,
                $request->idbarang,
                $request->jumlah,
            ]);
            return redirect()->route('stok.index')
                ->with('tipe', 'ok')
                ->with('pesan', 'Detail penjualan tersimpan. Trigger otomatis mencatat ke kartu stok.');
        } catch (QueryException $e) {
            return $this->gagalPesan($e->errorInfo[2] ?? $e->getMessage());
        }
    }

    /**
     * Helper untuk redirect kembali ke halaman penjualan/stok dengan pesan error.
     */
    private function gagalPesan(string $pesan)
    {
        return redirect()->route('stok.index')
            ->with('tipe', 'err')
            ->with('pesan', 'Gagal: ' . $pesan);
    }
}
