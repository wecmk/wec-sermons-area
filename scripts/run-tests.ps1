<#
.SYNOPSIS
    Runs the Symfony PHPUnit test suite against an isolated local MariaDB instance on port 3307
    (using XAMPP's MariaDB binaries without touching XAMPP's development data directory).
.EXAMPLE
    .\scripts\run-tests.ps1
    .\scripts\run-tests.ps1 --filter SermonsControllerTest
#>
param(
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

try {
    if (-not (Test-MariaDbPort -Port $testPort)) {
        if (-not (Test-Path $mysqldPath)) {
            throw "MariaDB is not running on 127.0.0.1:$testPort and $mysqldPath was not found."
        }

        if (-not (Test-Path (Join-Path $testDataDir 'mysql'))) {
            Write-Host "Initializing isolated test MariaDB data directory at $testDataDir..." -ForegroundColor Cyan
            New-Item -ItemType Directory -Force $testDataDir | Out-Null
            & $mysqlInstallDbPath "--datadir=$testDataDir" | Out-Null
            if ($LASTEXITCODE -ne 0) {
                throw "Failed to initialize test MariaDB data directory."
            }
        }

        Write-Host "Starting isolated test MariaDB on 127.0.0.1:$testPort..." -ForegroundColor Cyan
        Start-Process -FilePath $mysqldPath -ArgumentList @(
            "--datadir=$testDataDir",
            "--port=$testPort",
            "--bind-address=127.0.0.1",
            "--skip-networking=0"
        ) -WindowStyle Hidden
        $startedMariaDb = $true

        $ready = $false
        for ($i = 0; $i -lt 40; $i++) {
            Start-Sleep -Milliseconds 500
            if (Test-MariaDbPort -Port $testPort) {
                $prevEap = $ErrorActionPreference
                $ErrorActionPreference = 'Continue'
                & $mysqlAdminPath -h 127.0.0.1 -P $testPort -u root --connect-timeout=1 ping 2>$null | Out-Null
                $pingCode = $LASTEXITCODE
                $ErrorActionPreference = $prevEap
                if ($pingCode -eq 0) {
                    $ready = $true
                    break
                }
            }
        }
        if (-not $ready) {
            throw "Timed out waiting for isolated test MariaDB on 127.0.0.1:$testPort."
        }
    }

    $env:DATABASE_URL = "mysql://root:@127.0.0.1:$testPort/wec_members_test?serverVersion=10.4.28-MariaDB&charset=utf8mb4"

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
    if ($startedMariaDb -and (Test-Path $mysqlAdminPath)) {
        Write-Host "Stopping isolated test MariaDB..." -ForegroundColor Cyan
        $ErrorActionPreference = 'Continue'
        & $mysqlAdminPath -h 127.0.0.1 -P $testPort -u root shutdown 2>$null
    }
}
