<?php
$nomeSistema = e(config('site_titulo', config('empresa_nome_fantasia', 'ERP Empréstimos')));
$favicon = (string) config('favicon_path', '');
?>
<!doctype html>
<html lang="pt-br" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> - <?= $nomeSistema ?></title>
    <?php if ($favicon !== ''): ?><link rel="icon" href="<?= e(asset($favicon)) ?>"><?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background: linear-gradient(135deg, #0d3b66 0%, #1f7a8c 100%); display: flex; align-items: center; justify-content: center; padding: 20px; }
        .auth-card { max-width: 440px; width: 100%; border: 0; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,.25); }
        .brand { color: #0d3b66; font-weight: 700; }
    </style>
</head>
<body>
<div>
    <?php foreach ($flash as $message): ?>
        <div class="alert alert-<?= e($message['tipo']) ?> alert-dismissible fade show" role="alert"><?= e($message['mensagem']) ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endforeach; ?>
    <div class="card auth-card">
        <div class="card-body p-4 p-sm-5">
            <div class="text-center mb-4">
                <?php $logo = (string) config('logo_path', ''); ?>
                <?php if ($logo !== ''): ?><img src="<?= e(asset($logo)) ?>" alt="Logo" class="mb-3" style="max-height:52px"><?php endif; ?>
                <div class="brand fs-4"><i class="bi bi-bank2"></i> <?= $nomeSistema ?></div>
                <div class="text-muted small">Área administrativa</div>
            </div>
            <?= $conteudo ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
