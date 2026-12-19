<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengadaanController extends Controller
{
    // Menampilkan data pengadaan
    public function dataPengadaan()
    {
        $pengadaan = DB::select(
            "SELECT
                p.idpengadaan,
                p.created_at,
                p.status,
                p.subtotal_nilai,
                p.ppn,
                p.total_nilai,
                v.nama_vendor,
                u.username,
                COALESCE((
                    SELECT SUM(dp.jumlah)
                    FROM detail_pengadaan dp
                    WHERE dp.pengadaan_idpengadaan = p.idpengadaan
                ), 0) AS total_pesan,
                COALESCE((
                    SELECT SUM(dpt.jumlah_terima)
                    FROM detail_penerimaan dpt
                    JOIN penerimaan pt
                        ON pt.idpenerimaan = dpt.penerimaan_idpenerimaan
                    WHERE pt.pengadaan_idpengadaan = p.idpengadaan
                      AND pt.status = 'S'
                ), 0) AS total_terima,
                (
                    SELECT COUNT(*)
                    FROM detail_pengadaan dp
                    WHERE dp.pengadaan_idpengadaan = p.idpengadaan
                      AND dp.jumlah > COALESCE((
                          SELECT SUM(dpt.jumlah_terima)
                          FROM detail_penerimaan dpt
                          JOIN penerimaan pt
                              ON pt.idpenerimaan = dpt.penerimaan_idpenerimaan
                          WHERE pt.pengadaan_idpengadaan = dp.pengadaan_idpengadaan
                            AND pt.status = 'S'
                            AND dpt.barang_idbarang = dp.barang_idbarang
                      ), 0)
                ) AS baris_belum_lengkap
             FROM pengadaan p
             JOIN vendor v
                ON p.vendor_idvendor = v.idvendor
             JOIN `user` u
                ON p.user_iduser = u.iduser
             ORDER BY p.idpengadaan DESC"
        );

        return view('admin.pengadaan.index', [
            'pengadaan' => $pengadaan,
        ]);
    }

    // Form tambah pengadaan
    public function createPengadaan()
    {
        $vendors = DB::select(
            "SELECT idvendor, nama_vendor
             FROM vendor
             WHERE status = 'A'
             ORDER BY nama_vendor ASC"
        );

        $barang = DB::select(
            'SELECT idbarang, nama, harga
             FROM barang
             WHERE status = 1
             ORDER BY nama ASC'
        );

        return view('admin.pengadaan.create', [
            'vendors' => $vendors,
            'barang' => $barang,
        ]);
    }

    // Menyimpan pengadaan
    public function storePengadaan(Request $request)
    {
        $validated = $request->validate([
            'vendor_idvendor' => 'required|integer',
            'barang_idbarang' => 'required|array|min:1',
            'barang_idbarang.*' => 'required|integer|distinct',
            'jumlah' => 'required|array',
            'jumlah.*' => 'required|integer|min:1',
            'harga' => 'required|array',
            'harga.*' => 'required|integer|min:1',
        ]);

        $vendor = DB::selectOne(
            "SELECT idvendor
             FROM vendor
             WHERE idvendor = ?
             AND status = 'A'
             LIMIT 1",
            [$validated['vendor_idvendor']]
        );

        if (! $vendor) {
            throw ValidationException::withMessages([
                'vendor_idvendor' => 'Vendor tidak valid atau sudah tidak aktif.',
            ]);
        }

        $items = [];
        $subtotal = 0;

        // Validasi barang dan hitung subtotal
        foreach ($validated['barang_idbarang'] as $idbarang) {
            $jumlah = (int) ($validated['jumlah'][$idbarang] ?? 0);

            if ($jumlah <= 0) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah barang harus lebih dari nol.',
                ]);
            }

            $hargaInput = (int) ($validated['harga'][$idbarang] ?? 0);

            if ($hargaInput <= 0) {
                throw ValidationException::withMessages([
                    'harga' => 'Harga satuan barang harus lebih dari nol.',
                ]);
            }

            $barang = DB::selectOne(
                'SELECT idbarang, harga
                 FROM barang
                 WHERE idbarang = ?
                 AND status = 1
                 LIMIT 1',
                [$idbarang]
            );

            if (! $barang) {
                throw ValidationException::withMessages([
                    'barang_idbarang' => 'Salah satu barang tidak valid atau sudah tidak aktif.',
                ]);
            }

            $items[] = [
                'idbarang' => (int) $barang->idbarang,
                'harga_lama' => (int) $barang->harga,
                'harga' => $hargaInput,
                'jumlah' => $jumlah,
                'sub_total' => $hargaInput * $jumlah,
            ];

            $subtotal += $hargaInput * $jumlah;
        }

        DB::beginTransaction();

        try {
            // Simpan header pengadaan
            DB::insert(
                'INSERT INTO pengadaan
                (
                    created_at,
                    user_iduser,
                    status,
                    vendor_idvendor,
                    subtotal_nilai,
                    ppn,
                    total_nilai
                )
                VALUES (NOW(), ?, ?, ?, ?, 0, ?)',
                [
                    session('iduser'),
                    'P',
                    $validated['vendor_idvendor'],
                    $subtotal,
                    $subtotal,
                ]
            );

            $idpengadaan = DB::getPdo()->lastInsertId();

            // Simpan detail pengadaan
            foreach ($items as $item) {
                DB::insert(
                    'INSERT INTO detail_pengadaan
                    (
                        harga_satuan,
                        jumlah,
                        sub_total,
                        barang_idbarang,
                        pengadaan_idpengadaan
                    )
                    VALUES (?, ?, ?, ?, ?)',
                    [
                        $item['harga'],
                        $item['jumlah'],
                        $item['sub_total'],
                        $item['idbarang'],
                        $idpengadaan,
                    ]
                );

            }
            DB::commit();

            return redirect()
                ->route('admin.dashboard.pengadaan')
                ->with('success', 'Pengadaan berhasil ditambahkan.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan pengadaan: '.$e->getMessage());
        }
    }

    // Menyetujui pengadaan melalui prosedur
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
            // Kunci baris pengadaan agar approval tidak diproses ganda.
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
                ->route('admin.pengadaan.detail', $idpengadaan)
                ->with('success', 'Pengadaan berhasil disetujui.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with(
                'error',
                'Gagal menyetujui pengadaan: '.$e->getMessage()
            );
        }
    }

    // Menampilkan detail pengadaan
    public function detailPengadaan($id)
    {
        $pengadaan = DB::selectOne(
            'SELECT
                p.idpengadaan,
                p.created_at,
                p.status,
                p.subtotal_nilai,
                p.ppn,
                p.total_nilai,
                v.nama_vendor,
                u.username
             FROM pengadaan p
             JOIN vendor v
                ON p.vendor_idvendor = v.idvendor
             JOIN `user` u
                ON p.user_iduser = u.iduser
             WHERE p.idpengadaan = ?
             LIMIT 1',
            [$id]
        );

        if (! $pengadaan) {
            abort(404, 'Data pengadaan tidak ditemukan.');
        }

        $detail = DB::select(
            "SELECT
                dp.iddetail_pengadaan,
                dp.harga_satuan,
                dp.jumlah,
                dp.sub_total,
                dp.barang_idbarang,
                b.nama,
                COALESCE((
                    SELECT SUM(dpt.jumlah_terima)
                    FROM detail_penerimaan dpt
                    JOIN penerimaan pt
                        ON pt.idpenerimaan = dpt.penerimaan_idpenerimaan
                    WHERE pt.pengadaan_idpengadaan = dp.pengadaan_idpengadaan
                      AND pt.status = 'S'
                      AND dpt.barang_idbarang = dp.barang_idbarang
                ), 0) AS jumlah_terima
             FROM detail_pengadaan dp
             JOIN barang b
                ON dp.barang_idbarang = b.idbarang
             WHERE dp.pengadaan_idpengadaan = ?
             ORDER BY dp.iddetail_pengadaan ASC",
            [$id]
        );

        $totalPesan = 0;
        $totalTerima = 0;

        foreach ($detail as $item) {
            $totalPesan += (int) $item->jumlah;
            $totalTerima += (int) $item->jumlah_terima;
        }

        $pengadaan->total_pesan = $totalPesan;
        $pengadaan->total_terima = $totalTerima;
        $pengadaan->baris_belum_lengkap = count(array_filter(
            $detail,
            static fn ($item) => (int) $item->jumlah_terima < (int) $item->jumlah
        ));

        return view('admin.pengadaan.detail', [
            'pengadaan' => $pengadaan,
            'detail' => $detail,
        ]);
    }
}
