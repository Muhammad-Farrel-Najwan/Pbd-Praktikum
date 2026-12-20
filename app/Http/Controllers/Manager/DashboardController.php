<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Dashboard manager
    public function index()
    {
        // Ringkasan penjualan hari ini
        $hariIni = DB::selectOne(
            'SELECT
                COUNT(*) AS jumlah_transaksi,
                COALESCE(SUM(total_nilai), 0) AS total
             FROM penjualan
             WHERE DATE(created_at) = CURDATE()'
        );

        // Ringkasan penjualan bulan berjalan
        $bulanIni = DB::selectOne(
            'SELECT
                COUNT(*) AS jumlah_transaksi,
                COALESCE(SUM(total_nilai), 0) AS total
             FROM penjualan
             WHERE YEAR(created_at) = YEAR(CURDATE())
               AND MONTH(created_at) = MONTH(CURDATE())'
        );

        // Nilai persediaan aktif
        $persediaan = DB::selectOne(
            'SELECT COALESCE(SUM(nilai), 0) AS total
             FROM (
                SELECT
                    b.harga * COALESCE((
                        SELECT SUM(COALESCE(ks.masuk, 0) - COALESCE(ks.keluar, 0))
                        FROM kartu_stok ks
                        WHERE ks.barang_idbarang = b.idbarang
                    ), 0) AS nilai
                FROM barang b
                WHERE b.status = 1
             ) AS p'
        );

        // Pengadaan menunggu persetujuan
        $pengadaanPending = DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM pengadaan
             WHERE status = 'P'"
        );

        $menungguApproval = $pengadaanPending;

        // Margin penjualan yang sedang aktif
        $marginAktif = DB::selectOne(
            'SELECT idmargin_penjualan, persen
             FROM margin_penjualan
             WHERE status = 1
             LIMIT 1'
        );

        // Barang stok habis
        $stokHabis = DB::selectOne(
            'SELECT COUNT(*) AS total
             FROM barang b
             WHERE b.status = 1
               AND COALESCE((
                   SELECT SUM(COALESCE(ks.masuk, 0) - COALESCE(ks.keluar, 0))
                   FROM kartu_stok ks
                   WHERE ks.barang_idbarang = b.idbarang
               ), 0) <= 0'
        );

        // Pengadaan terbaru yang menunggu approval
        $pengadaanMenunggu = DB::select(
            "SELECT
                p.idpengadaan,
                p.created_at,
                p.subtotal_nilai,
                p.total_nilai,
                v.nama_vendor,
                u.username
             FROM pengadaan p
             JOIN vendor v
                ON p.vendor_idvendor = v.idvendor
             JOIN `user` u
                ON p.user_iduser = u.iduser
             WHERE p.status = 'P'
             ORDER BY p.idpengadaan DESC
             LIMIT 5"
        );

        // Barang dengan sisa stok terbanyak
        $stokTeratas = DB::select(
            'SELECT b.nama,
                COALESCE(SUM(COALESCE(ks.masuk, 0) - COALESCE(ks.keluar, 0)), 0) AS sisa
             FROM barang b
             LEFT JOIN kartu_stok ks
                ON ks.barang_idbarang = b.idbarang
             WHERE b.status = 1
             GROUP BY b.idbarang, b.nama
             ORDER BY sisa DESC
             LIMIT 6'
        );

        // Penjualan terbaru
        $penjualanTerbaru = DB::select(
            'SELECT
                p.idpenjualan,
                p.created_at,
                p.total_nilai,
                p.status,
                u.username AS kasir
             FROM penjualan p
             JOIN `user` u
                ON p.user_iduser = u.iduser
             ORDER BY p.idpenjualan DESC
             LIMIT 5'
        );

        return view('manager.dashboard', compact(
            'hariIni',
            'bulanIni',
            'persediaan',
            'pengadaanPending',
            'menungguApproval',
            'marginAktif',
            'stokHabis',
            'pengadaanMenunggu',
            'stokTeratas',
            'penjualanTerbaru'
        ));
    }
}
