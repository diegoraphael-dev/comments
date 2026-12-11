# Comentários — Laravel 13 + MySQL 8.4 + Vue 3

Aplicação web com cadastro/login, listagem pública para usuários autenticados e criação de comentários associados ao usuário logado.

## Requisitos
- Docker Desktop com integração WSL2
- Docker Compose
- PHP 8.3+ dentro do container (já incluído na imagem)
- Node.js 20+ apenas se quiser executar o Vite fora do container

## Subir o ambiente
1. Copie `.env.example` para `.env`:
   ```bash
   cp .env.example .env
   ```
2. Suba os containers:
   ```bash
   docker compose up -d --build
   ```
3. Instale as dependências Laravel:
   ```bash
   docker compose exec app composer install
   ```
4. Gere a chave:
   ```bash
   docker compose exec app php artisan key:generate
   ```
5. Execute as migrations:
   ```bash
   docker compose exec app php artisan migrate
   ```
6. Instale e compile o Vue:
   ```bash
   docker compose exec app npm install
   docker compose exec app npm run build
   ```

Acesse: http://localhost:8001

## Banco MySQL
- Host pelo container Laravel: `mysql`
- Porta interna: `3306`
- Porta pelo Windows/WSL/SQLyog: `127.0.0.1:3307`
- Banco: `comentarios`
- Usuário: `root`
- Senha: `root`

O volume `comentarios_mysql_data` preserva os dados.

## Desenvolvimento Vue
Para compilar automaticamente:
```bash
docker compose exec app npm run dev -- --host 0.0.0.0
```

## Funcionalidades
- Cadastro de usuário
- Login e logout com sessão Laravel
- Middleware `auth` protegendo as telas e endpoints de comentários
- Menu principal com todos os comentários, autor e data
- Inclusão de comentário pelo usuário autenticado
- Validação no servidor
- Proteção CSRF e escape de conteúdo na renderização Vue

## Observações
Este pacote contém o código-fonte da aplicação, não a pasta `vendor` nem `node_modules`. Essas dependências são instaladas pelos comandos acima.
# comments
# comments
# comments
