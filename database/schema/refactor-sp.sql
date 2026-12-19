-- ============================================================
-- REDSTOCK - STORED PROCEDURE & FUNCTION (DML-ONLY)
-- ============================================================
-- Aturan:
-- - SP hanya berisi DML (UPDATE/INSERT/DELETE) + SELECT hasil bila perlu.
-- - Tanpa DECLARE/IF/SIGNAL/OUT/variabel prosedural.
-- - Kalkulasi angka di function.
-- - Validasi bisnis di controller (transaksi + FOR UPDATE + cek status).
-- - Idempoten lewat WHERE status = 'P'.
-- ============================================================

DROP PROCEDURE IF EXISTS sp_selesai_pengadaan;
DROP PROCEDURE IF EXISTS sp_selesai_penerimaan;
DROP PROCEDURE IF EXISTS sp_selesai_penjualan;
DROP PROCEDURE IF EXISTS sp_proses_retur;
DROP PROCEDURE IF EXISTS sp_aktifkan_margin;
DROP FUNCTION IF EXISTS fn_hitung_harga_jual;
DROP FUNCTION IF EXISTS fn_hitung_ppn;

DELIMITER $$

CREATE FUNCTION fn_hitung_ppn(p_subtotal DECIMAL(15,2))
RETURNS INT
DETERMINISTIC
NO SQL
BEGIN
    RETURN ROUND(p_subtotal * 0.11);
END$$

CREATE FUNCTION fn_hitung_harga_jual(p_harga INT, p_persen DECIMAL(5,2))
RETURNS INT
DETERMINISTIC
NO SQL
BEGIN
    RETURN ROUND(p_harga + (p_harga * p_persen / 100), 0);
END$$

CREATE PROCEDURE sp_aktifkan_margin(
    IN p_idmargin_penjualan INT,
    IN p_iduser INT
)
BEGIN
    UPDATE margin_penjualan
    SET status = 0,
        updated_at = NOW()
    WHERE status = 1
      AND EXISTS (
          SELECT 1
          FROM (SELECT idmargin_penjualan FROM margin_penjualan WHERE idmargin_penjualan = p_idmargin_penjualan) AS target
      );

    UPDATE margin_penjualan
    SET status = 1,
        user_iduser = p_iduser,
        updated_at = NOW()
    WHERE idmargin_penjualan = p_idmargin_penjualan;
END$$

CREATE PROCEDURE sp_selesai_pengadaan(IN p_idpengadaan INT)
BEGIN
    UPDATE detail_pengadaan
    SET sub_total = harga_satuan * jumlah
    WHERE pengadaan_idpengadaan = p_idpengadaan;

    UPDATE pengadaan
    SET subtotal_nilai = (
            SELECT COALESCE(SUM(sub_total), 0)
            FROM detail_pengadaan
            WHERE pengadaan_idpengadaan = p_idpengadaan
        ),
        total_nilai = (
            SELECT COALESCE(SUM(sub_total), 0)
            FROM detail_pengadaan
            WHERE pengadaan_idpengadaan = p_idpengadaan
        ) + COALESCE(ppn, 0),
        status = 'S'
    WHERE idpengadaan = p_idpengadaan
      AND status = 'P';
END$$

CREATE PROCEDURE sp_selesai_penerimaan(IN p_idpenerimaan INT)
BEGIN
    UPDATE detail_penerimaan
    SET sub_total_terima = harga_satuan_terima * jumlah_terima
    WHERE penerimaan_idpenerimaan = p_idpenerimaan;

    UPDATE penerimaan
    SET status = 'S'
    WHERE idpenerimaan = p_idpenerimaan
      AND status = 'P';
END$$

CREATE PROCEDURE sp_selesai_penjualan(IN p_idpenjualan INT)
BEGIN
    UPDATE detail_penjualan
    SET subtotal = harga_satuan * jumlah
    WHERE penjualan_idpenjualan = p_idpenjualan;

    UPDATE penjualan
    SET subtotal_nilai = (
            SELECT COALESCE(SUM(subtotal), 0)
            FROM detail_penjualan
            WHERE penjualan_idpenjualan = p_idpenjualan
        ),
        ppn = fn_hitung_ppn((
            SELECT COALESCE(SUM(subtotal), 0)
            FROM detail_penjualan
            WHERE penjualan_idpenjualan = p_idpenjualan
        )),
        total_nilai = (
            SELECT COALESCE(SUM(subtotal), 0)
            FROM detail_penjualan
            WHERE penjualan_idpenjualan = p_idpenjualan
        ) + fn_hitung_ppn((
            SELECT COALESCE(SUM(subtotal), 0)
            FROM detail_penjualan
            WHERE penjualan_idpenjualan = p_idpenjualan
        )),
        status = 'S'
    WHERE idpenjualan = p_idpenjualan
      AND status = 'P';
END$$

CREATE PROCEDURE sp_proses_retur(IN p_idretur INT)
BEGIN
    UPDATE detail_retur
    SET alasan = COALESCE(NULLIF(TRIM(alasan), ''), 'Tanpa alasan')
    WHERE retur_idretur = p_idretur;

    UPDATE retur
    SET status = 'S'
    WHERE idretur = p_idretur
      AND status = 'P';
END$$

DELIMITER ;