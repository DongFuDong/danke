param(
    [string] $ListenHost = '127.0.0.1',
    [int] $Port = 8000
)

$ErrorActionPreference = 'Stop'
if ($PSVersionTable.PSVersion.Major -ge 7) {
    $PSNativeCommandUseErrorActionPreference = $false
}

. "$PSScriptRoot\tools\php-cli-env.ps1"

Initialize-SuperEggshellPhpCli
Initialize-SuperEggshellLaravelCli
Set-Location (Get-SuperEggshellProjectRoot)

& (Get-SuperEggshellPhpExe) @(Get-SuperEggshellPhpCliArgs) -S "$ListenHost`:$Port" -t public public/index.php
exit $LASTEXITCODE
