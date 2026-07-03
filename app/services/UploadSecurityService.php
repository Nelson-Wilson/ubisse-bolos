<?php
/**
 * UploadSecurityService
 * ============================================================
 * Centraliza toda a validação de segurança de uploads do sistema
 * (produtos, comprovativos, perfil/avatares, categorias).
 *
 * Camadas de validação aplicadas, nesta ordem:
 *   1. Erro de upload do PHP (UPLOAD_ERR_*)
 *   2. Tamanho máximo
 *   3. Extensão (lista branca)
 *   4. MIME real detectado via fileinfo (não confia no Content-Type do navegador)
 *   5. Inspeção de conteúdo — bloqueia arquivos com assinatura de
 *      executáveis/scripts mesmo que disfarçados com extensão de imagem
 *      (ex.: um `.php` renomeado para `.jpg`)
 *   6. Nome de arquivo aleatório e seguro (nunca usa o nome original)
 *
 * Toda chamada bem-sucedida é registada em `uploads_log` (quem enviou,
 * IP, data, arquivo), atendendo ao requisito de auditoria de uploads.
 * ============================================================
 */
class UploadSecurityService
{
    /** Extensões e MIME types permitidos no sistema inteiro — lista branca única */
    private const TIPOS_PERMITIDOS = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'pdf'  => ['application/pdf'],
    ];

    /** Extensões/assinaturas explicitamente bloqueadas, mesmo que alguém tente disfarçar */
    private const EXTENSOES_BLOQUEADAS = ['php','php3','php4','php5','phtml','exe','js','sh','bat','cmd','msi','dll','jar','vbs','ps1','htaccess'];

    /**
     * Valida e move um arquivo enviado para o destino seguro, com nome aleatório.
     *
     * @param array  $file        Entrada de $_FILES['campo']
     * @param string $contexto    'produtos' | 'comprovativos' | 'avatars' | 'categorias'
     * @param array  $extensoesPermitidas Subconjunto de chaves de self::TIPOS_PERMITIDOS aceito neste contexto
     * @param array  $meta        ['usuario_tipo' => 'admin'|'cliente', 'usuario_id' => int]
     */
    public function processar(array $file, string $contexto, array $extensoesPermitidas, array $meta = []): array
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'erro' => $this->mensagemErroUpload($file['error'] ?? -1)];
        }

        if ($file['size'] <= 0 || $file['size'] > UPLOAD_MAX_SIZE) {
            return ['ok' => false, 'erro' => 'Arquivo inválido ou maior que o limite permitido (' . round(UPLOAD_MAX_SIZE / 1024 / 1024) . 'MB).'];
        }

        $extensaoOriginal = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($extensaoOriginal, self::EXTENSOES_BLOQUEADAS, true)) {
            $this->registrarTentativaBloqueada($file, $contexto, 'extensão bloqueada: ' . $extensaoOriginal);
            return ['ok' => false, 'erro' => 'Tipo de arquivo não permitido.'];
        }

        if (!in_array($extensaoOriginal, $extensoesPermitidas, true) || !isset(self::TIPOS_PERMITIDOS[$extensaoOriginal])) {
            return ['ok' => false, 'erro' => 'Extensão não permitida. Use: ' . implode(', ', $extensoesPermitidas) . '.'];
        }

        // MIME real do conteúdo (não confiar no Content-Type enviado pelo navegador)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($file['tmp_name']) ?: '';
        if (!in_array($mimeReal, self::TIPOS_PERMITIDOS[$extensaoOriginal], true)) {
            $this->registrarTentativaBloqueada($file, $contexto, "MIME divergente: extensão .{$extensaoOriginal} mas conteúdo detectado como {$mimeReal}");
            return ['ok' => false, 'erro' => 'O conteúdo do arquivo não corresponde à extensão informada.'];
        }

        // Inspeção de conteúdo: bloqueia tags PHP/scripts embutidos (ex.: imagem "polyglot")
        if ($this->contemConteudoSuspeito($file['tmp_name'])) {
            $this->registrarTentativaBloqueada($file, $contexto, 'conteúdo suspeito detectado (possível script embutido)');
            return ['ok' => false, 'erro' => 'Arquivo rejeitado por motivos de segurança.'];
        }

        // Nome de arquivo aleatório e seguro — nunca usa o nome original do usuário
        $nomeSeguro = bin2hex(random_bytes(16)) . '.' . $extensaoOriginal;
        $pastaDestino = UPLOAD_PATH . $contexto;
        if (!is_dir($pastaDestino)) mkdir($pastaDestino, 0755, true);

        $caminhoFinal = $pastaDestino . '/' . $nomeSeguro;
        if (!move_uploaded_file($file['tmp_name'], $caminhoFinal)) {
            return ['ok' => false, 'erro' => 'Falha ao salvar o arquivo no servidor.'];
        }
        @chmod($caminhoFinal, 0644);

        $caminhoRelativo = 'uploads/' . $contexto . '/' . $nomeSeguro;

        (new UploadLogModel())->registrar($contexto, $caminhoRelativo, [
            'nome_original' => $file['name'],
            'mime'          => $mimeReal,
            'tamanho'       => $file['size'],
            'usuario_tipo'  => $meta['usuario_tipo'] ?? 'sistema',
            'usuario_id'    => $meta['usuario_id'] ?? null,
        ]);

        return ['ok' => true, 'arquivo' => $caminhoRelativo, 'mime' => $mimeReal, 'tamanho' => $file['size']];
    }

    /** Processa múltiplos arquivos de um input `name="campo[]"` de uma só vez (ex.: galeria de produto) */
    public function processarMultiplos(array $filesArray, string $contexto, array $extensoesPermitidas, array $meta = []): array
    {
        $resultados = [];
        $total = count($filesArray['name'] ?? []);
        for ($i = 0; $i < $total; $i++) {
            if (($filesArray['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $arquivoUnico = [
                'name'     => $filesArray['name'][$i],
                'type'     => $filesArray['type'][$i],
                'tmp_name' => $filesArray['tmp_name'][$i],
                'error'    => $filesArray['error'][$i],
                'size'     => $filesArray['size'][$i],
            ];
            $resultados[] = $this->processar($arquivoUnico, $contexto, $extensoesPermitidas, $meta);
        }
        return $resultados;
    }

    /** Verifica assinaturas simples de scripts/executáveis embutidos no conteúdo do arquivo */
    private function contemConteudoSuspeito(string $caminhoTmp): bool
    {
        $trecho = @file_get_contents($caminhoTmp, false, null, 0, 8192);
        if ($trecho === false) return true; // não foi possível ler — trata como suspeito por precaução

        $assinaturas = ['<?php', '<?=', '<script', 'MZ' /* cabeçalho de executáveis Windows */];
        foreach ($assinaturas as $a) {
            if (stripos($trecho, $a) !== false) return true;
        }
        return false;
    }

    private function registrarTentativaBloqueada(array $file, string $contexto, string $motivo): void
    {
        error_log("[UploadSecurityService] Upload bloqueado em '{$contexto}': {$motivo} (arquivo original: {$file['name']}, IP: " . ($_SERVER['REMOTE_ADDR'] ?? '-') . ")");
        registrar_log('upload_bloqueado', 'uploads', "Tentativa de upload bloqueada em '{$contexto}': {$motivo} (nome original: {$file['name']})");
    }

    private function mensagemErroUpload(int $codigo): string
    {
        return match ($codigo) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Arquivo excede o tamanho máximo permitido.',
            UPLOAD_ERR_PARTIAL  => 'O upload foi interrompido. Tente novamente.',
            UPLOAD_ERR_NO_FILE  => 'Nenhum arquivo foi enviado.',
            default             => 'Erro ao processar o upload.',
        };
    }
}
