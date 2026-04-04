# Mudanças do Chat (Novo Padrão)

Este documento resume **todas as alterações feitas neste chat**, em ordem lógica, para estabelecer o novo padrão do projeto.

## 1) Segurança, erro e CSRF
- `public/index.php`:
  - Exibição de erros condicionada a `APP_ENV`.
  - `Permissions-Policy` adicionado.
  - Middleware CSRF simples via sessão para `POST/PUT/PATCH/DELETE`.
  - `addErrorMiddleware` agora respeita `APP_ENV`.
- Rotas:
  - `adm_financas.delete` passou de **GET** para **POST**.
  - `/admin` agora exige `MASTER` (`AuthMiddleware::masterOnly()`).
- Views:
  - CSRF adicionado em `register`, `financas/formulario`, `financas/index` (delete via form), `user/index` e `user/formulario`.

## 2) Correções de bugs e consistência
- `App/Helpers/Auth.php`: sessão padronizada e `auth()` consistente.
- `App/Helpers/Helpers.php`: `formatDateToBR` corrigido para `Carbon`.
- `App/Database/Builder/Builder.php`:
  - binds agora são únicos (evita sobrescrever em `where` repetido).
  - removeu `htmlspecialchars` de bind.
- `App/Validation/Validator.php` (Slim 4): uso de `getParsedBody()`.

## 3) Uploads (segurança + logs + config)
- `App/Classes/UploadService.php` (novo, PSR‑4):
  - valida MIME real, tamanho e conteúdo;
  - nomes aleatórios seguros;
  - logs via `LogService`;
  - `getLastError()` com mensagem amigável;
  - configurações via `.env` (`UPLOAD_MAX_SIZE`, `UPLOAD_ALLOWED_MIME`).
- `App/Classes/ImageUploadService.php` (novo, PSR‑4):
  - validação equivalente ao UploadService;
  - logs via `LogService`;
  - `getLastError()`;
  - salva em `public/uploads` com nomes seguros.
- Wrappers compatíveis:
  - `App/Classes/UploadOld.php`
  - `App/Classes/Image.php`
- `.env`:
  - `UPLOAD_MAX_SIZE=10485760`
  - `UPLOAD_ALLOWED_MIME=image/jpeg,image/png,image/gif,image/webp`
  - `API_KEY_RESEND=`

## 4) Resend + Esqueceu a senha (token por email)
- `App/Services/ResendMailService.php` (novo): envio via Resend API.
- `App/Controllers/PasswordResetController.php` (novo):
  - gera token, salva hash (`sha256`), expira em 1h;
  - envia email;
  - valida token e redefine senha.
- Views:
  - `App/Views/auth/forgot_password.php`
  - `App/Views/auth/reset_password.php`
- Rotas:
  - `GET /forgot-password` (`password.request`)
  - `POST /forgot-password` (`password.email`)
  - `GET /reset-password/{token}` (`password.reset`)
  - `POST /reset-password` (`password.update`)
- Login:
  - link “Esqueceu sua senha?” no `App/Views/login.php`.
- Tabela necessária:
  ```sql
  CREATE TABLE password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_token_hash (token_hash),
    INDEX idx_user_id (user_id)
  );
  ```

## 5) Padronização PSR‑4 e nomes explícitos

### Utils (nova camada)
- `App/Utils/FormatUtils.php`
- `App/Utils/DocumentUtils.php`
- `App/Utils/StringUtils.php`
- `App/Utils/CronUtils.php`

`App/Helpers/Helpers.php` virou apenas wrappers para os Utils (compatibilidade preservada).

### Helpers
- `Auth` agora delega para `App/Helpers/AuthHelper.php`.

### Flash
- `Flash` → **`FlashStore`** (classe real).
- Wrapper preservado: `App/Classes/Flash.php` estende `FlashStore`.
- Imports e usos atualizados para `FlashStore`.

### Validation
- `Validate` → **`InputValidator`** (classe real).
- Wrapper: `App/Classes/Validate.php`.
- `Validator` (namespace `App\Validation`) → **`RequestValidator`** (classe real).
- Wrapper: `App/Validation/Validator.php`.

### Controllers
Renomeados para nomes explícitos com wrappers:
- `Login` → **`AuthController`** + wrapper `Login`.
- `RegisterController` → **`UserRegistrationController`** + wrapper `RegisterController`.
- `Admin` → **`AdminDashboardController`** + wrapper `Admin`.
- `FinancasController` → **`FinanceController`** + wrapper `FinancasController`.
- `Error` → **`ErrorController`** + wrapper `Error`.

### Config / Paths
- `App/Helpers/Config.php` → **`App/Helpers/AppPaths.php`**.
- `composer.json` autoload atualizado.
- Comentários em `App/Helpers/Render.php` ajustados.

## 6) Rotas atualizadas para novos controllers
`App/Routes/Web.php` passou a apontar diretamente para:
- `AuthController`
- `UserRegistrationController`
- `AdminDashboardController`
- `FinanceController`
- `ErrorController`
- `PasswordResetController`

Wrappers permanecem para compatibilidade.

## 7) Observações finais
- **Compatibilidade preservada** via wrappers (extends).
- **PSR‑4** reforçado em todas as classes recém-criadas.
- **Segurança** reforçada com CSRF + uploads validados + reset de senha.

## 8) Comandos recomendados
Após as mudanças:
```
composer dump-autoload
```

