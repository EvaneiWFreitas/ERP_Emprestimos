-- ERP Emprestimos - schema completo (MySQL 8 / MariaDB 10.6+)
-- Charset UTF-8, InnoDB, integridade referencial e índices de consulta.

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS configuracoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(100) NOT NULL UNIQUE,
    valor TEXT NULL,
    grupo VARCHAR(50) NOT NULL DEFAULT 'geral',
    descricao VARCHAR(255) NULL,
    updated_at DATETIME NULL,
    updated_by INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS perfis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL UNIQUE,
    descricao VARCHAR(255) NULL,
    nivel INT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    modulo VARCHAR(60) NOT NULL,
    acao VARCHAR(30) NOT NULL,
    descricao VARCHAR(255) NULL,
    UNIQUE KEY uq_modulo_acao (modulo, acao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS perfil_permissao (
    perfil_id INT NOT NULL,
    permissao_id INT NOT NULL,
    PRIMARY KEY (perfil_id, permissao_id),
    CONSTRAINT fk_pp_perfil FOREIGN KEY (perfil_id) REFERENCES perfis(id) ON DELETE CASCADE,
    CONSTRAINT fk_pp_perm FOREIGN KEY (permissao_id) REFERENCES permissoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil_id INT NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    tentativas_falha INT NOT NULL DEFAULT 0,
    bloqueado_ate DATETIME NULL,
    ultimo_acesso DATETIME NULL,
    lgpd_consentimento_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_usuario_perfil FOREIGN KEY (perfil_id) REFERENCES perfis(id) ON DELETE RESTRICT,
    KEY idx_usuario_email (email),
    KEY idx_usuario_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recuperacoes_senha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado TINYINT(1) NOT NULL DEFAULT 0,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recuperacao_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    KEY idx_recuperacao_token (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuario_permissao (
    usuario_id INT NOT NULL,
    permissao_id INT NOT NULL,
    PRIMARY KEY (usuario_id, permissao_id),
    CONSTRAINT fk_up_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_up_perm FOREIGN KEY (permissao_id) REFERENCES permissoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('PF','PJ') NOT NULL,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nome VARCHAR(180) NOT NULL,
    cpf_cnpj VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(150) NULL,
    telefone VARCHAR(30) NULL,
    whatsapp VARCHAR(30) NULL,
    cep VARCHAR(10) NULL,
    endereco VARCHAR(180) NULL,
    numero VARCHAR(20) NULL,
    complemento VARCHAR(120) NULL,
    bairro VARCHAR(100) NULL,
    cidade VARCHAR(100) NULL,
    uf CHAR(2) NULL,
    status ENUM('ativo','inativo','bloqueado') NOT NULL DEFAULT 'ativo',
    observacoes TEXT NULL,
    consentimento_lgpd TINYINT(1) NOT NULL DEFAULT 0,
    consentimento_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    created_by INT NULL,
    KEY idx_cliente_nome (nome),
    KEY idx_cliente_status (status),
    KEY idx_cliente_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clientes_pf (
    cliente_id INT NOT NULL PRIMARY KEY,
    nome_completo VARCHAR(180) NOT NULL,
    rg VARCHAR(30) NULL,
    nascimento DATE NULL,
    estado_civil VARCHAR(30) NULL,
    profissao VARCHAR(100) NULL,
    renda_mensal DECIMAL(15,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_cliente_pf FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clientes_pj (
    cliente_id INT NOT NULL PRIMARY KEY,
    razao_social VARCHAR(180) NOT NULL,
    nome_fantasia VARCHAR(180) NULL,
    inscricao_estadual VARCHAR(30) NULL,
    abertura DATE NULL,
    atividade_economica VARCHAR(150) NULL,
    faturamento_mensal DECIMAL(15,2) NOT NULL DEFAULT 0,
    representante_nome VARCHAR(150) NULL,
    representante_cpf VARCHAR(20) NULL,
    CONSTRAINT fk_cliente_pj FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS documentos_clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    tipo VARCHAR(60) NOT NULL,
    nome_original VARCHAR(255) NOT NULL,
    caminho VARCHAR(500) NOT NULL,
    mime VARCHAR(100) NOT NULL,
    tamanho INT NOT NULL,
    uploaded_by INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_doc_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    KEY idx_doc_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS produtos_emprestimo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    codigo VARCHAR(40) NOT NULL UNIQUE,
    tipo_cliente ENUM('PF','PJ','AMBOS') NOT NULL DEFAULT 'AMBOS',
    modalidade ENUM('PESSOAL','EMPRESARIAL','PARCELAS_FIXAS','AMORTIZACAO','PERSONALIZADO') NOT NULL DEFAULT 'PESSOAL',
    metodo ENUM('PRICE','SAC','SIMPLES') NOT NULL DEFAULT 'PRICE',
    taxa_mensal DECIMAL(10,5) NOT NULL DEFAULT 0,
    taxa_anual DECIMAL(10,5) NOT NULL DEFAULT 0,
    prazo_min INT NOT NULL DEFAULT 1,
    prazo_max INT NOT NULL DEFAULT 60,
    valor_min DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_max DECIMAL(15,2) NOT NULL DEFAULT 0,
    juros_mora_mensal DECIMAL(10,5) NOT NULL DEFAULT 0,
    multa_percentual DECIMAL(8,5) NOT NULL DEFAULT 0,
    carencia_max INT NOT NULL DEFAULT 0,
    exige_garantia TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    site_ativo TINYINT(1) NOT NULL DEFAULT 1,
    descricao_site TEXT NULL,
    requisitos_site TEXT NULL,
    ordem_site INT NOT NULL DEFAULT 0,
    limite_legal_validado TINYINT(1) NOT NULL DEFAULT 0,
    observacoes_juridicas TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_produto_ativo (ativo, site_ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS solicitacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    protocolo VARCHAR(30) NOT NULL UNIQUE,
    cliente_id INT NULL,
    produto_id INT NULL,
    tipo_cliente ENUM('PF','PJ') NOT NULL DEFAULT 'PF',
    nome VARCHAR(180) NOT NULL,
    cpf_cnpj VARCHAR(20) NOT NULL,
    email VARCHAR(150) NULL,
    telefone VARCHAR(30) NULL,
    valor_solicitado DECIMAL(15,2) NOT NULL,
    finalidade VARCHAR(255) NULL,
    renda_faturamento DECIMAL(15,2) NULL,
    origem ENUM('SITE','INTERNO') NOT NULL DEFAULT 'INTERNO',
    status ENUM('NOVA','EM_ANALISE','DOCUMENTOS','APROVADA','REPROVADA') NOT NULL DEFAULT 'NOVA',
    observacoes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_solicitacao_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
    CONSTRAINT fk_solicitacao_produto FOREIGN KEY (produto_id) REFERENCES produtos_emprestimo(id) ON DELETE SET NULL,
    KEY idx_solicitacao_status (status),
    KEY idx_solicitacao_protocolo (protocolo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analises_credito (
    id INT AUTO_INCREMENT PRIMARY KEY,
    solicitacao_id INT NOT NULL,
    analista_id INT NULL,
    capacidade_pagamento DECIMAL(15,2) NULL,
    comprometimento_renda DECIMAL(8,5) NULL,
    historico_operacoes TEXT NULL,
    documentacao TEXT NULL,
    risco ENUM('BAIXO','MEDIO','ALTO') NOT NULL DEFAULT 'MEDIO',
    parecer TEXT NULL,
    decisao ENUM('PENDENTE','APROVADA','REPROVADA','DOCUMENTOS') NOT NULL DEFAULT 'PENDENTE',
    justificativa TEXT NULL,
    valor_aprovado DECIMAL(15,2) NULL,
    prazo_aprovado INT NULL,
    nivel_autorizacao INT NOT NULL DEFAULT 1,
    decidido_por INT NULL,
    decidido_em DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_analise_solicitacao FOREIGN KEY (solicitacao_id) REFERENCES solicitacoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_analise_analista FOREIGN KEY (analista_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    KEY idx_analise_decisao (decisao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS emprestimos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(30) NOT NULL UNIQUE,
    cliente_id INT NOT NULL,
    solicitacao_id INT NULL,
    produto_id INT NULL,
    tipo_cliente ENUM('PF','PJ') NOT NULL,
    valor_solicitado DECIMAL(15,2) NOT NULL,
    valor_aprovado DECIMAL(15,2) NOT NULL,
    taxa_mensal DECIMAL(10,5) NOT NULL,
    taxa_anual DECIMAL(10,5) NOT NULL,
    metodo ENUM('PRICE','SAC','SIMPLES') NOT NULL,
    parcelas INT NOT NULL,
    frequencia ENUM('MENSAL','QUINZENAL','SEMANAL') NOT NULL DEFAULT 'MENSAL',
    data_liberacao DATE NOT NULL,
    primeiro_vencimento DATE NOT NULL,
    carencia_dias INT NOT NULL DEFAULT 0,
    valor_parcela DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_juros DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_a_pagar DECIMAL(15,2) NOT NULL DEFAULT 0,
    garantias TEXT NULL,
    observacoes TEXT NULL,
    status ENUM('ANALISE','APROVADO','LIBERADO','QUITADO','CANCELADO','RENEGOCIADO') NOT NULL DEFAULT 'APROVADO',
    aprovado_por INT NULL,
    aprovado_em DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_emprestimo_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_emprestimo_solicitacao FOREIGN KEY (solicitacao_id) REFERENCES solicitacoes(id) ON DELETE SET NULL,
    CONSTRAINT fk_emprestimo_produto FOREIGN KEY (produto_id) REFERENCES produtos_emprestimo(id) ON DELETE SET NULL,
    KEY idx_emprestimo_status (status),
    KEY idx_emprestimo_cliente (cliente_id),
    KEY idx_emprestimo_data (data_liberacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modelos_contrato (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    tipo_cliente ENUM('PF','PJ','AMBOS') NOT NULL DEFAULT 'AMBOS',
    conteudo LONGTEXT NOT NULL,
    versao VARCHAR(20) NOT NULL DEFAULT '1.0',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    revisao_juridica TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contratos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(30) NOT NULL UNIQUE,
    emprestimo_id INT NOT NULL,
    cliente_id INT NOT NULL,
    modelo_id INT NULL,
    conteudo_html LONGTEXT NULL,
    valor_total DECIMAL(15,2) NOT NULL,
    assinatura_cliente VARCHAR(100) NULL,
    assinatura_empresa VARCHAR(100) NULL,
    assinado_em DATETIME NULL,
    status ENUM('RASCUNHO','GERADO','ASSINADO','CANCELADO') NOT NULL DEFAULT 'GERADO',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contrato_emprestimo FOREIGN KEY (emprestimo_id) REFERENCES emprestimos(id) ON DELETE RESTRICT,
    CONSTRAINT fk_contrato_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_contrato_modelo FOREIGN KEY (modelo_id) REFERENCES modelos_contrato(id) ON DELETE SET NULL,
    KEY idx_contrato_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS aditivos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contrato_id INT NOT NULL,
    descricao TEXT NOT NULL,
    conteudo LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_aditivo_contrato FOREIGN KEY (contrato_id) REFERENCES contratos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parcelas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    emprestimo_id INT NOT NULL,
    numero INT NOT NULL,
    vencimento DATE NOT NULL,
    valor_principal DECIMAL(15,2) NOT NULL,
    valor_juros DECIMAL(15,2) NOT NULL DEFAULT 0,
    valor_parcela DECIMAL(15,2) NOT NULL,
    valor_pago DECIMAL(15,2) NOT NULL DEFAULT 0,
    desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
    juros_mora DECIMAL(15,2) NOT NULL DEFAULT 0,
    multa DECIMAL(15,2) NOT NULL DEFAULT 0,
    situacao ENUM('PENDENTE','A_VENCER','VENCIDA','PARCIAL','PAGA','RENEGOCIADA','CANCELADA') NOT NULL DEFAULT 'PENDENTE',
    pago_em DATE NULL,
    observacoes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    CONSTRAINT fk_parcela_emprestimo FOREIGN KEY (emprestimo_id) REFERENCES emprestimos(id) ON DELETE CASCADE,
    UNIQUE KEY uq_parcela_numero (emprestimo_id, numero),
    KEY idx_parcela_vencimento (vencimento),
    KEY idx_parcela_situacao (situacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(30) NOT NULL UNIQUE,
    parcela_id INT NULL,
    emprestimo_id INT NOT NULL,
    cliente_id INT NOT NULL,
    valor DECIMAL(15,2) NOT NULL,
    juros_mora DECIMAL(15,2) NOT NULL DEFAULT 0,
    multa DECIMAL(15,2) NOT NULL DEFAULT 0,
    desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
    meio_pagamento VARCHAR(40) NOT NULL DEFAULT 'PIX',
    referencia VARCHAR(120) NULL,
    data_pagamento DATE NOT NULL,
    tipo ENUM('PARCELA','ANTECIPADO','QUITACAO','ACORDO','ESTORNO') NOT NULL DEFAULT 'PARCELA',
    status ENUM('CONFIRMADO','ESTORNADO') NOT NULL DEFAULT 'CONFIRMADO',
    caixa_id INT NULL,
    usuario_id INT NULL,
    observacoes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pagamento_parcela FOREIGN KEY (parcela_id) REFERENCES parcelas(id) ON DELETE SET NULL,
    CONSTRAINT fk_pagamento_emprestimo FOREIGN KEY (emprestimo_id) REFERENCES emprestimos(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pagamento_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pagamento_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    KEY idx_pagamento_data (data_pagamento),
    KEY idx_pagamento_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estornos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pagamento_id INT NOT NULL,
    valor DECIMAL(15,2) NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_estorno_pagamento FOREIGN KEY (pagamento_id) REFERENCES pagamentos(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS encargos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parcela_id INT NOT NULL,
    pagamento_id INT NULL,
    cobranca_id INT NULL,
    tipo ENUM('JUROS_MORA','MULTA','OUTRO') NOT NULL,
    base_calculo DECIMAL(15,2) NOT NULL,
    taxa DECIMAL(10,5) NOT NULL DEFAULT 0,
    dias_atraso INT NOT NULL DEFAULT 0,
    valor DECIMAL(15,2) NOT NULL,
    memorando_calculo TEXT NULL,
    competencia DATE NOT NULL,
    usuario_id INT NULL,
    estornado TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_encargo_parcela FOREIGN KEY (parcela_id) REFERENCES parcelas(id) ON DELETE CASCADE,
    CONSTRAINT fk_encargo_pagamento FOREIGN KEY (pagamento_id) REFERENCES pagamentos(id) ON DELETE SET NULL,
    UNIQUE KEY uq_encargo_pagamento_tipo (pagamento_id, tipo),
    UNIQUE KEY uq_encargo_cobranca_tipo (cobranca_id, tipo),
    KEY idx_encargo_parcela (parcela_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS renegociacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(30) NOT NULL UNIQUE,
    cliente_id INT NOT NULL,
    emprestimo_id INT NOT NULL,
    valor_original DECIMAL(15,2) NOT NULL,
    valor_novo DECIMAL(15,2) NOT NULL,
    parcelas INT NOT NULL DEFAULT 1,
    taxa DECIMAL(10,5) NOT NULL DEFAULT 0,
    novo_vencimento DATE NULL,
    acordo TEXT NULL,
    status ENUM('PENDENTE','APROVADA','CANCELADA','QUITADA') NOT NULL DEFAULT 'PENDENTE',
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reneg_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_reneg_emprestimo FOREIGN KEY (emprestimo_id) REFERENCES emprestimos(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cobrancas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    parcela_id INT NULL,
    meio ENUM('EMAIL','WHATSAPP','INTERNO','TELEFONE') NOT NULL DEFAULT 'INTERNO',
    assunto VARCHAR(180) NULL,
    mensagem TEXT NOT NULL,
    promessa_data DATE NULL,
    status ENUM('REGISTRADA','ENVIADA','PROMETIDA','CONCLUIDA') NOT NULL DEFAULT 'REGISTRADA',
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cobranca_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT,
    CONSTRAINT fk_cobranca_parcela FOREIGN KEY (parcela_id) REFERENCES parcelas(id) ON DELETE SET NULL,
    KEY idx_cobranca_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contas_bancarias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    banco VARCHAR(80) NOT NULL,
    agencia VARCHAR(20) NULL,
    conta VARCHAR(30) NULL,
    tipo VARCHAR(30) NULL,
    saldo DECIMAL(15,2) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS caixas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    descricao VARCHAR(255) NULL,
    saldo DECIMAL(15,2) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimentacoes_financeiras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('ENTRADA','SAIDA','TRANSFERENCIA') NOT NULL,
    valor DECIMAL(15,2) NOT NULL,
    data DATE NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    categoria VARCHAR(80) NULL,
    conta_bancaria_id INT NULL,
    caixa_id INT NULL,
    conta_destino_id INT NULL,
    pagamento_id INT NULL,
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mov_conta FOREIGN KEY (conta_bancaria_id) REFERENCES contas_bancarias(id) ON DELETE SET NULL,
    CONSTRAINT fk_mov_caixa FOREIGN KEY (caixa_id) REFERENCES caixas(id) ON DELETE SET NULL,
    CONSTRAINT fk_mov_destino FOREIGN KEY (conta_destino_id) REFERENCES contas_bancarias(id) ON DELETE SET NULL,
    CONSTRAINT fk_mov_pagamento FOREIGN KEY (pagamento_id) REFERENCES pagamentos(id) ON DELETE SET NULL,
    KEY idx_mov_data (data),
    KEY idx_mov_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contas_pagar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(255) NOT NULL,
    fornecedor VARCHAR(180) NULL,
    valor DECIMAL(15,2) NOT NULL,
    vencimento DATE NOT NULL,
    status ENUM('PENDENTE','PAGO','CANCELADO') NOT NULL DEFAULT 'PENDENTE',
    categoria VARCHAR(80) NULL,
    pago_em DATE NULL,
    movimentacao_id INT NULL,
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contapagar_mov FOREIGN KEY (movimentacao_id) REFERENCES movimentacoes_financeiras(id) ON DELETE SET NULL,
    KEY idx_contapagar_vencimento (vencimento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS despesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    descricao VARCHAR(255) NOT NULL,
    valor DECIMAL(15,2) NOT NULL,
    data DATE NOT NULL,
    categoria VARCHAR(80) NULL,
    conta_bancaria_id INT NULL,
    caixa_id INT NULL,
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_despesa_conta FOREIGN KEY (conta_bancaria_id) REFERENCES contas_bancarias(id) ON DELETE SET NULL,
    CONSTRAINT fk_despesa_caixa FOREIGN KEY (caixa_id) REFERENCES caixas(id) ON DELETE SET NULL,
    KEY idx_despesa_data (data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notificacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    titulo VARCHAR(180) NOT NULL,
    mensagem TEXT NOT NULL,
    tipo VARCHAR(40) NOT NULL DEFAULT 'info',
    lida TINYINT(1) NOT NULL DEFAULT 0,
    link VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notif_usuario (usuario_id, lida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS paginas_site (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(100) NOT NULL UNIQUE,
    titulo VARCHAR(180) NOT NULL,
    conteudo LONGTEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    no_menu TINYINT(1) NOT NULL DEFAULT 0,
    ordem INT NOT NULL DEFAULT 0,
    meta_title VARCHAR(180) NULL,
    meta_description VARCHAR(300) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    subtitulo VARCHAR(255) NULL,
    imagem VARCHAR(255) NULL,
    link VARCHAR(255) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS noticias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(180) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    resumo TEXT NULL,
    conteudo LONGTEXT NULL,
    imagem VARCHAR(255) NULL,
    publicada TINYINT(1) NOT NULL DEFAULT 1,
    publicada_em DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS depoimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    cargo VARCHAR(120) NULL,
    empresa VARCHAR(120) NULL,
    texto TEXT NOT NULL,
    foto VARCHAR(255) NULL,
    autorizado TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS perguntas_frequentes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pergunta VARCHAR(255) NOT NULL,
    resposta TEXT NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS menu_site (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rotulo VARCHAR(100) NOT NULL,
    link VARCHAR(255) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contatos_site (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    telefone VARCHAR(30) NULL,
    assunto VARCHAR(180) NULL,
    mensagem TEXT NOT NULL,
    status ENUM('NOVO','EM_ATENDIMENTO','CONCLUIDO') NOT NULL DEFAULT 'NOVO',
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_contato_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS licencas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proprietario VARCHAR(180) NOT NULL,
    empresa_licenciada VARCHAR(180) NOT NULL,
    cnpj VARCHAR(20) NULL,
    chave VARCHAR(80) NOT NULL UNIQUE,
    installation_id VARCHAR(80) NOT NULL UNIQUE,
    data_ativacao DATETIME NOT NULL,
    data_vencimento DATETIME NOT NULL,
    dias_contratados INT NOT NULL,
    status ENUM('PENDENTE','ATIVA','SUSPENSA','EXPIRADA') NOT NULL DEFAULT 'PENDENTE',
    assinatura VARCHAR(512) NOT NULL,
    email_suporte VARCHAR(150) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_licenca_vencimento (data_vencimento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historico_licencas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    licenca_id INT NOT NULL,
    acao VARCHAR(80) NOT NULL,
    detalhes TEXT NULL,
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hist_licenca FOREIGN KEY (licenca_id) REFERENCES licencas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    acao VARCHAR(80) NOT NULL,
    modulo VARCHAR(80) NOT NULL,
    entidade VARCHAR(80) NULL,
    entidade_id INT NULL,
    detalhes JSON NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_usuario (usuario_id),
    KEY idx_audit_data (created_at),
    KEY idx_audit_modulo (modulo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS acessos_sensiveis (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    cliente_id INT NULL,
    acao VARCHAR(80) NOT NULL,
    finalidade VARCHAR(255) NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_acesso_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS consentimentos_lgpd (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NULL,
    titular_nome VARCHAR(180) NOT NULL,
    titular_documento VARCHAR(20) NULL,
    finalidade VARCHAR(255) NOT NULL,
    consentido TINYINT(1) NOT NULL,
    origem VARCHAR(60) NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revogado_em DATETIME NULL,
    CONSTRAINT fk_consent_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    arquivo VARCHAR(255) NOT NULL,
    tamanho INT NOT NULL DEFAULT 0,
    tipo VARCHAR(30) NOT NULL DEFAULT 'SQL',
    usuario_id INT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE encargos
    ADD CONSTRAINT fk_encargo_cobranca FOREIGN KEY (cobranca_id) REFERENCES cobrancas(id) ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;
