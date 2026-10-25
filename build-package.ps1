param([string]$OutputPath = (Join-Path (Split-Path $PSScriptRoot -Parent) 'ScholarMatch-Pakistan.zip'))
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$projectRoot = [IO.Path]::GetFullPath($PSScriptRoot).TrimEnd('\','/')
$packagePath = [IO.Path]::GetFullPath($OutputPath)
if ([IO.Path]::GetExtension($packagePath) -ne '.zip') { throw 'OutputPath must end in .zip.' }
if (!(Test-Path -LiteralPath (Split-Path $packagePath -Parent) -PathType Container)) { throw 'The output directory does not exist.' }
$temporaryPackage = Join-Path (Split-Path $packagePath -Parent) ('scholarmatch-' + [guid]::NewGuid().ToString('N') + '.tmpzip')
$rootFiles = @('.env.example','.gitignore','.htaccess','README.md','SETUP.md','DATABASE.md','AI_SETUP.md','TESTING.md','THIRD_PARTY.md','start-local.ps1','setup-admin.ps1','build-package.ps1')
$sourceFiles = Get-ChildItem -LiteralPath $projectRoot -Recurse -File -Force | Where-Object {
    $relative = $_.FullName.Substring($projectRoot.Length + 1).Replace('\','/')
    ($rootFiles -contains $relative) -or
    ($relative -match '^(admin|bin|config|controllers|includes|models|services)/.*\.php$' -and $relative -ne 'config/local.php') -or
    ($relative -match '^database/.*\.(php|sql|md)$') -or
    ($relative -match '^public/(index\.php|api\.php|sitemap\.php|robots\.txt|\.htaccess)$') -or
    ($relative -match '^public/assets/.*\.(css|js|svg|woff|woff2|txt)$') -or
    ($relative -match '^(public/uploads|storage)/(\.gitkeep|\.htaccess)$') -or
    ($relative -match '^tests/[^/]+\.php$') -or
    ($relative -match '^docs/.*\.(md|jpg|png)$')
}
$stream = [IO.File]::Open($temporaryPackage,[IO.FileMode]::CreateNew)
$archive = [IO.Compression.ZipArchive]::new($stream,[IO.Compression.ZipArchiveMode]::Create)
try {
    foreach ($file in $sourceFiles) {
        $relative = $file.FullName.Substring($projectRoot.Length + 1).Replace('\','/')
        [IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive,$file.FullName,('scholarmatch-pakistan/' + $relative),[IO.Compression.CompressionLevel]::Optimal) | Out-Null
    }
} finally { $archive.Dispose(); $stream.Dispose() }
# Only the named package artifact is replaced; source files are never moved or deleted.
Move-Item -LiteralPath $temporaryPackage -Destination $packagePath -Force
Write-Host ('Package: ' + $packagePath)
Write-Host ($sourceFiles.Count.ToString() + ' source/documentation files; environment, sessions, logs, uploaded content and test credentials excluded.')
Get-FileHash -LiteralPath $packagePath -Algorithm SHA256 | Format-List
