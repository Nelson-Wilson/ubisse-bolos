<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Ubisse Bolos Admin</title>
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
            <ul class="art-features">
                <li><img src="<?= APP_URL ?>/img/icons/check-circle.png" style="width:16px;height:16px;vertical-align:middle" alt=""> Gestão de pedidos em tempo real</li>
                <li><img src="<?= APP_URL ?>/img/icons/check-circle.png" style="width:16px;height:16px;vertical-align:middle" alt=""> Controle de estoque integrado</li>
                <li><img src="<?= APP_URL ?>/img/icons/check-circle.png" style="width:16px;height:16px;vertical-align:middle" alt=""> Agenda de produção visual</li>
                <li><img src="<?= APP_URL ?>/img/icons/check-circle.png" style="width:16px;height:16px;vertical-align:middle" alt=""> Relatórios financeiros completos</li>
            </ul>
        </div>
    </div>
    <div class="login-form-wrap">
        <div class="login-form-inner">
            <img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" style="height:48px;object-fit:contain;margin:0 auto 16px;display:block">
            <h2 class="login-title">Painel Administrativo</h2>
            <p class="login-sub">Acesse com suas credenciais</p>

            <?php foreach (get_flash() as $f): ?>
            <div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
            <?php endforeach; ?>

            <form action="<?= APP_URL ?>/admin/login" method="POST" class="form" id="loginForm">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-input" placeholder="admin@ubissebolos.co.mz" required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label">Senha</label>
                    <div class="input-eye-wrap">
                        <input type="password" name="senha" id="senhaInput" class="form-input" placeholder="••••••••" required>
                        <button type="button" class="eye-btn" onclick="toggleSenha()"><img src="<?= APP_URL ?>/img/icons/eye.png" style="width:16px;height:16px;vertical-align:middle" alt=""></button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full" id="btnLogin">
                    <span id="btnText">Entrar</span>
                    <span id="btnLoad" class="btn-loading hidden">Aguarde...</span>
                </button>
            </form>
            <p class="login-back"><a href="<?= APP_URL ?>/admin/esqueci-senha">Esqueci minha senha</a></p>
            <p class="login-back"><a href="<?= APP_URL ?>/">← Voltar ao site</a></p>
        </div>
    </div>
</div>
<script>
function toggleSenha(){
    const i=document.getElementById('senhaInput');
    i.type = i.type==='password'?'text':'password';
}
document.getElementById('loginForm').addEventListener('submit',function(){
    document.getElementById('btnText').classList.add('hidden');
    document.getElementById('btnLoad').classList.remove('hidden');
});
</script>
</body>
</html>
