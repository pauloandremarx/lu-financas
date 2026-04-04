# Configuracao Final de Deploy

Este projeto foi ajustado para funcionar em subpasta no servidor:

```text
https://sistema-gerenciador.vps-kinghost.net/financeiro/
```

## O que fez funcionar

### 1. Front controller na raiz

O arquivo [index.php](D:\laragon\www\lu-financas\index.php) da raiz ficou assim:

```php
<?php

require __DIR__ . '/bootstrap/app.php';
```

Isso faz a aplicacao entrar sempre pelo mesmo ponto.

### 2. Rewrite minimo na raiz

O arquivo [`.htaccess`](D:\laragon\www\lu-financas\.htaccess) da raiz ficou assim:

```apache
Options -Indexes
DirectoryIndex index.php

<FilesMatch "^(\.env|composer\.(json|lock)|phpunit\.xml|\.git|\.gitignore|README|CHANGELOG|package(-lock)?\.json|yarn\.lock)$">
    Require all denied
</FilesMatch>

<IfModule mod_rewrite.c>
    RewriteEngine On

    RewriteRule ^bootstrap(?:/|$) - [F,L,NC]
    RewriteRule ^storage(?:/|$) - [F,L,NC]
    RewriteRule ^vendor(?:/|$) - [F,L,NC]

    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]

    RewriteRule ^ index.php [QSA,L]
</IfModule>
```

O ponto principal e este:

```apache
RewriteRule ^ index.php [QSA,L]
```

As tentativas de reescrever tudo para `public/index.php` deram problema nesse servidor.

### 3. Base path por ambiente

No servidor, o `.env` precisa ter:

```env
APP_BASE_PATH=/financeiro
```

Isso e o que faz o Slim entender que a aplicacao roda em subpasta.

### 4. Bootstrap

O arquivo [bootstrap/app.php](D:\laragon\www\lu-financas\bootstrap\app.php):

- carrega `vendor/autoload.php`
- carrega `.env`
- carrega `AppPaths.php`
- configura o Slim com `setBasePath(BASE_PATH)`

### 5. Helper central

O arquivo [AppPaths.php](D:\laragon\www\lu-financas\App\Helpers\AppPaths.php) centraliza:

- `BASE_PATH`
- `BASE_PATH_URL`
- `BASE_URL`

Ele tambem aceita `APP_BASE_PATH` vindo do `.env`.

## Regras praticas

- Nao use rewrite complexo para `public/index.php` na raiz.
- Deixe a raiz mandar tudo para `index.php`.
- Use `APP_BASE_PATH` no `.env` quando estiver em subpasta.
- Em subdominio apontando direto para a raiz certa, `APP_BASE_PATH` pode ficar vazio.

## Arquivos principais

- [`.htaccess`](D:\laragon\www\lu-financas\.htaccess)
- [index.php](D:\laragon\www\lu-financas\index.php)
- [bootstrap/app.php](D:\laragon\www\lu-financas\bootstrap\app.php)
- [AppPaths.php](D:\laragon\www\lu-financas\App\Helpers\AppPaths.php)
- [`.env`](D:\laragon\www\lu-financas\.env)
