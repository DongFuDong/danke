$ErrorActionPreference = 'Stop'
if ($PSVersionTable.PSVersion.Major -ge 7) {
    $PSNativeCommandUseErrorActionPreference = $false
}

. "$PSScriptRoot\tools\php-cli-env.ps1"

Initialize-SuperEggshellPhpCli
Initialize-SuperEggshellLaravelCli
Set-Location (Get-SuperEggshellProjectRoot)
$forwardedArgs = @($args)
exit (Invoke-SuperEggshellProcess -FilePath (Get-SuperEggshellPhpExe) -Arguments (@(Get-SuperEggshellPhpCliArgs) + 'artisan' + $forwardedArgs))
