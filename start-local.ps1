param(
    [string]$XamppPath = 'C:\xampp',
    [ValidateRange(1024,65535)][int]$Port = 8088,
    [switch]$CheckOnly,
    [switch]$Stop
)
$ErrorActionPreference = 'Stop'
$projectPath = $PSScriptRoot.Replace('\','/')
$xamppRoot = $XamppPath.Replace('\','/')
$runtimePath = Join-Path $PSScriptRoot '.runtime'
$apacheExe = Join-Path $XamppPath 'apache\bin\httpd.exe'
$phpExe = Join-Path $XamppPath 'php\php.exe'
if (!(Test-Path -LiteralPath $apacheExe) -or !(Test-Path -LiteralPath $phpExe)) { throw 'XAMPP was not found. Pass -XamppPath with its installation directory.' }
New-Item -ItemType Directory -Force -Path $runtimePath | Out-Null
$configPath = Join-Path $runtimePath 'apache.conf'
$pidFile = Join-Path $runtimePath 'apache.pid'
if ($Stop) {
    if (!(Test-Path -LiteralPath $pidFile)) { Write-Host 'The project server is not running.'; exit 0 }
    $projectServerPid = [int](Get-Content -LiteralPath $pidFile)
    $projectServer = Get-CimInstance Win32_Process -Filter "ProcessId=$projectServerPid"
    if (!$projectServer) { Remove-Item -LiteralPath $pidFile; Write-Host 'The project server has already stopped.'; exit 0 }
    $normalizedCommand = ([string]$projectServer.CommandLine).Replace('\','/')
    $normalizedExecutable = ([string]$projectServer.ExecutablePath).Replace('\','/')
    if ($normalizedExecutable -ine $apacheExe.Replace('\','/') -or $normalizedCommand.IndexOf($configPath.Replace('\','/'),[StringComparison]::OrdinalIgnoreCase) -lt 0) {
        throw 'The saved PID does not belong to this project configuration; no process was stopped.'
    }
    # Console-mode Apache is not an installed Windows service. Stop only this verified tree.
    $projectChildren = @(Get-CimInstance Win32_Process -Filter "ParentProcessId=$projectServerPid" | Where-Object { $_.ExecutablePath -ieq $projectServer.ExecutablePath })
    Stop-Process -Id $projectServerPid -Force
    foreach ($projectChild in $projectChildren) { Stop-Process -Id $projectChild.ProcessId -Force -ErrorAction SilentlyContinue }
    if (Test-Path -LiteralPath $pidFile) { Remove-Item -LiteralPath $pidFile }
    Write-Host 'Stopped the dedicated ScholarMatch Apache instance.'
    exit 0
}
if (Test-Path -LiteralPath $pidFile) {
    $serverPid = [int](Get-Content -LiteralPath $pidFile)
    if (Get-Process -Id $serverPid -ErrorAction SilentlyContinue) {
        Write-Host "ScholarMatch server is already running. Config: $configPath"; exit 0
    }
}
$environmentPath = Join-Path $PSScriptRoot '.env'
if (!(Test-Path -LiteralPath $environmentPath)) {
    $environmentText = [IO.File]::ReadAllText((Join-Path $PSScriptRoot '.env.example')).Replace('http://localhost/scholarmatch-pakistan/public', "http://localhost:$Port")
    [IO.File]::WriteAllText($environmentPath, $environmentText, [Text.UTF8Encoding]::new($false))
}
# A separate loopback-only Apache instance; the normal XAMPP sites are unaffected.
$configuration = @"
ServerRoot "$xamppRoot/apache"
Listen 127.0.0.1:$Port
ServerName localhost:$Port
PidFile "$projectPath/.runtime/apache.pid"
ErrorLog "$projectPath/.runtime/apache-error.log"
LogLevel warn
ServerTokens Prod
ServerSignature Off
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule dir_module modules/mod_dir.so
LoadModule mime_module modules/mod_mime.so
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule headers_module modules/mod_headers.so
LoadModule deflate_module modules/mod_deflate.so
LoadModule filter_module modules/mod_filter.so
LoadModule expires_module modules/mod_expires.so
LoadFile "$xamppRoot/php/php8ts.dll"
LoadFile "$xamppRoot/php/libpq.dll"
LoadFile "$xamppRoot/php/libsqlite3.dll"
LoadModule php_module "$xamppRoot/php/php8apache2_4.dll"
PHPINIDir "$xamppRoot/php"
TypesConfig conf/mime.types
DirectoryIndex index.php
DocumentRoot "$projectPath/public"
<Directory />
    AllowOverride None
    Require all denied
</Directory>
<Directory "$projectPath/public">
    Options -Indexes
    AllowOverride All
    Require all granted
</Directory>
<FilesMatch "\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
<FilesMatch "^\.">
    Require all denied
</FilesMatch>
ErrorDocument 404 /index.php?page=404
"@
[IO.File]::WriteAllText($configPath, $configuration, [Text.UTF8Encoding]::new($false))
& $apacheExe -t -f $configPath
if ($LASTEXITCODE -ne 0) { throw 'Apache configuration validation failed.' }
if ($CheckOnly) { exit 0 }
& $phpExe (Join-Path $PSScriptRoot 'bin\install.php')
if ($LASTEXITCODE -ne 0) { throw 'Start MySQL in the XAMPP Control Panel, then check .env and retry.' }
$server = Start-Process -FilePath $apacheExe -ArgumentList @('-f', ('"' + $configPath + '"')) -WorkingDirectory (Join-Path $XamppPath 'apache\bin') -WindowStyle Hidden -PassThru
$ready = $false
for ($attempt=0; $attempt -lt 10; $attempt++) {
    try {
        $response = Invoke-WebRequest -UseBasicParsing -Uri "http://localhost:$Port/index.php?page=home" -TimeoutSec 3
        if ($response.StatusCode -eq 200) { $ready = $true; break }
    } catch { Start-Sleep -Milliseconds 300 }
}
if (!$ready) { throw "The server did not return a healthy page. Check .env and $runtimePath/apache-error.log." }
Write-Host "ScholarMatch: http://localhost:$Port"
Write-Host 'Match APP_URL in .env to this address. The standard XAMPP Apache/MySQL processes were not changed.'
Write-Host 'Create your administrator: C:\xampp\php\php.exe bin\admin.php create your-email@example.com'
Write-Host 'Stop this project server: powershell -ExecutionPolicy Bypass -File .\start-local.ps1 -Stop'
