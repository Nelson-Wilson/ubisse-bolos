<!DOCTYPE html>
<!-- views/client/auth/esqueci_senha.php -->
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Esqueci minha senha — Ubisse Bolos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/site.css">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-brand">
        <a href="<?= APP_URL ?>/"><img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" style="height:36px;object-fit:contain;vertical-align:middle"> </a>
    </div>
    <div class="auth-card">
        <h2 class="auth-title">Esqueci minha senha</h2>
        <p class="auth-sub">Indique o seu e-mail e enviaremos um link para redefinir a sua senha.</p>

        <?php foreach (get_flash() as $f): ?>
        <div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
        <?php endforeach; ?>

        <form action="<?= APP_URL ?>/cliente/esqueci-senha" method="POST" class="form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">E-mail</label>
                <input type="email" name="email" class="form-input" required placeholder="seu@email.com" autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Enviar link de recuperação</button>
        </form>
        <p class="auth-link"><a href="<?= APP_URL ?>/cliente/login">← Voltar ao login</a></p>
    </div>
</div>
</body>
</html>
