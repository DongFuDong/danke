param(
    [int]$Port = 8012,
    [string]$ListenHost = '127.0.0.1'
)

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$envFile = Join-Path $root '.env.test-remote'
if (Test-Path $envFile) {
    Get-Content $envFile | ForEach-Object {
        $line = $_.Trim()
        if ($line -eq '' -or $line.StartsWith('#')) {
            return
        }

        $idx = $line.IndexOf('=')
        if ($idx -lt 1) {
            return
        }

        $name = $line.Substring(0, $idx).Trim()
        $value = $line.Substring($idx + 1).Trim()
        [Environment]::SetEnvironmentVariable($name, $value, 'Process')
    }
}

function Set-DefaultEnv {
    param(
        [string]$Name,
        [string]$Value
    )

    if ([string]::IsNullOrWhiteSpace([Environment]::GetEnvironmentVariable($Name, 'Process'))) {
        [Environment]::SetEnvironmentVariable($Name, $Value, 'Process')
    }
}

Set-DefaultEnv 'DB_CONNECTION' 'mysql'
Set-DefaultEnv 'DB_HOST' 'rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com'
Set-DefaultEnv 'DB_PORT' '3306'
Set-DefaultEnv 'DB_DATABASE' 'super_eggshell_test'
Set-DefaultEnv 'DB_USERNAME' 'super_eggshell'
Set-DefaultEnv 'DB_PREFIX' ''

Set-DefaultEnv 'LEGACY_DB_HOST' 'rm-wz991jg4fy63160m6ro.mysql.rds.aliyuncs.com'
Set-DefaultEnv 'LEGACY_DB_PORT' '3306'
Set-DefaultEnv 'LEGACY_DB_DATABASE' 'super_eggshell'
Set-DefaultEnv 'LEGACY_DB_USERNAME' 'super_eggshell'
Set-DefaultEnv 'LEGACY_DB_PREFIX' ''

if ([string]::IsNullOrWhiteSpace($env:DB_PASSWORD) -or [string]::IsNullOrWhiteSpace($env:LEGACY_DB_PASSWORD)) {
    throw 'Missing DB_PASSWORD or LEGACY_DB_PASSWORD. Fill backend\.env.test-remote from backend\.env.test-remote.example before starting remote-test mode.'
}

Write-Host "Serving Laravel with remote test DB on http://$ListenHost`:$Port" -ForegroundColor Green
Write-Host "DB_DATABASE=$($env:DB_DATABASE) | LEGACY_DB_DATABASE=$($env:LEGACY_DB_DATABASE)" -ForegroundColor Cyan

php artisan serve --host=$ListenHost --port=$Port
