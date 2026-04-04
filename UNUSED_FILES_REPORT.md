# Relatorio de Arquivos Potencialmente Nao Usados

Data: 2026-02-26

## Metodo
- Varredura por referencias: rotas, `::class`, `new`, `use App\\`, `require_once`, `include`.
- Conferi `composer.json` (autoload `files`).
- Itens abaixo sao classificados por confianca.

## Alta confianca (nao referenciados)
- `App/Controllers/Admin.php` (alias de `AdminDashboardController`, nao usado em rotas)
- `App/Controllers/Error.php` (alias de `ErrorController`, nao usado em rotas)
- `App/Controllers/FinancasController.php` (alias de `FinanceController`, nao usado em rotas)
- `App/Controllers/Login.php` (alias de `AuthController`, nao usado em rotas)
- `App/Controllers/RegisterController.php` (alias de `UserRegistrationController`, nao usado em rotas)
- `App/Classes/UploadOld.php` (alias legacy para `UploadService`, sem uso detectado)
- `App/Classes/UploadService.php` (nao referenciado diretamente)
- `App/Classes/ImageUploadService.php` (nao referenciado diretamente)
- `App/Classes/Image.php` (nao referenciado diretamente)
- `App/Classes/Validate.php` (alias de `InputValidator`, nao usado)
- `App/Classes/Flash.php` (alias de `FlashStore`, nao usado)
- `App/Middlewares/ErrorHandlerMiddleware.php` (arquivo vazio, nao usado)
- `App/Views/404.php` (nao renderizado em `ErrorHandling` nem usado em controllers)
- `App/Validation/Cryptor.php` (nao referenciado)
- `App/Validation/RequestValidator.php` (nao referenciado)
- `App/Validation/Validator.php` (nao referenciado)
- `App/Traits/Connection.php` (trait nao usado)
- `App/Traits/Create.php` (trait nao usado)
- `App/Traits/Read.php` (trait nao usado)
- `App/Traits/Update.php` (trait nao usado)
- `App/Traits/Delete.php` (trait nao usado)

## Media confianca (podem ser usados indiretamente)
- `App/Helpers/Auth.php` e `App/Helpers/AuthHelper.php`
  - Estao no autoload `files` do `composer.json` e podem ser usados por templates/legado, mas nao achei chamadas.

## Usados (confirmados)
- Controllers em rotas: `AuthController`, `UserRegistrationController`, `PasswordResetController`, `AdminDashboardController`, `FinanceController`, `ErrorController`.
- Views: `login.php`, `register.php`, `financas/*`, `auth/*`, `error.php`, `admin.php`, `layout/*`.
- Helpers: `App/Helpers/Render.php`, `App/Helpers/Helpers.php`, `App/Helpers/Flash.php`, `App/Helpers/AppPaths.php`.
- Services e Builders referenciados nos controllers.

## Observacoes
- As classes alias (Login/Register/Admin/Financas/Error) sao redundantes hoje, mas podem ser usadas por codigo legado ou scripts externos.
- Se voce confirmar que nao existem referencias externas, esses itens podem ser removidos.

## Proximo passo sugerido
- Se aprovar, removo a lista de alta confianca e ajusto `composer.json` se remover `Auth.php`.
