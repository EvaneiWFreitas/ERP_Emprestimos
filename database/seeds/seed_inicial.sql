-- Dados iniciais: perfis, permissões, parâmetros, produtos e conteúdo base do site.
INSERT IGNORE INTO perfis (id, nome, descricao, nivel) VALUES
 (1,'Administrador geral','Acesso total ao sistema',100),
 (2,'Gerente','Gestão operacional e aprovação até nível 2',80),
 (3,'Analista de crédito','Análise e parecer de crédito',60),
 (4,'Financeiro','Recebimentos, caixa e conciliação',60),
 (5,'Operador','Cadastros e rotinas operacionais',40),
 (6,'Cobrador','Cobrança e negociação',40),
 (7,'Consulta','Somente leitura',10);

INSERT IGNORE INTO permissoes (modulo, acao, descricao) VALUES
 ('clientes','ver','Visualizar clientes'),('clientes','criar','Cadastrar clientes'),('clientes','editar','Editar clientes'),('clientes','excluir','Excluir clientes'),('clientes','exportar','Exportar clientes'),
 ('solicitacoes','ver','Visualizar solicitações'),('solicitacoes','criar','Criar solicitações'),('solicitacoes','editar','Editar solicitações'),('solicitacoes','excluir','Excluir solicitações'),
 ('analise','ver','Visualizar análise de crédito'),('analise','criar','Iniciar análise'),('analise','editar','Editar análise'),('analise','aprovar','Aprovar crédito'),('analise','cancelar','Cancelar análise'),
 ('emprestimos','ver','Visualizar empréstimos'),('emprestimos','criar','Criar empréstimos'),('emprestimos','editar','Editar empréstimos'),('emprestimos','excluir','Excluir empréstimos'),('emprestimos','cancelar','Cancelar empréstimos'),('emprestimos','aprovar','Aprovar empréstimos'),
 ('contratos','ver','Visualizar contratos'),('contratos','criar','Gerar contratos'),('contratos','editar','Editar contratos'),('contratos','exportar','Baixar contratos'),
 ('parcelas','ver','Visualizar parcelas'),('parcelas','editar','Editar parcelas'),('parcelas','cancelar','Cancelar parcelas'),
 ('pagamentos','ver','Visualizar pagamentos'),('pagamentos','criar','Registrar pagamentos'),('pagamentos','cancelar','Estornar pagamentos'),('pagamentos','exportar','Exportar pagamentos'),
  ('cobrancas','ver','Visualizar cobranças'),('cobrancas','criar','Registrar cobranças'),('cobrancas','editar','Editar cobranças'),
  ('renegociacoes','ver','Visualizar renegociações'),('renegociacoes','criar','Registrar renegociações'),('renegociacoes','editar','Editar e reprovar renegociações'),('renegociacoes','aprovar','Aprovar renegociações'),
 ('financeiro','ver','Visualizar financeiro'),('financeiro','criar','Lançar movimentações'),('financeiro','editar','Editar movimentações'),('financeiro','cancelar','Cancelar lançamentos'),('financeiro','exportar','Exportar financeiro'),
 ('relatorios','ver','Visualizar relatórios'),('relatorios','exportar','Exportar relatórios'),
 ('usuarios','ver','Visualizar usuários'),('usuarios','criar','Criar usuários'),('usuarios','editar','Editar usuários'),('usuarios','excluir','Excluir usuários'),
 ('configuracoes','ver','Visualizar configurações'),('configuracoes','editar','Editar configurações'),
 ('site','ver','Visualizar site'),('site','criar','Criar conteúdo do site'),('site','editar','Editar conteúdo do site'),('site','excluir','Excluir conteúdo do site'),
  ('licenciamento','ver','Visualizar licenciamento'),('licenciamento','criar','Emitir licenças'),('licenciamento','editar','Administrar licenças'),('licenciamento','excluir','Excluir licenças'),
  ('auditoria','ver','Visualizar auditoria'),('backup','criar','Criar backup'),('backup','exportar','Baixar backup'),
  ('lgpd','ver','Visualizar consentimentos LGPD'),('lgpd','exportar','Exportar dados do titular'),('lgpd','revogar','Revogar consentimento');

INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 1, id FROM permissoes;
INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 2, id FROM permissoes WHERE modulo NOT IN ('licenciamento','backup','auditoria','configuracoes');
INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 3, id FROM permissoes WHERE modulo IN ('clientes','solicitacoes','analise') AND acao IN ('ver','criar','editar');
INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 4, id FROM permissoes WHERE modulo IN ('parcelas','pagamentos','financeiro','relatorios','clientes') AND acao IN ('ver','criar','editar','exportar');
INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 5, id FROM permissoes WHERE modulo IN ('clientes','solicitacoes','parcelas','pagamentos') AND acao IN ('ver','criar','editar');
INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
 SELECT 6, id FROM permissoes WHERE modulo IN ('clientes','cobrancas','parcelas') AND acao IN ('ver','criar','editar');
 INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
  SELECT 7, id FROM permissoes WHERE acao = 'ver';
 INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
  SELECT 4, id FROM permissoes WHERE modulo = 'renegociacoes' AND acao IN ('ver','aprovar');
 INSERT IGNORE INTO perfil_permissao (perfil_id, permissao_id)
  SELECT 6, id FROM permissoes WHERE modulo = 'renegociacoes' AND acao IN ('ver','criar','editar');

INSERT IGNORE INTO configuracoes (chave, valor, grupo, descricao) VALUES
 ('empresa_razao_social','Empresa Demonstração LTDA','empresa','Razão social'),
 ('empresa_nome_fantasia','ERP Empréstimos','empresa','Nome fantasia'),
 ('empresa_cnpj','00.000.000/0001-00','empresa','CNPJ'),
 ('empresa_endereco','Informe o endereço da empresa','empresa','Endereço completo'),
 ('empresa_telefone','(00) 0000-0000','empresa','Telefone'),
 ('empresa_email','contato@exemplo.local','empresa','E-mail'),
 ('empresa_whatsapp','5500000000000','empresa','WhatsApp em formato internacional'),
 ('logo_path','','identidade','Caminho do logotipo'),
 ('favicon_path','','identidade','Caminho do ícone da aba do navegador'),
 ('cor_primaria','#0d3b66','identidade','Cor primária'),
 ('cor_secundaria','#1f7a8c','identidade','Cor secundária'),
 ('cor_acento','#e9b949','identidade','Cor de destaque'),
 ('modo_padrao','light','identidade','Modo claro ou escuro'),
 ('moeda','BRL','financeiro','Moeda'),
 ('formato_data','d/m/Y','financeiro','Formato de data'),
 ('juros_mora_mensal','0','financeiro','Juros de mora padrão mensal (%)'),
 ('multa_percentual','0','financeiro','Multa padrão (%)'),
 ('teto_encargos_mensal_percentual','1','financeiro','Teto parametrizado de encargos mensais (%)'),
  ('proporcionalidade_diaria','1','financeiro','Encargos proporcionais ao dia'),
  ('limite_desconto_percentual','10','financeiro','Limite máximo de desconto por parcela (%)'),
  ('teto_juros_contratados_mensal_percentual','0','financeiro','Teto parametrizado de juros contratuais; 0 = sem teto automático, exige enquadramento jurídico'),
 ('limite_comprometimento_renda','30','credito','Comprometimento máximo de renda (%)'),
 ('valor_maximo_sem_aprovacao','5000','credito','Valor máximo sem aprovação do gerente'),
 ('tentativas_login','5','seguranca','Tentativas antes do bloqueio'),
 ('bloqueio_minutos','15','seguranca','Minutos de bloqueio'),
 ('sessao_minutos','60','seguranca','Sessão expira após minutos'),
 ('mail_host','','notificacao','SMTP host'),
 ('mail_port','587','notificacao','SMTP porta'),
 ('mail_user','','notificacao','SMTP usuário'),
 ('mail_pass','','notificacao','SMTP senha'),
 ('mail_from','','notificacao','Remetente'),
 ('mail_from_name','ERP Empréstimos','notificacao','Nome do remetente'),
 ('site_titulo','ERP Empréstimos','site','Título do site'),
 ('site_descricao','Soluções de crédito com transparência e segurança','site','Descrição do site'),
 ('site_secao_banner','1','site','Exibir banner'),
 ('site_secao_sobre','1','site','Exibir sobre'),
 ('site_secao_produtos','1','site','Exibir produtos'),
  ('site_secao_simulador','1','site','Exibir simulador'),
  ('site_secao_contratacao','1','site','Exibir contratação online'),
  ('site_secao_vantagens','1','site','Exibir vantagens'),
 ('site_secao_como_funciona','1','site','Exibir como funciona'),
 ('site_secao_faq','1','site','Exibir FAQ'),
 ('site_secao_depoimentos','1','site','Exibir depoimentos'),
 ('site_secao_noticias','1','site','Exibir notícias'),
 ('site_secao_contato','1','site','Exibir contato'),
 ('site_texto_sobre','Somos uma empresa dedicada a oferecer crédito responsável com atendimento próximo e condições transparentes.','site','Texto institucional'),
 ('site_texto_vantagens','Análise ágil | Parcelas previsíveis | Atendimento humano | Contratos claros | Privacidade protegida','site','Vantagens (separadas por |)'),
 ('site_texto_como_funciona','1. Solicite | 2. Envie documentos | 3. Análise de crédito | 4. Assinatura do contrato | 5. Liberação','site','Etapas (separadas por |)'),
 ('aviso_legal','As condições apresentadas são meramente informativas. A contratação depende de análise de crédito, enquadramento legal e assinatura de contrato. Taxas e encargos seguem a legislação aplicável.','site','Aviso legal'),
 ('politica_privacidade','Coletamos dados pessoais somente para a finalidade de análise e gestão de crédito, com base na LGPD (Lei 13.709/2018). O titular pode solicitar acesso, correção ou exclusão pela área de atendimento.','site','Política de privacidade'),
 ('termos_uso','O uso deste site não garante aprovação de crédito. As informações fornecidas devem ser verdadeiras e poderão ser verificadas.','site','Termos de uso'),
 ('licenca_email_suporte','suporte@exemplo.local','licenciamento','E-mail de suporte da licença');

INSERT IGNORE INTO produtos_emprestimo (id, nome, codigo, tipo_cliente, modalidade, metodo, taxa_mensal, taxa_anual, prazo_min, prazo_max, valor_min, valor_max, juros_mora_mensal, multa_percentual, exige_garantia, ativo, site_ativo, descricao_site, requisitos_site, ordem_site, limite_legal_validado, observacoes_juridicas) VALUES
 (1,'Empréstimo pessoal','PESSOAL','PF','PESSOAL','PRICE',0,0,1,36,100,20000,0,0,0,1,1,'Crédito pessoal com parcelas previsíveis e análise responsável.','Documento de identificação, comprovante de renda e comprovante de residência.',1,0,'Taxa zero até revisão jurídica e enquadramento da operação.'),
 (2,'Empréstimo empresarial','EMPRESARIAL','PJ','EMPRESARIAL','PRICE',0,0,1,36,1000,100000,0,0,1,1,1,'Capital de giro para pequenas e médias empresas.','CNPJ, contrato social, faturamento e documentos dos representantes.',2,0,'Taxa zero até revisão jurídica e enquadramento da operação.'),
 (3,'Crédito com amortização SAC','SAC','AMBOS','AMORTIZACAO','SAC',0,0,1,48,500,50000,0,0,0,1,1,'Parcelas decrescentes com amortização constante.','Documentação cadastral e comprovação de capacidade de pagamento.',3,0,'Taxa zero até revisão jurídica e enquadramento da operação.');

INSERT IGNORE INTO paginas_site (slug, titulo, conteudo, ativo, no_menu, ordem, meta_title, meta_description) VALUES
 ('sobre','Sobre a empresa','<p>Conteúdo institucional configurável pelo painel administrativo.</p>',1,0,1,'Sobre nós','Conheça a empresa'),
 ('como-funciona','Como funciona','<p>Explique aqui o processo de contratação.</p>',1,0,2,'Como funciona','Etapas da contratação'),
 ('privacidade','Política de privacidade','<p>Política de privacidade configurável pelo administrador.</p>',1,0,90,'Privacidade','Política de privacidade'),
 ('termos','Termos de uso','<p>Termos de uso configuráveis pelo administrador.</p>',1,0,91,'Termos de uso','Termos de uso');

INSERT IGNORE INTO banners (titulo, subtitulo, imagem, link, ativo, ordem) VALUES
 ('Crédito com transparência','Simule, analise e contrate com segurança.', '', '#simulador', 1, 1),
 ('Simulação sem compromisso','Descubra o valor da parcela antes de decidir.', '', '#simulador', 1, 2),
 ('Atendimento que acompanha você','Dúvidas? Nossa equipe está pronta para ajudar.', '', '#contato', 1, 3);

INSERT IGNORE INTO menu_site (rotulo, link, ativo, ordem) VALUES
 ('Início','#home',1,1),('Serviços','#servicos',1,2),('Simulador','#simulador',1,3),('Vantagens','#vantagens',1,4),('Como funciona','#como-funciona',1,5),('Notícias','#noticias',1,6),('Contato','#contato',1,7);

INSERT IGNORE INTO perguntas_frequentes (pergunta, resposta, ativo, ordem) VALUES
 ('Quem pode solicitar?','Pessoas físicas e jurídicas que apresentem documentação e capacidade de pagamento.',1,1),
 ('Como é feita a análise?','A análise considera renda, comprometimento, histórico e documentação apresentada.',1,2),
 ('Quando recebo o dinheiro?','Após aprovação, assinatura do contrato e conferência dos dados bancários.',1,3);

INSERT IGNORE INTO modelos_contrato (id, nome, tipo_cliente, versao, conteudo, revisao_juridica, ativo) VALUES
 (1,'Contrato de empréstimo - modelo geral','AMBOS','1.0','<h2>Contrato de empréstimo nº {{numero}}</h2><p>Credor: {{empresa}} - {{empresa_cnpj}}.</p><p>Devedor: {{cliente}} - documento {{documento}}.</p><p>Valor aprovado: R$ {{valor}}.</p><p>Taxa mensal: {{taxa}}% | Taxa anual: {{taxa_anual}}%.</p><p>Quantidade de parcelas: {{parcelas}} | Valor da parcela: R$ {{parcela}}.</p><p>Vencimento da primeira parcela: {{primeiro_vencimento}}.</p><p>As partes concordam com as condições acima e com os encargos de mora parametrizados, respeitados os limites legais aplicáveis.</p>',1,1);
