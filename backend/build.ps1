$ErrorActionPreference = 'Stop'
if ($PSVersionTable.PSVersion.Major -ge 7) {
    $PSNativeCommandUseErrorActionPreference = $false
}

. "$PSScriptRoot\tools\php-cli-env.ps1"

Initialize-SuperEggshellPhpCli
Initialize-SuperEggshellLaravelCli
Set-Location (Get-SuperEggshellProjectRoot)

& (Get-SuperEggshellPhpExe) @(Get-SuperEggshellPhpCliArgs) (Get-SuperEggshellComposerPhar) install --no-interaction
exit $LASTEXITCODE
