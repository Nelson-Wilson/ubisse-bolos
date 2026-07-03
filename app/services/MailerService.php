<?php
/**
 * MailerService
 * ============================================================
 * Cliente SMTP nativo (sem dependências externas/Composer), implementando
 * o protocolo SMTP directamente sobre sockets PHP — EHLO, STARTTLS,
 * AUTH LOGIN e envio da mensagem.
 *
 * CORREÇÃO DE AUDITORIA: anteriormente o sistema dependia inteiramente da
 * função mail() nativa do PHP em produção, que:
 *   - É frequentemente desactivada ou limitada por provedores de hospedagem;
 *   - Não suporta autenticação SMTP (exigida pela generalidade dos serviços
 *     de e-mail modernos: Gmail, Outlook, SendGrid, Mailgun, etc.);
 *   - Tende a cair em SPAM por não ter SPF/DKIM/autenticação adequados.
 *
 * Esta classe permite configurar um servidor SMTP real (host/porta/credenciais)
 * via variáveis de ambiente (MAIL_HOST, MAIL_PORT, MAIL_USER, MAIL_PASS,
 * MAIL_ENCRYPTION). Se MAIL_HOST não estiver definido, enviar_email() em
 * helpers.php continua a usar o modo de desenvolvimento existente
 * (grava em storage/emails/), preservando 100% a compatibilidade actual.
 * ============================================================
 */
class MailerService
{
    private string $erro = '';

    public function getErro(): string {
        return $this->erro;
    }

    /** Envia um e-mail HTML via SMTP real. Retorna true em caso de sucesso. */
    public function enviar(string $para, string $assunto, string $corpoHtml): bool {
        if (!MAIL_HOST) {
            $this->erro = 'SMTP não configurado (MAIL_HOST vazio).';
            return false;
        }

        $socket = null;
        try {
            $socket = $this->conectar();
            $this->lerResposta($socket, 220);

            $this->comando($socket, "EHLO " . parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost', 250);

            if (MAIL_ENCRYPTION === 'tls') {
                $this->comando($socket, "STARTTLS", 220);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Falha ao negociar STARTTLS com o servidor SMTP.');
                }
                // Após STARTTLS, é necessário enviar EHLO novamente (exigência do protocolo)
                $this->comando($socket, "EHLO " . (parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost'), 250);
            }

            if (MAIL_USER) {
                $this->comando($socket, "AUTH LOGIN", 334);
                $this->comando($socket, base64_encode(MAIL_USER), 334);
                $this->comando($socket, base64_encode(MAIL_PASS), 235);
            }

            $this->comando($socket, "MAIL FROM:<" . MAIL_FROM_EMAIL . ">", 250);
            $this->comando($socket, "RCPT TO:<{$para}>", [250, 251]);
            $this->comando($socket, "DATA", 354);

            $cabecalhos = $this->montarCabecalhos($para, $assunto);
            $mensagem   = $cabecalhos . "\r\n" . $corpoHtml . "\r\n.\r\n";
            fwrite($socket, $mensagem);
            $this->lerResposta($socket, 250);

            $this->comando($socket, "QUIT", 221);
            fclose($socket);

            return true;
        } catch (Throwable $e) {
            $this->erro = $e->getMessage();
            error_log("[MailerService] Falha ao enviar e-mail para {$para}: " . $this->erro);
            if (is_resource($socket)) { @fclose($socket); }
            return false;
        }
    }

    /** @return resource */
    private function conectar() {
        $prefixo = MAIL_ENCRYPTION === 'ssl' ? 'ssl://' : '';
        $socket = @stream_socket_client(
            "{$prefixo}" . MAIL_HOST . ":" . MAIL_PORT,
            $errno, $errstr, 15,
            STREAM_CLIENT_CONNECT
        );
        if (!$socket) {
            throw new RuntimeException("Não foi possível conectar ao servidor SMTP " . MAIL_HOST . ":" . MAIL_PORT . " ({$errstr})");
        }
        return $socket;
    }

    /** @param resource $socket */
    private function comando($socket, string $comando, int|array $codigoEsperado): string {
        fwrite($socket, $comando . "\r\n");
        return $this->lerResposta($socket, $codigoEsperado);
    }

    /** @param resource $socket */
    private function lerResposta($socket, int|array $codigoEsperado): string {
        $resposta = '';
        while ($linha = fgets($socket, 515)) {
            $resposta .= $linha;
            // Linhas de continuação SMTP têm um hífen depois do código (ex: "250-"); a última linha tem espaço (ex: "250 ")
            if (isset($linha[3]) && $linha[3] === ' ') break;
        }

        $codigo = (int) substr($resposta, 0, 3);
        $codigosOk = is_array($codigoEsperado) ? $codigoEsperado : [$codigoEsperado];

        if (!in_array($codigo, $codigosOk, true)) {
            throw new RuntimeException("Resposta SMTP inesperada (esperado " . implode('/', $codigosOk) . ", recebido {$codigo}): " . trim($resposta));
        }
        return $resposta;
    }

    private function montarCabecalhos(string $para, string $assunto): string {
        $assuntoCodificado = '=?UTF-8?B?' . base64_encode($assunto) . '?=';
        return implode("\r\n", [
            "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM_EMAIL . ">",
            "To: <{$para}>",
            "Subject: {$assuntoCodificado}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: 8bit",
            "Date: " . date('r'),
        ]);
    }
}
