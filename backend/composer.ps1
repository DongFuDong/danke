$ErrorActionPreference = 'Stop'
if ($PSVersionTable.PSVersion.Major -ge 7) {
    $PSNativeCommandUseErrorActionPreference = $false
}

. "$PSScriptRoot\tools\php-cli-env.ps1"

Initialize-SuperEggshellPhpCli
Initialize-SuperEggshellLaravelCli
Set-Location (Get-SuperEggshellProjectRoot)
$forwardedArgs = @($args)

$composerPhar = Get-SuperEggshellComposerPhar
if (-not (Test-Path -LiteralPath $composerPhar)) {
    throw "Composer phar not found: $composerPhar"
}

exit (Invoke-SuperEggshellProcess -FilePath (Get-SuperEggshellPhpExe) -Arguments (@(Get-SuperEggshellPhpCliArgs) + $composerPhar + $forwardedArgs))
