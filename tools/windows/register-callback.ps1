[CmdletBinding()]
param([int]$ManualListenerId = 0)
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath "$PSScriptRoot\..\..").Path
$cf = (Resolve-Path -LiteralPath "$root\tools\g0\Caddyfile").Path
$exe = (Resolve-Path -LiteralPath "$env:LOCALAPPDATA\envkit\services\frankenphp\1.13.0\frankenphp.exe").Path
$name = 'AI Newsroom G0 Callback'
$user = [Security.Principal.WindowsIdentity]::GetCurrent().Name
$arguments = 'run --config "' + $cf + '" --adapter caddyfile'
if (Get-ScheduledTask | Where-Object TaskName -eq $name) { throw 'Task already registered' }
& $exe validate --config $cf --adapter caddyfile
if ($LASTEXITCODE -ne 0) { throw 'Invalid G0 configuration' }
$ports = @(Get-NetTCPConnection -State Listen | Where-Object LocalPort -eq 18081)
if ($ports.Count) {
    if ($ports.Count -ne 1 -or $ports[0].LocalAddress -ne '127.0.0.1' -or $ports[0].OwningProcess -ne $ManualListenerId) {
        throw 'Port 18081 is occupied. Verify the manual G0 listener first.'
    }
    $manual = Get-Process -Id $ManualListenerId
    $null = $manual.Handle
    $info = Get-CimInstance Win32_Process -Filter "ProcessId=$ManualListenerId"
    if ($manual.Path -ne $exe -or !$info.CommandLine.TrimEnd().EndsWith(' ' + $arguments, [StringComparison]::OrdinalIgnoreCase)) { throw 'Unexpected process' }
}
$launcher = (Resolve-Path -LiteralPath "$root\tools\windows\callback.ps1").Path
$action = New-ScheduledTaskAction -Execute "$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe" -Argument ('-NoProfile -NonInteractive -WindowStyle Hidden -ExecutionPolicy RemoteSigned -File "' + $launcher + '"') -WorkingDirectory $root
$login = New-ScheduledTaskTrigger -AtLogOn -User $user
$retry = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(1) -RepetitionInterval (New-TimeSpan -Minutes 1)
$principal = New-ScheduledTaskPrincipal -UserId $user -LogonType Interactive -RunLevel Limited
$settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit ([TimeSpan]::Zero) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable
Register-ScheduledTask -TaskName $name -Action $action -Trigger @($login,$retry) -Principal $principal -Settings $settings | Out-Null
if ($ports.Count -and !$manual.HasExited) {
    Stop-Process -InputObject $manual
    $manual.WaitForExit(5000) | Out-Null
}
Start-ScheduledTask -TaskName $name
Start-Sleep -Seconds 4
Get-ScheduledTask -TaskName $name | Select-Object TaskName, State
& node "$root\tests\G0\listener.mjs"
if ($LASTEXITCODE -ne 0) { throw 'G0 listener verification failed' }
