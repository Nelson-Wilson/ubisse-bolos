<?php
// ============================================================
// UBISSE BOLOS - Middlewares de Autenticação
// ============================================================

class AuthMiddleware {
    public static function requireAdmin(string $perfil = ''): void {
        if (!autenticado()) {
            flash('erro', 'Por favor, faça login para continuar.');
            redirecionar(APP_URL . '/admin/login');
        }
        if ($perfil) {
            $usuario = usuario_atual();
            $hierarquia = ['atendimento'=>1,'producao'=>2,'admin'=>3,'superadmin'=>4];
            $nivelReq   = $hierarquia[$perfil]   ?? 99;
            $nivelUser  = $hierarquia[$usuario['perfil'] ?? ''] ?? 0;
            if ($nivelUser < $nivelReq) {
                flash('erro', 'Acesso não autorizado.');
                redirecionar(APP_URL . '/admin/dashboard');
            }
        }
    }

    public static function requireCliente(): void {
        if (!cliente_autenticado()) {
            flash('info', 'Por favor, faça login para continuar.');
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
            redirecionar(APP_URL . '/cliente/login');
        }
    }

    public static function guestOnly(string $tipo = 'admin'): void {
        if ($tipo === 'admin' && autenticado()) {
            redirecionar(APP_URL . '/admin/dashboard');
        }
        if ($tipo === 'cliente' && cliente_autenticado()) {
            redirecionar(APP_URL . '/cliente/minha-conta');
        }
    }
}

class RateLimit {
    public static function check(string $chave, int $maxTentativas = 5, int $janela = 300): bool {
        $key   = 'rl_' . md5($chave . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $dados = $_SESSION[$key] ?? ['count' => 0, 'reset_em' => time() + $janela];

        if (time() > $dados['reset_em']) {
            $dados = ['count' => 0, 'reset_em' => time() + $janela];
        }
        $dados['count']++;
        $_SESSION[$key] = $dados;

        return $dados['count'] <= $maxTentativas;
    }
}
