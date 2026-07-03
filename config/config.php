<?php
// ============================================================
// UBISSE BOLOS - Configuração do Banco de Dados
// ============================================================

// ---- Carregador mínimo de .env (sem dependências externas) ----
// Em Docker, as variáveis já vêm do `environment:` do docker-compose.yml e este
// bloco simplesmente não encontra o arquivo (comportamento normal e seguro).
// Em hospedagem tradicional (Hostinger/VPS sem Docker), isto lê o `.env` da raiz do projeto.
if (!getenv('APP_ENV_LOADED')) {
    $envFile = dirname(__DIR__) . '/.env';
    if (is_file($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linha) {
            $linha = trim($linha);
            if ($linha === '' || $linha[0] === '#' || !str_contains($linha, '=')) continue;
            [$chave, $valor] = explode('=', $linha, 2);
            $chave = trim($chave);
            $valor = trim($valor, " \t\"'");
            if ($chave !== '' && getenv($chave) === false) {
                putenv("{$chave}={$valor}");
                $_ENV[$chave] = $valor;
            }
        }
    }
    putenv('APP_ENV_LOADED=1');
}

define('DB_HOST',     getenv('DB_HOST')     ?: 'localhost');
define('DB_NAME',     getenv('DB_NAME')     ?: 'ubisse_bolos');
define('DB_USER',     getenv('DB_USER')     ?: 'root');
define('DB_PASS',     getenv('DB_PASS')     ?: '');
define('DB_CHARSET',  'utf8mb4');
define('DB_PORT',     getenv('DB_PORT')     ?: 3306);

// App
define('APP_NAME',    'Ubisse Bolos');
define('APP_VERSION', '1.0.0');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost/ubisse-bolos/public');
define('APP_ENV',     getenv('APP_ENV') ?: 'development'); // development | production
define('APP_DEBUG',   APP_ENV === 'development');
define('APP_TIMEZONE','Africa/Maputo');
define('APP_LOCALE',  'pt_MZ');

// Segurança
define('APP_KEY',     getenv('APP_KEY') ?: 'ubisse-bolos-secret-key-change-in-production');
define('SESSION_NAME','ubisse_session');
define('SESSION_LIFETIME', 7200); // 2 horas

// Uploads
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_ALLOWED_IMAGES', ['jpg','jpeg','png','webp']); // GIF removido por exigência de segurança (auditoria de uploads)
define('UPLOAD_ALLOWED_DOCS',   ['jpg','jpeg','png','pdf']);
define('UPLOAD_PATH',           ROOT_PATH . '/public/uploads/');
define('UPLOAD_URL',            APP_URL . '/uploads/');

// Paginação
define('ITEMS_PER_PAGE', 12);
define('ADMIN_PER_PAGE', 20);

// Moeda
define('CURRENCY',    'MZN');
define('CURRENCY_SYM','MT');

// ---- SMTP (envio real de e-mails em produção) ----
// Se MAIL_HOST não estiver definido, o sistema usa automaticamente o modo de
// desenvolvimento (grava os e-mails em storage/emails/ em vez de os enviar),
// preservando o comportamento já existente — nenhuma configuração aqui é
// obrigatória para o sistema continuar a funcionar localmente.
define('MAIL_HOST',     getenv('MAIL_HOST')     ?: '');
define('MAIL_PORT',     (int)(getenv('MAIL_PORT') ?: 587));
define('MAIL_USER',     getenv('MAIL_USER')     ?: '');
define('MAIL_PASS',     getenv('MAIL_PASS')     ?: '');
define('MAIL_ENCRYPTION', getenv('MAIL_ENCRYPTION') ?: 'tls'); // 'tls' | 'ssl' | ''
define('MAIL_FROM_EMAIL', getenv('MAIL_FROM_EMAIL') ?: 'no-reply@ubissebolos.co.mz');
define('MAIL_FROM_NAME',  getenv('MAIL_FROM_NAME')  ?: APP_NAME);
