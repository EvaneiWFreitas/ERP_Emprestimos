INSERT IGNORE INTO permissoes (modulo, acao, descricao) VALUES
('licenciamento', 'criar', 'Emitir licenças'),
('licenciamento', 'excluir', 'Excluir licenças');

INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
SELECT 1, id FROM permissoes WHERE modulo = 'licenciamento' AND acao IN ('criar', 'excluir');
