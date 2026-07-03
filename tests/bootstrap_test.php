<?php
// ============================================================
// Bootstrap de testes — Unitários (sem banco) + Integração (com banco de teste)
// ============================================================

define('ROOT_PATH', dirname(__DIR__));
define('APP_ENV', 'testing');
define('APP_DEBUG', true);
define('APP_NAME', 'Ubisse Bolos');
define('APP_URL', 'http://localhost/ubisse-bolos/public');
define('CURRENCY', 'MZN');
define('CURRENCY_SYM', 'MT');
define('ADMIN_PER_PAGE', 20);
define('ITEMS_PER_PAGE', 12);
define('UPLOAD_PATH', ROOT_PATH . '/public/uploads/');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);
define('UPLOAD_ALLOWED_IMAGES', ['jpg','jpeg','png','webp']);
define('UPLOAD_ALLOWED_DOCS', ['jpg','jpeg','png','pdf']);

require_once ROOT_PATH . '/app/helpers/helpers.php';

// Conexão com banco de TESTE — apenas quando as variáveis estiverem definidas.
// Os testes de Integração fazem skip automático (markTestSkipped) quando ausentes,
// então é seguro definir as constantes do banco condicionalmente aqui.
if (getenv('DB_TEST_HOST')) {
    define('DB_HOST', getenv('DB_TEST_HOST'));
    define('DB_PORT', getenv('DB_TEST_PORT') ?: '3306');
    define('DB_NAME', getenv('DB_TEST_NAME') ?: 'ubisse_bolos_test');
    define('DB_USER', getenv('DB_TEST_USER') ?: 'root');
    define('DB_PASS', getenv('DB_TEST_PASS') ?: '');
    define('DB_CHARSET', 'utf8mb4');

    require_once ROOT_PATH . '/app/models/Database.php';
    require_once ROOT_PATH . '/app/models/Models.php';
}

