INSERT IGNORE INTO permissoes (modulo, acao, descricao) VALUES ('emprestimos', 'excluir', 'Excluir empréstimos');
INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 1, id FROM permissoes WHERE modulo = 'emprestimos' AND acao = 'excluir';
