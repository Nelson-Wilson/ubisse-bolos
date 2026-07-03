<!DOCTYPE html>
<!-- views/client/auth/resetar_senha.php -->
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Redefinir senha — Ubisse Bolos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/site.css">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-brand">
        <a href="<?= APP_URL ?>/"><img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" style="height:36px;object-fit:contain;vertical-align:middle"> </a>
    </div>
    <div class="auth-card">
        <h2 class="auth-title">Definir nova senha</h2>
        <p class="auth-sub">Escolha uma nova senha para a sua conta.</p>

        <?php foreach (get_flash() as $f): ?>
        <div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
        <?php endforeach; ?>

        <form action="<?= APP_URL ?>/cliente/resetar-senha" method="POST" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= h($token) ?>">
            <div class="form-group">
                <label class="form-label">Nova senha</label>
                <input type="password" name="senha" class="form-input" required minlength="8" placeholder="••••••••">
            </div>
            <div class="form-group">
                <label class="form-label">Confirmar nova senha</label>
                <input type="password" name="confirmacao" class="form-input" required minlength="8" placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-full">Redefinir senha</button>
        </form>
        <p class="auth-link"><a href="<?= APP_URL ?>/cliente/login">← Voltar ao login</a></p>
    </div>
</div>
</body>
</html>
