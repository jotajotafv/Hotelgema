param([switch]$CreateAdmin, [int]$Port = 8000)
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $projectRoot
$phpCommand = Get-Command php -ErrorAction SilentlyContinue
$phpBinary = if ($phpCommand) { $phpCommand.Source } else { 'C:\xampp\php\php.exe' }
if (-not (Test-Path -LiteralPath $phpBinary)) { throw 'Instala PHP 8.2 o superior y agrega php al PATH.' }
if (-not (Test-Path -LiteralPath '.env')) { throw 'Copia .env.example a .env y configura la conexión MySQL primero.' }
if (-not (Test-Path -LiteralPath 'vendor/autoload.php')) { throw 'Ejecuta composer install primero.' }
$dbProcess = $null
$envText = Get-Content -LiteralPath '.env' -Raw
$dataDirectory = Join-Path $projectRoot '.tools/mysql-data'
if ($envText -match '(?m)^DB_PORT=3307\s*$' -and (Test-Path -LiteralPath $dataDirectory)) {
    $tcp = New-Object Net.Sockets.TcpClient
    $listening = $false
    try { $tcp.Connect('127.0.0.1', 3307); $listening = $true } catch {} finally { $tcp.Dispose() }
    if (-not $listening) {
        $mysqlBinary = 'C:\xampp\mysql\bin\mysqld.exe'
        if (-not (Test-Path -LiteralPath $mysqlBinary)) { throw 'No se encuentra MariaDB de XAMPP. Configura otra base MySQL en .env.' }
        $arguments = @('--no-defaults','--basedir=C:/xampp/mysql',('--datadir="' + $dataDirectory + '"'),'--port=3307','--bind-address=127.0.0.1','--console')
        $dbProcess = Start-Process -FilePath $mysqlBinary -ArgumentList $arguments -WindowStyle Hidden -PassThru -RedirectStandardOutput '.tools/mysql-start.log' -RedirectStandardError '.tools/mysql-error.log'
        Start-Sleep -Seconds 3
        if ($dbProcess.HasExited) { throw 'MariaDB no pudo iniciar. Revisa .tools/mysql-error.log.' }
    }
}
try {
    & $phpBinary artisan migrate --force
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo conectar o migrar la base. Revisa .env.' }
    if ($CreateAdmin) {
        & $phpBinary artisan hotel:admin
        if ($LASTEXITCODE -ne 0) { throw 'No se creó el administrador. Revisa los datos ingresados.' }
    }
    Write-Host "Hotel Gema: http://127.0.0.1:$Port"
    & $phpBinary artisan serve --host=127.0.0.1 --port=$Port
} finally {
    if ($dbProcess -and -not $dbProcess.HasExited) {
        & 'C:\xampp\mysql\bin\mysqladmin.exe' --host=127.0.0.1 --port=3307 --user=root shutdown
    }
}
