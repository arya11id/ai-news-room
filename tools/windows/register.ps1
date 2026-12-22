$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath '.').Path
$artisan = (Resolve-Path -LiteralPath 'artisan').Path
$php = (Resolve-Path -LiteralPath (Join-Path $env:LOCALAPPDATA 'envkit\services\php\8.5.13\php.exe')).Path
$user = [Security.Principal.WindowsIdentity]::GetCurrent().Name
$principal = New-ScheduledTaskPrincipal -UserId $user -LogonType Interactive -RunLevel Limited
$settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 5 -RestartInterval (New-TimeSpan -Minutes 1) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
$login = New-ScheduledTaskTrigger -AtLogOn -User $user
$retry = New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(3) -RepetitionInterval (New-TimeSpan -Minutes 3)
$jobs = [ordered]@{
    'AI Newsroom G1 Redis' = 'queue:work redis --queue=oauth,default --sleep=1 --tries=3 --timeout=60 --no-interaction'
    'AI Newsroom G1 Scheduler' = 'schedule:work --no-interaction'
}
$existing = @(Get-ScheduledTask | Where-Object { $_.TaskName -in $jobs.Keys })
if ($existing.Count) { throw 'Task name already exists' }
$active = @(Get-CimInstance Win32_Process -Filter "Name='php.exe'" | Where-Object { $_.CommandLine -match 'artisan.*(queue:work|queue:listen|schedule:work|schedule:run)' })
if ($active.Count) { throw 'Inspect existing Artisan processes first' }
foreach ($name in $jobs.Keys) {
    $command = "& '" + $php.Replace("'", "''") + "' '" + $artisan.Replace("'", "''") + "' " + $jobs[$name] + '; exit $LASTEXITCODE'
    $action = New-ScheduledTaskAction -Execute "$env:SystemRoot\System32\WindowsPowerShell\v1.0\powershell.exe" -WorkingDirectory $root -Argument ('-NoProfile -NonInteractive -WindowStyle Hidden -Command "' + $command + '"')
    Register-ScheduledTask -TaskName $name -Action $action -Principal $principal -Trigger @($login, $retry) -Settings $settings | Select-Object TaskName, State
}
foreach ($name in $jobs.Keys) { Start-ScheduledTask -TaskName $name }
Start-Sleep -Seconds 3
Get-ScheduledTask -TaskName 'AI Newsroom G1 *' | Select-Object TaskName, State
