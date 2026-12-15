-- Pilih database SIMAK di HeidiSQL, lalu jalankan seluruh skrip dalam satu sesi.
SET @simak_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'mutasi_masuk'
          AND COLUMN_NAME = 'verif_surat_permohonan'
    ),
    'SELECT ''Kolom sudah tersedia'' AS hasil',
    'ALTER TABLE `mutasi_masuk` ADD COLUMN `verif_surat_permohonan` TINYINT(1) NULL DEFAULT NULL'
);
PREPARE simak_stmt FROM @simak_sql;
EXECUTE simak_stmt;
DEALLOCATE PREPARE simak_stmt;

SHOW COLUMNS FROM `mutasi_masuk` WHERE Field = 'verif_surat_permohonan';
