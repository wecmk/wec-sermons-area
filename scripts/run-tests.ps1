<#
.SYNOPSIS
    Runs the Symfony PHPUnit test suite.

    By default it starts an isolated local MariaDB instance on port 3307 (using XAMPP's MariaDB
    binaries, without touching XAMPP's development data directory) and runs ALL tests.

    Use -UnitOnly to skip the database entirely and run only the pure unit tests (fast, no MariaDB).
    Use -ResetDb to wipe the temporary test MariaDB data directory before starting (fixes a corrupted instance).
    Use -UseExistingDb to run against whatever DATABASE_URL is already set (e.g. XAMPP/Docker/remote), never starting MariaDB.
.EXAMPLE
    .\scripts\run-tests.ps1
    .\scripts\run-tests.ps1 -UnitOnly
    .\scripts\run-tests.ps1 -ResetDb
    .\scripts\run-tests.ps1 --filter SermonsControllerTest
#>
param(
    [switch]$UnitOnly,
    [switch]$ResetDb,
    [switch]$UseExistingDb,
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]]$PhpUnitArgs
)

$ErrorActionPreference = 'Stop'
$startedMariaDb = $false
$testPort = 3307
$mysqldPath = 'C:\xampp\mysql\bin\mysqld.exe'
$mysqlInstallDbPath = 'C:\xampp\mysql\bin\mysql_install_db.exe'
$mysqlAdminPath = 'C:\xampp\mysql\bin\mysqladmin.exe'
$testDataDir = Join-Path $env:TEMP 'wec-members-test-mariadb'

function Test-MariaDbPort {
    param([int]$Port)
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $async = $client.BeginConnect('127.0.0.1', $Port, $null, $null)
        $connected = $async.AsyncWaitHandle.WaitOne(500, $false)
        if ($connected) {
            $client.EndConnect($async)
            $client.Close()
            return $true
        }
        $client.Close()
        return $false
    } catch {
        return $false
    }
}

function Stop-TestMariaDb {
    # Only stops mysqld processes that use our isolated test data directory.
    Get-CimInstance Win32_Process -Filter "Name = 'mysqld.exe'" -ErrorAction SilentlyContinue |
        Where-Object { $_.CommandLine -like "*wec-members-test-mariadb*" } |
        ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
    Start-Sleep -Milliseconds 500
}

function Initialize-TestDataDir {
    Write-Host "Initializing isolated test MariaDB data directory at $testDataDir..." -ForegroundColor Cyan
    if (Test-Path $testDataDir) {
        Remove-Item -Recurse -Force $testDataDir -ErrorAction SilentlyContinue
    }
    New-Item -ItemType Directory -Force $testDataDir | Out-Null
    & $mysqlInstallDbPath "--datadir=$testDataDir" | Out-Null
    if ($LASTEXITCODE -ne 0) {
        throw "Failed to initialize test MariaDB data directory."
    }
}

function Start-TestMariaDb {
    Write-Host "Starting isolated test MariaDB on 127.0.0.1:$testPort..." -ForegroundColor Cyan
    Start-Process -FilePath $mysqldPath -ArgumentList @(
        "--datadir=$testDataDir",
        "--port=$testPort",
        "--bind-address=127.0.0.1",
        "--skip-networking=0",
        "--innodb-flush-log-at-trx-commit=0",
        "--innodb-doublewrite=0"
    ) -WindowStyle Hidden | Out-Null

    for ($i = 0; $i -lt 60; $i++) {
        Start-Sleep -Milliseconds 500
        if (Test-MariaDbPort -Port $testPort) {
            $prevEap = $ErrorActionPreference
            $ErrorActionPreference = 'Continue'
            & $mysqlAdminPath -h 127.0.0.1 -P $testPort -u root --connect-timeout=1 ping 2>$null | Out-Null
            $pingCode = $LASTEXITCODE
            $ErrorActionPreference = $prevEap
            if ($pingCode -eq 0) {
                return $true
            }
        }
    }
    return $false
}

# ---------------------------------------------------------------------------
# Unit-only mode: no database required at all
# ---------------------------------------------------------------------------
if ($UnitOnly) {
    Write-Host "Running unit tests only (no database)..." -ForegroundColor Cyan
    & php vendor/bin/phpunit --testsuite unit @PhpUnitArgs
    exit $LASTEXITCODE
}

try {
    if ($UseExistingDb) {
        if (-not $env:DATABASE_URL) {
            throw "-UseExistingDb requires the DATABASE_URL environment variable to be set."
        }
        Write-Host "Using existing DATABASE_URL (not starting MariaDB)." -ForegroundColor Cyan
    } else {
        if (-not (Test-Path $mysqldPath)) {
            throw "MariaDB binaries not found at $mysqldPath. Use -UnitOnly to skip the database, or -UseExistingDb with DATABASE_URL set."
        }

        if ($ResetDb) {
            Stop-TestMariaDb
            Initialize-TestDataDir
        }

        if (-not (Test-MariaDbPort -Port $testPort)) {
            if (-not (Test-Path (Join-Path $testDataDir 'mysql'))) {
                Initialize-TestDataDir
            }

            $startedMariaDb = $true
            $ready = Start-TestMariaDb

            if (-not $ready) {
                # Most common cause: a corrupted/half-written data directory from an interrupted previous run.
                Write-Host "MariaDB did not become ready - resetting test data directory and retrying once..." -ForegroundColor Yellow
                Stop-TestMariaDb
                Initialize-TestDataDir
                $ready = Start-TestMariaDb
            }

            if (-not $ready) {
                throw "Timed out waiting for isolated test MariaDB on 127.0.0.1:$testPort. Try: .\scripts\run-tests.ps1 -UnitOnly"
            }
        }

        $env:DATABASE_URL = "mysql://root:@127.0.0.1:$testPort/wec_members_test?serverVersion=10.4.28-MariaDB&charset=utf8mb4"
    }

    Write-Host "Ensuring test database exists..." -ForegroundColor Cyan
    & php bin/console doctrine:database:create --if-not-exists --env=test --no-interaction
    if ($LASTEXITCODE -ne 0) {
        exit $LASTEXITCODE
    }

    Write-Host "Running PHPUnit..." -ForegroundColor Cyan
    & php vendor/bin/phpunit @PhpUnitArgs
    $exitCode = $LASTEXITCODE
    exit $exitCode
} finally {
    if ($startedMariaDb) {
        Write-Host "Stopping isolated test MariaDB..." -ForegroundColor Cyan
        $ErrorActionPreference = 'Continue'
        if (Test-Path $mysqlAdminPath) {
            & $mysqlAdminPath -h 127.0.0.1 -P $testPort -u root shutdown 2>$null
        }
        Start-Sleep -Milliseconds 500
        Stop-TestMariaDb
    }
}
</Content>
