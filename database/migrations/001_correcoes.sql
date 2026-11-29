-- Migração de correções e consistência (executar em instalações já existentes).
-- Seguro para reexecução: cada DDL é condicionado à existência da coluna/índice.

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encargos' AND COLUMN_NAME = 'pagamento_id');
SET @sql = IF(@col = 0, 'ALTER TABLE encargos ADD COLUMN pagamento_id INT NULL AFTER parcela_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encargos' AND COLUMN_NAME = 'cobranca_id');
SET @sql = IF(@col = 0, 'ALTER TABLE encargos ADD COLUMN cobranca_id INT NULL AFTER pagamento_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encargos' AND COLUMN_NAME = 'estornado');
SET @sql = IF(@col = 0, 'ALTER TABLE encargos ADD COLUMN estornado TINYINT(1) NOT NULL DEFAULT 0 AFTER usuario_id', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encargos' AND INDEX_NAME = 'uq_encargo_pagamento_tipo');
SET @sql = IF(@idx = 0, 'ALTER TABLE encargos ADD UNIQUE KEY uq_encargo_pagamento_tipo (pagamento_id, tipo)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx = (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encargos' AND INDEX_NAME = 'uq_encargo_cobranca_tipo');
SET @sql = IF(@idx = 0, 'ALTER TABLE encargos ADD UNIQUE KEY uq_encargo_cobranca_tipo (cobranca_id, tipo)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encargos' AND CONSTRAINT_NAME = 'fk_encargo_pagamento');
SET @sql = IF(@fk = 0, 'ALTER TABLE encargos ADD CONSTRAINT fk_encargo_pagamento FOREIGN KEY (pagamento_id) REFERENCES pagamentos(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encargos' AND CONSTRAINT_NAME = 'fk_encargo_cobranca');
SET @sql = IF(@fk = 0, 'ALTER TABLE encargos ADD CONSTRAINT fk_encargo_cobranca FOREIGN KEY (cobranca_id) REFERENCES cobrancas(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO permissoes (modulo, acao, descricao) VALUES
 ('renegociacoes','ver','Visualizar renegociações'),
 ('renegociacoes','criar','Registrar renegociações'),
 ('renegociacoes','editar','Editar e reprovar renegociações'),
 ('renegociacoes','aprovar','Aprovar renegociações');

INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 2, id FROM permissoes WHERE modulo = 'renegociacoes';
INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 4, id FROM permissoes WHERE modulo = 'renegociacoes' AND acao IN ('ver','aprovar');
INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 6, id FROM permissoes WHERE modulo = 'renegociacoes' AND acao IN ('ver','criar','editar');

SET @tipo = (SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'licencas' AND COLUMN_NAME = 'status');
SET @sql = IF(@tipo IS NULL OR LOCATE('PENDENTE', @tipo) = 0,
    'ALTER TABLE licencas MODIFY COLUMN status ENUM(''PENDENTE'',''ATIVA'',''SUSPENSA'',''EXPIRADA'') NOT NULL DEFAULT ''PENDENTE''',
    'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO configuracoes (chave, valor, grupo, descricao) VALUES
 ('limite_desconto_percentual','10','financeiro','Limite máximo de desconto por parcela (%)'),
 ('teto_juros_contratados_mensal_percentual','0','financeiro','Teto parametrizado de juros contratuais; 0 = sem teto automático, exige enquadramento jurídico');
