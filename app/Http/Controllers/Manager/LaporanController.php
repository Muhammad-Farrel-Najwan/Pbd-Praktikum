<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    // Laporan penjualan
    public function penjualan(Request $request)
    {
        $dari = $request->query('dari') ?: null;
        $sampai = $request->query('sampai') ?: null;

        $where = [];
        $bindings = [];

        if ($dari) {
            $where[] = 'DATE(p.created_at) >= ?';
            $bindings[] = $dari;
        }

        if ($sampai) {
            $where[] = 'DATE(p.created_at) <= ?';
            $bindings[] = $sampai;
        }

        $kondisi = $where ? 'WHERE '.implode(' AND ', $where) : '';

        $ringkasan = DB::selectOne(
            "SELECT
                COUNT(*) AS jumlah_transaksi,
                COALESCE(SUM(p.subtotal_nilai), 0) AS subtotal,
                COALESCE(SUM(p.ppn), 0) AS ppn,
                COALESCE(SUM(p.total_nilai), 0) AS total
             FROM penjualan p
             {$kondisi}",
            $bindings
        );

        $penjualan = DB::select(
            "SELECT
                p.idpenjualan,
                p.created_at,
                p.subtotal_nilai,
                p.ppn,
                p.total_nilai,
                p.status,
                u.username AS kasir
             FROM penjualan p
             JOIN `user` u
                ON p.user_iduser = u.iduser
             {$kondisi}
             ORDER BY p.created_at DESC",
            $bindings
        );

        // Barang terjual terbanyak
        $terlaris = DB::select(
            "SELECT
                b.nama,
                SUM(dp.jumlah) AS total_jumlah,
                SUM(dp.subtotal) AS total_nilai
             FROM detail_penjualan dp
             JOIN barang b
                ON dp.barang_idbarang = b.idbarang
             JOIN penjualan p
                ON dp.penjualan_idpenjualan = p.idpenjualan
             {$kondisi}
             GROUP BY b.idbarang, b.nama
             ORDER BY total_jumlah DESC
             LIMIT 10",
            $bindings
        );

        return view('manager.penjualan', compact(
            'ringkasan',
            'penjualan',
            'terlaris',
            'dari',
            'sampai'
        ));
    }

    // Laporan stok
    public function stok()
    {
        $stok = DB::select(
            'SELECT
                b.idbarang,
                b.nama,
                b.status,
                b.harga,
                s.nama_satuan,
                COALESCE((
                    SELECT SUM(COALESCE(ks.masuk, 0) - COALESCE(ks.keluar, 0))
                    FROM kartu_stok ks
                    WHERE ks.barang_idbarang = b.idbarang
                ), 0) AS stok
             FROM barang b
             JOIN satuan s
                ON b.satuan_idsatuan = s.idsatuan
             ORDER BY stok ASC, b.nama ASC'
        );

        $ringkasan = DB::selectOne(
            'SELECT
                COUNT(*) AS jumlah_barang,
                COALESCE(SUM(nilai), 0) AS total_nilai
             FROM (
                SELECT
                    b.idbarang,
                    b.harga * COALESCE((
                        SELECT SUM(COALESCE(ks.masuk, 0) - COALESCE(ks.keluar, 0))
                        FROM kartu_stok ks
                        WHERE ks.barang_idbarang = b.idbarang
                    ), 0) AS nilai
                FROM barang b
                WHERE b.status = 1
             ) AS persediaan'
        );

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

        return view('manager.stok', compact('stok', 'ringkasan', 'stokHabis'));
    }

    // Approval pengadaan
    public function pengadaan()
    {
        $pengadaan = DB::select(
            'SELECT
                p.idpengadaan,
                p.created_at,
                p.status,
                p.subtotal_nilai,
                p.ppn,
                p.total_nilai,
                v.nama_vendor,
                u.username,
                (
                    SELECT COUNT(*)
                    FROM penerimaan pr
                    WHERE pr.pengadaan_idpengadaan = p.idpengadaan
                ) AS jumlah_penerimaan
             FROM pengadaan p
             JOIN vendor v
                ON p.vendor_idvendor = v.idvendor
             JOIN `user` u
                ON p.user_iduser = u.iduser
             ORDER BY p.idpengadaan DESC'
        );

        return view('manager.pengadaan', compact('pengadaan'));
    }

    // Menyetujui pengadaan
    public function approvePengadaan($id)
    {
        $idpengadaan = (int) $id;

        $pengadaan = DB::select(
            'SELECT idpengadaan
             FROM pengadaan
             WHERE idpengadaan = ?
             LIMIT 1',
            [$idpengadaan]
        );

        if (empty($pengadaan)) {
            abort(404, 'Data pengadaan tidak ditemukan.');
        }

        DB::beginTransaction();

        try {
            $row = DB::selectOne(
                'SELECT idpengadaan, status, vendor_idvendor
                 FROM pengadaan
                 WHERE idpengadaan = ?
                 FOR UPDATE',
                [$idpengadaan]
            );

            if (! $row) {
                throw new \RuntimeException('Pengadaan tidak ditemukan.');
            }

            if ($row->status === 'S') {
                throw new \RuntimeException('Pengadaan sudah selesai diproses.');
            }

            if ($row->status !== 'P') {
                throw new \RuntimeException('Status pengadaan tidak valid.');
            }

            $vendorAktif = DB::selectOne(
                "SELECT idvendor FROM vendor WHERE idvendor = ? AND status = 'A'",
                [$row->vendor_idvendor]
            );

            if (! $vendorAktif) {
                throw new \RuntimeException('Vendor tidak valid atau sudah tidak aktif.');
            }

            $detail = DB::select(
                'SELECT dp.iddetail_pengadaan, dp.barang_idbarang, dp.harga_satuan, dp.jumlah, b.status AS status_barang
                 FROM detail_pengadaan dp
                 LEFT JOIN barang b ON b.idbarang = dp.barang_idbarang
                 WHERE dp.pengadaan_idpengadaan = ?',
                [$idpengadaan]
            );

            if (empty($detail)) {
                throw new \RuntimeException('Detail pengadaan belum tersedia.');
            }

            foreach ($detail as $item) {
                if (! $item->barang_idbarang || (int) $item->status_barang !== 1) {
                    throw new \RuntimeException('Ada barang yang tidak valid atau sudah tidak aktif.');
                }

                if ((int) $item->jumlah <= 0 || (int) $item->harga_satuan <= 0) {
                    throw new \RuntimeException('Detail pengadaan tidak valid.');
                }
            }

            DB::statement('CALL sp_selesai_pengadaan(?)', [$idpengadaan]);

            $hasil = DB::selectOne(
                'SELECT status FROM pengadaan WHERE idpengadaan = ?',
                [$idpengadaan]
            );

            if (! $hasil || $hasil->status !== 'S') {
                throw new \RuntimeException('Pengadaan gagal disetujui.');
            }

            // Harga master barang diperbarui saat pengadaan disetujui.
            foreach ($detail as $item) {
                DB::update(
                    'UPDATE barang SET harga = ? WHERE idbarang = ?',
                    [(int) $item->harga_satuan, (int) $item->barang_idbarang]
                );
            }

            DB::commit();

            return redirect()
                ->route('manager.pengadaan')
                ->with('success', 'Pengadaan berhasil disetujui.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with(
                'error',
                'Gagal menyetujui pengadaan: '.$e->getMessage()
            );
        }
    }
}
