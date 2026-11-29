SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'analises_credito' AND COLUMN_NAME = 'taxa_mensal_adicional');
SET @sql = IF(@col = 0, 'ALTER TABLE analises_credito ADD COLUMN taxa_mensal_adicional DECIMAL(10,5) NOT NULL DEFAULT 0 AFTER prazo_aprovado', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
