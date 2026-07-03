<?php
/**
 * scripts/backup_cron.php
 * ============================================================
 * Gera um backup automático (diário ou semanal) usando o mesmo
 * BackupService do painel administrativo, registando o resultado
 * na tabela `backups` (visível em Admin > Sistema > Backups).
 *
 * Uso:
 *   php scripts/backup_cron.php diario
 *   php scripts/backup_cron.php semanal
 *
 * Agendamento via cron (Linux/VPS):
 *   0 3 * * *   php /caminho/para/ubisse-bolos/scripts/backup_cron.php diario
 *   0 4 * * 0   php /caminho/para/ubisse-bolos/scripts/backup_cron.php semanal
 *
 * Agendamento via Tarefas Agendadas do Windows (XAMPP local):
 *   Programa: C:\xampp\php\php.exe
 *   Argumentos: C:\xampp\htdocs\ubisse-bolos\scripts\backup_cron.php diario
 * ============================================================
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('Este script só pode ser executado via linha de comando (cron).');
}

require_once __DIR__ . '/../app/helpers/bootstrap.php';
require_once APP_PATH . '/services/BackupService.php';

$frequencia = $argv[1] ?? 'diario';
$tipo = match ($frequencia) {
    'semanal' => 'automatico_semanal',
    default   => 'automatico_diario',
};

echo "[" . date('Y-m-d H:i:s') . "] Iniciando backup automático ({$tipo})...\n";

try {
    $service = new BackupService();
    $backup  = $service->gerar($tipo, null);
    echo "[" . date('Y-m-d H:i:s') . "] Backup concluído: {$backup['arquivo']} (" .
         round(($backup['tamanho'] ?? 0) / 1024 / 1024, 2) . " MB)\n";
    exit(0);
} catch (Throwable $e) {
    echo "[" . date('Y-m-d H:i:s') . "] ERRO ao gerar backup: " . $e->getMessage() . "\n";
    exit(1);
}
