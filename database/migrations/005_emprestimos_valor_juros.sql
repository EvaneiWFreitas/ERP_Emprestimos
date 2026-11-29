SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'emprestimos' AND COLUMN_NAME = 'valor_juros');
SET @sql = IF(@col = 0, 'ALTER TABLE emprestimos ADD COLUMN valor_juros DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER valor_parcela', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE emprestimos e
SET valor_juros = COALESCE((SELECT SUM(valor_juros) FROM parcelas WHERE emprestimo_id = e.id), 0);
