<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Env;

final class LicenseService
{
    private const KEY_TTL_TOLERANCE = 300;

    public static function privateKeyPath(): string
    {
        $configured = (string) Env::get('LICENSE_PRIVATE_KEY', '');
        if ($configured !== '') {
            return $configured;
        }
        if (!self::allowLocalSigning()) {
            throw new \RuntimeException('Chave privada não configurada. A assinatura deve ser emitida pelo servidor central do proprietário.');
        }

        return ROOT_PATH . 'storage/licensing/private.pem';
    }

    private static function allowLocalSigning(): bool
    {
        return filter_var(Env::get('LICENSE_LOCAL_SIGNING', 'false'), FILTER_VALIDATE_BOOLEAN);
    }

    public static function publicKeyPath(): string
    {
        return ROOT_PATH . 'config/license_public.pem';
    }

    public static function generateKey(): string
    {
        $part = static fn (): string => strtoupper(bin2hex(random_bytes(2)));

        return 'ERP-' . $part() . '-' . $part() . '-' . $part() . '-' . $part();
    }

    public static function generateInstallationId(): string
    {
        return bin2hex(random_bytes(10));
    }

    public static function signLicense(array $row): string
    {
        return self::signPayload(self::payloadFrom($row));
    }

    public static function ensureKeyPair(): void
    {
        $privatePath = self::privateKeyPath();
        $publicPath = self::publicKeyPath();
        if (is_file($privatePath) && is_file($publicPath)) {
            return;
        }
        if (!self::allowLocalSigning()) {
            throw new \RuntimeException('Chave privada externa não encontrada. Este servidor não pode gerar chaves de licenciamento.');
        }

        $dir = dirname($privatePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }

        $args = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $config = (string) Env::get('OPENSSL_CONF', '');
        if ($config === '' && is_file('C:/xampp/php/extras/openssl/openssl.cnf')) {
            $config = 'C:/xampp/php/extras/openssl/openssl.cnf';
        }
        if ($config !== '') {
            $args['config'] = $config;
        }
        $resource = openssl_pkey_new($args);
        if ($resource === false) {
            throw new \RuntimeException('Não foi possível gerar o par de chaves da licença.');
        }
        if (!openssl_pkey_export($resource, $private, null, $args)) {
            throw new \RuntimeException('Não foi possível exportar a chave privada da licença.');
        }
        $details = openssl_pkey_get_details($resource);
        if (!is_array($details) || !isset($details['key'])) {
            throw new \RuntimeException('Não foi possível extrair a chave pública da licença.');
        }

        file_put_contents($privatePath, $private, LOCK_EX);
        chmod($privatePath, 0600);
        file_put_contents($publicPath, $details['key'], LOCK_EX);
        chmod($publicPath, 0644);
    }

    private static function signPayload(array $payload): string
    {
        self::ensureKeyPair();
        $private = openssl_pkey_get_private(file_get_contents(self::privateKeyPath()) ?: '');
        if ($private === false) {
            throw new \RuntimeException('Chave privada de licenciamento inválida.');
        }
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $signature = '';
        if (!openssl_sign((string) $json, $signature, $private, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Falha ao assinar licença.');
        }
        return rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    }

    public static function verifyPayload(array $payload, string $signature): bool
    {
        $public = openssl_pkey_get_public(file_get_contents(self::publicKeyPath()) ?: '');
        if ($public === false) {
            return false;
        }
        $decoded = base64_decode(str_pad(strtr($signature, '-_', '+/'), (int) (4 - strlen($signature) % 4) % 4, '='), true);
        if ($decoded === false) {
            return false;
        }
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return openssl_verify((string) $json, $decoded, $public, OPENSSL_ALGO_SHA256) === 1;
    }

    public static function payloadFrom(array $row): array
    {
        return [
            'chave' => $row['chave'],
            'installation_id' => $row['installation_id'],
            'proprietario' => $row['proprietario'],
            'empresa_licenciada' => $row['empresa_licenciada'],
            'cnpj' => $row['cnpj'],
            'data_ativacao' => $row['data_ativacao'],
            'data_vencimento' => $row['data_vencimento'],
            'dias_contratados' => (int) $row['dias_contratados'],
        ];
    }

    private static function legacyPayloadFrom(array $row): array
    {
        $payload = self::payloadFrom($row);
        $payload['status'] = (string) $row['status'];

        return $payload;
    }

    private static function verifyCurrentOrLegacy(array $row): bool
    {
        $signature = (string) $row['assinatura'];
        if (self::verifyPayload(self::payloadFrom($row), $signature)) {
            return true;
        }
        if (!self::verifyPayload(self::legacyPayloadFrom($row), $signature)) {
            return false;
        }
        if ($signature !== '' && isset($row['id'])) {
            Database::query('UPDATE licencas SET assinatura = ? WHERE id = ?', [self::signLicense($row), $row['id']]);
        }

        return true;
    }

    public static function issue(array $data): array
    {
        self::ensureKeyPair();
        $dias = max(1, (int) ($data['dias'] ?? 30));
        $activation = date('Y-m-d H:i:s');
        $expiry = date('Y-m-d H:i:s', time() + $dias * 86400);
        $licenseKey = self::generateKey();
        $installationId = self::generateInstallationId();

        $row = [
            'chave' => $licenseKey,
            'installation_id' => $installationId,
            'proprietario' => (string) ($data['proprietario'] ?? ''),
            'empresa_licenciada' => (string) ($data['empresa_licenciada'] ?? ''),
            'cnpj' => (string) ($data['cnpj'] ?? ''),
            'data_ativacao' => $activation,
            'data_vencimento' => $expiry,
            'dias_contratados' => $dias,
            'status' => 'ATIVA',
        ];
        $row['assinatura'] = self::signLicense($row);

        $id = Database::query(
            'INSERT INTO licencas (proprietario, empresa_licenciada, cnpj, chave, installation_id, data_ativacao,
             data_vencimento, dias_contratados, status, assinatura, email_suporte, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                $row['proprietario'], $row['empresa_licenciada'], $row['cnpj'], $row['chave'], $row['installation_id'],
                $row['data_ativacao'], $row['data_vencimento'], $row['dias_contratados'], $row['status'],
                $row['assinatura'], (string) ($data['email_suporte'] ?? 'suporte@exemplo.local'),
            ]
        )->rowCount() > 0 ? (int) Database::pdo()->lastInsertId() : 0;

        $row['id'] = $id;
        self::history($id, 'ativacao', "Ativação por {$dias} dias");
        return $row;
    }

    public static function current(): ?array
    {
        return Database::fetch('SELECT * FROM licencas ORDER BY id DESC LIMIT 1');
    }

    public static function validate(): array
    {
        $row = self::current();
        $result = ['valida' => false, 'status' => 'SEM_LICENCA', 'motivo' => 'Nenhuma licença emitida.', 'linha' => null, 'dias_restantes' => 0];
        if (!$row) {
            return $result;
        }

        $result['linha'] = $row;
        $result['dias_restantes'] = max(0, (int) floor(((strtotime((string) $row['data_vencimento']) ?: time()) - time()) / 86400));
        if ((string) $row['assinatura'] === '') {
            $result['status'] = 'PENDENTE';
            $result['motivo'] = 'Licença aguardando ativação e assinatura pelo proprietário do software.';

            return $result;
        }

        if (!self::verifyCurrentOrLegacy($row)) {
            $result['motivo'] = 'Assinatura digital da licença inválida.';
            $result['status'] = 'INVALIDA';
            $result['linha'] = $row;
            return $result;
        }

        if (!self::clockIsTrusted()) {
            $result['motivo'] = 'Inconsistência detectada na data do servidor. Acione o suporte.';
            $result['status'] = 'BLOQUEADA';
            $result['linha'] = $row;
            return $result;
        }

        $expiry = strtotime((string) $row['data_vencimento']) ?: 0;
        $remaining = (int) floor(($expiry - time()) / 86400);
        $result['linha'] = $row;
        $result['dias_restantes'] = max(0, $remaining);

        if ($row['status'] === 'SUSPENSA') {
            $result['motivo'] = 'Licença suspendida pelo proprietário.';
            $result['status'] = 'SUSPENSA';
            return $result;
        }
        if ($expiry <= time()) {
            $result['motivo'] = 'Licença vencida em ' . data_br($row['data_vencimento']) . '.';
            $result['status'] = 'EXPIRADA';
            if ($row['status'] !== 'EXPIRADA') {
                Database::query("UPDATE licencas SET status = 'EXPIRADA' WHERE id = ?", [$row['id']]);
                self::history((int) $row['id'], 'expiracao', 'Licença expirada automaticamente');
            }
            return $result;
        }

        $result['valida'] = true;
        $result['status'] = 'ATIVA';
        $result['motivo'] = 'Licença ativa.';
        return $result;
    }

    public static function clockIsTrusted(): bool
    {
        $now = time();
        $last = (int) config('licenca_ultimo_horario', '0');
        if ($last > 0 && $now < $last - self::KEY_TTL_TOLERANCE) {
            error_log('Licença: relógio do servidor retrocedeu em relação à última referência.');
            return false;
        }
        if ($last > 0 && $now - $last > self::KEY_TTL_TOLERANCE) {
            error_log('Licença: salto temporal para frente detectado; nova referência registrada.');
        }
        if ($last === 0 || abs($now - $last) > self::KEY_TTL_TOLERANCE) {
            config_set('licenca_ultimo_horario', (string) $now, 'licenciamento');
        }
        return true;
    }

    public static function changeStatus(int $id, string $action, int $dias = 0): void
    {
        $license = Database::fetch('SELECT * FROM licencas WHERE id = ?', [$id]);
        if (!$license) {
            throw new \RuntimeException('Licença não encontrada.');
        }

        if ($action === 'suspender') {
            Database::query("UPDATE licencas SET status = 'SUSPENSA' WHERE id = ?", [$id]);
        } elseif ($action === 'reativar') {
            Database::query("UPDATE licencas SET status = 'ATIVA' WHERE id = ?", [$id]);
        } elseif ($action === 'prorrogar' || $action === 'renovar') {
            $dias = max(1, $dias);
            $base = $action === 'renovar' || strtotime((string) $license['data_vencimento']) < time()
                ? time() : strtotime((string) $license['data_vencimento']);
            $expiry = date('Y-m-d H:i:s', $base + $dias * 86400);
            Database::query("UPDATE licencas SET data_vencimento = ?, dias_contratados = dias_contratados + ?, status = 'ATIVA' WHERE id = ?", [$expiry, $dias, $id]);
        } else {
            throw new \RuntimeException('Ação de licença inválida.');
        }

        $updated = Database::fetch('SELECT * FROM licencas WHERE id = ?', [$id]);
        if ($updated) {
            $signature = self::signLicense($updated);
            Database::query('UPDATE licencas SET assinatura = ? WHERE id = ?', [$signature, $id]);
        }
        self::history($id, $action, 'Ação administrativa registrada');
        Audit::registrar('licenca_' . $action, 'licenciamento', 'licencas', $id);
    }

    public static function history(int $licenseId, string $action, string $details): void
    {
        Database::query(
            'INSERT INTO historico_licencas (licenca_id, acao, detalhes, usuario_id, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$licenseId, mb_substr($action, 0, 80), $details, \App\Core\Auth::id()]
        );
    }
}
