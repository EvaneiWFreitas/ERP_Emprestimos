<?php

declare(strict_types=1);

namespace Tests;

use App\Controllers\CreditController;
use App\Controllers\PagamentoController;
use App\Core\Database;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class PagamentoControllerTest extends TestCase
{
    private int $clienteId = 0;
    private int $emprestimoId = 0;
    private int $parcelaId = 0;
    private int $produtoId = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $suffix = strtoupper(bin2hex(random_bytes(4)));
        Database::query(
            "INSERT INTO clientes (codigo, nome, tipo, cpf_cnpj, status, created_at) VALUES (?, ?, 'PF', ?, 'ativo', NOW())",
            ['CLI-TEST-' . $suffix, 'Cliente Teste Pagamento ' . $suffix, 'QA' . $suffix]
        );
        $this->clienteId = (int) Database::pdo()->lastInsertId();
        Database::query(
            "INSERT INTO clientes_pf (cliente_id, nome_completo, renda_mensal) VALUES (?, ?, 1000.00)",
            [$this->clienteId, 'Cliente Teste Pagamento ' . $suffix]
        );
        Database::query(
            "INSERT INTO emprestimos (numero, cliente_id, tipo_cliente, valor_solicitado, valor_aprovado, taxa_mensal, taxa_anual, metodo, parcelas, frequencia, data_liberacao, primeiro_vencimento, valor_parcela, valor_juros, total_a_pagar, status, created_at)
             VALUES (?, ?, 'PF', 1000.00, 1000.00, 0, 0, 'PRICE', 1, 'MENSAL', '2026-11-29', '2026-12-29', 1000.00, 0, 1000.00, 'LIBERADO', NOW())",
            ['EMP-TEST-' . $suffix, $this->clienteId]
        );
        $this->emprestimoId = (int) Database::pdo()->lastInsertId();
        Database::query(
            "INSERT INTO parcelas (emprestimo_id, numero, vencimento, valor_principal, valor_juros, valor_parcela, situacao, created_at)
             VALUES (?, 1, '2026-12-29', 1000.00, 0, 1000.00, 'A_VENCER', NOW())",
            [$this->emprestimoId]
        );
        $this->parcelaId = (int) Database::pdo()->lastInsertId();
    }

    protected function tearDown(): void
    {
        if ($this->parcelaId > 0) {
            Database::query('DELETE FROM parcelas WHERE id = ?', [$this->parcelaId]);
        }
        if ($this->emprestimoId > 0) {
            Database::query('DELETE FROM emprestimos WHERE id = ?', [$this->emprestimoId]);
        }
        if ($this->clienteId > 0) {
            Database::query('DELETE FROM clientes WHERE id = ?', [$this->clienteId]);
        }
        if ($this->produtoId > 0) {
            Database::query('DELETE FROM produtos_emprestimo WHERE id = ?', [$this->produtoId]);
        }
        parent::tearDown();
    }

    /** @return array<string,mixed> */
    private function calcular(int $parcelaId, float $valor, float $desconto, string $justificativa): array
    {
        $controller = new PagamentoController();
        $metodo = new ReflectionMethod($controller, 'calcularValor');

        return (array) $metodo->invoke($controller, $parcelaId, '2026-11-29', $valor, $desconto, $justificativa);
    }

    public function testPagamentoSemParcelaNaoGeraEncargos(): void
    {
        $resultado = $this->calcular(0, 100.0, 0.0, '');

        self::assertEqualsWithDelta(100.0, $resultado['valor'], 0.01);
        self::assertEqualsWithDelta(0.0, $resultado['juros'], 0.01);
        self::assertEqualsWithDelta(0.0, $resultado['multa'], 0.01);
    }

    public function testDescontoExigeJustificativa(): void
    {
        $resultado = $this->calcular($this->parcelaId, 100.0, 10.0, '');

        self::assertArrayHasKey('erro', $resultado);
        self::assertStringContainsString('justificativa', $resultado['erro']);
    }

    public function testDescontoRespeitaLimiteParametrizado(): void
    {
        $resultado = $this->calcular($this->parcelaId, 400.0, 200.0, 'Desconto comercial autorizado');

        self::assertArrayHasKey('erro', $resultado);
        self::assertStringContainsString('limite', $resultado['erro']);
    }

    public function testUpdateTableRespeitaChavePrimariaClienteId(): void
    {
        $linhas = Database::updateTable('clientes_pf', $this->clienteId, ['renda_mensal' => 2500.0]);
        $renda = (float) Database::scalar('SELECT renda_mensal FROM clientes_pf WHERE cliente_id = ?', [$this->clienteId]);

        self::assertSame(1, $linhas);
        self::assertEqualsWithDelta(2500.0, $renda, 0.01);
    }

    public function testGeracaoCriaAnaliseQuandoSolicitacaoAprovadaNaoTemAnalise(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(4)));
        Database::query(
            "INSERT INTO produtos_emprestimo (nome, codigo, valor_min, valor_max, prazo_min, prazo_max, limite_legal_validado)
             VALUES (?, ?, 100.00, 20000.00, 1, 36, 1)",
            ['Produto QA ' . $suffix, 'PROD-QA-' . $suffix]
        );
        $this->produtoId = (int) Database::pdo()->lastInsertId();
        Database::query(
            "INSERT INTO solicitacoes (protocolo, cliente_id, produto_id, tipo_cliente, nome, cpf_cnpj, valor_solicitado, renda_faturamento, status, created_at)
             VALUES (?, ?, ?, 'PF', ?, '111.444.777-35', 1700.00, 5000.00, 'APROVADA', NOW())",
            ['SOL-QA-' . $suffix, $this->clienteId, $this->produtoId, 'Cliente QA ' . $suffix]
        );
        $solicitacao = Database::fetch('SELECT * FROM solicitacoes WHERE id = ?', [(int) Database::pdo()->lastInsertId()]);
        $produto = Database::fetch('SELECT * FROM produtos_emprestimo WHERE id = ?', [$this->produtoId]);
        $metodo = new ReflectionMethod(new CreditController(), 'garantirAnaliseAprovada');
        $analise = $metodo->invoke(new CreditController(), $solicitacao, $produto);

        self::assertSame('APROVADA', $analise['decisao']);
        self::assertEqualsWithDelta(1700.0, (float) $analise['valor_aprovado'], 0.01);
        self::assertSame(36, (int) $analise['prazo_aprovado']);
    }
}
