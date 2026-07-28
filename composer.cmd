@echo off
setlocal
set "SUPEREGGSHELL_PHP_INI=%~dp0php-cli.ini"
"%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" -NoProfile -ExecutionPolicy Bypass -File "%~dp0backend\composer.ps1" %*
exit /b %ERRORLEVEL%
