<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Dashboard petugas gudang
    public function index()
    {
        // Pengadaan yang belum disetujui
        $pengadaanPending = DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM pengadaan
             WHERE status = 'P'"
        );

        // Penerimaan yang belum selesai
        $penerimaanPending = DB::selectOne(
            "SELECT COUNT(*) AS total
             FROM penerimaan
             WHERE status = 'P'"
        );

        // Barang aktif yang stoknya habis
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

        // Riwayat penerimaan terbaru
        $penerimaanTerbaru = DB::select(
            'SELECT
                p.idpenerimaan,
                p.created_at,
                p.status,
                v.nama_vendor,
                COALESCE((
                    SELECT SUM(dp.sub_total_terima)
                    FROM detail_penerimaan dp
                    WHERE dp.penerimaan_idpenerimaan = p.idpenerimaan
                ), 0) AS total_nilai
             FROM penerimaan p
             JOIN pengadaan pg
                ON p.pengadaan_idpengadaan = pg.idpengadaan
             JOIN vendor v
                ON pg.vendor_idvendor = v.idvendor
             ORDER BY p.idpenerimaan DESC
             LIMIT 5'
        );

        return view('gudang.dashboard', compact(
            'pengadaanPending',
            'penerimaanPending',
            'stokHabis',
            'penerimaanTerbaru'
        ));
    }
}
