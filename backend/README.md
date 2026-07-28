# SuperEggshell Backend

Laravel 12 modular monolith skeleton for the Super Eggshell new backend.

## Quick start

```powershell
powershell -ExecutionPolicy Bypass -File .\build.ps1
Copy-Item .env.example .env
powershell -ExecutionPolicy Bypass -File .\serve.ps1
```

## Commands

```powershell
..\php.cmd -v
..\composer.cmd install
..\artisan.cmd about
powershell -ExecutionPolicy Bypass -File .\serve.ps1
..\composer.cmd test
..\composer.cmd phpstan
..\composer.cmd psalm
..\composer.cmd format:test
```

## PHP CLI

Use the repo-root wrappers for all daily CLI work on Windows PowerShell:

- [../php.cmd](/E:/fudong/online-code/supereggshell-new/php.cmd)
- [../composer.cmd](/E:/fudong/online-code/supereggshell-new/composer.cmd)
- [../artisan.cmd](/E:/fudong/online-code/supereggshell-new/artisan.cmd)
- [php-cli.ini](/E:/fudong/online-code/supereggshell-new/php-cli.ini)
- [php.ps1](/E:/fudong/online-code/supereggshell-new/backend/php.ps1)
- [php.cmd](/E:/fudong/online-code/supereggshell-new/backend/php.cmd)
- [composer.ps1](/E:/fudong/online-code/supereggshell-new/backend/composer.ps1)
- [composer.cmd](/E:/fudong/online-code/supereggshell-new/backend/composer.cmd)
- [artisan.ps1](/E:/fudong/online-code/supereggshell-new/backend/artisan.ps1)
- [artisan.cmd](/E:/fudong/online-code/supereggshell-new/backend/artisan.cmd)
- [tools/php-cli-env.ps1](/E:/fudong/online-code/supereggshell-new/backend/tools/php-cli-env.ps1)

These wrappers pin the repo to the bundled CLI ini, clear additional ini scanning, keep Laravel CLI commands on the same PHP runtime, and resolve writable state directories automatically so the CLI behaves consistently across machines.

Recommended commands:

```powershell
.\php.cmd -v
.\php.cmd --ini
.\php.cmd --doctor
.\composer.cmd --version
.\artisan.cmd about
```

The root-level `php.cmd`, `composer.cmd`, and `artisan.cmd` are the recommended public entrypoints. They forward to the backend wrappers, so you can stay at the repo root for day-to-day CLI work. The `backend\*.cmd` wrappers preload the same repo ini and CLI state defaults, so both entrypoint styles behave the same way.

The PowerShell wrappers now launch PHP, Composer, and Artisan through a stable native-process bridge. That keeps successful commands from being misreported as PowerShell native-command errors when tools write informational text to stderr, which is common with Composer on Windows.

On machines with multiple PHP installs, keep using these repo-root wrappers instead of the global `php` command. The wrappers pin `php-cli.ini`, bypass extra ini scanning, and default the writable CLI state root to the repo-local `.supereggshell-runtime` directory when you have not set an override yourself.

For Laravel CLI work, the wrappers also move `storage` and `bootstrap/cache` writes into a dedicated user-local runtime directory automatically. That keeps `artisan`, Composer script hooks, and the built-in dev server usable even when the repo itself sits on a protected or synced directory, without requiring the repo's own `storage` tree to stay writable.

The runtime is now resolved in this order:

- `SUPEREGGSHELL_PHP_EXE` / `SUPEREGGSHELL_COMPOSER_PHAR` environment overrides
- repo-local `php-cli.local.ps1` overrides
- the current `php` / `composer` command available on `PATH`
- explicit install paths resolved from those commands

For a clean machine-local setup, copy [../php-cli.local.example.ps1](/E:/fudong/online-code/supereggshell-new/php-cli.local.example.ps1) to `php-cli.local.ps1` in the repo root and point it at the PHP and Composer binaries you actually want this repo to use. That file is git-ignored on purpose. You only need it when auto-discovery picks the wrong install or you want to pin a specific runtime.

Write directories are resolved separately so the CLI still works when the repo lives on a synced drive, a protected disk, or a directory with restrictive ACLs. The default behavior now prefers a user-local state directory and only falls back to the repo when needed, which keeps the worktree cleaner:

- `SUPEREGGSHELL_CLI_STATE_ROOT` if you want one stable parent directory for all CLI state
- `%LOCALAPPDATA%\SuperEggshell\<repo-name>`
- `%APPDATA%\SuperEggshell\<repo-name>`
- `%USERPROFILE%\.supereggshell\<repo-name>`
- `.supereggshell-runtime` in the repo root
- `.supereggshell-runtime` in `backend\` as the backend-local fallback
- `%TEMP%\SuperEggshell\<repo-name>`

The CLI temp directory is then resolved inside that state root first:

- `SUPEREGGSHELL_CLI_TEMP_DIR` if provided
- `<state-root>\runtime\tmp`
- `%TEMP%\SuperEggshell`

Laravel runtime files follow a similar rule:

- `SUPEREGGSHELL_LARAVEL_RUNTIME_DIR` if provided
- `<state-root>\runtime\laravel`
- `%TEMP%\SuperEggshell\laravel` as the fallback

Composer home follows the same pattern:

- `SUPEREGGSHELL_COMPOSER_HOME` if provided
- `<state-root>\composer`
- existing `COMPOSER_HOME`
- `%APPDATA%\Composer`
- `.composer` in the repo root as the repo-local fallback

Composer cache and temp can also be pinned explicitly:

- `SUPEREGGSHELL_COMPOSER_CACHE_DIR`
- `SUPEREGGSHELL_COMPOSER_TEMP_DIR`

By default the wrappers also clear `HTTP_PROXY` / `HTTPS_PROXY` style variables before launching Composer-driven commands. That prevents stale local proxy tools from breaking CLI work. Set `SUPEREGGSHELL_COMPOSER_PROXY_MODE=inherit` when you intentionally need Composer to keep the current shell proxy settings.

Quick verification:

```powershell
..\php.cmd --ini
..\php.cmd -v
..\php.cmd --doctor
..\composer.cmd --version
..\artisan.cmd about
```

If the machine has multiple PHP installs, set an explicit override before running commands:

```powershell
$env:SUPEREGGSHELL_CLI_STATE_ROOT = 'D:\dev-state\supereggshell'
$env:SUPEREGGSHELL_PHP_EXE = 'D:\phpstudy_pro\Extensions\php\php8.2.9nts\php.exe'
$env:SUPEREGGSHELL_COMPOSER_PHAR = 'C:\ProgramData\ComposerSetup\bin\composer.phar'
$env:SUPEREGGSHELL_CLI_TEMP_DIR = 'D:\dev-temp\supereggshell-cli'
$env:SUPEREGGSHELL_COMPOSER_HOME = 'D:\dev-cache\supereggshell-composer'
$env:SUPEREGGSHELL_COMPOSER_CACHE_DIR = 'D:\dev-cache\supereggshell-composer-cache'
$env:SUPEREGGSHELL_COMPOSER_TEMP_DIR = 'D:\dev-temp\supereggshell-composer'
```

The wrappers intentionally avoid inheriting extra `php.ini` scan directories. They prefer a dedicated writable state root for temp, Composer, and Laravel runtime files, with explicit overrides available when you want to pin everything to a custom disk.

If CLI behavior looks odd, run `..\php.cmd --doctor` first. It prints the resolved repo root, backend root, PHP executable, ini file, extension directory, CLI state root, temp directory, Laravel runtime directories, and Composer locations in one place.

## API

- Health check: `GET /api/open/health`
- Admin scope: `GET /api/admin/health`
- Merchant scope: `GET /api/merchant/health`
- User scope: `GET /api/user/health`
