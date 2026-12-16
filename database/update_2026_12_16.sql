-- Update database 16 Desember 2026 (MySQL / MariaDB).
-- Pilih database aplikasi di phpMyAdmin sebelum mengimpor file ini.
-- Untuk hosting yang sudah menerapkan seluruh migrasi hingga 13 Desember 2026.
-- Cadangkan database terlebih dahulu. Jangan lanjutkan jika muncul error.
-- Index diperiksa terlebih dahulu agar file dapat dijalankan ulang.

-- 1. Bidang tidak lagi wajib memiliki Lahan. Relasi dan data lama dipertahankan.
ALTER TABLE `plots`
    MODIFY COLUMN `estate_id` BIGINT UNSIGNED NULL;

-- 2. Beberapa nota boleh dicatat untuk bidang dan tanggal yang sama.
-- Buat index biasa dahulu karena index lama juga menopang foreign key plot_id.
SET @sales_update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'harvests'
          AND index_name = 'harvests_plot_id_harvested_on_index'
    ),
    'SELECT ''Index panen sudah tersedia'' AS info',
    'ALTER TABLE `harvests` ADD INDEX `harvests_plot_id_harvested_on_index` (`plot_id`, `harvested_on`)'
);
PREPARE sales_update_statement FROM @sales_update_sql;
EXECUTE sales_update_statement;
DEALLOCATE PREPARE sales_update_statement;

SET @sales_update_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'harvests'
          AND index_name = 'harvests_plot_id_harvested_on_unique'
    ),
    'ALTER TABLE `harvests` DROP INDEX `harvests_plot_id_harvested_on_unique`',
    'SELECT ''Batas satu panen per bidang dan tanggal sudah dihapus'' AS info'
);
PREPARE sales_update_statement FROM @sales_update_sql;
EXECUTE sales_update_statement;
DEALLOCATE PREPARE sales_update_statement;

-- 3. Pembeli dapat ditambah tanpa memilih jenis PKS / Agen.
ALTER TABLE `buyers`
    MODIFY COLUMN `type` VARCHAR(20) NULL;

-- 4. Tandai ketiga migrasi selesai hanya setelah seluruh ALTER di atas berhasil.
-- Migrasi yang sudah terdaftar tidak ditambahkan lagi.
SET @sales_update_batch = (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_16_083115_make_estate_optional_on_plots', @sales_update_batch
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations`
    WHERE `migration` = '2026_12_16_083115_make_estate_optional_on_plots'
);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_16_085241_allow_multiple_harvest_sales_per_plot_date', @sales_update_batch
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations`
    WHERE `migration` = '2026_12_16_085241_allow_multiple_harvest_sales_per_plot_date'
);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_16_095635_make_buyer_type_optional', @sales_update_batch
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations`
    WHERE `migration` = '2026_12_16_095635_make_buyer_type_optional'
);

-- Pemeriksaan hasil: estate_id dan type harus Nullable YES.
SELECT table_name, column_name, column_type, is_nullable
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND ((table_name = 'plots' AND column_name = 'estate_id')
    OR (table_name = 'buyers' AND column_name = 'type'));

-- Harus ada index biasa, tanpa index unique lama pada plot_id + harvested_on.
SHOW INDEX FROM `harvests`;

SELECT `migration`, `batch` FROM `migrations`
WHERE `migration` IN (
    '2026_12_16_083115_make_estate_optional_on_plots',
    '2026_12_16_085241_allow_multiple_harvest_sales_per_plot_date',
    '2026_12_16_095635_make_buyer_type_optional'
)
ORDER BY `migration`;
