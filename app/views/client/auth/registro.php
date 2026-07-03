<!DOCTYPE html>
<html lang="pt-MZ">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Criar Conta — Ubisse Bolos</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@800&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/css/site.css">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-brand"><a href="<?= APP_URL ?>/"><img src="<?= APP_URL ?>/img/logo-horizontal.png" alt="Ubisse Bolos" style="height:36px;object-fit:contain;vertical-align:middle"> </a></div>
    <div class="auth-card">
        <h2 class="auth-title">Criar Conta</h2>
        <p class="auth-sub">Junte-se a nós e receba ofertas exclusivas!</p>

        <?php foreach (get_flash() as $f): ?>
        <div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
        <?php endforeach; ?>

        <form action="<?= APP_URL ?>/cliente/registro" method="POST" class="form" id="regForm">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Nome Completo <span style="color:var(--red)">*</span></label>
                <input type="text" name="nome" class="form-input" required placeholder="Fátima Machava" minlength="3" autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">E-mail <span style="color:var(--red)">*</span></label>
                <input type="email" name="email" class="form-input" required placeholder="seu@email.com">
            </div>
            <div class="form-group">
                <label class="form-label">Telefone</label>
                <input type="tel" name="telefone" class="form-input" placeholder="+258 84 000 0000">
            </div>
            <div class="form-group">
                <label class="form-label">Senha <span style="color:var(--red)">*</span></label>
                <div class="input-eye-wrap">
                    <input type="password" name="senha" id="senhaReg" class="form-input" required minlength="8" placeholder="Mínimo 8 caracteres">
                    <button type="button" class="eye-btn" onclick="togglePwd('senhaReg')"><img src="<?= APP_URL ?>/img/icons/eye.png" style="width:16px;height:16px;vertical-align:middle" alt=""></button>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Confirmar Senha <span style="color:var(--red)">*</span></label>
                <div class="input-eye-wrap">
                    <input type="password" name="senha_confirm" id="senhaConf" class="form-input" required placeholder="Repita a senha">
                    <button type="button" class="eye-btn" onclick="togglePwd('senhaConf')"><img src="<?= APP_URL ?>/img/icons/eye.png" style="width:16px;height:16px;vertical-align:middle" alt=""></button>
                </div>
                <small id="senhaMatch" style="font-size:12px;margin-top:4px;display:block"></small>
            </div>
            <button type="submit" class="btn btn-primary btn-full" id="btnReg">Criar Conta</button>
        </form>
        <p class="auth-link">Já tem conta? <a href="<?= APP_URL ?>/cliente/login">Entrar</a></p>
        <p class="auth-link"><a href="<?= APP_URL ?>/">← Voltar ao site</a></p>
    </div>
</div>
<script>
function togglePwd(id) {
    const i = document.getElementById(id);
    i.type = i.type === 'password' ? 'text' : 'password';
}
// Verificar senhas em tempo real
document.getElementById('senhaConf').addEventListener('input', function() {
    const s1 = document.getElementById('senhaReg').value;
    const msg = document.getElementById('senhaMatch');
    if (!this.value) { msg.textContent = ''; return; }
    if (s1 === this.value) {
        msg.style.color = '#10b981'; msg.textContent = 'Senhas conferem';
    } else {
        msg.style.color = '#ef4444'; msg.textContent = 'Senhas não conferem';
    }
});
document.getElementById('regForm').addEventListener('submit', function(e) {
    const s1 = document.getElementById('senhaReg').value;
    const s2 = document.getElementById('senhaConf').value;
    if (s1 !== s2) { e.preventDefault(); alert('As senhas não conferem!'); return; }
    const btn = document.getElementById('btnReg');
    btn.disabled = true; btn.textContent = 'A criar conta...';
});
</script>
</body>
</html>
