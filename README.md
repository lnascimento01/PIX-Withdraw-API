# PIX Withdrawal API

API de saque PIX para conta digital, construída com Hyperf 3, MySQL 8, Docker e Mailhog.

## O que este projeto faz

- Recebe pedidos em `POST /account/{accountId}/balance/withdraw`
- Processa saque imediato quando `schedule` é `null`
- Agenda saque quando `schedule` é informado
- Processa saques agendados via cron do Hyperf a cada 5 segundos
- Deduz saldo com consistência transacional
- Envia e-mail de confirmação para a chave PIX do tipo `email`

## Estrutura

- `app/Controller` controller HTTP
- `app/DTO` payloads e respostas de aplicação
- `app/Service` regras de negócio e orquestração
- `app/Repository` acesso a dados
- `app/Domain` regras de valor monetário
- `app/Cron` processamento periódico dos saques agendados
- `migrations` schema do banco
- `tests` testes unitários e de integração

## Como subir do zero

1. Suba a infraestrutura e a aplicação.

```bash
docker compose up -d --build
```

2. Rode as migrations.

```bash
docker compose run --rm app php bin/hyperf.php migrate --force
```

3. A API fica disponível em `http://localhost:9501`.

4. O Mailhog fica disponível em `http://localhost:8025`.

## Como preparar uma conta de teste

O projeto não cria contas automaticamente no fluxo principal para não fugir do case. Para testar a API, insira uma conta manualmente:

```bash
docker compose exec mysql mysql -uroot -proot pix_withdraw -e "
INSERT INTO account (id, name, balance, created_at, updated_at)
VALUES ('11111111-1111-1111-1111-111111111111', 'Conta Demo', '1000.00', NOW(), NOW())
ON DUPLICATE KEY UPDATE
name = VALUES(name),
balance = VALUES(balance),
updated_at = VALUES(updated_at);
"
```

## Endpoint

`POST /account/{accountId}/balance/withdraw`

### Exemplo de request imediato

```bash
curl -X POST "http://localhost:9501/account/11111111-1111-1111-1111-111111111111/balance/withdraw" \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "fulano@email.com"
    },
    "amount": 150.75,
    "schedule": null
  }'
```

### Exemplo de request agendado

```bash
curl -X POST "http://localhost:9501/account/11111111-1111-1111-1111-111111111111/balance/withdraw" \
  -H "Content-Type: application/json" \
  -d '{
    "method": "PIX",
    "pix": {
      "type": "email",
      "key": "fulano@email.com"
    },
    "amount": 150.75,
    "schedule": "2026-01-01 15:00"
  }'
```

### Regras de entrada

- `method` deve ser `PIX`
- `pix.type` deve ser `email`
- `pix.key` deve ser um e-mail válido
- `amount` deve ser maior que zero
- `schedule` pode ser `null` ou uma data/hora futura no formato `Y-m-d H:i`

### Respostas

- `201` para saque imediato concluído
- `202` para saque agendado
- `422` para validação ou saldo insuficiente
- `404` quando a conta não existe

## Como validar o e-mail no Mailhog

1. Faça um saque imediato ou espere o cron processar um saque agendado.
2. Abra `http://localhost:8025`.
3. Verifique a mensagem recebida para o e-mail da chave PIX.

O corpo do e-mail contém:

- data/hora do saque
- valor sacado
- `pix.type`
- `pix.key`

## Cron de saques agendados

- O processamento roda pelo crontab do Hyperf
- A regra está configurada para `*/5 * * * * *`
- O cron busca saques agendados vencidos, trava linhas no banco e processa um por um com segurança transacional

## Como rodar testes

```bash
docker compose run --rm app composer test
```

Cobertura principal validada na suíte:

- saque imediato com sucesso
- saque imediato sem saldo
- saque imediato sem deixar saldo negativo
- saque agendado com data futura
- saque agendado no passado
- method inválido
- PIX type inválido
- PIX key inválida
- cron processando saque agendado com saldo suficiente
- cron processando saque agendado sem saldo suficiente
- cron não reprocessando registros já concluídos ou falhos
- persistência em `account_withdraw` e `account_withdraw_pix`
- e-mail no saque concluído
- concorrência básica sem saldo negativo

## Como rodar análise estática

```bash
docker compose run --rm app composer analyse
```

## Decisões técnicas

- Usei Hyperf 3 porque ele atende diretamente ao case e já oferece crontab, DI e HTTP server sem trocar a stack
- Mantive a arquitetura pequena: controller, request/validator, service de aplicação, repositories e um handler simples por método de saque
- O saque PIX é o único handler implementado agora, mas a interface permite adicionar outros métodos sem refatoração grande
- O dinheiro é tratado como string decimal e manipulado com `brick/math` para evitar erro de ponto flutuante
- O saldo é protegido por transação e `SELECT ... FOR UPDATE`
- O cron usa `FOR UPDATE SKIP LOCKED` para evitar reprocessamento e reduzir disputa entre instâncias
- O e-mail é enviado via Mailhog, sem fila externa e sem transporte complexo
- A persistência grava o saque em `account_withdraw` e os dados PIX em `account_withdraw_pix`, como o case pede

## Colunas extras adicionadas

- `processed_at` em `account_withdraw` para rastrear quando um saque foi efetivamente tratado
- `scheduled_for` em `account_withdraw` para controlar o vencimento do agendamento
- `done` e `error` foram mantidos porque ajudam a deixar o estado explícito sem criar uma tabela de status separada

## Limitações conscientes

- Só há saque via PIX e só para chave PIX do tipo `email`
- Não existe autenticação, porque não foi pedida no case
- Não existe fila externa nem mensageria assíncrona; o e-mail é enviado no fluxo de sucesso após commit
- Não existe dashboard, observabilidade enterprise, Redis, CQRS, event sourcing ou Kubernetes
- O cron depende do banco para consistência e bloqueio, o que é uma escolha pragmática para simplicidade e segurança

## Observação sobre escalabilidade

O uso de transação e lock pessimista resolve a concorrência no banco, que é o ponto compartilhado entre instâncias. Isso mantém o projeto compatível com execução horizontal sem exigir lock distribuído ou infraestrutura extra.
