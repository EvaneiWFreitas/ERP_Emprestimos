<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\LateFeeService;
use App\Services\MailService;
use App\Services\MathService;

final class CobrancaController extends Controller
{
    public function index(Request $request): void
    {
        $this->denyIfMissing('cobrancas', 'ver');
        $overdue = Database::fetchAll(
            "SELECT pa.*, c.id AS cliente_id, c.nome AS cliente_nome, c.cpf_cnpj, c.email, e.numero AS emprestimo_numero,
                    p.nome AS produto_nome, DATEDIFF(CURDATE(), pa.vencimento) AS dias_atraso
             FROM parcelas pa
             JOIN emprestimos e ON e.id = pa.emprestimo_id
             JOIN clientes c ON c.id = e.cliente_id
             LEFT JOIN produtos_emprestimo p ON p.id = e.produto_id
             WHERE pa.situacao IN ('PENDENTE','A_VENCER','VENCIDA','PARCIAL') AND pa.vencimento < CURDATE()
             ORDER BY pa.vencimento ASC"
        );
        $historico = Database::fetchAll(
            'SELECT co.*, c.nome AS cliente_nome, pa.numero AS parcela_numero
             FROM cobrancas co JOIN clientes c ON c.id = co.cliente_id
             LEFT JOIN parcelas pa ON pa.id = co.parcela_id ORDER BY co.id DESC LIMIT 100'
        );
        $this->view('admin/cobrancas/index', ['titulo' => 'Cobrança', 'overdue' => $overdue, 'historico' => $historico]);
    }

    public function form(Request $request): void
    {
        $this->denyIfMissing('cobrancas', 'criar');
        $parcelaId = (int) $request->input('parcela_id', 0);
        $parcela = $this->parcelaComProduto($parcelaId);
        if ($parcela === null) {
            $this->flash('Parcela não encontrada.', 'danger');
            $this->redirect('/cobrancas');
        }
        $encargos = $this->calcularEncargos($parcela, date('Y-m-d'));
        $this->view('admin/cobrancas/form', [
            'titulo' => 'Registrar cobrança',
            'parcela' => $parcela,
            'encargos' => $encargos,
        ]);
    }

    public function salvar(Request $request): void
    {
        $this->denyIfMissing('cobrancas', 'criar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/cobrancas');
        }
        $parcelaId = (int) $request->input('parcela_id', 0);
        $parcela = $this->parcelaComProduto($parcelaId);
        if ($parcela === null) {
            $this->flash('Parcela não encontrada.', 'danger');
            $this->redirect('/cobrancas');
        }
        $encargos = $this->calcularEncargos($parcela, date('Y-m-d'));
        $meio = in_array((string) $request->input('meio', 'INTERNO'), ['EMAIL', 'WHATSAPP', 'INTERNO', 'TELEFONE'], true) ? (string) $request->input('meio') : 'INTERNO';
        $mensagem = trim((string) $request->input('mensagem', ''));
        if (mb_strlen($mensagem) < 10) {
            $this->flash('Informe uma mensagem com pelo menos 10 caracteres.', 'danger');
            $this->redirect('/cobrancas/novo?parcela_id=' . $parcelaId);
        }
        $promessa = (string) $request->input('promessa_data', '');
        $promessa = preg_match('/^\d{4}-\d{2}-\d{2}$/', $promessa) ? $promessa : null;
        $enviado = false;
        if ($meio === 'EMAIL') {
            $email = (string) ($parcela['email'] ?? '');
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->flash('Cliente sem e-mail válido para cobrança por e-mail.', 'danger');
                $this->redirect('/cobrancas/novo?parcela_id=' . $parcelaId);
            }
            $enviado = MailService::send($email, 'Cobrança - parcela em atraso', nl2br(e($mensagem)), $mensagem);
        }
        $status = $meio === 'EMAIL' ? ($enviado ? 'ENVIADA' : 'REGISTRADA') : 'REGISTRADA';
        $assunto = mb_substr(trim((string) $request->input('assunto', 'Cobrança de parcela em atraso')), 0, 180);
        $id = Database::transaction(function () use ($parcela, $parcelaId, $meio, $assunto, $mensagem, $promessa, $status, $encargos): int {
            Database::query(
                'INSERT INTO cobrancas (cliente_id, parcela_id, meio, assunto, mensagem, promessa_data, status, usuario_id, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [$parcela['cliente_id'], $parcelaId, $meio, $assunto, $mensagem, $promessa, $status, Auth::id()]
            );
            $id = (int) Database::pdo()->lastInsertId();
            LateFeeService::registrarEncargos($encargos, [
                'parcela_id' => $parcelaId,
                'cobranca_id' => $id,
                'base_calculo' => MathService::roundMoney(max(0, (float) $parcela['valor_parcela'] - (float) $parcela['valor_pago'])),
                'dias_atraso' => (int) ($encargos['dias'] ?? 0),
                'competencia' => date('Y-m-d'),
            ]);
            return $id;
        });
        Audit::registrar('criar', 'cobrancas', 'cobrancas', $id, ['parcela_id' => $parcelaId, 'meio' => $meio, 'enviado' => $enviado]);
        $this->flash($enviado ? 'Cobrança enviada por e-mail e registrada.' : 'Cobrança registrada' . ($meio === 'EMAIL' ? ' (e-mail não enviado; verifique SMTP).' : '.'));
        $this->redirect('/cobrancas');
    }

    /** @return array<string,mixed>|null */
    private function parcelaComProduto(int $parcelaId): ?array
    {
        if ($parcelaId <= 0) {
            return null;
        }
        return Database::fetch(
            'SELECT pa.*, c.id AS cliente_id, c.nome AS cliente_nome, c.email, e.numero AS emprestimo_numero,
                    pr.nome AS produto_nome, pr.taxa_mensal, pr.taxa_anual, pr.juros_mora_mensal,
                    pr.multa_percentual, pr.limite_legal_validado, pr.observacoes_juridicas, pr.prazo_max
             FROM parcelas pa JOIN emprestimos e ON e.id = pa.emprestimo_id
             JOIN clientes c ON c.id = e.cliente_id
             LEFT JOIN produtos_emprestimo pr ON pr.id = e.produto_id WHERE pa.id = ?',
            [$parcelaId]
        );
    }

    /** @param array<string,mixed> $parcela @return array{dias:int,juros:float,multa:float,total:float,aplicavel:bool,memoria:string} */
    private function calcularEncargos(array $parcela, string $data): array
    {
        return LateFeeService::calculate(
            MathService::roundMoney(max(0, (float) $parcela['valor_parcela'] - (float) $parcela['valor_pago'])),
            (string) $parcela['vencimento'],
            $data,
            $parcela
        );
    }

    public function promessa(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('cobrancas', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/cobrancas');
        }
        $data = (string) $request->input('promessa_data', '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            $this->flash('Data inválida.', 'danger');
            $this->redirect('/cobrancas');
        }
        Database::query("UPDATE cobrancas SET promessa_data = ?, status = 'PROMETIDA' WHERE id = ?", [$data, $id]);
        Audit::registrar('editar', 'cobrancas', 'cobrancas', $id, ['promessa_data' => $data]);
        $this->flash('Promessa de pagamento registrada.');
        $this->redirect('/cobrancas');
    }

    public function concluir(Request $request): void
    {
        $id = (int) $request->param('id', 0);
        $this->denyIfMissing('cobrancas', 'editar');
        if (!$this->validateCsrf($request)) {
            $this->flash('Token inválido.', 'danger');
            $this->redirect('/cobrancas');
        }
        Database::query("UPDATE cobrancas SET status = 'CONCLUIDA' WHERE id = ?", [$id]);
        Audit::registrar('editar', 'cobrancas', 'cobrancas', $id, ['status' => 'CONCLUIDA']);
        $this->flash('Cobrança concluída.');
        $this->redirect('/cobrancas');
    }
}
