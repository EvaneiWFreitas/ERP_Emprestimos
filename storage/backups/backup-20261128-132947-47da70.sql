/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: erp_emprestimos
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `acessos_sensiveis`
--

DROP TABLE IF EXISTS `acessos_sensiveis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `acessos_sensiveis` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `acao` varchar(80) NOT NULL,
  `finalidade` varchar(255) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_acesso_cliente` (`cliente_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `acessos_sensiveis`
--

LOCK TABLES `acessos_sensiveis` WRITE;
/*!40000 ALTER TABLE `acessos_sensiveis` DISABLE KEYS */;
INSERT INTO `acessos_sensiveis` VALUES
(1,1,2,'consulta_cliente','Visualização de dados cadastrais','::1','2026-11-28 13:06:04'),
(2,1,2,'consulta_cliente','Visualização de dados cadastrais','::1','2026-11-28 13:25:04');
/*!40000 ALTER TABLE `acessos_sensiveis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `aditivos`
--

DROP TABLE IF EXISTS `aditivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `aditivos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `contrato_id` int(11) NOT NULL,
  `descricao` text NOT NULL,
  `conteudo` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_aditivo_contrato` (`contrato_id`),
  CONSTRAINT `fk_aditivo_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aditivos`
--

LOCK TABLES `aditivos` WRITE;
/*!40000 ALTER TABLE `aditivos` DISABLE KEYS */;
/*!40000 ALTER TABLE `aditivos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `analises_credito`
--

DROP TABLE IF EXISTS `analises_credito`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `analises_credito` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `solicitacao_id` int(11) NOT NULL,
  `analista_id` int(11) DEFAULT NULL,
  `capacidade_pagamento` decimal(15,2) DEFAULT NULL,
  `comprometimento_renda` decimal(8,5) DEFAULT NULL,
  `historico_operacoes` text DEFAULT NULL,
  `documentacao` text DEFAULT NULL,
  `risco` enum('BAIXO','MEDIO','ALTO') NOT NULL DEFAULT 'MEDIO',
  `parecer` text DEFAULT NULL,
  `decisao` enum('PENDENTE','APROVADA','REPROVADA','DOCUMENTOS') NOT NULL DEFAULT 'PENDENTE',
  `justificativa` text DEFAULT NULL,
  `valor_aprovado` decimal(15,2) DEFAULT NULL,
  `prazo_aprovado` int(11) DEFAULT NULL,
  `nivel_autorizacao` int(11) NOT NULL DEFAULT 1,
  `decidido_por` int(11) DEFAULT NULL,
  `decidido_em` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_analise_solicitacao` (`solicitacao_id`),
  KEY `fk_analise_analista` (`analista_id`),
  KEY `idx_analise_decisao` (`decisao`),
  CONSTRAINT `fk_analise_analista` FOREIGN KEY (`analista_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_analise_solicitacao` FOREIGN KEY (`solicitacao_id`) REFERENCES `solicitacoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `analises_credito`
--

LOCK TABLES `analises_credito` WRITE;
/*!40000 ALTER TABLE `analises_credito` DISABLE KEYS */;
INSERT INTO `analises_credito` VALUES
(1,1,1,5000.00,0.08330,'Sem operacoes anteriores','','BAIXO','Cliente com renda compativel','APROVADA','Aprovacao de teste automatizado',5000.00,12,1,1,'2026-11-28 13:09:09','2026-11-28 13:09:09',NULL);
/*!40000 ALTER TABLE `analises_credito` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auditoria`
--

DROP TABLE IF EXISTS `auditoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `acao` varchar(80) NOT NULL,
  `modulo` varchar(80) NOT NULL,
  `entidade` varchar(80) DEFAULT NULL,
  `entidade_id` int(11) DEFAULT NULL,
  `detalhes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`detalhes`)),
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_usuario` (`usuario_id`),
  KEY `idx_audit_data` (`created_at`),
  KEY `idx_audit_modulo` (`modulo`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auditoria`
--

LOCK TABLES `auditoria` WRITE;
/*!40000 ALTER TABLE `auditoria` DISABLE KEYS */;
INSERT INTO `auditoria` VALUES
(1,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 12:57:34'),
(2,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:00:21'),
(3,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:00:42'),
(4,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:01:36'),
(5,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:03:10'),
(6,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:03:50'),
(7,1,'criar','clientes','clientes',2,'{\"tipo\":\"PF\"}','::1','2026-11-28 13:03:50'),
(8,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:06:03'),
(9,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:08:56'),
(10,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:09:09'),
(11,1,'criar','solicitacoes','solicitacoes',1,'{\"protocolo\":\"SOL-2026-49276E\"}','::1','2026-11-28 13:09:09'),
(12,1,'analisar','analise','analises_credito',1,'{\"solicitacao_id\":1,\"decisao\":\"APROVADA\"}','::1','2026-11-28 13:09:09'),
(13,1,'criar','emprestimos','emprestimos',1,'{\"solicitacao_id\":1,\"parcelas\":12}','::1','2026-11-28 13:09:09'),
(14,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:10:43'),
(15,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:11:18'),
(16,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:11:36'),
(17,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:12:00'),
(18,1,'criar','pagamentos','pagamentos',1,'{\"numero\":\"PG-2026-F74EFBB2\"}','::1','2026-11-28 13:12:00'),
(19,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:25:03'),
(20,1,'exportar','relatorios',NULL,NULL,'{\"tipo\":\"carteira\",\"formato\":\"csv\",\"inicio\":\"2026-01-01\",\"fim\":\"2026-12-31\"}','::1','2026-11-28 13:25:05'),
(21,1,'exportar','relatorios',NULL,NULL,'{\"tipo\":\"carteira\",\"formato\":\"pdf\",\"inicio\":\"2026-01-01\",\"fim\":\"2026-12-31\"}','::1','2026-11-28 13:25:05'),
(22,1,'criar','contratos','contratos',1,'{\"numero\":\"CTR-2026-2194946C\",\"modelo_id\":1}','::1','2026-11-28 13:25:05'),
(23,NULL,'criar','site','contatos_site',1,NULL,'::1','2026-11-28 13:25:33'),
(24,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:25:34'),
(25,1,'estornar','pagamentos','pagamentos',1,'{\"motivo\":\"Estorno de validacao automatizada do fluxo\"}','::1','2026-11-28 13:25:34'),
(26,1,'licenca_prorrogar','licenciamento','licencas',1,NULL,'::1','2026-11-28 13:25:34'),
(27,1,'editar','licenciamento','licencas',1,'{\"acao\":\"prorrogar\",\"dias\":1}','::1','2026-11-28 13:25:34'),
(28,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:26:58'),
(29,1,'login','seguranca','usuarios',1,NULL,'::1','2026-11-28 13:29:47');
/*!40000 ALTER TABLE `auditoria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `backups`
--

DROP TABLE IF EXISTS `backups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `backups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `arquivo` varchar(255) NOT NULL,
  `tamanho` int(11) NOT NULL DEFAULT 0,
  `tipo` varchar(30) NOT NULL DEFAULT 'SQL',
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `backups`
--

LOCK TABLES `backups` WRITE;
/*!40000 ALTER TABLE `backups` DISABLE KEYS */;
/*!40000 ALTER TABLE `backups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `banners`
--

DROP TABLE IF EXISTS `banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(180) NOT NULL,
  `subtitulo` varchar(255) DEFAULT NULL,
  `imagem` varchar(255) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ordem` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banners`
--

LOCK TABLES `banners` WRITE;
/*!40000 ALTER TABLE `banners` DISABLE KEYS */;
INSERT INTO `banners` VALUES
(1,'Crédito com transparência','Simule, analise e contrate com segurança.','','#simulador',1,1);
/*!40000 ALTER TABLE `banners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `caixas`
--

DROP TABLE IF EXISTS `caixas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `caixas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(80) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `saldo` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `caixas`
--

LOCK TABLES `caixas` WRITE;
/*!40000 ALTER TABLE `caixas` DISABLE KEYS */;
INSERT INTO `caixas` VALUES
(1,'Caixa Principal','Caixa para recebimentos',0.00,1,'2026-11-28 13:10:28');
/*!40000 ALTER TABLE `caixas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('PF','PJ') NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `nome` varchar(180) NOT NULL,
  `cpf_cnpj` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `whatsapp` varchar(30) DEFAULT NULL,
  `cep` varchar(10) DEFAULT NULL,
  `endereco` varchar(180) DEFAULT NULL,
  `numero` varchar(20) DEFAULT NULL,
  `complemento` varchar(120) DEFAULT NULL,
  `bairro` varchar(100) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `uf` char(2) DEFAULT NULL,
  `status` enum('ativo','inativo','bloqueado') NOT NULL DEFAULT 'ativo',
  `observacoes` text DEFAULT NULL,
  `consentimento_lgpd` tinyint(1) NOT NULL DEFAULT 0,
  `consentimento_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  UNIQUE KEY `cpf_cnpj` (`cpf_cnpj`),
  KEY `idx_cliente_nome` (`nome`),
  KEY `idx_cliente_status` (`status`),
  KEY `idx_cliente_tipo` (`tipo`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes`
--

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES
(2,'PF','CLI-A78FAAD6','Cliente Teste Automatizado','52998224725','cliente.teste@exemplo.local','(11) 99999-9999','5511999999999','01001-000','Rua Teste','10','','Centro','Sao Paulo','SP','ativo','',1,'2026-11-28 13:03:50','2026-11-28 13:03:50','2026-11-28 13:03:50',1);
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clientes_pf`
--

DROP TABLE IF EXISTS `clientes_pf`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes_pf` (
  `cliente_id` int(11) NOT NULL,
  `nome_completo` varchar(180) NOT NULL,
  `rg` varchar(30) DEFAULT NULL,
  `nascimento` date DEFAULT NULL,
  `estado_civil` varchar(30) DEFAULT NULL,
  `profissao` varchar(100) DEFAULT NULL,
  `renda_mensal` decimal(15,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`cliente_id`),
  CONSTRAINT `fk_cliente_pf` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes_pf`
--

LOCK TABLES `clientes_pf` WRITE;
/*!40000 ALTER TABLE `clientes_pf` DISABLE KEYS */;
INSERT INTO `clientes_pf` VALUES
(2,'Cliente Teste Automatizado','','1990-01-01','Solteiro','Analista',5000.00);
/*!40000 ALTER TABLE `clientes_pf` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clientes_pj`
--

DROP TABLE IF EXISTS `clientes_pj`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes_pj` (
  `cliente_id` int(11) NOT NULL,
  `razao_social` varchar(180) NOT NULL,
  `nome_fantasia` varchar(180) DEFAULT NULL,
  `inscricao_estadual` varchar(30) DEFAULT NULL,
  `abertura` date DEFAULT NULL,
  `atividade_economica` varchar(150) DEFAULT NULL,
  `faturamento_mensal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `representante_nome` varchar(150) DEFAULT NULL,
  `representante_cpf` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`cliente_id`),
  CONSTRAINT `fk_cliente_pj` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes_pj`
--

LOCK TABLES `clientes_pj` WRITE;
/*!40000 ALTER TABLE `clientes_pj` DISABLE KEYS */;
/*!40000 ALTER TABLE `clientes_pj` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cobrancas`
--

DROP TABLE IF EXISTS `cobrancas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cobrancas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `parcela_id` int(11) DEFAULT NULL,
  `meio` enum('EMAIL','WHATSAPP','INTERNO','TELEFONE') NOT NULL DEFAULT 'INTERNO',
  `assunto` varchar(180) DEFAULT NULL,
  `mensagem` text NOT NULL,
  `promessa_data` date DEFAULT NULL,
  `status` enum('REGISTRADA','ENVIADA','PROMETIDA','CONCLUIDA') NOT NULL DEFAULT 'REGISTRADA',
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_cobranca_parcela` (`parcela_id`),
  KEY `idx_cobranca_cliente` (`cliente_id`),
  CONSTRAINT `fk_cobranca_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `fk_cobranca_parcela` FOREIGN KEY (`parcela_id`) REFERENCES `parcelas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cobrancas`
--

LOCK TABLES `cobrancas` WRITE;
/*!40000 ALTER TABLE `cobrancas` DISABLE KEYS */;
/*!40000 ALTER TABLE `cobrancas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `configuracoes`
--

DROP TABLE IF EXISTS `configuracoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `configuracoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chave` varchar(100) NOT NULL,
  `valor` text DEFAULT NULL,
  `grupo` varchar(50) NOT NULL DEFAULT 'geral',
  `descricao` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracoes`
--

LOCK TABLES `configuracoes` WRITE;
/*!40000 ALTER TABLE `configuracoes` DISABLE KEYS */;
INSERT INTO `configuracoes` VALUES
(1,'empresa_razao_social','Empresa Demonstracao LTDA','empresa','Razão social',NULL,NULL),
(2,'empresa_nome_fantasia','Empresa Demonstracao LTDA','empresa','Nome fantasia',NULL,NULL),
(3,'empresa_cnpj','00.000.000/0001-00','empresa','CNPJ',NULL,NULL),
(4,'empresa_endereco','Informe o endereço da empresa','empresa','Endereço completo',NULL,NULL),
(5,'empresa_telefone','(00) 0000-0000','empresa','Telefone',NULL,NULL),
(6,'empresa_email','contato@exemplo.local','empresa','E-mail',NULL,NULL),
(7,'empresa_whatsapp','5500000000000','empresa','WhatsApp em formato internacional',NULL,NULL),
(8,'logo_path','','identidade','Caminho do logotipo',NULL,NULL),
(9,'cor_primaria','#0d3b66','identidade','Cor primária',NULL,NULL),
(10,'cor_secundaria','#1f7a8c','identidade','Cor secundária',NULL,NULL),
(11,'cor_acento','#e9b949','identidade','Cor de destaque',NULL,NULL),
(12,'modo_padrao','light','identidade','Modo claro ou escuro',NULL,NULL),
(13,'moeda','BRL','financeiro','Moeda',NULL,NULL),
(14,'formato_data','d/m/Y','financeiro','Formato de data',NULL,NULL),
(15,'juros_mora_mensal','0','financeiro','Juros de mora padrão mensal (%)',NULL,NULL),
(16,'multa_percentual','0','financeiro','Multa padrão (%)',NULL,NULL),
(17,'teto_encargos_mensal_percentual','1','financeiro','Teto parametrizado de encargos mensais (%)',NULL,NULL),
(18,'proporcionalidade_diaria','1','financeiro','Encargos proporcionais ao dia',NULL,NULL),
(19,'limite_comprometimento_renda','30','credito','Comprometimento máximo de renda (%)',NULL,NULL),
(20,'valor_maximo_sem_aprovacao','5000','credito','Valor máximo sem aprovação do gerente',NULL,NULL),
(21,'tentativas_login','5','seguranca','Tentativas antes do bloqueio',NULL,NULL),
(22,'bloqueio_minutos','15','seguranca','Minutos de bloqueio',NULL,NULL),
(23,'sessao_minutos','60','seguranca','Sessão expira após minutos',NULL,NULL),
(24,'mail_host','','notificacao','SMTP host',NULL,NULL),
(25,'mail_port','587','notificacao','SMTP porta',NULL,NULL),
(26,'mail_user','','notificacao','SMTP usuário',NULL,NULL),
(27,'mail_pass','','notificacao','SMTP senha',NULL,NULL),
(28,'mail_from','','notificacao','Remetente',NULL,NULL),
(29,'mail_from_name','ERP Empréstimos','notificacao','Nome do remetente',NULL,NULL),
(30,'site_titulo','ERP Empréstimos','site','Título do site',NULL,NULL),
(31,'site_descricao','Soluções de crédito com transparência e segurança','site','Descrição do site',NULL,NULL),
(32,'site_secao_banner','1','site','Exibir banner',NULL,NULL),
(33,'site_secao_sobre','1','site','Exibir sobre',NULL,NULL),
(34,'site_secao_produtos','1','site','Exibir produtos',NULL,NULL),
(35,'site_secao_simulador','1','site','Exibir simulador',NULL,NULL),
(36,'site_secao_vantagens','1','site','Exibir vantagens',NULL,NULL),
(37,'site_secao_como_funciona','1','site','Exibir como funciona',NULL,NULL),
(38,'site_secao_faq','1','site','Exibir FAQ',NULL,NULL),
(39,'site_secao_depoimentos','1','site','Exibir depoimentos',NULL,NULL),
(40,'site_secao_noticias','1','site','Exibir notícias',NULL,NULL),
(41,'site_secao_contato','1','site','Exibir contato',NULL,NULL),
(42,'site_texto_sobre','Somos uma empresa dedicada a oferecer crédito responsável com atendimento próximo e condições transparentes.','site','Texto institucional',NULL,NULL),
(43,'site_texto_vantagens','Análise ágil | Parcelas previsíveis | Atendimento humano | Contratos claros | Privacidade protegida','site','Vantagens (separadas por |)',NULL,NULL),
(44,'site_texto_como_funciona','1. Solicite | 2. Envie documentos | 3. Análise de crédito | 4. Assinatura do contrato | 5. Liberação','site','Etapas (separadas por |)',NULL,NULL),
(45,'aviso_legal','As condições apresentadas são meramente informativas. A contratação depende de análise de crédito, enquadramento legal e assinatura de contrato. Taxas e encargos seguem a legislação aplicável.','site','Aviso legal',NULL,NULL),
(46,'politica_privacidade','Coletamos dados pessoais somente para a finalidade de análise e gestão de crédito, com base na LGPD (Lei 13.709/2018). O titular pode solicitar acesso, correção ou exclusão pela área de atendimento.','site','Política de privacidade',NULL,NULL),
(47,'termos_uso','O uso deste site não garante aprovação de crédito. As informações fornecidas devem ser verdadeiras e poderão ser verificadas.','site','Termos de uso',NULL,NULL),
(48,'licenca_email_suporte','suporte@exemplo.local','licenciamento','E-mail de suporte da licença',NULL,NULL),
(49,'licenca_ultimo_horario','1795883103','licenciamento',NULL,'2026-11-28 13:25:03',1);
/*!40000 ALTER TABLE `configuracoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `consentimentos_lgpd`
--

DROP TABLE IF EXISTS `consentimentos_lgpd`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consentimentos_lgpd` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) DEFAULT NULL,
  `titular_nome` varchar(180) NOT NULL,
  `titular_documento` varchar(20) DEFAULT NULL,
  `finalidade` varchar(255) NOT NULL,
  `consentido` tinyint(1) NOT NULL,
  `origem` varchar(60) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `revogado_em` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_consent_cliente` (`cliente_id`),
  CONSTRAINT `fk_consent_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `consentimentos_lgpd`
--

LOCK TABLES `consentimentos_lgpd` WRITE;
/*!40000 ALTER TABLE `consentimentos_lgpd` DISABLE KEYS */;
INSERT INTO `consentimentos_lgpd` VALUES
(1,2,'Cliente Teste Automatizado','52998224725','Cadastro, análise de crédito e gestão contratual',1,'painel','::1','2026-11-28 13:03:50',NULL);
/*!40000 ALTER TABLE `consentimentos_lgpd` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contas_bancarias`
--

DROP TABLE IF EXISTS `contas_bancarias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contas_bancarias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `banco` varchar(80) NOT NULL,
  `agencia` varchar(20) DEFAULT NULL,
  `conta` varchar(30) DEFAULT NULL,
  `tipo` varchar(30) DEFAULT NULL,
  `saldo` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contas_bancarias`
--

LOCK TABLES `contas_bancarias` WRITE;
/*!40000 ALTER TABLE `contas_bancarias` DISABLE KEYS */;
/*!40000 ALTER TABLE `contas_bancarias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contas_pagar`
--

DROP TABLE IF EXISTS `contas_pagar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contas_pagar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `descricao` varchar(255) NOT NULL,
  `fornecedor` varchar(180) DEFAULT NULL,
  `valor` decimal(15,2) NOT NULL,
  `vencimento` date NOT NULL,
  `status` enum('PENDENTE','PAGO','CANCELADO') NOT NULL DEFAULT 'PENDENTE',
  `categoria` varchar(80) DEFAULT NULL,
  `pago_em` date DEFAULT NULL,
  `movimentacao_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_contapagar_mov` (`movimentacao_id`),
  KEY `idx_contapagar_vencimento` (`vencimento`),
  CONSTRAINT `fk_contapagar_mov` FOREIGN KEY (`movimentacao_id`) REFERENCES `movimentacoes_financeiras` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contas_pagar`
--

LOCK TABLES `contas_pagar` WRITE;
/*!40000 ALTER TABLE `contas_pagar` DISABLE KEYS */;
/*!40000 ALTER TABLE `contas_pagar` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contatos_site`
--

DROP TABLE IF EXISTS `contatos_site`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contatos_site` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `assunto` varchar(180) DEFAULT NULL,
  `mensagem` text NOT NULL,
  `status` enum('NOVO','EM_ATENDIMENTO','CONCLUIDO') NOT NULL DEFAULT 'NOVO',
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contato_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contatos_site`
--

LOCK TABLES `contatos_site` WRITE;
/*!40000 ALTER TABLE `contatos_site` DISABLE KEYS */;
INSERT INTO `contatos_site` VALUES
(1,'Visitante Teste','visitante@exemplo.local','11999999999','DUVIDA','Gostaria de saber mais sobre o simulador de credito.','NOVO','::1','2026-11-28 13:25:33');
/*!40000 ALTER TABLE `contatos_site` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contratos`
--

DROP TABLE IF EXISTS `contratos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contratos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(30) NOT NULL,
  `emprestimo_id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `modelo_id` int(11) DEFAULT NULL,
  `conteudo_html` longtext DEFAULT NULL,
  `valor_total` decimal(15,2) NOT NULL,
  `assinatura_cliente` varchar(100) DEFAULT NULL,
  `assinatura_empresa` varchar(100) DEFAULT NULL,
  `assinado_em` datetime DEFAULT NULL,
  `status` enum('RASCUNHO','GERADO','ASSINADO','CANCELADO') NOT NULL DEFAULT 'GERADO',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `fk_contrato_emprestimo` (`emprestimo_id`),
  KEY `fk_contrato_modelo` (`modelo_id`),
  KEY `idx_contrato_cliente` (`cliente_id`),
  CONSTRAINT `fk_contrato_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `fk_contrato_emprestimo` FOREIGN KEY (`emprestimo_id`) REFERENCES `emprestimos` (`id`),
  CONSTRAINT `fk_contrato_modelo` FOREIGN KEY (`modelo_id`) REFERENCES `modelos_contrato` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contratos`
--

LOCK TABLES `contratos` WRITE;
/*!40000 ALTER TABLE `contratos` DISABLE KEYS */;
INSERT INTO `contratos` VALUES
(1,'CTR-2026-2194946C',1,2,1,'<h2>Contrato de empréstimo nº CTR-2026-2194946C</h2><p>Credor: Empresa Demonstracao LTDA - 00.000.000/0001-00.</p><p>Devedor: Cliente Teste Automatizado - documento 529.982.247-25.</p><p>Valor aprovado: R$ 5.000,00.</p><p>Taxa mensal: 0.00000% | Taxa anual: 0.00000%.</p><p>Quantidade de parcelas: 12 | Valor da parcela: R$ 416,67.</p><p>Vencimento da primeira parcela: 28/12/2026.</p><p>As partes concordam com as condições acima e com os encargos de mora parametrizados, respeitados os limites legais aplicáveis.</p>',5000.00,NULL,NULL,NULL,'GERADO','2026-11-28 13:25:05');
/*!40000 ALTER TABLE `contratos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `depoimentos`
--

DROP TABLE IF EXISTS `depoimentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `depoimentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `cargo` varchar(120) DEFAULT NULL,
  `empresa` varchar(120) DEFAULT NULL,
  `texto` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `autorizado` tinyint(1) NOT NULL DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ordem` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `depoimentos`
--

LOCK TABLES `depoimentos` WRITE;
/*!40000 ALTER TABLE `depoimentos` DISABLE KEYS */;
/*!40000 ALTER TABLE `depoimentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `despesas`
--

DROP TABLE IF EXISTS `despesas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `despesas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `descricao` varchar(255) NOT NULL,
  `valor` decimal(15,2) NOT NULL,
  `data` date NOT NULL,
  `categoria` varchar(80) DEFAULT NULL,
  `conta_bancaria_id` int(11) DEFAULT NULL,
  `caixa_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_despesa_conta` (`conta_bancaria_id`),
  KEY `fk_despesa_caixa` (`caixa_id`),
  KEY `idx_despesa_data` (`data`),
  CONSTRAINT `fk_despesa_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `caixas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_despesa_conta` FOREIGN KEY (`conta_bancaria_id`) REFERENCES `contas_bancarias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `despesas`
--

LOCK TABLES `despesas` WRITE;
/*!40000 ALTER TABLE `despesas` DISABLE KEYS */;
/*!40000 ALTER TABLE `despesas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documentos_clientes`
--

DROP TABLE IF EXISTS `documentos_clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `documentos_clientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `tipo` varchar(60) NOT NULL,
  `nome_original` varchar(255) NOT NULL,
  `caminho` varchar(500) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamanho` int(11) NOT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_doc_cliente` (`cliente_id`),
  CONSTRAINT `fk_doc_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documentos_clientes`
--

LOCK TABLES `documentos_clientes` WRITE;
/*!40000 ALTER TABLE `documentos_clientes` DISABLE KEYS */;
/*!40000 ALTER TABLE `documentos_clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `emprestimos`
--

DROP TABLE IF EXISTS `emprestimos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `emprestimos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(30) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `solicitacao_id` int(11) DEFAULT NULL,
  `produto_id` int(11) DEFAULT NULL,
  `tipo_cliente` enum('PF','PJ') NOT NULL,
  `valor_solicitado` decimal(15,2) NOT NULL,
  `valor_aprovado` decimal(15,2) NOT NULL,
  `taxa_mensal` decimal(10,5) NOT NULL,
  `taxa_anual` decimal(10,5) NOT NULL,
  `metodo` enum('PRICE','SAC','SIMPLES') NOT NULL,
  `parcelas` int(11) NOT NULL,
  `frequencia` enum('MENSAL','QUINZENAL','SEMANAL') NOT NULL DEFAULT 'MENSAL',
  `data_liberacao` date NOT NULL,
  `primeiro_vencimento` date NOT NULL,
  `carencia_dias` int(11) NOT NULL DEFAULT 0,
  `valor_parcela` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_a_pagar` decimal(15,2) NOT NULL DEFAULT 0.00,
  `garantias` text DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `status` enum('ANALISE','APROVADO','LIBERADO','QUITADO','CANCELADO','RENEGOCIADO') NOT NULL DEFAULT 'APROVADO',
  `aprovado_por` int(11) DEFAULT NULL,
  `aprovado_em` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `fk_emprestimo_solicitacao` (`solicitacao_id`),
  KEY `fk_emprestimo_produto` (`produto_id`),
  KEY `idx_emprestimo_status` (`status`),
  KEY `idx_emprestimo_cliente` (`cliente_id`),
  KEY `idx_emprestimo_data` (`data_liberacao`),
  CONSTRAINT `fk_emprestimo_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `fk_emprestimo_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos_emprestimo` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_emprestimo_solicitacao` FOREIGN KEY (`solicitacao_id`) REFERENCES `solicitacoes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `emprestimos`
--

LOCK TABLES `emprestimos` WRITE;
/*!40000 ALTER TABLE `emprestimos` DISABLE KEYS */;
INSERT INTO `emprestimos` VALUES
(1,'EMP-2026-48D59214',2,1,1,'PF',5000.00,5000.00,0.00000,0.00000,'PRICE',12,'MENSAL','2026-11-28','2026-12-28',0,416.67,5000.00,NULL,NULL,'LIBERADO',1,'2026-11-28 13:09:09','2026-11-28 13:09:09','2026-11-28 13:25:34');
/*!40000 ALTER TABLE `emprestimos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `encargos`
--

DROP TABLE IF EXISTS `encargos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `encargos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parcela_id` int(11) NOT NULL,
  `tipo` enum('JUROS_MORA','MULTA','OUTRO') NOT NULL,
  `base_calculo` decimal(15,2) NOT NULL,
  `taxa` decimal(10,5) NOT NULL DEFAULT 0.00000,
  `dias_atraso` int(11) NOT NULL DEFAULT 0,
  `valor` decimal(15,2) NOT NULL,
  `memorando_calculo` text DEFAULT NULL,
  `competencia` date NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_encargo_parcela` (`parcela_id`),
  CONSTRAINT `fk_encargo_parcela` FOREIGN KEY (`parcela_id`) REFERENCES `parcelas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `encargos`
--

LOCK TABLES `encargos` WRITE;
/*!40000 ALTER TABLE `encargos` DISABLE KEYS */;
/*!40000 ALTER TABLE `encargos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `estornos`
--

DROP TABLE IF EXISTS `estornos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `estornos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pagamento_id` int(11) NOT NULL,
  `valor` decimal(15,2) NOT NULL,
  `motivo` varchar(255) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_estorno_pagamento` (`pagamento_id`),
  CONSTRAINT `fk_estorno_pagamento` FOREIGN KEY (`pagamento_id`) REFERENCES `pagamentos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `estornos`
--

LOCK TABLES `estornos` WRITE;
/*!40000 ALTER TABLE `estornos` DISABLE KEYS */;
INSERT INTO `estornos` VALUES
(1,1,416.67,'Estorno de validacao automatizada do fluxo',1,'2026-11-28 13:25:34');
/*!40000 ALTER TABLE `estornos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_licencas`
--

DROP TABLE IF EXISTS `historico_licencas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_licencas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `licenca_id` int(11) NOT NULL,
  `acao` varchar(80) NOT NULL,
  `detalhes` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_hist_licenca` (`licenca_id`),
  CONSTRAINT `fk_hist_licenca` FOREIGN KEY (`licenca_id`) REFERENCES `licencas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_licencas`
--

LOCK TABLES `historico_licencas` WRITE;
/*!40000 ALTER TABLE `historico_licencas` DISABLE KEYS */;
INSERT INTO `historico_licencas` VALUES
(1,1,'ativacao','Ativação por 30 dias',NULL,'2026-11-28 12:55:06'),
(2,1,'prorrogar','Ação administrativa registrada',1,'2026-11-28 13:25:34');
/*!40000 ALTER TABLE `historico_licencas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `licencas`
--

DROP TABLE IF EXISTS `licencas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `licencas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `proprietario` varchar(180) NOT NULL,
  `empresa_licenciada` varchar(180) NOT NULL,
  `cnpj` varchar(20) DEFAULT NULL,
  `chave` varchar(80) NOT NULL,
  `installation_id` varchar(80) NOT NULL,
  `data_ativacao` datetime NOT NULL,
  `data_vencimento` datetime NOT NULL,
  `dias_contratados` int(11) NOT NULL,
  `status` enum('ATIVA','SUSPENSA','EXPIRADA') NOT NULL DEFAULT 'ATIVA',
  `assinatura` varchar(512) NOT NULL,
  `email_suporte` varchar(150) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`),
  UNIQUE KEY `installation_id` (`installation_id`),
  KEY `idx_licenca_vencimento` (`data_vencimento`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `licencas`
--

LOCK TABLES `licencas` WRITE;
/*!40000 ALTER TABLE `licencas` DISABLE KEYS */;
INSERT INTO `licencas` VALUES
(1,'Administrador Demonstracao','Empresa Demonstracao LTDA','00.000.000/0001-00','ERP-A7BF-9FC6-E677-72C6','1eb61eddeda1a0adb751','2026-11-28 16:55:06','2026-12-29 16:55:06',31,'ATIVA','GjIQOGTvwf_QbB3bErrs0YaZWcSbsOKTApahDG0JRXhL9MqCEn0EtJzIXaziFOAVo4SdQa1074RCA16Bw1jBfT6DSidC7gzs0rd5ATux-Dot8uqAh6aluHWJbo7rTrH_QpMVGikwxNhrgGDEyvnvQp4TVNlsmMxvmUU-S-c_yEaiYHeWXALmlB4cjVCraAOv6inznYMYKwBvfabpnyuLwOlYIlFhusZoPBlW99X8zARk5vMRd6So4SIDrJkdfS7gig-cOlGTKs1ZYznUfmto6uXmtxhgotM9SDbsfVTLTXln274yZrgYnhmPmo-jpq3lECpQVGKwrHRPOW65LGMbwQ','suporte@exemplo.local','2026-11-28 12:55:06');
/*!40000 ALTER TABLE `licencas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menu_site`
--

DROP TABLE IF EXISTS `menu_site`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu_site` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rotulo` varchar(100) NOT NULL,
  `link` varchar(255) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ordem` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menu_site`
--

LOCK TABLES `menu_site` WRITE;
/*!40000 ALTER TABLE `menu_site` DISABLE KEYS */;
INSERT INTO `menu_site` VALUES
(1,'Início','#home',1,1),
(2,'Serviços','#servicos',1,2),
(3,'Simulador','#simulador',1,3),
(4,'Vantagens','#vantagens',1,4),
(5,'Como funciona','#como-funciona',1,5),
(6,'Notícias','#noticias',1,6),
(7,'Contato','#contato',1,7);
/*!40000 ALTER TABLE `menu_site` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modelos_contrato`
--

DROP TABLE IF EXISTS `modelos_contrato`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `modelos_contrato` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `tipo_cliente` enum('PF','PJ','AMBOS') NOT NULL DEFAULT 'AMBOS',
  `conteudo` longtext NOT NULL,
  `versao` varchar(20) NOT NULL DEFAULT '1.0',
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `revisao_juridica` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modelos_contrato`
--

LOCK TABLES `modelos_contrato` WRITE;
/*!40000 ALTER TABLE `modelos_contrato` DISABLE KEYS */;
INSERT INTO `modelos_contrato` VALUES
(1,'Contrato de empréstimo - modelo geral','AMBOS','<h2>Contrato de empréstimo nº {{numero}}</h2><p>Credor: {{empresa}} - {{empresa_cnpj}}.</p><p>Devedor: {{cliente}} - documento {{documento}}.</p><p>Valor aprovado: R$ {{valor}}.</p><p>Taxa mensal: {{taxa}}% | Taxa anual: {{taxa_anual}}%.</p><p>Quantidade de parcelas: {{parcelas}} | Valor da parcela: R$ {{parcela}}.</p><p>Vencimento da primeira parcela: {{primeiro_vencimento}}.</p><p>As partes concordam com as condições acima e com os encargos de mora parametrizados, respeitados os limites legais aplicáveis.</p>','1.0',1,1,'2026-11-28 13:22:01');
/*!40000 ALTER TABLE `modelos_contrato` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimentacoes_financeiras`
--

DROP TABLE IF EXISTS `movimentacoes_financeiras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimentacoes_financeiras` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('ENTRADA','SAIDA','TRANSFERENCIA') NOT NULL,
  `valor` decimal(15,2) NOT NULL,
  `data` date NOT NULL,
  `descricao` varchar(255) NOT NULL,
  `categoria` varchar(80) DEFAULT NULL,
  `conta_bancaria_id` int(11) DEFAULT NULL,
  `caixa_id` int(11) DEFAULT NULL,
  `conta_destino_id` int(11) DEFAULT NULL,
  `pagamento_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_mov_conta` (`conta_bancaria_id`),
  KEY `fk_mov_caixa` (`caixa_id`),
  KEY `fk_mov_destino` (`conta_destino_id`),
  KEY `fk_mov_pagamento` (`pagamento_id`),
  KEY `idx_mov_data` (`data`),
  KEY `idx_mov_tipo` (`tipo`),
  CONSTRAINT `fk_mov_caixa` FOREIGN KEY (`caixa_id`) REFERENCES `caixas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mov_conta` FOREIGN KEY (`conta_bancaria_id`) REFERENCES `contas_bancarias` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mov_destino` FOREIGN KEY (`conta_destino_id`) REFERENCES `contas_bancarias` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_mov_pagamento` FOREIGN KEY (`pagamento_id`) REFERENCES `pagamentos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimentacoes_financeiras`
--

LOCK TABLES `movimentacoes_financeiras` WRITE;
/*!40000 ALTER TABLE `movimentacoes_financeiras` DISABLE KEYS */;
INSERT INTO `movimentacoes_financeiras` VALUES
(1,'ENTRADA',416.67,'2026-11-28','Recebimento PG-2026-F74EFBB2','Recebimentos',NULL,1,NULL,1,1,'2026-11-28 13:12:00'),
(2,'SAIDA',416.67,'2026-11-28','Estorno PG-2026-F74EFBB2','Estornos',NULL,1,NULL,NULL,1,'2026-11-28 13:25:34');
/*!40000 ALTER TABLE `movimentacoes_financeiras` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `noticias`
--

DROP TABLE IF EXISTS `noticias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `noticias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(180) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `resumo` text DEFAULT NULL,
  `conteudo` longtext DEFAULT NULL,
  `imagem` varchar(255) DEFAULT NULL,
  `publicada` tinyint(1) NOT NULL DEFAULT 1,
  `publicada_em` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `noticias`
--

LOCK TABLES `noticias` WRITE;
/*!40000 ALTER TABLE `noticias` DISABLE KEYS */;
/*!40000 ALTER TABLE `noticias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notificacoes`
--

DROP TABLE IF EXISTS `notificacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notificacoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `titulo` varchar(180) NOT NULL,
  `mensagem` text NOT NULL,
  `tipo` varchar(40) NOT NULL DEFAULT 'info',
  `lida` tinyint(1) NOT NULL DEFAULT 0,
  `link` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_usuario` (`usuario_id`,`lida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notificacoes`
--

LOCK TABLES `notificacoes` WRITE;
/*!40000 ALTER TABLE `notificacoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `notificacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagamentos`
--

DROP TABLE IF EXISTS `pagamentos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagamentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(30) NOT NULL,
  `parcela_id` int(11) DEFAULT NULL,
  `emprestimo_id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `valor` decimal(15,2) NOT NULL,
  `juros_mora` decimal(15,2) NOT NULL DEFAULT 0.00,
  `multa` decimal(15,2) NOT NULL DEFAULT 0.00,
  `desconto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `meio_pagamento` varchar(40) NOT NULL DEFAULT 'PIX',
  `referencia` varchar(120) DEFAULT NULL,
  `data_pagamento` date NOT NULL,
  `tipo` enum('PARCELA','ANTECIPADO','QUITACAO','ACORDO','ESTORNO') NOT NULL DEFAULT 'PARCELA',
  `status` enum('CONFIRMADO','ESTORNADO') NOT NULL DEFAULT 'CONFIRMADO',
  `caixa_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `fk_pagamento_parcela` (`parcela_id`),
  KEY `fk_pagamento_emprestimo` (`emprestimo_id`),
  KEY `fk_pagamento_usuario` (`usuario_id`),
  KEY `idx_pagamento_data` (`data_pagamento`),
  KEY `idx_pagamento_cliente` (`cliente_id`),
  CONSTRAINT `fk_pagamento_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `fk_pagamento_emprestimo` FOREIGN KEY (`emprestimo_id`) REFERENCES `emprestimos` (`id`),
  CONSTRAINT `fk_pagamento_parcela` FOREIGN KEY (`parcela_id`) REFERENCES `parcelas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pagamento_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagamentos`
--

LOCK TABLES `pagamentos` WRITE;
/*!40000 ALTER TABLE `pagamentos` DISABLE KEYS */;
INSERT INTO `pagamentos` VALUES
(1,'PG-2026-F74EFBB2',1,1,2,416.67,0.00,0.00,0.00,'PIX','','2026-11-28','PARCELA','ESTORNADO',1,1,'| Sem atraso na data de referência.','2026-11-28 13:12:00');
/*!40000 ALTER TABLE `pagamentos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paginas_site`
--

DROP TABLE IF EXISTS `paginas_site`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `paginas_site` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) NOT NULL,
  `titulo` varchar(180) NOT NULL,
  `conteudo` longtext DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `no_menu` tinyint(1) NOT NULL DEFAULT 0,
  `ordem` int(11) NOT NULL DEFAULT 0,
  `meta_title` varchar(180) DEFAULT NULL,
  `meta_description` varchar(300) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paginas_site`
--

LOCK TABLES `paginas_site` WRITE;
/*!40000 ALTER TABLE `paginas_site` DISABLE KEYS */;
INSERT INTO `paginas_site` VALUES
(1,'sobre','Sobre a empresa','<p>Conteúdo institucional configurável pelo painel administrativo.</p>',1,0,1,'Sobre nós','Conheça a empresa','2026-11-28 12:55:06'),
(2,'como-funciona','Como funciona','<p>Explique aqui o processo de contratação.</p>',1,0,2,'Como funciona','Etapas da contratação','2026-11-28 12:55:06'),
(3,'privacidade','Política de privacidade','<p>Política de privacidade configurável pelo administrador.</p>',1,0,90,'Privacidade','Política de privacidade','2026-11-28 12:55:06'),
(4,'termos','Termos de uso','<p>Termos de uso configuráveis pelo administrador.</p>',1,0,91,'Termos de uso','Termos de uso','2026-11-28 12:55:06');
/*!40000 ALTER TABLE `paginas_site` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parcelas`
--

DROP TABLE IF EXISTS `parcelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parcelas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emprestimo_id` int(11) NOT NULL,
  `numero` int(11) NOT NULL,
  `vencimento` date NOT NULL,
  `valor_principal` decimal(15,2) NOT NULL,
  `valor_juros` decimal(15,2) NOT NULL DEFAULT 0.00,
  `valor_parcela` decimal(15,2) NOT NULL,
  `valor_pago` decimal(15,2) NOT NULL DEFAULT 0.00,
  `desconto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `juros_mora` decimal(15,2) NOT NULL DEFAULT 0.00,
  `multa` decimal(15,2) NOT NULL DEFAULT 0.00,
  `situacao` enum('PENDENTE','A_VENCER','VENCIDA','PARCIAL','PAGA','RENEGOCIADA','CANCELADA') NOT NULL DEFAULT 'PENDENTE',
  `pago_em` date DEFAULT NULL,
  `observacoes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_parcela_numero` (`emprestimo_id`,`numero`),
  KEY `idx_parcela_vencimento` (`vencimento`),
  KEY `idx_parcela_situacao` (`situacao`),
  CONSTRAINT `fk_parcela_emprestimo` FOREIGN KEY (`emprestimo_id`) REFERENCES `emprestimos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parcelas`
--

LOCK TABLES `parcelas` WRITE;
/*!40000 ALTER TABLE `parcelas` DISABLE KEYS */;
INSERT INTO `parcelas` VALUES
(1,1,1,'2026-12-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09','2026-11-28 13:25:34'),
(2,1,2,'2027-01-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(3,1,3,'2027-02-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(4,1,4,'2027-03-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(5,1,5,'2027-04-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(6,1,6,'2027-05-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(7,1,7,'2027-06-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(8,1,8,'2027-07-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(9,1,9,'2027-08-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(10,1,10,'2027-09-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(11,1,11,'2027-10-28',416.67,0.00,416.67,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL),
(12,1,12,'2027-11-28',416.63,0.00,416.63,0.00,0.00,0.00,0.00,'A_VENCER',NULL,NULL,'2026-11-28 13:09:09',NULL);
/*!40000 ALTER TABLE `parcelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perfil_permissao`
--

DROP TABLE IF EXISTS `perfil_permissao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `perfil_permissao` (
  `perfil_id` int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL,
  PRIMARY KEY (`perfil_id`,`permissao_id`),
  KEY `fk_pp_perm` (`permissao_id`),
  CONSTRAINT `fk_pp_perfil` FOREIGN KEY (`perfil_id`) REFERENCES `perfis` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pp_perm` FOREIGN KEY (`permissao_id`) REFERENCES `permissoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perfil_permissao`
--

LOCK TABLES `perfil_permissao` WRITE;
/*!40000 ALTER TABLE `perfil_permissao` DISABLE KEYS */;
INSERT INTO `perfil_permissao` VALUES
(1,1),
(1,2),
(1,3),
(1,4),
(1,5),
(1,6),
(1,7),
(1,8),
(1,9),
(1,10),
(1,11),
(1,12),
(1,13),
(1,14),
(1,15),
(1,16),
(1,17),
(1,18),
(1,19),
(1,20),
(1,21),
(1,22),
(1,23),
(1,24),
(1,25),
(1,26),
(1,27),
(1,28),
(1,29),
(1,30),
(1,31),
(1,32),
(1,33),
(1,34),
(1,35),
(1,36),
(1,37),
(1,38),
(1,39),
(1,40),
(1,41),
(1,42),
(1,43),
(1,44),
(1,45),
(1,46),
(1,47),
(1,48),
(1,49),
(1,50),
(1,51),
(1,52),
(1,53),
(1,54),
(1,55),
(2,1),
(2,2),
(2,3),
(2,4),
(2,5),
(2,6),
(2,7),
(2,8),
(2,9),
(2,10),
(2,11),
(2,12),
(2,13),
(2,14),
(2,15),
(2,16),
(2,17),
(2,18),
(2,19),
(2,20),
(2,21),
(2,22),
(2,23),
(2,24),
(2,25),
(2,26),
(2,27),
(2,28),
(2,29),
(2,30),
(2,31),
(2,32),
(2,33),
(2,34),
(2,35),
(2,36),
(2,37),
(2,38),
(2,39),
(2,40),
(2,41),
(2,42),
(2,43),
(2,44),
(2,47),
(2,48),
(2,49),
(2,50),
(3,1),
(3,2),
(3,3),
(3,6),
(3,7),
(3,8),
(3,10),
(3,11),
(3,12),
(4,1),
(4,2),
(4,3),
(4,5),
(4,24),
(4,25),
(4,27),
(4,28),
(4,30),
(4,34),
(4,35),
(4,36),
(4,38),
(4,39),
(4,40),
(5,1),
(5,2),
(5,3),
(5,6),
(5,7),
(5,8),
(5,24),
(5,25),
(5,27),
(5,28),
(6,1),
(6,2),
(6,3),
(6,24),
(6,25),
(6,31),
(6,32),
(6,33),
(7,1),
(7,6),
(7,10),
(7,15),
(7,20),
(7,24),
(7,27),
(7,31),
(7,34),
(7,39),
(7,41),
(7,45),
(7,47),
(7,51),
(7,53);
/*!40000 ALTER TABLE `perfil_permissao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perfis`
--

DROP TABLE IF EXISTS `perfis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `perfis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  `nivel` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perfis`
--

LOCK TABLES `perfis` WRITE;
/*!40000 ALTER TABLE `perfis` DISABLE KEYS */;
INSERT INTO `perfis` VALUES
(1,'Administrador geral','Acesso total ao sistema',100,'2026-11-28 12:55:06'),
(2,'Gerente','Gestão operacional e aprovação até nível 2',80,'2026-11-28 12:55:06'),
(3,'Analista de crédito','Análise e parecer de crédito',60,'2026-11-28 12:55:06'),
(4,'Financeiro','Recebimentos, caixa e conciliação',60,'2026-11-28 12:55:06'),
(5,'Operador','Cadastros e rotinas operacionais',40,'2026-11-28 12:55:06'),
(6,'Cobrador','Cobrança e negociação',40,'2026-11-28 12:55:06'),
(7,'Consulta','Somente leitura',10,'2026-11-28 12:55:06');
/*!40000 ALTER TABLE `perfis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perguntas_frequentes`
--

DROP TABLE IF EXISTS `perguntas_frequentes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `perguntas_frequentes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pergunta` varchar(255) NOT NULL,
  `resposta` text NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `ordem` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perguntas_frequentes`
--

LOCK TABLES `perguntas_frequentes` WRITE;
/*!40000 ALTER TABLE `perguntas_frequentes` DISABLE KEYS */;
INSERT INTO `perguntas_frequentes` VALUES
(1,'Quem pode solicitar?','Pessoas físicas e jurídicas que apresentem documentação e capacidade de pagamento.',1,1),
(2,'Como é feita a análise?','A análise considera renda, comprometimento, histórico e documentação apresentada.',1,2),
(3,'Quando recebo o dinheiro?','Após aprovação, assinatura do contrato e conferência dos dados bancários.',1,3);
/*!40000 ALTER TABLE `perguntas_frequentes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissoes`
--

DROP TABLE IF EXISTS `permissoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `modulo` varchar(60) NOT NULL,
  `acao` varchar(30) NOT NULL,
  `descricao` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_modulo_acao` (`modulo`,`acao`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissoes`
--

LOCK TABLES `permissoes` WRITE;
/*!40000 ALTER TABLE `permissoes` DISABLE KEYS */;
INSERT INTO `permissoes` VALUES
(1,'clientes','ver','Visualizar clientes'),
(2,'clientes','criar','Cadastrar clientes'),
(3,'clientes','editar','Editar clientes'),
(4,'clientes','excluir','Excluir clientes'),
(5,'clientes','exportar','Exportar clientes'),
(6,'solicitacoes','ver','Visualizar solicitações'),
(7,'solicitacoes','criar','Criar solicitações'),
(8,'solicitacoes','editar','Editar solicitações'),
(9,'solicitacoes','excluir','Excluir solicitações'),
(10,'analise','ver','Visualizar análise de crédito'),
(11,'analise','criar','Iniciar análise'),
(12,'analise','editar','Editar análise'),
(13,'analise','aprovar','Aprovar crédito'),
(14,'analise','cancelar','Cancelar análise'),
(15,'emprestimos','ver','Visualizar empréstimos'),
(16,'emprestimos','criar','Criar empréstimos'),
(17,'emprestimos','editar','Editar empréstimos'),
(18,'emprestimos','cancelar','Cancelar empréstimos'),
(19,'emprestimos','aprovar','Aprovar empréstimos'),
(20,'contratos','ver','Visualizar contratos'),
(21,'contratos','criar','Gerar contratos'),
(22,'contratos','editar','Editar contratos'),
(23,'contratos','exportar','Baixar contratos'),
(24,'parcelas','ver','Visualizar parcelas'),
(25,'parcelas','editar','Editar parcelas'),
(26,'parcelas','cancelar','Cancelar parcelas'),
(27,'pagamentos','ver','Visualizar pagamentos'),
(28,'pagamentos','criar','Registrar pagamentos'),
(29,'pagamentos','cancelar','Estornar pagamentos'),
(30,'pagamentos','exportar','Exportar pagamentos'),
(31,'cobrancas','ver','Visualizar cobranças'),
(32,'cobrancas','criar','Registrar cobranças'),
(33,'cobrancas','editar','Editar cobranças'),
(34,'financeiro','ver','Visualizar financeiro'),
(35,'financeiro','criar','Lançar movimentações'),
(36,'financeiro','editar','Editar movimentações'),
(37,'financeiro','cancelar','Cancelar lançamentos'),
(38,'financeiro','exportar','Exportar financeiro'),
(39,'relatorios','ver','Visualizar relatórios'),
(40,'relatorios','exportar','Exportar relatórios'),
(41,'usuarios','ver','Visualizar usuários'),
(42,'usuarios','criar','Criar usuários'),
(43,'usuarios','editar','Editar usuários'),
(44,'usuarios','excluir','Excluir usuários'),
(45,'configuracoes','ver','Visualizar configurações'),
(46,'configuracoes','editar','Editar configurações'),
(47,'site','ver','Visualizar site'),
(48,'site','criar','Criar conteúdo do site'),
(49,'site','editar','Editar conteúdo do site'),
(50,'site','excluir','Excluir conteúdo do site'),
(51,'licenciamento','ver','Visualizar licenciamento'),
(52,'licenciamento','editar','Administrar licenças'),
(53,'auditoria','ver','Visualizar auditoria'),
(54,'backup','criar','Criar backup'),
(55,'backup','exportar','Baixar backup');
/*!40000 ALTER TABLE `permissoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `produtos_emprestimo`
--

DROP TABLE IF EXISTS `produtos_emprestimo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `produtos_emprestimo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `tipo_cliente` enum('PF','PJ','AMBOS') NOT NULL DEFAULT 'AMBOS',
  `modalidade` enum('PESSOAL','EMPRESARIAL','PARCELAS_FIXAS','AMORTIZACAO','PERSONALIZADO') NOT NULL DEFAULT 'PESSOAL',
  `metodo` enum('PRICE','SAC','SIMPLES') NOT NULL DEFAULT 'PRICE',
  `taxa_mensal` decimal(10,5) NOT NULL DEFAULT 0.00000,
  `taxa_anual` decimal(10,5) NOT NULL DEFAULT 0.00000,
  `prazo_min` int(11) NOT NULL DEFAULT 1,
  `prazo_max` int(11) NOT NULL DEFAULT 60,
  `valor_min` decimal(15,2) NOT NULL DEFAULT 0.00,
  `valor_max` decimal(15,2) NOT NULL DEFAULT 0.00,
  `juros_mora_mensal` decimal(10,5) NOT NULL DEFAULT 0.00000,
  `multa_percentual` decimal(8,5) NOT NULL DEFAULT 0.00000,
  `carencia_max` int(11) NOT NULL DEFAULT 0,
  `exige_garantia` tinyint(1) NOT NULL DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `site_ativo` tinyint(1) NOT NULL DEFAULT 1,
  `descricao_site` text DEFAULT NULL,
  `requisitos_site` text DEFAULT NULL,
  `ordem_site` int(11) NOT NULL DEFAULT 0,
  `limite_legal_validado` tinyint(1) NOT NULL DEFAULT 0,
  `observacoes_juridicas` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `idx_produto_ativo` (`ativo`,`site_ativo`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produtos_emprestimo`
--

LOCK TABLES `produtos_emprestimo` WRITE;
/*!40000 ALTER TABLE `produtos_emprestimo` DISABLE KEYS */;
INSERT INTO `produtos_emprestimo` VALUES
(1,'Empréstimo pessoal','PESSOAL','PF','PESSOAL','PRICE',0.00000,0.00000,1,36,100.00,20000.00,0.00000,0.00000,0,0,1,1,'Crédito pessoal com parcelas previsíveis e análise responsável.','Documento de identificação, comprovante de renda e comprovante de residência.',1,1,'Enquadramento revisado para testes: operacao de credito com autorizacao e taxa parametrizada.','2026-11-28 12:55:06'),
(2,'Empréstimo empresarial','EMPRESARIAL','PJ','EMPRESARIAL','PRICE',0.00000,0.00000,1,36,1000.00,100000.00,0.00000,0.00000,0,1,1,1,'Capital de giro para pequenas e médias empresas.','CNPJ, contrato social, faturamento e documentos dos representantes.',2,0,'Taxa zero até revisão jurídica e enquadramento da operação.','2026-11-28 12:55:06'),
(3,'Crédito com amortização SAC','SAC','AMBOS','AMORTIZACAO','SAC',0.00000,0.00000,1,48,500.00,50000.00,0.00000,0.00000,0,0,1,1,'Parcelas decrescentes com amortização constante.','Documentação cadastral e comprovação de capacidade de pagamento.',3,0,'Taxa zero até revisão jurídica e enquadramento da operação.','2026-11-28 12:55:06');
/*!40000 ALTER TABLE `produtos_emprestimo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recuperacoes_senha`
--

DROP TABLE IF EXISTS `recuperacoes_senha`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `recuperacoes_senha` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `expira_em` datetime NOT NULL,
  `usado` tinyint(1) NOT NULL DEFAULT 0,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_recuperacao_usuario` (`usuario_id`),
  KEY `idx_recuperacao_token` (`token_hash`),
  CONSTRAINT `fk_recuperacao_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recuperacoes_senha`
--

LOCK TABLES `recuperacoes_senha` WRITE;
/*!40000 ALTER TABLE `recuperacoes_senha` DISABLE KEYS */;
/*!40000 ALTER TABLE `recuperacoes_senha` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `renegociacoes`
--

DROP TABLE IF EXISTS `renegociacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `renegociacoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(30) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `emprestimo_id` int(11) NOT NULL,
  `valor_original` decimal(15,2) NOT NULL,
  `valor_novo` decimal(15,2) NOT NULL,
  `parcelas` int(11) NOT NULL DEFAULT 1,
  `taxa` decimal(10,5) NOT NULL DEFAULT 0.00000,
  `novo_vencimento` date DEFAULT NULL,
  `acordo` text DEFAULT NULL,
  `status` enum('PENDENTE','APROVADA','CANCELADA','QUITADA') NOT NULL DEFAULT 'PENDENTE',
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `fk_reneg_cliente` (`cliente_id`),
  KEY `fk_reneg_emprestimo` (`emprestimo_id`),
  CONSTRAINT `fk_reneg_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `fk_reneg_emprestimo` FOREIGN KEY (`emprestimo_id`) REFERENCES `emprestimos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `renegociacoes`
--

LOCK TABLES `renegociacoes` WRITE;
/*!40000 ALTER TABLE `renegociacoes` DISABLE KEYS */;
/*!40000 ALTER TABLE `renegociacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solicitacoes`
--

DROP TABLE IF EXISTS `solicitacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitacoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `protocolo` varchar(30) NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `produto_id` int(11) DEFAULT NULL,
  `tipo_cliente` enum('PF','PJ') NOT NULL DEFAULT 'PF',
  `nome` varchar(180) NOT NULL,
  `cpf_cnpj` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telefone` varchar(30) DEFAULT NULL,
  `valor_solicitado` decimal(15,2) NOT NULL,
  `finalidade` varchar(255) DEFAULT NULL,
  `renda_faturamento` decimal(15,2) DEFAULT NULL,
  `origem` enum('SITE','INTERNO') NOT NULL DEFAULT 'INTERNO',
  `status` enum('NOVA','EM_ANALISE','DOCUMENTOS','APROVADA','REPROVADA') NOT NULL DEFAULT 'NOVA',
  `observacoes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `protocolo` (`protocolo`),
  KEY `fk_solicitacao_cliente` (`cliente_id`),
  KEY `fk_solicitacao_produto` (`produto_id`),
  KEY `idx_solicitacao_status` (`status`),
  KEY `idx_solicitacao_protocolo` (`protocolo`),
  CONSTRAINT `fk_solicitacao_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_solicitacao_produto` FOREIGN KEY (`produto_id`) REFERENCES `produtos_emprestimo` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solicitacoes`
--

LOCK TABLES `solicitacoes` WRITE;
/*!40000 ALTER TABLE `solicitacoes` DISABLE KEYS */;
INSERT INTO `solicitacoes` VALUES
(1,'SOL-2026-49276E',2,1,'PF','Cliente Teste Automatizado','52998224725','cliente.teste@exemplo.local','(11) 99999-9999',5000.00,'Teste automatizado',5000.00,'INTERNO','APROVADA','Fluxo ponta a ponta','2026-11-28 13:09:09','2026-11-28 13:09:09');
/*!40000 ALTER TABLE `solicitacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuario_permissao`
--

DROP TABLE IF EXISTS `usuario_permissao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuario_permissao` (
  `usuario_id` int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL,
  PRIMARY KEY (`usuario_id`,`permissao_id`),
  KEY `fk_up_perm` (`permissao_id`),
  CONSTRAINT `fk_up_perm` FOREIGN KEY (`permissao_id`) REFERENCES `permissoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_up_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuario_permissao`
--

LOCK TABLES `usuario_permissao` WRITE;
/*!40000 ALTER TABLE `usuario_permissao` DISABLE KEYS */;
/*!40000 ALTER TABLE `usuario_permissao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `perfil_id` int(11) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `tentativas_falha` int(11) NOT NULL DEFAULT 0,
  `bloqueado_ate` datetime DEFAULT NULL,
  `ultimo_acesso` datetime DEFAULT NULL,
  `lgpd_consentimento_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_usuario_perfil` (`perfil_id`),
  KEY `idx_usuario_email` (`email`),
  KEY `idx_usuario_ativo` (`ativo`),
  CONSTRAINT `fk_usuario_perfil` FOREIGN KEY (`perfil_id`) REFERENCES `perfis` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES
(1,'Administrador Demonstracao','admin@erp.local','$argon2id$v=19$m=65536,t=4,p=1$UC90NzAuZjduTldFZkdkZA$xikVZVKSH3KrYbBzhTpkAd6cfBaAlDzY3Blc9hCfGTw',1,1,0,NULL,'2026-11-28 13:29:47','2026-11-28 12:55:06','2026-11-28 12:55:06',NULL);
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'erp_emprestimos'
--

--
-- Dumping routines for database 'erp_emprestimos'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-28 13:29:47
