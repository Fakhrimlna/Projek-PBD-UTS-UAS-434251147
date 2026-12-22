<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

/**
 * Controller untuk mengelola transaksi pengadaan barang ke vendor
 * beserta penambahan item barang menggunakan stored procedure.
 */
class PengadaanController extends Controller
{
    // Persentase PPN standar yang ditampilkan di halaman pengadaan
    public const PPN_PERSEN = 11;

    /**
     * Menampilkan halaman pengadaan: pilihan vendor aktif, user, barang aktif + stok (fn_stok_barang),
     * pengadaan berstatus 'P', riwayat pengadaan beserta progres penerimaan, dan rincian itemnya.
     */
    public function index()
    {
        // Ambil daftar vendor aktif dan user untuk dropdown pembuatan pengadaan baru
        $vendors = DB::select("SELECT idvendor, nama_vendor FROM vendor WHERE status = 'A' ORDER BY nama_vendor");
        $users   = DB::select('SELECT iduser, username FROM user ORDER BY iduser');

        // Ambil barang aktif beserta stok terkini menggunakan stored function MySQL fn_stok_barang
        $barang = DB::select(
            "SELECT idbarang, nama, harga, status, fn_stok_barang(idbarang) AS stok
             FROM barang
             WHERE status = 1
             ORDER BY idbarang"
        );

        // Ambil pengadaan yang masih berstatus Dipesan ('P') untuk dropdown tambah barang
        $pengadaanBuka = DB::select(
            "SELECT p.idpengadaan, v.nama_vendor, p.subtotal_nilai, p.ppn, p.total_nilai
             FROM pengadaan p
             JOIN vendor v ON v.idvendor = p.vendor_idvendor
             WHERE p.status = 'P'
             ORDER BY p.idpengadaan DESC"
        );

        // Ambil riwayat pengadaan beserta agregasi jumlah pesan, jumlah diterima, dan sisa barang
        $pengadaan = DB::select(
            "SELECT p.idpengadaan, p.`timestamp` AS waktu, p.status,
                    p.subtotal_nilai, p.ppn, p.total_nilai,
                    v.nama_vendor, u.username,
                    COALESCE(ord.total_pesan, 0) AS total_pesan,
                    COALESCE(rec.total_terima, 0) AS total_terima,
                    (COALESCE(ord.total_pesan, 0) - COALESCE(rec.total_terima, 0)) AS sisa_total
             FROM pengadaan p
             JOIN vendor v ON v.idvendor = p.vendor_idvendor
             JOIN user u ON u.iduser = p.user_iduser
             LEFT JOIN (
                 SELECT idpengadaan, SUM(jumlah) AS total_pesan
                 FROM detail_pengadaan
                 GROUP BY idpengadaan
             ) ord ON ord.idpengadaan = p.idpengadaan
             LEFT JOIN (
                 SELECT pr.idpengadaan, SUM(dp.jumlah_terima) AS total_terima
                 FROM detail_penerimaan dp
                 JOIN penerimaan pr ON pr.idpenerimaan = dp.idpenerimaan
                 GROUP BY pr.idpengadaan
             ) rec ON rec.idpengadaan = p.idpengadaan
             ORDER BY p.idpengadaan DESC"
        );

        // Ambil rincian item tiap pengadaan beserta jumlah yang sudah diterima, lalu kelompokkan per idpengadaan
        $detail = collect(DB::select(
            "SELECT d.idpengadaan, d.idbarang, b.nama, d.harga_satuan, d.jumlah, d.sub_total,
                    COALESCE((
                        SELECT SUM(dp.jumlah_terima)
                        FROM detail_penerimaan dp
                        JOIN penerimaan pr ON pr.idpenerimaan = dp.idpenerimaan
                        WHERE pr.idpengadaan = d.idpengadaan AND dp.barang_idbarang = d.idbarang
                    ), 0) AS sudah_diterima
             FROM detail_pengadaan d
             JOIN barang b ON b.idbarang = d.idbarang
             ORDER BY d.iddetail_pengadaan"
        ))->groupBy('idpengadaan');

        $ppnPersen = self::PPN_PERSEN;

        return view('pengadaan', compact('vendors', 'users', 'barang', 'pengadaanBuka', 'pengadaan', 'detail', 'ppnPersen'));
    }

    /**
     * Membuat header pengadaan baru berstatus 'P' (Dipesan) setelah memvalidasi vendor aktif & user.
     */
    public function store(Request $request)
    {
        // Validasi id vendor dan id user dari form
        $request->validate([
            'vendor_idvendor' => 'required|integer',
            'user_iduser'     => 'required|integer',
        ]);

        // Cek apakah vendor ada dan berstatus Aktif ('A') dengan raw query
        $vendor = DB::selectOne('SELECT * FROM vendor WHERE idvendor = ? LIMIT 1', [$request->vendor_idvendor]);
        if (! $vendor || $vendor->status !== 'A') {
            return $this->gagalPesan('Vendor tidak ditemukan atau tidak aktif.');
        }

        // Cek keberadaan user pembuat pengadaan dengan raw query
        if (! DB::selectOne('SELECT 1 FROM user WHERE iduser = ? LIMIT 1', [$request->user_iduser])) {
            return $this->gagalPesan('User tidak ditemukan.');
        }

        try {
            // Simpan header pengadaan baru via raw INSERT lalu ambil ID auto-increment-nya
            DB::insert(
                'INSERT INTO pengadaan (user_iduser, status, vendor_idvendor) VALUES (?, ?, ?)',
                [$request->user_iduser, 'P', $request->vendor_idvendor]
            );
            $id = (int) DB::getPdo()->lastInsertId();

            return redirect()->route('pengadaan.index')
                ->with('tipe', 'ok')->with('pesan', "Pengadaan #$id berhasil dibuat.");
        } catch (QueryException $e) {
            return $this->gagal($e);
        }
    }

    /**
     * Menambahkan barang ke pengadaan yang masih berstatus 'P' lewat stored procedure
     * sp_tambah_detail_pengadaan (harga otomatis dari master barang & PPN 11% dihitung).
     */
    public function simpanDetail(Request $request)
    {
        // Validasi input pengadaan, barang, dan jumlah pesan minimal 1
        $request->validate([
            'idpengadaan' => 'required|integer',
            'idbarang'    => 'required|integer',
            'jumlah'      => 'required|integer|min:1',
        ]);

        // Ambil data pengadaan untuk memastikan statusnya masih boleh ditambah barang ('P')
        $pengadaan = DB::selectOne('SELECT * FROM pengadaan WHERE idpengadaan = ? LIMIT 1', [$request->idpengadaan]);
        if (! $pengadaan) {
            return $this->gagalPesan('Pengadaan tidak ditemukan.');
        }
        if ($pengadaan->status === 'S') {
            return $this->gagalPesan('Pengadaan sudah selesai diterima, tidak bisa menambah barang.');
        }
        if ($pengadaan->status === 'B') {
            return $this->gagalPesan('Pengadaan sudah dalam proses penerimaan sebagian, tidak bisa menambah barang.');
        }

        // Pastikan barang ditemukan dan statusnya aktif (1) via raw query
        $barang = DB::selectOne('SELECT * FROM barang WHERE idbarang = ? LIMIT 1', [$request->idbarang]);
        if (! $barang || (int) $barang->status !== 1) {
            return $this->gagalPesan('Barang tidak ditemukan atau tidak aktif.');
        }

        try {
            // Panggil stored procedure untuk menambah detail pengadaan dan memperbarui total + PPN
            DB::statement('CALL sp_tambah_detail_pengadaan(?, ?, ?)', [
                $request->idpengadaan,
                $request->idbarang,
                $request->jumlah,
            ]);
            return redirect()->route('pengadaan.index')
                ->with('tipe', 'ok')->with('pesan', 'Barang ditambahkan ke pengadaan (harga otomatis & PPN 11% dihitung).');
        } catch (QueryException $e) {
            return $this->gagal($e);
        }
    }

    /**
     * Helper untuk redirect kembali ke halaman pengadaan dengan pesan error kustom.
     */
    private function gagalPesan(string $pesan)
    {
        return redirect()->route('pengadaan.index')
            ->with('tipe', 'err')
            ->with('pesan', 'Gagal: ' . $pesan);
    }

    /**
     * Helper untuk mengekstrak pesan error dari QueryException lalu meneruskannya ke gagalPesan().
     */
    private function gagal(QueryException $e)
    {
        return $this->gagalPesan($e->errorInfo[2] ?? $e->getMessage());
    }
}
