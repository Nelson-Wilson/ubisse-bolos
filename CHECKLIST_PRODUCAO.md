# Checklist Final de Deploy — Ubisse Bolos

> Versão standalone do checklist (também presente na seção 7 de `AUDITORIA_E_PRODUCAO.md`),
> pensada para ser impressa/usada like uma lista de verificação durante o deploy.

## Antes de ir ao ar
- [ ] `.env` de produção criado a partir de `.env.example`, com senhas fortes e únicas
- [ ] `APP_ENV=production` e `display_errors=Off` confirmados
- [ ] HTTPS válido instalado (Let's Encrypt) e HSTS habilitado
- [ ] `database/schema.sql` + `seeds.sql` + `migrations_v2.sql` + `migrations_v3.sql` aplicados em ordem
- [ ] Usuário do banco com privilégios mínimos necessários (não usar `root` em produção)
- [ ] `storage/` e `public/uploads/` com permissões corretas (755/644)
- [ ] `scripts/backup.sh` agendado via cron (diário, com retenção configurada)
- [ ] `scripts/restore.sh` testado pelo menos uma vez em homologação
- [ ] E-mail transacional configurado com SMTP real (não depender do fallback em `storage/emails`)
- [ ] Rate limiting e bloqueio de conta testados manualmente (login, recuperação de senha)
- [ ] Headers de segurança verificados em produção (CSP, HSTS, X-Frame-Options) via securityheaders.com
- [ ] Backup manual tirado imediatamente antes do go-live
- [ ] `composer install` executado e `vendor/bin/phpunit tests/Unit` passando
- [ ] Testes de Integração executados contra banco de TESTE isolado (ver `tests/README.md`)
- [ ] Checklist de testes manuais do `GUIA_IMPLANTACAO_E_TESTES.md` executado

## Pós-deploy (primeiras 48h)
- [ ] Monitorar `/admin/logs` (Auditoria) por padrões anômalos de login
- [ ] Validar que e-mails automáticos estão chegando (boas-vindas, confirmação, etc.)
- [ ] Confirmar que o backup automático da madrugada foi gerado com sucesso
- [ ] Acompanhar o Dashboard Executivo nas primeiras vendas reais
- [ ] Revisar `/admin/reembolsos` e `/admin/capacidade` diariamente na primeira semana

## Itens de dívida técnica conhecida (não bloqueiam o go-live)
- [ ] Trocar `mail()` nativo por SMTP/PHPMailer real
- [ ] Adicionar coluna `cliente_id` própria em `notificacoes` (hoje inferida via JOIN com `pedidos`)
- [ ] Avaliar cache de receitas se o volume passar de ~5.000 pedidos/dia
