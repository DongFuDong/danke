$ErrorActionPreference = 'Stop'
if ($PSVersionTable.PSVersion.Major -ge 7) {
    $PSNativeCommandUseErrorActionPreference = $false
}

. "$PSScriptRoot\tools\php-cli-env.ps1"

Initialize-SuperEggshellPhpCli
Set-Location (Get-SuperEggshellProjectRoot)
$forwardedArgs = @($args)

if ($forwardedArgs.Count -gt 0 -and $forwardedArgs[0] -eq '--doctor') {
    Initialize-SuperEggshellLaravelCli
    Write-Output ('Repo root: ' + (Get-SuperEggshellRepoRoot))
    Write-Output ('Backend root: ' + (Get-SuperEggshellProjectRoot))
    Write-Output ('PHP executable: ' + (Get-SuperEggshellPhpExe))
    Write-Output ('PHP ini: ' + (Get-SuperEggshellPhpIni))
    Write-Output ('PHP extension dir: ' + (Get-SuperEggshellPhpExtDir))
    Write-Output ('Composer phar: ' + (Get-SuperEggshellComposerPhar))
    Write-Output ('CLI state root: ' + (Get-SuperEggshellCliStateRoot))
    Write-Output ('CLI temp dir: ' + $env:TEMP)
    Write-Output ('Laravel runtime dir: ' + (Get-SuperEggshellLaravelRuntimeRoot))
    Write-Output ('Laravel storage path: ' + (Get-SuperEggshellLaravelStoragePath))
    Write-Output ('Laravel bootstrap cache: ' + (Get-SuperEggshellLaravelBootstrapCachePath))
    Write-Output ('SUPEREGGSHELL_COMPOSER_PROXY_MODE: ' + $env:SUPEREGGSHELL_COMPOSER_PROXY_MODE)
    Write-Output ('COMPOSER_HOME: ' + $env:COMPOSER_HOME)
    Write-Output ('COMPOSER_CACHE_DIR: ' + $env:COMPOSER_CACHE_DIR)
    Write-Output ('COMPOSER_TEMP_DIR: ' + $env:COMPOSER_TEMP_DIR)
    Write-Output ('TEMP: ' + $env:TEMP)
    Write-Output ('TMP: ' + $env:TMP)
    Write-Output ('TMPDIR: ' + $env:TMPDIR)
    exit (Invoke-SuperEggshellProcess -FilePath (Get-SuperEggshellPhpExe) -Arguments (@(Get-SuperEggshellPhpCliArgs) + '--ini'))
}

exit (Invoke-SuperEggshellProcess -FilePath (Get-SuperEggshellPhpExe) -Arguments (@(Get-SuperEggshellPhpCliArgs) + $forwardedArgs))
