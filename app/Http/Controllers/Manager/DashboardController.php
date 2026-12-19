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
            'stokHabis',
            'penjualanTerbaru'
        ));
    }
}
