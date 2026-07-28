param(
    [ValidateSet('test', 'production')]
    [string]$Mode = 'test',
    [switch]$CloseDevTools
)

$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
$runtimeRoot = Join-Path $repoRoot '.supereggshell-runtime\wechat-devtools'

$projects = @(
    @{
        Name = 'merchant'
        SourceRoot = Join-Path $repoRoot 'frontend\merchant'
        OutputRoot = Join-Path $runtimeRoot 'merchant'
        AppId = 'wx31ea830b030322b0'
    },
    @{
        Name = 'user'
        SourceRoot = Join-Path $repoRoot 'frontend\user\UniApp Vue3'
        OutputRoot = Join-Path $runtimeRoot 'user'
        AppId = 'wx069a01a13c51bf2f'
    }
)

function Stop-WechatDevtoolsProcesses {
    $processNames = @('wechatdevtools', 'WeChatAppEx')

    foreach ($name in $processNames) {
        $running = Get-Process -Name $name -ErrorAction SilentlyContinue
        if (-not $running) {
            continue
        }

        Write-Host "==> Stopping $name processes to refresh mini-program runtime files" -ForegroundColor Yellow
        $running | Stop-Process -Force

        $deadline = (Get-Date).AddSeconds(15)
        do {
            Start-Sleep -Milliseconds 400
            $remaining = Get-Process -Name $name -ErrorAction SilentlyContinue
        } while ($remaining -and (Get-Date) -lt $deadline)

        if (Get-Process -Name $name -ErrorAction SilentlyContinue) {
            throw "Failed to fully stop process group: $name"
        }
    }
}

function Ensure-OutputDirectory {
    param(
        [string]$OutputRoot
    )

    if (-not (Test-Path $OutputRoot)) {
        New-Item -ItemType Directory -Path $OutputRoot -Force | Out-Null
    }
}

function Sync-DirectoryContents {
    param(
        [string]$SourceRoot,
        [string]$DestinationRoot
    )

    Ensure-OutputDirectory -OutputRoot $DestinationRoot

    $robocopyLog = Join-Path $env:TEMP ("robocopy-" + [System.Guid]::NewGuid().ToString('N') + '.log')
    $robocopyArgs = @(
        $SourceRoot
        $DestinationRoot
        '/E'
        '/R:2'
        '/W:1'
        '/NFL'
        '/NDL'
        '/NJH'
        '/NJS'
        '/NP'
        '/XD'
        'node_modules'
        '/LOG:' + $robocopyLog
    )

    & robocopy @robocopyArgs | Out-Null
    $exitCode = $LASTEXITCODE

    if ($exitCode -ge 8) {
        $details = if (Test-Path $robocopyLog) {
            Get-Content -LiteralPath $robocopyLog -Raw
        } else {
            ''
        }

        throw "robocopy failed while syncing $SourceRoot to $DestinationRoot (exit code $exitCode). $details"
    }
}

function Invoke-MiniProgramBuild {
    param(
        [string]$ProjectRoot,
        [string]$ModeName
    )

    $scriptName = if ($ModeName -eq 'test') { 'build:mp-weixin:test' } else { 'build:mp-weixin' }
    Write-Host "==> Building $ProjectRoot with npm run $scriptName" -ForegroundColor Cyan
    Push-Location $ProjectRoot
    try {
        npm run $scriptName
        if ($LASTEXITCODE -ne 0) {
            throw "npm run $scriptName failed in $ProjectRoot"
        }
    }
    finally {
        Pop-Location
    }
}

function Sync-WechatProject {
    param(
        [string]$SourceRoot,
        [string]$OutputRoot,
        [string]$AppId
    )

    $compiledRoot = Join-Path $SourceRoot 'dist\build\mp-weixin'
    if (-not (Test-Path (Join-Path $compiledRoot 'app.json'))) {
        throw "Compiled mini-program output not found: $compiledRoot"
    }

    Sync-DirectoryContents -SourceRoot $compiledRoot -DestinationRoot $OutputRoot

    $projectName = Split-Path -Leaf $OutputRoot

    $projectConfig = [ordered]@{
        description = 'Codex local mini-program project'
        packOptions = [ordered]@{ ignore = @() }
        setting = [ordered]@{
            urlCheck = $false
            es6 = $true
            postcss = $false
            minified = $false
            newFeature = $true
            bigPackageSizeSupport = $true
        }
        compileType = 'miniprogram'
        libVersion = ''
        appid = $AppId
        projectname = $projectName
        condition = [ordered]@{
            search = [ordered]@{ current = -1; list = @() }
            conversation = [ordered]@{ current = -1; list = @() }
            game = [ordered]@{ current = -1; list = @() }
            miniprogram = [ordered]@{ current = -1; list = @() }
        }
    }

    $privateConfig = [ordered]@{
        libVersion = '3.15.2'
        projectname = $projectName
        miniprogramRoot = '.'
        setting = [ordered]@{
            urlCheck = $false
            coverView = $true
            lazyloadPlaceholderEnable = $false
            skylineRenderEnable = $false
            preloadBackgroundData = $false
            autoAudits = $false
            showShadowRootInWxmlPanel = $true
            compileHotReLoad = $true
            useApiHook = $true
            useStaticServer = $false
            useLanDebug = $false
            showES6CompileOption = $false
            checkInvalidKey = $true
            ignoreDevUnusedFiles = $true
            bigPackageSizeSupport = $false
        }
    }

    [System.IO.File]::WriteAllText(
        (Join-Path $OutputRoot 'project.config.json'),
        (($projectConfig | ConvertTo-Json -Depth 20) + [Environment]::NewLine),
        [System.Text.UTF8Encoding]::new($false)
    )

    [System.IO.File]::WriteAllText(
        (Join-Path $OutputRoot 'project.private.config.json'),
        (($privateConfig | ConvertTo-Json -Depth 20) + [Environment]::NewLine),
        [System.Text.UTF8Encoding]::new($false)
    )
}

if ($CloseDevTools) {
    Stop-WechatDevtoolsProcesses
}

foreach ($project in $projects) {
    Invoke-MiniProgramBuild -ProjectRoot $project.SourceRoot -ModeName $Mode
    Sync-WechatProject -SourceRoot $project.SourceRoot -OutputRoot $project.OutputRoot -AppId $project.AppId
}

Write-Host ''
Write-Host 'WeChat DevTools import roots are ready:' -ForegroundColor Green
foreach ($project in $projects) {
    Write-Host ("- {0}: {1}" -f $project.Name, $project.OutputRoot)
}
