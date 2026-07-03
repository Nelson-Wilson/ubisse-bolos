<?php /* views/client/conta/perfil.php */ $titulo = 'Meu Perfil'; ?>
<div class="container conta-wrap">
    <div class="conta-header">
        <div class="conta-avatar"><?= strtoupper(substr($cliente['nome'], 0, 1)) ?></div>
        <div><h1 class="conta-nome">Meu Perfil</h1><p class="conta-email"><?= h($cliente['email']) ?></p></div>
    </div>

    <?php foreach (get_flash() as $f): ?>
    <div class="alert alert-<?= $f['tipo'] ?>"><?= h($f['mensagem']) ?></div>
    <?php endforeach; ?>

    <div class="card" style="max-width:560px">
        <div class="card-body">
            <form action="<?= APP_URL ?>/cliente/perfil" method="POST" enctype="multipart/form-data" class="form">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label required">Nome completo</label>
                    <input type="text" name="nome" class="form-input" value="<?= h($cliente['nome']) ?>" required minlength="3">
                </div>
                <div class="form-group">
                    <label class="form-label">E-mail</label>
                    <input type="email" class="form-input" value="<?= h($cliente['email']) ?>" disabled>
                    <small class="text-muted">O e-mail não pode ser alterado. Contacte o suporte se necessário.</small>
                </div>
                <div class="form-group">
                    <label class="form-label">Telefone</label>
                    <input type="text" name="telefone" class="form-input" value="<?= h($cliente['telefone'] ?? '') ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">NUIT</label>
                        <input type="text" name="nuit" class="form-input" value="<?= h($cliente['nuit'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Data de Nascimento</label>
                        <input type="date" name="data_nascimento" class="form-input" value="<?= h($cliente['data_nascimento'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Foto de Perfil</label>
                    <input type="file" name="avatar" class="form-input" accept="image/*">
                </div>

                <hr class="my-2">
                <h3 class="card-title">Alterar Senha (opcional)</h3>
                <div class="form-group">
                    <label class="form-label">Senha atual</label>
                    <input type="password" name="senha_atual" class="form-input" autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label class="form-label">Nova senha</label>
                    <input type="password" name="nova_senha" class="form-input" minlength="8" autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary btn-full mt-2">Salvar Alterações</button>
            </form>
        </div>
    </div>
    <p class="mt-2"><a href="<?= APP_URL ?>/cliente/minha-conta">← Voltar à minha conta</a></p>
</div>
