<?php

namespace App\Http\Controllers\Penjualan;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Dashboard staff penjualan
    public function index()
    {
        $iduser = (int) session('iduser');

        // Total transaksi hari ini (seluruh kasir)
        $hariIni = DB::selectOne(
            'SELECT
                COUNT(*) AS jumlah_transaksi,
                COALESCE(SUM(total_nilai), 0) AS total
             FROM penjualan
             WHERE DATE(created_at) = CURDATE()'
        );

        // Transaksi milik pengguna ini
        $milikSaya = DB::selectOne(
            'SELECT COUNT(*) AS total
             FROM penjualan
             WHERE user_iduser = ?',
            [$iduser]
        );

        // Margin aktif
        $marginAktif = DB::selectOne(
            'SELECT idmargin_penjualan, persen
             FROM margin_penjualan
             WHERE status = 1
             LIMIT 1'
        );

        // Barang siap jual (aktif dan stok > 0)
        $siapJual = DB::selectOne(
            'SELECT COUNT(*) AS total
             FROM barang b
             WHERE b.status = 1
               AND COALESCE((
                   SELECT SUM(COALESCE(ks.masuk, 0) - COALESCE(ks.keluar, 0))
                   FROM kartu_stok ks
                   WHERE ks.barang_idbarang = b.idbarang
               ), 0) > 0'
        );

        // Riwayat transaksi terbaru
        $transaksiTerbaru = DB::select(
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

        return view('penjualan.dashboard', compact(
            'hariIni',
            'milikSaya',
            'marginAktif',
            'siapJual',
            'transaksiTerbaru'
        ));
    }
}
