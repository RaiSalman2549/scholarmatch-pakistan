param([string]$XamppPath='C:\xampp', [switch]$Reset)
$ErrorActionPreference='Stop'
$email=Read-Host 'Administrator email'
$securePassword=Read-Host 'Choose a unique password (12-72 bytes)' -AsSecureString
$confirmPassword=Read-Host 'Confirm password' -AsSecureString
$firstPointer=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
$secondPointer=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($confirmPassword)
try {
    $firstPassword=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($firstPointer)
    $secondPassword=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($secondPointer)
    if ($firstPassword -cne $secondPassword) { throw 'Passwords do not match.' }
    $phpExe=Join-Path $XamppPath 'php\php.exe'
    $adminScript=Join-Path $PSScriptRoot 'bin\admin.php'
    $action=if($Reset){'reset'}else{'create'}
    # Secret travels through stdin, not command-line arguments, files or shell history.
    $previousEncoding=$OutputEncoding
    $OutputEncoding=[Text.UTF8Encoding]::new($false)
    try { $firstPassword | & $phpExe $adminScript $action $email --stdin }
    finally { $OutputEncoding=$previousEncoding }
    if ($LASTEXITCODE -ne 0) { throw 'Administrator setup failed.' }
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($firstPointer)
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($secondPointer)
    $firstPassword=$null; $secondPassword=$null
}
