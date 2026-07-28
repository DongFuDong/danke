$ErrorActionPreference = 'Stop'

$script:ProjectRoot = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$script:WorkspaceRoot = Split-Path -Parent $script:ProjectRoot
$script:RepoSlug = Split-Path -Leaf $script:WorkspaceRoot
$script:PhpExe = $null
$script:PhpIni = if ($env:SUPEREGGSHELL_PHP_INI) {
    $env:SUPEREGGSHELL_PHP_INI
} else {
    Join-Path $script:WorkspaceRoot 'php-cli.ini'
}
$script:ComposerPhar = $null
$script:ComposerHome = $null
$script:ComposerCache = $null
$script:ComposerTemp = $null
$script:TestingTemp = $null
$script:LaravelRuntimeRoot = $null
$script:LaravelStoragePath = $null
$script:LaravelBootstrapCachePath = $null
$script:PhpExtDir = $null
$script:ComposerProxyMode = if ($env:SUPEREGGSHELL_COMPOSER_PROXY_MODE) {
    $env:SUPEREGGSHELL_COMPOSER_PROXY_MODE
} else {
    'off'
}
$script:CliStateRoot = $null
$script:LocalConfigLoaded = $false

function Get-SuperEggshellChildFileCandidates {
    param(
        [string[]] $Roots,
        [string[]] $RelativePaths
    )

    $candidates = @()

    foreach ($root in $Roots | Where-Object { $_ } | Select-Object -Unique) {
        if (-not (Test-Path -LiteralPath $root)) {
            continue
        }

        foreach ($relativePath in $RelativePaths | Where-Object { $_ } | Select-Object -Unique) {
            $candidate = Join-Path $root $relativePath
            if (Test-Path -LiteralPath $candidate) {
                $candidates += (Resolve-Path -LiteralPath $candidate).Path
            }
        }
    }

    return $candidates | Select-Object -Unique
}

function Get-SuperEggshellPhpInstallCandidates {
    $roots = @(
        'C:\php',
        'D:\php',
        'C:\Program Files\PHP',
        'D:\Program Files\PHP',
        'C:\xampp\php',
        'D:\xampp\php'
    )

    $candidates = Get-SuperEggshellChildFileCandidates -Roots $roots -RelativePaths @('php.exe')

    foreach ($pattern in @(
        'C:\phpstudy_pro\Extensions\php\*',
        'D:\phpstudy_pro\Extensions\php\*'
    )) {
        $matches = Get-ChildItem -Path $pattern -Directory -ErrorAction SilentlyContinue |
            Sort-Object Name -Descending
        foreach ($match in $matches) {
            $candidate = Join-Path $match.FullName 'php.exe'
            if (Test-Path -LiteralPath $candidate) {
                $candidates += (Resolve-Path -LiteralPath $candidate).Path
            }
        }
    }

    return $candidates | Select-Object -Unique
}

function Get-SuperEggshellComposerInstallCandidates {
    $roots = @(
        'C:\ProgramData\ComposerSetup\bin',
        'D:\ProgramData\ComposerSetup\bin',
        'C:\Program Files\Composer',
        'D:\Program Files\Composer'
    )

    return Get-SuperEggshellChildFileCandidates -Roots $roots -RelativePaths @(
        'composer.phar',
        'composer'
    )
}

function Resolve-SuperEggshellPath {
    param(
        [Parameter(Mandatory = $true)]
        [string[]] $Candidates,
        [Parameter(Mandatory = $true)]
        [string] $Label
    )

    foreach ($candidate in $Candidates | Where-Object { $_ } | Select-Object -Unique) {
        if (Test-Path -LiteralPath $candidate) {
            return (Resolve-Path -LiteralPath $candidate).Path
        }
    }

    $searched = ($Candidates | Where-Object { $_ } | Select-Object -Unique) -join ', '
    throw "$Label not found. Searched: $searched"
}

function Import-SuperEggshellLocalCliConfig {
    if ($script:LocalConfigLoaded) {
        return
    }

    $script:LocalConfigLoaded = $true

    $candidates = @(
        (Join-Path $script:WorkspaceRoot 'php-cli.local.ps1'),
        (Join-Path $script:ProjectRoot 'php-cli.local.ps1')
    )

    foreach ($candidate in $candidates | Select-Object -Unique) {
        if (Test-Path -LiteralPath $candidate) {
            . $candidate
        }
    }
}

function Ensure-SuperEggshellDirectory {
    param(
        [Parameter(Mandatory = $true)]
        [string] $Path
    )

    if (-not (Test-Path -LiteralPath $Path)) {
        New-Item -ItemType Directory -Path $Path -Force | Out-Null
    }
}

function Test-SuperEggshellDirectoryWritable {
    param(
        [Parameter(Mandatory = $true)]
        [string] $Path
    )

    try {
        Ensure-SuperEggshellDirectory -Path $Path

        $probe = Join-Path $Path ([System.IO.Path]::GetRandomFileName() + '.write-test')
        [System.IO.File]::WriteAllText($probe, 'ok', [System.Text.Encoding]::ASCII)
        Remove-Item -LiteralPath $probe -Force -ErrorAction Stop

        return $true
    } catch {
        return $false
    }
}

function Resolve-SuperEggshellDirectory {
    param(
        [Parameter(Mandatory = $true)]
        [string[]] $Candidates,
        [Parameter(Mandatory = $true)]
        [string] $Label
    )

    foreach ($candidate in $Candidates | Where-Object { $_ } | Select-Object -Unique) {
        try {
            if (Test-SuperEggshellDirectoryWritable -Path $candidate) {
                return (Resolve-Path -LiteralPath $candidate).Path
            }
        } catch {
        }
    }

    $searched = ($Candidates | Where-Object { $_ } | Select-Object -Unique) -join ', '
    throw "$Label unavailable. Tried: $searched"
}

function Resolve-SuperEggshellPhpExe {
    $candidates = @()

    if ($env:SUPEREGGSHELL_PHP_EXE) {
        $candidates += $env:SUPEREGGSHELL_PHP_EXE
    }

    $phpCommand = Get-Command php.exe -CommandType Application -ErrorAction SilentlyContinue
    if ($phpCommand) {
        $candidates += $phpCommand.Source
    }

    try {
        $candidates += @(where.exe php 2>$null)
    } catch {
    }

    $candidates += Get-SuperEggshellPhpInstallCandidates

    if (-not ($candidates | Where-Object { $_ } | Select-Object -First 1)) {
        throw 'PHP executable not found. Put php.exe on PATH or set SUPEREGGSHELL_PHP_EXE.'
    }

    try {
        return Resolve-SuperEggshellPath -Candidates $candidates -Label 'PHP executable'
    } catch {
        throw 'PHP executable not found. Put php.exe on PATH or set SUPEREGGSHELL_PHP_EXE.'
    }
}

function Resolve-SuperEggshellComposerPhar {
    $candidates = @()

    if ($env:SUPEREGGSHELL_COMPOSER_PHAR) {
        $candidates += $env:SUPEREGGSHELL_COMPOSER_PHAR
    }

    $composerCommand = Get-Command composer -CommandType Application -ErrorAction SilentlyContinue
    if ($composerCommand) {
        if ($composerCommand.Source -like '*.phar') {
            $candidates += $composerCommand.Source
        } else {
            $candidates += Join-Path (Split-Path -Parent $composerCommand.Source) 'composer.phar'
            $candidates += $composerCommand.Source
        }
    }

    $candidates += Get-SuperEggshellComposerInstallCandidates

    if (-not ($candidates | Where-Object { $_ } | Select-Object -First 1)) {
        throw 'Composer phar not found. Install Composer or set SUPEREGGSHELL_COMPOSER_PHAR.'
    }

    try {
        return Resolve-SuperEggshellPath -Candidates $candidates -Label 'Composer phar'
    } catch {
        throw 'Composer phar not found. Install Composer or set SUPEREGGSHELL_COMPOSER_PHAR.'
    }
}

function Resolve-SuperEggshellCliStateRoot {
    $candidates = @()

    if ($env:SUPEREGGSHELL_CLI_STATE_ROOT) {
        $candidates += $env:SUPEREGGSHELL_CLI_STATE_ROOT
    }

    if ($env:LOCALAPPDATA) {
        $candidates += Join-Path (Join-Path $env:LOCALAPPDATA 'SuperEggshell') $script:RepoSlug
    }

    if ($env:APPDATA) {
        $candidates += Join-Path (Join-Path $env:APPDATA 'SuperEggshell') $script:RepoSlug
    }

    if ($env:USERPROFILE) {
        $candidates += Join-Path (Join-Path $env:USERPROFILE '.supereggshell') $script:RepoSlug
    }

    $candidates += Join-Path $script:WorkspaceRoot '.supereggshell-runtime'
    $candidates += Join-Path $script:ProjectRoot '.supereggshell-runtime'
    $candidates += Join-Path (Join-Path ([System.IO.Path]::GetTempPath()) 'SuperEggshell') $script:RepoSlug

    return Resolve-SuperEggshellDirectory -Candidates $candidates -Label 'CLI state root'
}

function Try-GetSuperEggshellCliStateRoot {
    try {
        return Get-SuperEggshellCliStateRoot
    } catch {
        return $null
    }
}

function Resolve-SuperEggshellCliTemp {
    $candidates = @()

    if ($env:SUPEREGGSHELL_CLI_TEMP_DIR) {
        $candidates += $env:SUPEREGGSHELL_CLI_TEMP_DIR
    }

    $stateRoot = Try-GetSuperEggshellCliStateRoot
    if ($stateRoot) {
        $candidates += Join-Path $stateRoot 'runtime\tmp'
    }

    if ($env:TEMP) {
        $candidates += Join-Path $env:TEMP 'SuperEggshell'
    }

    $candidates += Join-Path ([System.IO.Path]::GetTempPath()) 'SuperEggshell'
    $candidates += Join-Path $script:WorkspaceRoot '.supereggshell-runtime\runtime\tmp'
    $candidates += Join-Path $script:ProjectRoot '.supereggshell-runtime\runtime\tmp'

    return Resolve-SuperEggshellDirectory -Candidates $candidates -Label 'CLI temp directory'
}

function Resolve-SuperEggshellComposerHome {
    $candidates = @()

    if ($env:SUPEREGGSHELL_COMPOSER_HOME) {
        $candidates += $env:SUPEREGGSHELL_COMPOSER_HOME
    }

    $stateRoot = Try-GetSuperEggshellCliStateRoot
    if ($stateRoot) {
        $candidates += Join-Path $stateRoot 'composer'
    }

    if ($env:COMPOSER_HOME) {
        $candidates += $env:COMPOSER_HOME
    }

    if ($env:APPDATA) {
        $candidates += Join-Path $env:APPDATA 'Composer'
    }

    $candidates += Join-Path $script:WorkspaceRoot '.composer'
    $candidates += Join-Path $script:ProjectRoot '.composer'

    return Resolve-SuperEggshellDirectory -Candidates $candidates -Label 'Composer home'
}

function Resolve-SuperEggshellComposerCache {
    $candidates = @()

    if ($env:SUPEREGGSHELL_COMPOSER_CACHE_DIR) {
        $candidates += $env:SUPEREGGSHELL_COMPOSER_CACHE_DIR
    }

    $candidates += Join-Path $script:ComposerHome 'cache'
    if ($env:LOCALAPPDATA) {
        $candidates += Join-Path $env:LOCALAPPDATA 'Composer\Cache'
    }
    $stateRoot = Try-GetSuperEggshellCliStateRoot
    if ($stateRoot) {
        $candidates += Join-Path $stateRoot 'composer-cache'
    }

    return Resolve-SuperEggshellDirectory -Candidates $candidates -Label 'Composer cache directory'
}

function Resolve-SuperEggshellComposerTemp {
    $candidates = @()

    if ($env:SUPEREGGSHELL_COMPOSER_TEMP_DIR) {
        $candidates += $env:SUPEREGGSHELL_COMPOSER_TEMP_DIR
    }

    $candidates += Join-Path $script:TestingTemp 'composer'
    $candidates += $script:TestingTemp

    return Resolve-SuperEggshellDirectory -Candidates $candidates -Label 'Composer temp directory'
}

function Resolve-SuperEggshellLaravelRuntimeRoot {
    $candidates = @()

    if ($env:SUPEREGGSHELL_LARAVEL_RUNTIME_DIR) {
        $candidates += $env:SUPEREGGSHELL_LARAVEL_RUNTIME_DIR
    }

    $stateRoot = Try-GetSuperEggshellCliStateRoot
    if ($stateRoot) {
        $candidates += Join-Path $stateRoot 'runtime\laravel'
    }
    $candidates += Join-Path (Get-SuperEggshellCliTempDir) 'laravel'

    return Resolve-SuperEggshellDirectory -Candidates $candidates -Label 'Laravel runtime directory'
}

function Initialize-SuperEggshellPhpCli {
    Import-SuperEggshellLocalCliConfig

    if (-not (Test-Path -LiteralPath $script:PhpIni)) {
        throw "PHP CLI ini not found: $script:PhpIni"
    }

    $script:PhpExe = Get-SuperEggshellPhpExe
    $script:CliStateRoot = Get-SuperEggshellCliStateRoot
    $script:TestingTemp = Resolve-SuperEggshellCliTemp
    $script:ComposerHome = Resolve-SuperEggshellComposerHome
    $script:ComposerCache = Resolve-SuperEggshellComposerCache
    $script:ComposerTemp = Resolve-SuperEggshellComposerTemp

    $env:PHPRC = $script:PhpIni
    $env:PHP_INI_SCAN_DIR = ''
    $env:SUPEREGGSHELL_CLI_STATE_ROOT = $script:CliStateRoot
    $env:SUPEREGGSHELL_CLI_TEMP_DIR = $script:TestingTemp
    $env:COMPOSER_HOME = $script:ComposerHome
    $env:COMPOSER_CACHE_DIR = $script:ComposerCache
    $env:COMPOSER_TEMP_DIR = $script:ComposerTemp
    $env:TEMP = $script:TestingTemp
    $env:TMP = $script:TestingTemp
    $env:TMPDIR = $script:TestingTemp

    if ($script:ComposerProxyMode -ne 'inherit') {
        foreach ($name in @(
            'HTTP_PROXY',
            'HTTPS_PROXY',
            'ALL_PROXY',
            'http_proxy',
            'https_proxy',
            'all_proxy',
            'NO_PROXY',
            'no_proxy'
        )) {
            Remove-Item "Env:$name" -ErrorAction SilentlyContinue
        }
    }
}

function Initialize-SuperEggshellLaravelCli {
    if (-not $script:LaravelRuntimeRoot) {
        $script:LaravelRuntimeRoot = Resolve-SuperEggshellLaravelRuntimeRoot
    }

    if (-not $script:LaravelStoragePath) {
        $script:LaravelStoragePath = Join-Path $script:LaravelRuntimeRoot 'storage'
    }

    if (-not $script:LaravelBootstrapCachePath) {
        $script:LaravelBootstrapCachePath = Join-Path $script:LaravelRuntimeRoot 'bootstrap\cache'
    }

    foreach ($path in @(
        $script:LaravelStoragePath,
        (Join-Path $script:LaravelStoragePath 'app'),
        (Join-Path $script:LaravelStoragePath 'framework'),
        (Join-Path $script:LaravelStoragePath 'framework\cache'),
        (Join-Path $script:LaravelStoragePath 'framework\cache\data'),
        (Join-Path $script:LaravelStoragePath 'framework\sessions'),
        (Join-Path $script:LaravelStoragePath 'framework\views'),
        (Join-Path $script:LaravelStoragePath 'framework\testing'),
        (Join-Path $script:LaravelStoragePath 'logs'),
        $script:LaravelBootstrapCachePath
    )) {
        Ensure-SuperEggshellDirectory -Path $path
    }

    $env:SUPEREGGSHELL_LARAVEL_STORAGE_PATH = $script:LaravelStoragePath
    $env:SUPEREGGSHELL_LARAVEL_BOOTSTRAP_PATH = Join-Path $script:LaravelRuntimeRoot 'bootstrap'
    $env:VIEW_COMPILED_PATH = Join-Path $script:LaravelStoragePath 'framework\views'

    if (-not $env:SUPEREGGSHELL_LARAVEL_KEEP_LOG_STACK) {
        $env:LOG_CHANNEL = 'stderr'
        $env:LOG_STACK = 'stderr'
    }
}

function Get-SuperEggshellPhpExe {
    if (-not $script:PhpExe) {
        $script:PhpExe = Resolve-SuperEggshellPhpExe
    }

    return $script:PhpExe
}

function Get-SuperEggshellCliStateRoot {
    if (-not $script:CliStateRoot) {
        $script:CliStateRoot = Resolve-SuperEggshellCliStateRoot
    }

    return $script:CliStateRoot
}

function Get-SuperEggshellPhpIni {
    return $script:PhpIni
}

function Get-SuperEggshellComposerPhar {
    if (-not $script:ComposerPhar) {
        $script:ComposerPhar = Resolve-SuperEggshellComposerPhar
    }

    return $script:ComposerPhar
}

function Get-SuperEggshellPhpExtDir {
    if (-not $script:PhpExtDir) {
        $phpExe = Get-SuperEggshellPhpExe
        $script:PhpExtDir = Join-Path (Split-Path -Parent $phpExe) 'ext'
    }

    return $script:PhpExtDir
}

function Get-SuperEggshellProjectRoot {
    return $script:ProjectRoot
}

function Get-SuperEggshellRepoRoot {
    return $script:WorkspaceRoot
}

function Get-SuperEggshellCliTempDir {
    if (-not $script:TestingTemp) {
        $script:TestingTemp = Resolve-SuperEggshellCliTemp
    }

    return $script:TestingTemp
}

function Get-SuperEggshellLaravelRuntimeRoot {
    if (-not $script:LaravelRuntimeRoot) {
        $script:LaravelRuntimeRoot = Resolve-SuperEggshellLaravelRuntimeRoot
    }

    return $script:LaravelRuntimeRoot
}

function Get-SuperEggshellLaravelStoragePath {
    if (-not $script:LaravelStoragePath) {
        $script:LaravelStoragePath = Join-Path (Get-SuperEggshellLaravelRuntimeRoot) 'storage'
    }

    return $script:LaravelStoragePath
}

function Get-SuperEggshellLaravelBootstrapCachePath {
    if (-not $script:LaravelBootstrapCachePath) {
        $script:LaravelBootstrapCachePath = Join-Path (Get-SuperEggshellLaravelRuntimeRoot) 'bootstrap\cache'
    }

    return $script:LaravelBootstrapCachePath
}

function Get-SuperEggshellPhpCliArgs {
    return @(
        '-c', (Get-SuperEggshellPhpIni),
        '-d', ('extension_dir=' + (Get-SuperEggshellPhpExtDir)),
        '-d', ('sys_temp_dir=' + (Get-SuperEggshellCliTempDir)),
        '-d', ('upload_tmp_dir=' + (Get-SuperEggshellCliTempDir))
    )
}

function ConvertTo-SuperEggshellProcessArgument {
    param(
        [AllowNull()]
        [string] $Argument
    )

    if ($null -eq $Argument -or $Argument.Length -eq 0) {
        return '""'
    }

    if ($Argument -notmatch '[\s"]') {
        return $Argument
    }

    $builder = New-Object System.Text.StringBuilder
    [void] $builder.Append('"')

    $backslashCount = 0

    foreach ($character in $Argument.ToCharArray()) {
        if ($character -eq '\') {
            $backslashCount++
            continue
        }

        if ($character -eq '"') {
            [void] $builder.Append('\', ($backslashCount * 2) + 1)
            [void] $builder.Append('"')
            $backslashCount = 0
            continue
        }

        if ($backslashCount -gt 0) {
            [void] $builder.Append('\', $backslashCount)
            $backslashCount = 0
        }

        [void] $builder.Append($character)
    }

    if ($backslashCount -gt 0) {
        [void] $builder.Append('\', $backslashCount * 2)
    }

    [void] $builder.Append('"')

    return $builder.ToString()
}

function Invoke-SuperEggshellProcess {
    param(
        [Parameter(Mandatory = $true)]
        [string] $FilePath,
        [string[]] $Arguments = @()
    )

    $stdoutPath = Join-Path (Get-SuperEggshellCliTempDir) ([System.Guid]::NewGuid().ToString() + '.stdout.log')
    $stderrPath = Join-Path (Get-SuperEggshellCliTempDir) ([System.Guid]::NewGuid().ToString() + '.stderr.log')

    try {
        $argumentLine = (($Arguments | ForEach-Object {
            ConvertTo-SuperEggshellProcessArgument -Argument $_
        }) -join ' ').Trim()

        $process = Start-Process -FilePath $FilePath `
            -ArgumentList $argumentLine `
            -Wait `
            -NoNewWindow `
            -PassThru `
            -RedirectStandardOutput $stdoutPath `
            -RedirectStandardError $stderrPath

        if (Test-Path -LiteralPath $stdoutPath) {
            $stdout = [System.IO.File]::ReadAllText($stdoutPath)
            if ($stdout.Length -gt 0) {
                [System.Console]::Out.Write($stdout)
            }
        }

        if (Test-Path -LiteralPath $stderrPath) {
            $stderr = [System.IO.File]::ReadAllText($stderrPath)
            if ($stderr.Length -gt 0) {
                if ($process.ExitCode -eq 0) {
                    [System.Console]::Out.Write($stderr)
                } else {
                    [System.Console]::Error.Write($stderr)
                }
            }
        }

        return $process.ExitCode
    } finally {
        foreach ($path in @($stdoutPath, $stderrPath)) {
            if ($path -and (Test-Path -LiteralPath $path)) {
                Remove-Item -LiteralPath $path -Force -ErrorAction SilentlyContinue
            }
        }
    }
}
