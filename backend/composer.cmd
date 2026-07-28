@echo off
setlocal
set "SUPEREGGSHELL_PHP_INI=%~dp0..\php-cli.ini"
"%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" -NoProfile -ExecutionPolicy Bypass -File "%~dp0composer.ps1" %*
exit /b %ERRORLEVEL%
