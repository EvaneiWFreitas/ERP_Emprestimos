# ERP Empréstimos

ERP profissional para gestão de empréstimos PF e PJ, com site institucional administrável, painel financeiro, cálculo de amortização, controle de mora, cobranças, contratos, relatórios, LGPD e licenciamento.

## Estado atual

- Backend em PHP 8.2+ puro, PDO/MySQL, sem framework.
- Frontend em Bootstrap 5, Chart.js e DataTables.
- Dependências via Composer: PHPMailer e TCPDF.
- Testes automatizados com PHPUnit 11.
- Instalação local validada no XAMPP: PHP 8.5.13, MySQL 8, Apache.
- Site público: `http://localhost/ERP_Emprestimos/site`.
- Painel: `http://localhost/ERP_Emprestimos/login`.
- Instalador: `http://localhost/ERP_Emprestimos/install`.
- Instalação já finalizada: `storage/installed.lock`.

## Requisitos

- Windows 10+, XAMPP com Apache e MySQL.
- PHP 8.2+ com `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `curl`, `zip`.
- Composer.
- MySQL/MariaDB com banco `erp_emprestimos` e collation `utf8mb4_unicode_ci`.

## Instalação no XAMPP

1. Coloque o projeto em:

```text
C:\xampp\htdocs\ERP_Emprestimos
```

2. Inicie Apache e MySQL no XAMPP.

3. Instale as dependências:

```bat
cd C:\xampp\htdocs\ERP_Emprestimos
composer install
```

4. Copie `.env.example` para `.env` e ajuste `DB_HOST`, `DB_NAME`, `DB_USER` e `DB_PASS`.

5. Acesse `http://localhost/ERP_Emprestimos/install`.

6. Após a instalação, remova o acesso ao diretório `install/` em produção.

### Banco manual

Se preferir importar pelo phpMyAdmin ou MySQL CLI:

```bat
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS erp_emprestimos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
"C:\xampp\mysql\bin\mysql.exe" -u root erp_emprestimos < database\erp_emprestimos.sql
"C:\xampp\mysql\bin\mysql.exe" -u root erp_emprestimos < database\seeds\seed_inicial.sql
```

## Migração de instalações existentes

Para bancos criados antes das correções de consistência:

```bat
"C:\xampp\mysql\bin\mysql.exe" -u root erp_emprestimos -e "SOURCE C:/xampp/htdocs/ERP_Emprestimos/database/migrations/001_correcoes.sql"
```

A migração é idempotente e aplica:

- Colunas `pagamento_id`, `cobranca_id` e `estornado` em `encargos`.
- Índices únicos por origem e tipo de encargo.
- Permissões de `renegociacoes`.
- Configurações `limite_desconto_percentual` e `teto_juros_contratados_mensal_percentual`.
- Status `PENDENTE` no enum de `licencas`.

## Acesso de demonstração

Usuário local existente:

```text
E-mail: admin@erp.local
Senha:  Admin12345
```

Altere essa senha antes de qualquer uso fora do ambiente local.

## Módulos implementados

- Site público com banners, produtos, simulador, FAQ, notícias, contato e páginas institucionais.
- Administração do site por CRUD genérico com permissões.
- Dashboard com indicadores e gráficos.
- Clientes PF/PJ com validação de CPF/CNPJ e documentos.
- Solicitações e análise de crédito.
- Produtos, empréstimos, contratos e aditivos.
- Parcelas com PRICE, SAC e juros simples.
- Pagamentos parciais, antecipados, descontos justificados e estornos.
- Encargos de mora separados em `JUROS_MORA` e `MULTA`, com memória de cálculo.
- Cobranças, promessas e renegociações.
- Financeiro: contas bancárias, caixas, movimentações, despesas e contas a pagar.
- Relatórios CSV e PDF.
- Usuários, perfis, permissões, auditoria e acesso sensível.
- LGPD: consentimento, exportação e revogação.
- Backup e restauração.
- Licenciamento com assinatura digital e bloqueio automático.

## Rotas principais

```text
/site
/login
/dashboard
/clientes
/solicitacoes
/emprestimos
/parcelas
/pagamentos
/pagamentos/novo
/cobrancas
/renegociacoes
/aditivos
/financeiro
/relatorios
/contratos
/site-admin
/usuarios
/auditoria
/lgpd
/backup
/licenciamento
/gerenciar/{recurso}
```

## Cálculos financeiros

A amortização usa `bcmath` com 10 casas decárias e arredondamento monetário apenas na saída.

- PRICE: parcela constante.
- SAC: amortização constante, parcelas decrescentes.
- SIMPLES: juros lineares sobre o principal.
- Frequências: `SEMANAL`, `QUINZENAL`, `BIMENSAL`, `TRIMESTRAL`, `SEMESTRAL` e `ANUAL`.
- Conversão de taxa mensal para a frequência equivalente.

Exemplo validado:

```text
Principal 10.000,00 | 1,5% a.m. | 12 parcelas mensais
PRICE   parcela 916,80 | total 11.001,61
SAC     parcela 983,33 | total 10.975,00
SIMPLES parcela 983,33 | total 11.800,00
```

## Encargos e conformidade

- Juros contratuais e juros de mora são tratados separadamente.
- Encargos de mora só são aplicados quando o produto está marcado como juridicamente validado.
- `LegalComplianceService` valida taxa anual equivalente, teto de mora, multa, prazo e enquadramento jurídico.
- Configurações parametrizáveis:
  - `teto_encargos_mensal_percentual`.
  - `proporcionalidade_diaria`.
  - `teto_juros_contratados_mensal_percentual`.
  - `limite_desconto_percentual`.
- Pagamentos não aceitam juros ou multa informados pelo usuário; os valores são sempre recalculados no servidor.
- Desconto exige justificativa e respeita o limite percentual da parcela.
- Estorno recalcula parcela, situação, encargos e saldo financeiro.

Antes de uso comercial, valide taxas, multas, enquadramento regulatório e cláusulas com profissional jurídico e contábil. A legislação aplicável pode incluir Banco Central, Código Civil, CDC, LGPD e normas tributárias.

## Licenciamento

O modelo seguro exige que a chave privada de assinatura exista **apenas no servidor central do proprietário do software**.

- A instalação do cliente valida licenças usando apenas `config/license_public.pem`.
- O payload assinado contém chave, installation id, proprietário, empresa, CNPJ, ativação, vencimento e dias contratados.
- O campo `status` não faz parte do payload assinado.
- Licenças assinadas antes dessa correção são aceitas uma vez como formato legado e reassinadas automaticamente.
- Por padrão, o instalador cria uma licença `PENDENTE`, sem assinatura, aguardando ativação pelo proprietário.
- Para emissão local de demonstração, marque a opção no instalador ou configure `LICENSE_LOCAL_SIGNING=true`. Isso gera `storage/licensing/private.pem` apenas nesse servidor e não deve ser usado em produção.

Variáveis relevantes:

```env
LICENSE_PRIVATE_KEY=
LICENSE_LOCAL_SIGNING=false
```

`LICENSE_PRIVATE_KEY` pode apontar para um arquivo de chave privada externo. Se estiver vazio e `LICENSE_LOCAL_SIGNING=false`, qualquer operação que precise assinar licença falha com mensagem explícita.

Quando a licença expira, operações de escrita são bloqueadas. Permanece o acesso de consulta, renovação e exportação, conforme requisito do projeto.

## Segurança

- Senhas com `password_hash(PASSWORD_ARGON2ID)`.
- Sessão com `HttpOnly`, `SameSite=Lax` e regeneração no login.
- CSRF em formulários, AJAX (`jQuery` e `fetch`) e rotas POST.
- Consultas preparadas com PDO.
- Sanitização de HTML em conteúdos administráveis.
- Controle de permissões por módulo e ação.
- Auditoria de operações sensíveis.
- Logs em `storage/logs/error.log`.
- Backups em `storage/backups/`.
- `.env`, chave privada, logs, backups e uploads ignorados pelo Git.

## Testes

Executar suíte completa:

```bat
vendor\bin\phpunit.bat --testdox
```

Última execução local: `OK (18 tests, 50 assertions)`.

Cobertura atual:

- Amortização PRICE, SAC, SIMPLES e frequência trimestral.
- Auth por nível de perfil e permissão de leitura.
- CPF e CNPJ.
- Encargos de mora e validação jurídica.
- Compatibilidade e adulteração de assinatura de licença.
- Pagamento sem parcela e regras de desconto.

Lint de todos os arquivos PHP exceto `vendor/`:

```bat
Get-ChildItem -Path app,config,database,install,routes,tests -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Para carregar o bootstrap em scripts CLI sem disparar o roteador:

```php
define('ERP_NO_DISPATCH', true);
require 'config/bootstrap.php';
```

## Estrutura

```text
app/
  Controllers/
  Core/
  Helpers/
  Middleware/
  Services/
  Views/
config/
database/
  migrations/
  seeds/
  erp_emprestimos.sql
install/
public/
  assets/
  index.php
routes/
storage/
tests/
vendor/
```

## Desenvolvedor

Evanei Freitas - William Nascimento.

## Licença

Licença a definir pelo proprietário do software. Uso, distribuição, modificação e comercialização devem obedecer às condições estabelecidas pelo titular dos direitos.
