[CmdletBinding()]
param(
    [ValidateSet('setup','start','stop','status','credentials','verify','verify-public')][string]$Action = 'status',
    [ValidateSet('Local','Https')][string]$Mode = 'Local'
)
$ErrorActionPreference = 'Stop'
$project = (Resolve-Path -LiteralPath "$PSScriptRoot\..\..").Path
$private = Join-Path $project 'storage\reviewer'
$keyFile = Join-Path $private 'app-key.dpapi'
$passwordFile = Join-Path $private 'password.dpapi'
$pidFile = Join-Path $private 'preview.pid'
$caddy = Join-Path $project 'tools\reviewer\Caddyfile'
$caddyHttps = Join-Path $project 'tools\reviewer\Caddyfile.https'
$php = Join-Path $env:LOCALAPPDATA 'envkit\services\php\8.5.13\php.exe'
$franken = Join-Path $env:LOCALAPPDATA 'envkit\services\frankenphp\1.13.0\frankenphp.exe'
$frankenIni = Join-Path $env:LOCALAPPDATA 'envkit\conf\frankenphp\php.ini'
Set-Location -LiteralPath $project

function New-NewsroomReviewerSecret([int]$Length) {
    $bytes = New-Object byte[] $Length
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return [Convert]::ToBase64String($bytes).TrimEnd('=').Replace('+','-').Replace('/','_')
}

function Get-NewsroomReviewerSecret([string]$Path) {
    $cipher = [IO.File]::ReadAllText($Path).Trim()
    $secure = ConvertTo-SecureString $cipher
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }
}

function Set-NewsroomReviewerEnvironment([string]$SelectedMode) {
    $env:PHPRC = Join-Path (Split-Path -Parent $php) 'php.ini'
    if (!(Test-Path -LiteralPath $keyFile) -or !(Test-Path -LiteralPath $passwordFile)) {
        throw 'Run setup first.'
    }
    $settings = @{
        APP_ENV = 'review'; APP_DEBUG = 'false'; APP_URL = 'https://review.guardianofnight.my.id'
        APP_KEY = Get-NewsroomReviewerSecret $keyFile
        DB_DATABASE = 'ai_newsroom_review'; REDIS_PREFIX = 'ai_newsroom_review_'
        CACHE_PREFIX = 'ai_newsroom_review_cache'; SESSION_COOKIE = 'ai_newsroom_review_session'
        SESSION_DRIVER = 'database'; SESSION_SECURE_COOKIE = $(if ($SelectedMode -eq 'Https') { 'true' } else { 'false' })
        REVIEWER_MODE = $SelectedMode
        LARAVEL_STORAGE_PATH = $private
        APP_CONFIG_CACHE = (Join-Path $private 'cache\config.php')
        APP_ROUTES_CACHE = (Join-Path $private 'cache\routes.php')
        SOCIAL_OAUTH_PUBLIC_BASE_URL = 'https://review.guardianofnight.my.id'
        SOCIAL_OAUTH_ALLOWED_CALLBACK_HOSTS = 'review.guardianofnight.my.id'
        INSTAGRAM_REDIRECT_URI = 'https://review.guardianofnight.my.id/oauth/instagram/callback'
        THREADS_REDIRECT_URI = 'https://review.guardianofnight.my.id/oauth/threads/callback'
        META_FACEBOOK_REDIRECT_URI = 'https://review.guardianofnight.my.id/oauth/facebook/callback'
        QUEUE_CONNECTION = 'sync'; MAIL_MAILER = 'log'
    }
    foreach ($item in $settings.GetEnumerator()) {
        [Environment]::SetEnvironmentVariable($item.Key, $item.Value, 'Process')
    }
    [Environment]::SetEnvironmentVariable('REVIEWER_BOOTSTRAP_PASSWORD',
        (Get-NewsroomReviewerSecret $passwordFile), 'Process')
}

function Get-NewsroomReviewerRunningMode {
    if (!(Test-Path -LiteralPath $pidFile)) { return $null }
    $recordedPid = 0
    if (![int]::TryParse([IO.File]::ReadAllText($pidFile).Trim(), [ref]$recordedPid)) { return $null }
    $port = @(Get-NetTCPConnection -LocalPort 18949 -State Listen -ErrorAction SilentlyContinue)
    if ($port.Count -ne 1 -or $port[0].LocalAddress -ne '127.0.0.1' -or
        $port[0].OwningProcess -ne $recordedPid) { return $null }
    $candidate = Get-CimInstance Win32_Process -Filter "ProcessId=$recordedPid"
    if (!$candidate -or $candidate.Name -ne 'frankenphp.exe' -or !$candidate.CommandLine) { return $null }
    if ($candidate.CommandLine.Contains($caddyHttps)) { return 'Https' }
    if ($candidate.CommandLine.Contains($caddy)) { return 'Local' }
    return $null
}

if ($Action -eq 'setup') {
    if (!(Test-Path -LiteralPath $private)) { New-Item -ItemType Directory -Path $private | Out-Null }
    foreach ($folder in @('cache','app\private','framework\cache\data','framework\sessions','framework\views','logs')) {
        New-Item -ItemType Directory -Path (Join-Path $private $folder) -Force | Out-Null
    }
    if (!(Test-Path -LiteralPath $keyFile)) {
        $key = 'base64:' + [Convert]::ToBase64String([Convert]::FromBase64String((New-NewsroomReviewerSecret 32).Replace('-','+').Replace('_','/') + '='))
        $key | ConvertTo-SecureString -AsPlainText -Force | ConvertFrom-SecureString | Set-Content -LiteralPath $keyFile
    }
    if (!(Test-Path -LiteralPath $passwordFile)) {
        New-NewsroomReviewerSecret 32 | ConvertTo-SecureString -AsPlainText -Force | ConvertFrom-SecureString | Set-Content -LiteralPath $passwordFile
    }
    Set-NewsroomReviewerEnvironment $Mode
    & $php tools/reviewer/guard.php
    if ($LASTEXITCODE) { throw 'Reviewer guard failed.' }
    & $php artisan migrate --force --no-interaction
    if ($LASTEXITCODE) { throw 'Reviewer migration failed.' }
    & $php artisan db:seed --class=PermissionSeeder --force --no-interaction
    if ($LASTEXITCODE) { throw 'Reviewer permission seeding failed.' }
    $seedOutput = & $php tools/reviewer/seed.php
    if ($LASTEXITCODE -or $seedOutput -notcontains 'Reviewer account ready in isolated database.') {
        throw 'Reviewer account seeding failed.'
    }
    Write-Output 'Reviewer instance prepared on isolated database.'
    exit
}

if ($Action -eq 'credentials') {
    Set-NewsroomReviewerEnvironment $Mode
    Write-Output 'reviewer@ai-newsroom.test'
    Write-Output (Get-NewsroomReviewerSecret $passwordFile)
    exit
}

if ($Action -eq 'verify') {
    $runningMode = Get-NewsroomReviewerRunningMode
    Set-NewsroomReviewerEnvironment $(if ($runningMode) { $runningMode } else { $Mode })
    & $php tools/reviewer/verify.php
    if ($LASTEXITCODE) { throw 'Reviewer verification failed.' }
    if (Get-NetTCPConnection -LocalPort 18949 -State Listen -ErrorAction SilentlyContinue) {
        & $php tools/reviewer/verify-http.php
        if ($LASTEXITCODE) { throw 'Reviewer HTTP verification failed.' }
    }
    exit
}

if ($Action -eq 'verify-public') {
    if ((Get-NewsroomReviewerRunningMode) -ne 'Https') { throw 'Reviewer HTTPS mode must be running.' }
    Set-NewsroomReviewerEnvironment 'Https'
    & $php tools/reviewer/verify-public.php
    if ($LASTEXITCODE) { throw 'Reviewer public verification failed.' }
    exit
}

if ($Action -eq 'status') {
    $ports = @(Get-NetTCPConnection -LocalPort 18949 -State Listen -ErrorAction SilentlyContinue)
    $runningMode = Get-NewsroomReviewerRunningMode
    Write-Output $(if ($runningMode) { "Reviewer $runningMode ON" } elseif ($ports.Count) { 'Port 18949 occupied by another process' } else { 'Reviewer OFF' })
    exit
}

if ($Action -eq 'start') {
    Set-NewsroomReviewerEnvironment $Mode
    & $php tools/reviewer/guard.php
    if ($LASTEXITCODE) { throw 'Reviewer guard failed.' }
    $runningMode = Get-NewsroomReviewerRunningMode
    if ($runningMode) {
        Write-Output "Reviewer $runningMode already ON at 127.0.0.1:18949."
        exit
    }
    if (Get-NetTCPConnection -LocalPort 18949 -State Listen -ErrorAction SilentlyContinue) { throw 'Port 18949 is occupied by another process.' }
    $env:PHPRC = (Resolve-Path -LiteralPath $frankenIni).Path
    $selectedCaddy = if ($Mode -eq 'Https') { $caddyHttps } else { $caddy }
    $worker = Start-Process -FilePath $franken -ArgumentList @('run','--config',$selectedCaddy,'--adapter','caddyfile') -WorkingDirectory $project -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $private 'logs\server.out.log') -RedirectStandardError (Join-Path $private 'logs\server.err.log')
    [IO.File]::WriteAllText($pidFile, [string]$worker.Id)
    Start-Sleep -Seconds 2
    if ($worker.HasExited) { throw 'Reviewer server exited.' }
    Write-Output "Reviewer $Mode ON at 127.0.0.1:18949."
    exit
}

if (!(Get-NewsroomReviewerRunningMode)) {
    throw 'Reviewer process identity could not be verified.'
}
$reviewerPid = [int][IO.File]::ReadAllText($pidFile)
Stop-Process -Id $reviewerPid -ErrorAction Stop
Remove-Item -LiteralPath $pidFile
Write-Output 'Reviewer OFF.'
