<?php
/**
 * BackupService
 * ============================================================
 * Encapsula a geração de backups do banco de dados (mysqldump),
 * compressão em ZIP e aplicação da política de retenção.
 *
 * Usado tanto pelo painel administrativo (backup manual) quanto
 * pelo script de linha de comando `scripts/backup_cron.php`
 * (backups automáticos diários/semanais via cron).
 * ============================================================
 */
class BackupService
{
    private BackupModel $model;
    private string $pastaDestino;
    private bool $comprimirZip;
    private int $maxArmazenados;

    public function __construct()
    {
        $this->model = new BackupModel();

        $db = Database::getInstance();
        $cfg = $db->query("SELECT chave, valor FROM configuracoes WHERE chave IN
            ('backup_pasta_destino','backup_compressao_zip','backup_max_armazenados')")
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        $pasta = $cfg['backup_pasta_destino'] ?? 'storage/backups';
        $this->pastaDestino   = ROOT_PATH . '/' . trim($pasta, '/');
        $this->comprimirZip   = (bool) ($cfg['backup_compressao_zip'] ?? 1);
        $this->maxArmazenados = (int) ($cfg['backup_max_armazenados'] ?? 14);

        if (!is_dir($this->pastaDestino)) {
            mkdir($this->pastaDestino, 0755, true);
        }
    }

    /**
     * Gera um novo backup do banco de dados.
     * Retorna o array do registo criado em `backups`.
     */
    public function gerar(string $tipo = 'manual', ?int $usuarioId = null): array
    {
        $timestamp  = date('Ymd_His');
        $nomeBase   = "db_" . DB_NAME . "_{$timestamp}.sql";
        $caminhoSql = $this->pastaDestino . '/' . $nomeBase;

        $backupId = $this->model->create([
            'arquivo' => $caminhoSql, 'tipo' => $tipo, 'status' => 'em_andamento', 'usuario_id' => $usuarioId,
        ]);

        try {
            $this->executarMysqldump($caminhoSql);

            $caminhoFinal = $caminhoSql;
            if ($this->comprimirZip && class_exists('ZipArchive')) {
                $caminhoFinal = $this->comprimir($caminhoSql);
                @unlink($caminhoSql); // mantém só o .zip
            }

            $tamanho = is_file($caminhoFinal) ? filesize($caminhoFinal) : 0;
            $this->model->update($backupId, [
                'arquivo' => $caminhoFinal, 'tamanho' => $tamanho, 'status' => 'concluido',
            ]);

            $this->model->aplicarRetencao($this->maxArmazenados);

            registrar_log('gerou_backup', 'backups', "Backup ({$tipo}) gerado com sucesso: " . basename($caminhoFinal), $usuarioId);
            return $this->model->find($backupId);
        } catch (Throwable $e) {
            $this->model->update($backupId, ['status' => 'falhou', 'erro' => $e->getMessage()]);
            registrar_log('falhou_backup', 'backups', "Falha ao gerar backup ({$tipo}): " . $e->getMessage(), $usuarioId);
            throw $e;
        }
    }

    /** Executa o mysqldump via shell. Lança exceção se o binário não estiver disponível ou falhar. */
    private function executarMysqldump(string $destino): void
    {
        $mysqldump = $this->localizarBinario('mysqldump');
        if (!$mysqldump) {
            throw new RuntimeException(
                'Binário "mysqldump" não encontrado no PATH do servidor. ' .
                'Em XAMPP, normalmente está em C:\\xampp\\mysql\\bin — adicione-o ao PATH do sistema.'
            );
        }

        $comando = sprintf(
            '%s --single-transaction --quick --routines --triggers -h %s -P %s -u %s %s %s > %s 2>&1',
            escapeshellarg($mysqldump),
            escapeshellarg(DB_HOST), escapeshellarg((string)DB_PORT), escapeshellarg(DB_USER),
            DB_PASS !== '' ? '-p' . escapeshellarg(DB_PASS) : '',
            escapeshellarg(DB_NAME),
            escapeshellarg($destino)
        );

        exec($comando, $output, $codigoSaida);
        if ($codigoSaida !== 0 || !is_file($destino) || filesize($destino) === 0) {
            throw new RuntimeException('Falha ao executar mysqldump: ' . implode("\n", $output));
        }
    }

    private function comprimir(string $caminhoSql): string
    {
        $caminhoZip = preg_replace('/\.sql$/', '.zip', $caminhoSql);
        $zip = new ZipArchive();
        if ($zip->open($caminhoZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Falha ao criar arquivo ZIP do backup.');
        }
        $zip->addFile($caminhoSql, basename($caminhoSql));
        $zip->close();
        return $caminhoZip;
    }

    private function localizarBinario(string $nome): ?string
    {
        $candidatos = [$nome, $nome . '.exe', '/usr/bin/' . $nome, '/usr/local/bin/' . $nome, 'C:\\xampp\\mysql\\bin\\' . $nome . '.exe'];
        foreach ($candidatos as $c) {
            if (is_file($c)) return $c;
        }
        // Tenta resolver via PATH do sistema
        $resultado = @shell_exec((stripos(PHP_OS, 'WIN') === 0 ? 'where ' : 'which ') . escapeshellarg($nome));
        if ($resultado) {
            $linha = trim(strtok($resultado, "\r\n"));
            if ($linha && is_file($linha)) return $linha;
        }
        return null;
    }
}
