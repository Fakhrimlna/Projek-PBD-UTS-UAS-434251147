<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

/**
 * Controller untuk mengelola proses penerimaan barang dari pengadaan (parsial maupun penuh)
 * yang memicu penambahan stok melalui stored procedure dan trigger database.
 */
class PenerimaanController extends Controller
{
    /**
     * Menampilkan daftar pengadaan yang belum selesai ('P' atau 'B'), sisa barang pada
     * pengadaan terpilih, serta riwayat penerimaan beserta detail batch-nya.
     */
    public function index(Request $request)
    {
        // Ambil daftar user untuk pilihan petugas penerima barang
        $users = DB::select('SELECT iduser, username FROM user ORDER BY iduser');

        // Ambil pengadaan yang belum selesai diterima (status selain 'S') beserta ringkasan sisa item
        $pengadaanBuka = DB::select(
            "SELECT p.idpengadaan, p.`timestamp` AS waktu, p.status,
                    v.nama_vendor, u.username,
                    p.subtotal_nilai, p.ppn, p.total_nilai,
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
             WHERE p.status <> 'S'
             ORDER BY p.idpengadaan DESC"
        );

        // Tentukan id pengadaan yang sedang dipilih (default ke item pertama jika tidak valid)
        $idPilih = $request->query('idpengadaan');
        if (! $idPilih || ! collect($pengadaanBuka)->firstWhere('idpengadaan', (int) $idPilih)) {
            $idPilih = $pengadaanBuka[0]->idpengadaan ?? null;
        }

        // Cari objek pengadaan aktif dari koleksi $pengadaanBuka
        $pengadaanAktif = $idPilih
            ? collect($pengadaanBuka)->firstWhere('idpengadaan', (int) $idPilih)
            : null;

        // Ambil rincian barang & sisa yang belum diterima untuk pengadaan aktif
        $itemPengadaan = $idPilih ? $this->ambilSisaBarang((int) $idPilih) : [];

        // Ambil riwayat seluruh batch penerimaan beserta total nilai/jumlah batch & sisa pengadaan
        $penerimaan = DB::select(
            "SELECT pr.idpenerimaan, pr.created_at, pr.status, pr.idpengadaan,
                    p.status AS status_pengadaan,
                    v.nama_vendor, u.username,
                    COALESCE(ord.total_pesan, 0) AS total_pesan,
                    COALESCE(rec.total_terima, 0) AS total_terima,
                    (COALESCE(ord.total_pesan, 0) - COALESCE(rec.total_terima, 0)) AS sisa_pengadaan,
                    COALESCE(batch.jumlah_batch, 0) AS jumlah_batch,
                    COALESCE(batch.nilai_batch, 0) AS nilai_batch
             FROM penerimaan pr
             JOIN pengadaan p ON p.idpengadaan = pr.idpengadaan
             JOIN vendor v ON v.idvendor = p.vendor_idvendor
             JOIN user u ON u.iduser = pr.iduser
             LEFT JOIN (
                 SELECT idpengadaan, SUM(jumlah) AS total_pesan
                 FROM detail_pengadaan
                 GROUP BY idpengadaan
             ) ord ON ord.idpengadaan = pr.idpengadaan
             LEFT JOIN (
                 SELECT pr2.idpengadaan, SUM(dp2.jumlah_terima) AS total_terima
                 FROM detail_penerimaan dp2
                 JOIN penerimaan pr2 ON pr2.idpenerimaan = dp2.idpenerimaan
                 GROUP BY pr2.idpengadaan
             ) rec ON rec.idpengadaan = pr.idpengadaan
             LEFT JOIN (
                 SELECT idpenerimaan, SUM(jumlah_terima) AS jumlah_batch, SUM(sub_total_terima) AS nilai_batch
                 FROM detail_penerimaan
                 GROUP BY idpenerimaan
             ) batch ON batch.idpenerimaan = pr.idpenerimaan
             ORDER BY pr.idpenerimaan DESC"
        );

        // Ambil detail barang per penerimaan dan kelompokkan menurut idpenerimaan
        $detailPenerimaan = collect(DB::select(
            "SELECT dp.idpenerimaan, b.nama, dp.harga_satuan_terima, dp.jumlah_terima, dp.sub_total_terima
             FROM detail_penerimaan dp
             JOIN barang b ON b.idbarang = dp.barang_idbarang
             ORDER BY dp.iddetail_penerimaan"
        ))->groupBy('idpenerimaan');

        return view('penerimaan', compact(
            'users',
            'pengadaanBuka',
            'idPilih',
            'pengadaanAktif',
            'itemPengadaan',
            'penerimaan',
            'detailPenerimaan'
        ));
    }

    /**
     * Memvalidasi jumlah barang yang diterima (penuh/parsial), lalu memanggil stored procedure
     * pembuatan penerimaan, penambahan detail (memicu trigger tambah stok), dan update status pengadaan.
     */
    public function store(Request $request)
    {
        // Validasi data header penerimaan dan array jumlah terima per idbarang
        $request->validate([
            'idpengadaan' => 'required|integer',
            'iduser'      => 'required|integer',
            'terima'      => 'required|array',
            'terima.*'    => 'nullable|integer|min:0',
        ]);

        // Pastikan pengadaan ada dan belum berstatus Selesai ('S') menggunakan raw query
        $pengadaan = DB::selectOne('SELECT * FROM pengadaan WHERE idpengadaan = ? LIMIT 1', [$request->idpengadaan]);
        if (! $pengadaan) {
            return $this->gagalPesan('Pengadaan tidak ditemukan.');
        }
        if ($pengadaan->status === 'S') {
            return $this->gagalPesan('Pengadaan ini sudah selesai diterima semua.', (int) $request->idpengadaan);
        }

        // Pastikan user penerima terdaftar di tabel user menggunakan raw query
        if (! DB::selectOne('SELECT 1 FROM user WHERE iduser = ? LIMIT 1', [$request->iduser])) {
            return $this->gagalPesan('User penerima tidak ditemukan.', (int) $request->idpengadaan);
        }

        // Ambil daftar sisa barang yang dipesan pada pengadaan ini
        $items = $this->ambilSisaBarang((int) $request->idpengadaan);
        if (empty($items)) {
            return $this->gagalPesan('Pengadaan belum punya barang.', (int) $request->idpengadaan);
        }

        // Cocokkan setiap input jumlah terima terhadap sisa yang masih boleh diterima
        $itemMap = collect($items)->keyBy('idbarang');
        $diterimaSekarang = [];

        foreach ($request->input('terima', []) as $idbarang => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) {
                continue;
            }
            $idbarang = (int) $idbarang;
            if (! $itemMap->has($idbarang)) {
                return $this->gagalPesan("Barang #$idbarang tidak terdapat pada pengadaan ini.", (int) $request->idpengadaan);
            }
            $info = $itemMap->get($idbarang);
            if ($qty > (int) $info->sisa) {
                return $this->gagalPesan(
                    "Jumlah terima {$info->nama} ({$qty}) melebihi sisa yang belum diterima ({$info->sisa}).",
                    (int) $request->idpengadaan
                );
            }
            $diterimaSekarang[$idbarang] = $qty;
        }

        if (empty($diterimaSekarang)) {
            return $this->gagalPesan('Masukkan minimal 1 barang dengan jumlah terima lebih dari 0.', (int) $request->idpengadaan);
        }

        try {
            // Jalankan rangkaian stored procedure di dalam satu transaksi database
            $idpenerimaan = DB::transaction(function () use ($request, $diterimaSekarang) {
                // Buat header penerimaan baru dan ambil idpenerimaan yang dihasilkan SP
                $res = DB::select('CALL sp_buat_penerimaan(?, ?)', [
                    $request->idpengadaan,
                    $request->iduser,
                ]);
                $idBaru = (int) $res[0]->idpenerimaan;

                // Simpan setiap barang yang diterima (trigger database otomatis menambah kartu stok)
                foreach ($diterimaSekarang as $idbarang => $qty) {
                    DB::statement('CALL sp_tambah_detail_penerimaan(?, ?, ?, ?)', [
                        $idBaru,
                        $request->idpengadaan,
                        $idbarang,
                        $qty,
                    ]);
                }

                // Evaluasi & perbarui status pengadaan ('B' sebagian atau 'S' selesai) via SP
                DB::statement('CALL sp_selesaikan_penerimaan(?, ?)', [
                    $request->idpengadaan,
                    $idBaru,
                ]);

                return $idBaru;
            });

            // Cek status terbaru pengadaan menggunakan raw query untuk menyusun pesan notifikasi
            $pengadaanTerbaru = DB::selectOne('SELECT status FROM pengadaan WHERE idpengadaan = ? LIMIT 1', [$request->idpengadaan]);
            $statusBaru = $pengadaanTerbaru->status ?? null;
            $sisaBaru   = collect($this->ambilSisaBarang((int) $request->idpengadaan))->sum('sisa');

            if ($statusBaru === 'S') {
                return redirect()->route('penerimaan.index')
                    ->with('tipe', 'ok')
                    ->with('pesan', "Penerimaan #{$idpenerimaan} berhasil. Semua barang pengadaan #{$request->idpengadaan} sudah selesai diterima.");
            }

            return redirect()->route('penerimaan.index', ['idpengadaan' => $request->idpengadaan])
                ->with('tipe', 'ok')
                ->with('pesan', "Penerimaan #{$idpenerimaan} berhasil (sebagian). Pengadaan #{$request->idpengadaan} masih memiliki sisa {$sisaBaru} unit yang belum diterima.");
        } catch (QueryException $e) {
            return $this->gagalPesan($e->errorInfo[2] ?? $e->getMessage(), (int) $request->idpengadaan);
        }
    }

    /**
     * Mengambil daftar barang pada satu pengadaan beserta jumlah pesan, jumlah sudah diterima,
     * dan sisa yang masih harus diterima menggunakan raw SELECT.
     */
    private function ambilSisaBarang(int $idpengadaan): array
    {
        return DB::select(
            "SELECT d.idbarang,
                    b.nama,
                    s.nama_satuan,
                    MAX(d.harga_satuan) AS harga_satuan,
                    SUM(d.jumlah) AS jumlah_pesan,
                    COALESCE(dp_agg.sudah_diterima, 0) AS sudah_diterima,
                    (SUM(d.jumlah) - COALESCE(dp_agg.sudah_diterima, 0)) AS sisa
             FROM detail_pengadaan d
             JOIN barang b ON b.idbarang = d.idbarang
             JOIN satuan s ON s.idsatuan = b.idsatuan
             LEFT JOIN (
                 SELECT pr.idpengadaan, dp.barang_idbarang, SUM(dp.jumlah_terima) AS sudah_diterima
                 FROM detail_penerimaan dp
                 JOIN penerimaan pr ON pr.idpenerimaan = dp.idpenerimaan
                 GROUP BY pr.idpengadaan, dp.barang_idbarang
             ) dp_agg ON dp_agg.idpengadaan = d.idpengadaan AND dp_agg.barang_idbarang = d.idbarang
             WHERE d.idpengadaan = ?
             GROUP BY d.idbarang, b.nama, s.nama_satuan, dp_agg.sudah_diterima
             ORDER BY MIN(d.iddetail_pengadaan)",
            [$idpengadaan]
        );
    }

    /**
     * Helper untuk redirect kembali ke halaman penerimaan (beserta idpengadaan jika ada) dengan pesan error.
     */
    private function gagalPesan(string $pesan, ?int $idpengadaan = null)
    {
        $params = $idpengadaan ? ['idpengadaan' => $idpengadaan] : [];
        return redirect()->route('penerimaan.index', $params)
            ->with('tipe', 'err')
            ->with('pesan', 'Gagal: ' . $pesan);
    }
}
