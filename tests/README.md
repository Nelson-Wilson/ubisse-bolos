# Testes — Ubisse Bolos

## Instalação
```bash
composer install
```

## Testes Unitários (sem banco de dados)
```bash
vendor/bin/phpunit tests/Unit --testdox
```
Cobrem funções puras: formatação monetária, escaping XSS, sanitização, validação de
formulários e mapeamento de status — sem depender de infraestrutura.

## Testes de Integração (requerem banco de dados de TESTE)
```bash
DB_TEST_HOST=127.0.0.1 DB_TEST_NAME=ubisse_bolos_test \
DB_TEST_USER=root DB_TEST_PASS= \
vendor/bin/phpunit tests/Integration --testdox
```
**Nunca apontar para o banco de produção.** Crie um banco isolado:
```bash
mysql -u root -p -e "CREATE DATABASE ubisse_bolos_test"
mysql -u root -p ubisse_bolos_test < database/schema.sql
mysql -u root -p ubisse_bolos_test < database/migrations_v2.sql
mysql -u root -p ubisse_bolos_test < database/migrations_v3.sql
```

## Por que os testes não foram executados nesta entrega
Este ambiente de auditoria não possui PHP-CLI nem MySQL instalados (sandbox sem rede para
instalar pacotes). Os testes foram escritos e revisados manualmente linha a linha contra a
implementação real do código (nomes de métodos, colunas e assinaturas foram todos
verificados no código-fonte), mas é responsabilidade da equipa de desenvolvimento
executá-los localmente/em CI antes do primeiro deploy em produção.

## Testes Funcionais recomendados (manuais ou via Cypress/Playwright)
Ver `GUIA_IMPLANTACAO_E_TESTES.md` e `CHECKLIST_PRODUCAO.md` na raiz do projeto para o
roteiro completo de testes funcionais ponta-a-ponta (checkout, cupom, recuperação de senha,
auditoria, timeline, etc).
