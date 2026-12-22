$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath "$PSScriptRoot\..\..").Path
$kit = Join-Path $env:LOCALAPPDATA 'envkit'
$env:PHPRC = (Resolve-Path -LiteralPath "$kit\conf\frankenphp\php.ini").Path
Set-Location -LiteralPath $root
& "$kit\services\frankenphp\1.13.0\frankenphp.exe" run --config "$root\tools\g0\Caddyfile" --adapter caddyfile
exit $LASTEXITCODE
