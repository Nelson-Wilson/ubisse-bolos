<?php
// ============================================================
// UBISSE BOLOS - Funções Helpers
// ============================================================

// ---- Formatação ----

function moeda(float $valor): string {
    return CURRENCY_SYM . ' ' . number_format($valor, 2, ',', '.');
}

function data_br(string $data): string {
    if (!$data) return '';
    return date('d/m/Y', strtotime($data));
}

function data_hora_br(string $data): string {
    if (!$data) return '';
    return date('d/m/Y H:i', strtotime($data));
}

function tempo_atras(string $data): string {
    $diff = time() - strtotime($data);
    if ($diff < 60)     return 'Agora mesmo';
    if ($diff < 3600)   return floor($diff/60) . ' min atrás';
    if ($diff < 86400)  return floor($diff/3600) . 'h atrás';
    if ($diff < 604800) return floor($diff/86400) . 'd atrás';
    return data_br($data);
}

// ---- Segurança ----

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verificar_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        json_erro('Token CSRF inválido.');
    }
}

function sanitize(mixed $input): mixed {
    if (is_array($input)) return array_map('sanitize', $input);
    return trim(strip_tags((string) $input));
}

// ---- Upload ----

/**
 * Mantido por compatibilidade com chamadas existentes nos controllers.
 * Agora delega toda a validação de segurança para UploadSecurityService
 * (MIME real, bloqueio de extensões perigosas, nome de arquivo aleatório,
 * inspeção de conteúdo e log de auditoria de uploads).
 */
function upload_arquivo(array $file, string $destino, array $tiposPermitidos = []): array {
    $permitidos = $tiposPermitidos ?: UPLOAD_ALLOWED_IMAGES;
    $meta = [
        'usuario_tipo' => isset($_SESSION['usuario_id']) ? 'admin' : (isset($_SESSION['cliente_id']) ? 'cliente' : 'sistema'),
        'usuario_id'   => $_SESSION['usuario_id'] ?? $_SESSION['cliente_id'] ?? null,
    ];
    $resultado = (new UploadSecurityService())->processar($file, $destino, $permitidos, $meta);
    return $resultado['ok']
        ? ['ok' => true, 'arquivo' => $resultado['arquivo'], 'mime' => $resultado['mime'], 'tamanho' => $resultado['tamanho']]
        : ['ok' => false, 'erro' => $resultado['erro']];
}

function imagem_url(?string $path, string $fallback = '/uploads/sem-foto.png'): string {
    if (!$path) return APP_URL . $fallback;
    if (str_starts_with($path, 'http')) return $path;
    return APP_URL . '/' . ltrim($path, '/');
}

// ---- Status dos pedidos ----

function status_label(string $status): string {
    return match($status) {
        'aguardando_pagamento' => 'Aguardando Pagamento',
        'pagamento_confirmado' => 'Pagamento Confirmado',
        'em_producao'          => 'Em Produção',
        'pronto'               => 'Pronto',
        'saiu_entrega'         => 'Saiu para Entrega',
        'entregue'             => 'Entregue',
        'cancelado'            => 'Cancelado',
        'reembolsado'          => 'Reembolsado',
        default                => ucfirst(str_replace('_', ' ', $status)),
    };
}

function status_cor(string $status): string {
    return match($status) {
        'aguardando_pagamento' => 'warning',
        'pagamento_confirmado' => 'info',
        'em_producao'          => 'primary',
        'pronto'               => 'success',
        'saiu_entrega'         => 'secondary',
        'entregue'             => 'success',
        'cancelado'            => 'danger',
        'reembolsado'          => 'secondary',
        default                => 'secondary',
    };
}

function status_icone(string $status): string {
    return match($status) {
        'aguardando_pagamento' => '⏳',
        'pagamento_confirmado' => '✅',
        'em_producao'          => '👩‍🍳',
        'pronto'               => '🎂',
        'saiu_entrega'         => '🛵',
        'entregue'             => '🎉',
        'cancelado'            => '❌',
        'reembolsado'          => '💸',
        default                => '•',
    };
}

// ---- API / JSON ----

function json_resposta(mixed $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_erro(string $mensagem, int $code = 400, array $erros = []): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $mensagem, 'errors' => $erros], JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- Sessão / Auth ----

function autenticado(): bool {
    return !empty($_SESSION['usuario_id']);
}

function cliente_autenticado(): bool {
    return !empty($_SESSION['cliente_id']);
}

function usuario_atual(): ?array {
    return $_SESSION['usuario'] ?? null;
}

function cliente_atual(): ?array {
    return $_SESSION['cliente'] ?? null;
}

function redirecionar(string $url): void {
    header("Location: {$url}");
    exit;
}

function flash(string $tipo, string $mensagem): void {
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function get_flash(): array {
    $msgs = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $msgs;
}

// ---- Paginação ----

function paginacao_links(array $paginacao, string $baseUrl): string {
    if ($paginacao['last_page'] <= 1) return '';

    $html  = '<nav class="paginacao"><ul>';
    $atual = $paginacao['current_page'];
    $total = $paginacao['last_page'];

    if ($atual > 1) {
        $html .= '<li><a href="' . $baseUrl . '?page=' . ($atual - 1) . '">&laquo;</a></li>';
    }

    for ($i = max(1, $atual - 2); $i <= min($total, $atual + 2); $i++) {
        $ativo = $i === $atual ? ' class="ativo"' : '';
        $html .= "<li{$ativo}><a href=\"{$baseUrl}?page={$i}\">{$i}</a></li>";
    }

    if ($atual < $total) {
        $html .= '<li><a href="' . $baseUrl . '?page=' . ($atual + 1) . '">&raquo;</a></li>';
    }

    return $html . '</ul></nav>';
}

// ---- Carrinho ----

function carrinho_total(): array {
    $itens    = $_SESSION['carrinho'] ?? [];
    $subtotal = 0;
    foreach ($itens as $item) {
        $subtotal += $item['preco_total'];
    }
    return ['itens' => $itens, 'subtotal' => $subtotal, 'quantidade' => count($itens)];
}

function carrinho_adicionar(array $item): void {
    $_SESSION['carrinho'][] = $item;
}

function carrinho_remover(int $index): void {
    unset($_SESSION['carrinho'][$index]);
    $_SESSION['carrinho'] = array_values($_SESSION['carrinho'] ?? []);
}

function carrinho_limpar(): void {
    $_SESSION['carrinho'] = [];
}

// ---- Validação ----

function validar(array $dados, array $regras): array {
    $erros = [];
    foreach ($regras as $campo => $regra) {
        $valor   = $dados[$campo] ?? null;
        $partes  = explode('|', $regra);
        foreach ($partes as $r) {
            if ($r === 'required' && empty($valor)) {
                $erros[$campo] = ucfirst($campo) . ' é obrigatório.';
                break;
            }
            if (str_starts_with($r, 'min:')) {
                $min = (int) substr($r, 4);
                if (strlen((string)$valor) < $min) {
                    $erros[$campo] = ucfirst($campo) . " deve ter pelo menos {$min} caracteres.";
                    break;
                }
            }
            if (str_starts_with($r, 'max:')) {
                $max = (int) substr($r, 4);
                if (strlen((string)$valor) > $max) {
                    $erros[$campo] = ucfirst($campo) . " deve ter no máximo {$max} caracteres.";
                    break;
                }
            }
            if ($r === 'email' && $valor && !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
                $erros[$campo] = 'E-mail inválido.';
                break;
            }
            if ($r === 'numeric' && $valor && !is_numeric($valor)) {
                $erros[$campo] = ucfirst($campo) . ' deve ser numérico.';
                break;
            }
        }
    }
    return $erros;
}

// ---- Cache simples baseado em arquivo (evita reprocessar queries pesadas em alta concorrência) ----

/**
 * Executa $callback e armazena o resultado em cache por $ttlSegundos.
 * Uso: $produtos = cache_lembrar('produtos_destaque', 300, fn() => $model->destaque());
 * Indicado para listagens/relatórios que não mudam a cada segundo (ex: dashboard, catálogo público).
 * Não usar para dados sensíveis a transações concorrentes (ex: estoque, capacidade).
 */
function cache_lembrar(string $chave, int $ttlSegundos, callable $callback): mixed {
    $dir = ROOT_PATH . '/storage/cache';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $arquivo = $dir . '/' . preg_replace('/[^a-zA-Z0-9_]/', '_', $chave) . '.cache';

    if (file_exists($arquivo) && (time() - filemtime($arquivo)) < $ttlSegundos) {
        $conteudo = @unserialize(file_get_contents($arquivo));
        if ($conteudo !== false) return $conteudo;
    }

    $resultado = $callback();
    @file_put_contents($arquivo, serialize($resultado));
    return $resultado;
}

/** Limpa todo o cache (ou apenas chaves que começam com um prefixo) */
function cache_limpar(string $prefixo = ''): void {
    $dir = ROOT_PATH . '/storage/cache';
    if (!is_dir($dir)) return;
    foreach (glob($dir . '/' . preg_replace('/[^a-zA-Z0-9_]/', '_', $prefixo) . '*.cache') as $f) {
        @unlink($f);
    }
}

// ---- Slug ----

function gerar_slug(string $texto): string {
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $mapa  = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
               'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o',
               'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n'];
    $texto = strtr($texto, $mapa);
    $texto = preg_replace('/[^a-z0-9\s-]/', '', $texto);
    $texto = preg_replace('/[\s-]+/', '-', $texto);
    return trim($texto, '-');
}

// ---- E-mail ----

/**
 * Envia um e-mail simples. Em ambiente de desenvolvimento (ou se a função
 * mail() não estiver configurada no servidor) o conteúdo é gravado em
 * /storage/emails para inspeção, evitando perda de mensagens em testes.
 */
function enviar_email(string $para, string $assunto, string $corpoHtml): bool {
    $enviado = false;

    // CORREÇÃO DE AUDITORIA: anteriormente este sistema dependia inteiramente
    // da função mail() nativa do PHP em produção, sem suporte a autenticação
    // SMTP — o que falha silenciosamente na maioria dos provedores de
    // hospedagem reais. Agora, se MAIL_HOST estiver configurado (.env),
    // o envio é feito via SMTP real e autenticado através do MailerService.
    if (MAIL_HOST) {
        $enviado = (new MailerService())->enviar($para, $assunto, $corpoHtml);
    } elseif (APP_ENV === 'production' && function_exists('mail')) {
        // Sem SMTP configurado: tenta o mail() nativo como última alternativa em produção
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM_EMAIL . ">\r\n";
        $enviado = @mail($para, $assunto, $corpoHtml, $headers);
    }

    if (!$enviado) {
        // Fallback: grava o e-mail em disco para depuração/local development,
        // ou como último registo se o envio em produção tiver falhado.
        $dir = ROOT_PATH . '/storage/emails';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $arquivo = $dir . '/' . date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $para) . '.html';
        file_put_contents($arquivo, "Para: {$para}\nAssunto: {$assunto}\n\n{$corpoHtml}");

        // Em produção, se chegámos aqui é porque o envio real falhou — regista
        // no log de auditoria para que o admin possa perceber e agir.
        if (APP_ENV === 'production') {
            error_log("[enviar_email] Falha no envio real para {$para}; mensagem gravada apenas em disco como fallback.");
        }
        $enviado = true; // o conteúdo não foi perdido (está em disco), mesmo que não tenha chegado ao destinatário
    }
    return $enviado;
}

// ---- Auditoria ----

/** Atalho global para registar uma entrada de auditoria a partir de qualquer ponto do sistema */
function registrar_log(string $acao, string $modulo, string $descricao, ?int $usuarioId = null, array $contexto = []): void {
    try {
        (new LogModel())->registrar($acao, $modulo, $descricao, $usuarioId, $contexto);
    } catch (Throwable $e) {
        error_log('Falha ao registar log de auditoria: ' . $e->getMessage());
    }
}

// ---- Rate limiting persistente (sobrevive a sessões/IPs distintos) ----

/**
 * Verifica e regista uma tentativa de ação sensível (login, reset de senha, etc.)
 * usando a tabela rate_limit_tentativas, para que o limite não dependa apenas
 * da sessão do utilizador (que pode ser facilmente reiniciada).
 */
function rate_limit_persistente(string $chave, int $maxTentativas = 5, int $janelaSegundos = 300): bool {
    try {
        $db = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $stmt = $db->prepare("SELECT * FROM rate_limit_tentativas WHERE chave=? AND ip=?");
        $stmt->execute([$chave, $ip]);
        $reg = $stmt->fetch();

        if (!$reg || strtotime($reg['reset_em']) < time()) {
            $db->prepare(
                "INSERT INTO rate_limit_tentativas (chave,ip,tentativas,reset_em) VALUES (?,?,1,?)
                 ON DUPLICATE KEY UPDATE tentativas=1, reset_em=?"
            )->execute([$chave, $ip, date('Y-m-d H:i:s', time() + $janelaSegundos), date('Y-m-d H:i:s', time() + $janelaSegundos)]);
            return true;
        }

        if ((int)$reg['tentativas'] >= $maxTentativas) return false;

        $db->prepare("UPDATE rate_limit_tentativas SET tentativas = tentativas + 1 WHERE id=?")->execute([$reg['id']]);
        return true;
    } catch (Throwable $e) {
        // Em caso de falha do limitador, não bloqueia o utilizador (fail-open) mas regista o erro
        error_log('Falha no rate limiting persistente: ' . $e->getMessage());
        return true;
    }
}
