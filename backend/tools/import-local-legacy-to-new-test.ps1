param(
    [bool]$Fresh = $true,
    [int]$Chunk = 500
)

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$envFile = Join-Path $root '.env.test-local-db'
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
Set-DefaultEnv 'DB_HOST' '127.0.0.1'
Set-DefaultEnv 'DB_PORT' '3306'
Set-DefaultEnv 'DB_DATABASE' 'supereggshell_new_test'
Set-DefaultEnv 'DB_USERNAME' 'root'
Set-DefaultEnv 'DB_PASSWORD' 'root'
Set-DefaultEnv 'DB_PREFIX' ''

Set-DefaultEnv 'LEGACY_DB_HOST' '127.0.0.1'
Set-DefaultEnv 'LEGACY_DB_PORT' '3306'
Set-DefaultEnv 'LEGACY_DB_DATABASE' 'super_eggshell'
Set-DefaultEnv 'LEGACY_DB_USERNAME' 'root'
Set-DefaultEnv 'LEGACY_DB_PASSWORD' 'root'
Set-DefaultEnv 'LEGACY_DB_PREFIX' ''

$freshMode = $true
if ($PSBoundParameters.ContainsKey('Fresh')) {
    $freshMode = [bool] $Fresh
}

$freshArgs = @()
if ($freshMode) {
    $freshArgs += '--fresh'
}

Write-Host "Importing legacy data into local new-test DB..." -ForegroundColor Green
Write-Host "DB_DATABASE=$($env:DB_DATABASE) | LEGACY_DB_DATABASE=$($env:LEGACY_DB_DATABASE) | CHUNK=$Chunk" -ForegroundColor Cyan

php artisan legacy:import @freshArgs --chunk=$Chunk --no-interaction
