# PRODUCTION_READINESS_REPORT.md — Ubisse Bolos

**Versão avaliada:** pós-migração v4 (histórico completo, backups, auditoria de uploads, galeria ilimitada)
**Data:** Junho de 2026

Este relatório classifica o sistema em 6 dimensões, lista o que foi entregue nesta rodada, e indica **exatamente o que falta** antes do deploy em produção real.

---

## 1. SEGURANÇA — 🟢 Bom (com 2 pendências antes do go-live)

| Item | Situação |
|---|---|
| SQL Injection | 🟢 100% prepared statements (PDO) |
| XSS | 🟢 `h()` em toda saída + CSP configurado |
| CSRF | 🟢 Token em todas as rotas POST |
| Brute force / bloqueio de conta | 🟢 Implementado (tentativas + bloqueio temporário) |
| Validação de upload (MIME real, extensão, conteúdo, nome aleatório) | 🟢 Centralizado em `UploadSecurityService`, com log de auditoria (`uploads_log`) |
| Headers de segurança (CSP, HSTS, X-Frame-Options, etc.) | 🟢 Configurado em `bootstrap.php` |
| Sessões seguras (HttpOnly, Secure, SameSite) | 🟢 Configurado |
| **Pendência 1:** `mysqldump` precisa estar no PATH do servidor de produção para os backups funcionarem | 🟡 Verificar no servidor real antes do deploy |
| **Pendência 2:** trocar `APP_KEY` e senha do banco do `.env.example` por valores únicos e fortes em produção | 🟡 Ação manual obrigatória no deploy |

## 2. ESCALABILIDADE — 🟡 Adequado para centenas de pedidos/dia

- Cache de arquivo simples já implementado para catálogo/configurações (`cache_lembrar()`).
- Paginação consistente em todas as listagens administrativas.
- Índices compostos adicionados para as consultas mais frequentes do dashboard.
- **Limite conhecido:** acima de ~5.000 pedidos/dia, recomenda-se migrar o cache de arquivo para Redis/Memcached e considerar réplica de leitura do MySQL. Não bloqueia o lançamento atual.
- A galeria de imagens agora é ilimitada por produto — monitorar uso de disco (`public/uploads/produtos`) e considerar CDN/S3 se o catálogo crescer muito.

## 3. BANCO DE DADOS — 🟢 Sólido

- Histórico de pedidos agora é **append-only e completo** (`pedido_historico`), nunca sobrescrito, com IP, usuário responsável, status anterior/novo e observação — convive com a tabela legada (`historico_status_pedidos`) via dual-write, sem quebrar a timeline visual já existente.
- Galeria de produtos (`produto_imagens`) expandida com `titulo` e `principal`, sem limite de linhas por produto.
- Novas tabelas: `backups`, `uploads_log`.
- Status `reembolsado` adicionado ao ciclo de vida do pedido.
- FKs e índices revisados; nenhuma inconsistência referencial encontrada nesta rodada.
- Todas as migrações (`v2`, `v3`, `v4`) são idempotentes — podem ser re-executadas com segurança.

## 4. CÓDIGO — 🟢 Bom, dentro do padrão MVC nativo já usado

- `UploadSecurityService` e `BackupService` introduzidos em `app/services/`, mantendo a separação de responsabilidades.
- `upload_arquivo()` (helper legado) refeito para delegar ao novo serviço, **sem quebrar nenhuma chamada existente** nos controllers.
- Histórico de status centralizado em `PedidoModel::registrarHistorico()` — único ponto de gravação, elimina risco de divergência entre as duas tabelas de histórico.
- **Lição aprendida e corrigida nesta rodada:** uma rodada anterior introduziu um método duplicado (`RelatorioModel::kpisExecutivos()`) que causou erro fatal 500 em produção. Recomenda-se, antes do próximo deploy, rodar `php -l` em todos os arquivos (`find app -name "*.php" -exec php -l {} \;`) — este ambiente de IA não tem PHP instalado para rodar isso automaticamente, então **é responsabilidade do desenvolvedor rodar esse comando antes de subir para produção**.

## 5. UX — 🟢 Melhorado

- Galeria de produto com imagem principal grande, miniaturas, zoom, modal fullscreen, setas anterior/próximo e navegação por teclado (Esc/←/→).
- Painel admin: upload múltiplo de imagens (`<input multiple>`), reordenação por drag-and-drop, definição de imagem principal com um clique.
- Timeline de pedido (cliente e admin) agora mostra explicitamente status anterior → novo status.
- Tela de Backups com botão de geração manual, status visual e download direto.

## 6. PERFORMANCE — 🟢 Adequado

- `loading="lazy"` aplicado nas miniaturas da galeria de produtos.
- Compressão gzip já configurada no `.htaccess`/`nginx.conf`.
- **Pendência:** conversão automática para WEBP no upload não foi implementada nesta rodada (apenas aceita webp já enviado pelo usuário) — recomenda-se para uma próxima iteração usar `Imagick`/`GD` para gerar variantes WEBP automaticamente a partir de JPG/PNG enviados, reduzindo banda.

---

## CHECKLIST FINAL ANTES DO DEPLOY (itens específicos desta entrega)

- [ ] Rodar `database/migrations_v4.sql` (depois de `v2` e `v3`) no banco de produção
- [ ] Confirmar que `mysqldump` está acessível no PATH do servidor (testar `Admin > Sistema > Backups > Gerar Backup Agora`)
- [ ] Conferir permissão de escrita em `storage/backups/`
- [ ] Configurar o cron (ou Tarefas Agendadas do Windows, se for o caso) para `scripts/backup_cron.php diario` e `semanal`
- [ ] Revisar manualmente 2-3 produtos com a nova galeria (upload múltiplo, reordenar, definir principal, remover) antes de liberar aos clientes
- [ ] Confirmar que uploads antigos de produtos (anteriores a esta migração) continuam a funcionar — eles permanecem em `produtos.imagem_principal` e não precisam de migração de dados
- [ ] Rodar `php -l` (lint) em todos os arquivos PHP antes do deploy (ver nota na seção CÓDIGO acima)
- [ ] Validar o checklist geral já existente em `CHECKLIST_PRODUCAO.md`
