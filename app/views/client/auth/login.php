<!DOCTYPE html>
<!-- views/auth/login.php -->
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Entrar — Ubisse Bolos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/site.css">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-brand">
        <a href="<?= APP_URL ?>/"><img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" style="height:36px;object-fit:contain;vertical-align:middle"> </a>
    </div>
    <div class="auth-card">
        <h2 class="auth-title">Bem-vindo de volta!</h2>
        <p class="auth-sub">Entre na sua conta para continuar</p>

        <?php foreach (get_flash() as $f): ?>
        <div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
        <?php endforeach; ?>

        <form action="<?= APP_URL ?>/cliente/login" method="POST" class="form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">E-mail</label>
                <input type="email" name="email" class="form-input" required placeholder="seu@email.com" autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Senha</label>
                <div class="input-eye-wrap">
                    <input type="password" name="senha" id="senhaInput" class="form-input" required placeholder="••••••••">
                    <button type="button" class="eye-btn" onclick="document.getElementById('senhaInput').type==='password'?document.getElementById('senhaInput').type='text':document.getElementById('senhaInput').type='password'"><img src="<?= APP_URL ?>/img/icons/eye.png" style="width:16px;height:16px;vertical-align:middle" alt=""></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-full">Entrar</button>
        </form>
        <p class="auth-link">Não tem conta? <a href="<?= APP_URL ?>/cliente/registro">Criar conta grátis</a></p>
        <p class="auth-link"><a href="<?= APP_URL ?>/cliente/esqueci-senha">Esqueci minha senha</a></p>
        <p class="auth-link"><a href="<?= APP_URL ?>/">← Voltar ao site</a></p>
    </div>
</div>
</body>
</html>

<?php /* ---- REGISTRO ---- */ ?>
<?php if (false): // Flag para reutilizar o arquivo; não executado. Arquivo real: auth/registro.php ?>
<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Criar Conta — Ubisse Bolos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/site.css">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-brand"><a href="<?= APP_URL ?>/"><img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" style="height:36px;object-fit:contain;vertical-align:middle"> </a></div>
    <div class="auth-card">
        <h2 class="auth-title">Criar conta</h2>
        <form action="<?= APP_URL ?>/cliente/registro" method="POST" class="form">
            <?= csrf_field() ?>
            <div class="form-group"><label class="form-label">Nome Completo</label><input type="text" name="nome" class="form-input" required></div>
            <div class="form-group"><label class="form-label">E-mail</label><input type="email" name="email" class="form-input" required></div>
            <div class="form-group"><label class="form-label">Telefone</label><input type="tel" name="telefone" class="form-input" placeholder="+258 84 000 0000"></div>
            <div class="form-group"><label class="form-label">Senha</label><input type="password" name="senha" class="form-input" required minlength="8"></div>
            <button type="submit" class="btn btn-primary btn-full">Criar Conta</button>
        </form>
        <p class="auth-link">Já tem conta? <a href="<?= APP_URL ?>/cliente/login">Entrar</a></p>
    </div>
</div>
</body>
</html>
<?php endif; ?>
