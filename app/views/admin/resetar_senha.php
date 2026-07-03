<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir senha — Ubisse Bolos Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/admin.css">
</head>
<body class="login-body">
<div class="login-wrap">
    <div class="login-art">
        <div class="login-art-inner">
            <img src="<?= APP_URL ?>/img/logo-icon.png" alt="Ubisse Bolos" style="width:90px;height:90px;object-fit:contain;margin-bottom:16px">
            <h1 class="art-title">Ubisse Bolos</h1>
            <p class="art-sub">Gestão inteligente da sua confeitaria</p>
        </div>
    </div>
    <div class="login-form-wrap">
        <div class="login-form-inner">
            <img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" style="height:48px;object-fit:contain;margin:0 auto 16px;display:block">
            <h2 class="login-title">Definir Nova Senha</h2>
            <p class="login-sub">Escolha uma nova senha para a sua conta de administrador.</p>

            <?php foreach (get_flash() as $f): ?>
            <div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
            <?php endforeach; ?>

            <form action="<?= APP_URL ?>/admin/resetar-senha" method="POST" class="form">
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
            <p class="login-back"><a href="<?= APP_URL ?>/admin/login">← Voltar ao login</a></p>
        </div>
    </div>
</div>
</body>
</html>
