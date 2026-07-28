$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
$projectRoot = Join-Path $repoRoot '.supereggshell-runtime\wechat-devtools\merchant'

function Resolve-WechatDevtoolsCliPath {
    $registryParents = @(
        'HKCU:\Software\Tencent',
        'HKLM:\SOFTWARE\WOW6432Node\Tencent',
        'HKLM:\SOFTWARE\Tencent'
    )

    foreach ($parent in $registryParents) {
        $children = Get-ChildItem -Path $parent -ErrorAction SilentlyContinue
        foreach ($child in $children) {
            $item = Get-ItemProperty -Path $child.PSPath -ErrorAction SilentlyContinue
            if (-not $item) {
                continue
            }

            $installExe = $item.'(default)'
            if ([string]::IsNullOrWhiteSpace($installExe)) {
                continue
            }

            $installDir = Split-Path -Parent $installExe
            $cliCandidate = Join-Path $installDir 'cli.bat'
            if (Test-Path $cliCandidate) {
                return $cliCandidate
            }
        }
    }

    $fallbackRoots = @(
        'D:\',
        'C:\Program Files',
        'C:\Program Files (x86)'
    )

    foreach ($root in $fallbackRoots) {
        if (-not (Test-Path $root)) {
            continue
        }

        $candidate = Get-ChildItem -Path $root -Recurse -Filter 'cli.bat' -ErrorAction SilentlyContinue |
            Where-Object { $_.FullName -match 'web.*dev|wechat|微信' } |
            Select-Object -First 1

        if ($candidate) {
            return $candidate.FullName
        }
    }

    throw 'WeChat DevTools CLI not found from registry or fallback paths.'
}

if (-not (Test-Path (Join-Path $projectRoot 'app.json'))) {
    throw "Merchant mini-program project is not ready: $projectRoot"
}

$cliPath = Resolve-WechatDevtoolsCliPath
& $cliPath open --project $projectRoot
