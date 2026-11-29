INSERT INTO configuracoes (chave, valor, grupo, descricao, updated_at)
SELECT 'site_secao_contratacao', '1', 'site', 'Exibir contratação online', NOW()
WHERE NOT EXISTS (SELECT 1 FROM configuracoes WHERE chave = 'site_secao_contratacao');
