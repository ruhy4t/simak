-- Riwayat perbaikan dan perubahan item usulan mutasi.
-- Target: MySQL 8+ / TiDB.
-- Aman diimpor berulang kali.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `mutation_revision_histories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `mutation_type` VARCHAR(20) NOT NULL,
    `mutation_id` VARCHAR(50) NOT NULL,
    `revision_number` INT UNSIGNED NOT NULL,
    `previous_status` VARCHAR(50) NULL,
    `previous_request` TEXT NULL,
    `submitted_by` VARCHAR(50) NOT NULL,
    `changes` JSON NOT NULL,
    `submitted_at` TIMESTAMP NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_mutation_revision` (`mutation_type`, `mutation_id`, `revision_number`),
    KEY `idx_mutation_revision_history` (`mutation_type`, `mutation_id`, `submitted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tandai migration sebagai sudah dijalankan agar Artisan tidak membuat
-- tabel yang sama saat `php artisan migrate --force` dijalankan.
SET @mutation_revision_batch = (
    SELECT COALESCE(MAX(`batch`), 0) + 1
    FROM `migrations`
);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_11_000000_create_mutation_revision_histories_table', @mutation_revision_batch
WHERE NOT EXISTS (
    SELECT 1
    FROM `migrations`
    WHERE `migration` = '2026_12_11_000000_create_mutation_revision_histories_table'
);
