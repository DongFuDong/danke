$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot

& (Join-Path $repoRoot 'scripts\open-merchant-wechat-devtools.ps1')
& (Join-Path $repoRoot 'scripts\open-user-wechat-devtools.ps1')
