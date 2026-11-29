<?php

declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function registrar(string $acao, string $modulo, ?string $entidade = null, ?int $entidadeId = null, array $detalhes = []): void
    {
        try {
            Database::query(
                'INSERT INTO auditoria (usuario_id, acao, modulo, entidade, entidade_id, detalhes, ip, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    self::userId(),
                    mb_substr($acao, 0, 80),
                    mb_substr($modulo, 0, 80),
                    $entidade !== null ? mb_substr($entidade, 0, 80) : null,
                    $entidadeId,
                    $detalhes === [] ? null : json_encode($detalhes, JSON_UNESCAPED_UNICODE),
                    self::ip(),
                ]
            );
        } catch (\Throwable $e) {
            error_log('Falha ao gravar auditoria: ' . $e->getMessage());
        }
    }

    public static function acessoSensivel(?int $clienteId, string $acao, ?string $finalidade = null): void
    {
        try {
            Database::query(
                'INSERT INTO acessos_sensiveis (usuario_id, cliente_id, acao, finalidade, ip, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
                [self::userId(), $clienteId, mb_substr($acao, 0, 80), $finalidade, self::ip()]
            );
        } catch (\Throwable $e) {
            error_log('Falha ao gravar acesso sensível: ' . $e->getMessage());
        }
    }

    private static function userId(): ?int
    {
        return isset($_SESSION['usuario']['id']) ? (int) $_SESSION['usuario']['id'] : null;
    }

    private static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }
}
