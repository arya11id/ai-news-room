[CmdletBinding()]
param([ValidateSet('start','stop','status')][string]$Command = 'status')
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath "$PSScriptRoot\..\..").Path
Set-Location -LiteralPath $root
$roles = [ordered]@{
    'AI Newsroom G0 Callback' = 'tools\g0\Caddyfile'
    'AI Newsroom G1 Redis' = 'queue:work redis'
    'AI Newsroom G1 Scheduler' = 'schedule:work'
}
$service = New-Object -ComObject Schedule.Service
$service.Connect()
$folder = $service.GetFolder('\')
$tasks = @{}
$php = "$env:LOCALAPPDATA\envkit\services\php\8.5.13\php.exe"

function Get-NewsroomProcesses {
    $result = @{}
    $processes = Get-CimInstance Win32_Process -Filter "Name='php.exe' OR Name='frankenphp.exe'"
    foreach ($name in $roles.Keys) {
        $callback = $name -eq 'AI Newsroom G0 Callback'
        $path = if ($callback) { "$root\tools\g0\Caddyfile" } else { "$root\artisan" }
        $exe = if ($callback) { "$env:LOCALAPPDATA\envkit\services\frankenphp\1.13.0\frankenphp.exe" } else { $php }
        $result[$name] = @($processes | Where-Object {
            $_.ExecutablePath -eq $exe -and $_.CommandLine.Contains($path) -and $_.CommandLine.Contains($roles[$name])
        })
    }
    return $result
}

function Test-NewsroomPort([int]$Owner) {
    $ports = @(Get-NetTCPConnection -State Listen -LocalPort 18081 -ErrorAction SilentlyContinue)
    if (!$Owner) { return $ports.Count -eq 0 }
    return $ports.Count -eq 1 -and $ports[0].LocalAddress -eq '127.0.0.1' -and $ports[0].OwningProcess -eq $Owner
}

function Stop-NewsroomChild($Task, $Child) {
    $process = Get-Process -Id $Child.ProcessId -ErrorAction Stop
    $null = $process.Handle
    $current = Get-CimInstance Win32_Process -Filter "ProcessId=$($Child.ProcessId)"
    $parent = Get-CimInstance Win32_Process -Filter "ProcessId=$($Child.ParentProcessId)"
    $action = $Task.Definition.Actions.Item(1)
    if ($current.CreationDate -ne $Child.CreationDate -or $current.CommandLine -ne $Child.CommandLine -or
        $parent.ExecutablePath -ne $action.Path -or !$parent.CommandLine.TrimEnd().EndsWith($action.Arguments) -or
        $Task.State -ne 4) { throw "Cannot verify task ownership for $($Task.Name)." }
    # Allow idle tunnel connections to close without terminating active callbacks.
    $limit = (Get-Date).AddSeconds($(if ($Child.Name -eq 'php.exe') { 60 } else { 120 }))
    do {
        $busy = if ($Child.Name -eq 'php.exe') {
            Get-CimInstance Win32_Process -Filter "ParentProcessId=$($Child.ProcessId)"
        } else {
            Get-NetTCPConnection -LocalPort 18081 -State Established -ErrorAction SilentlyContinue
        }
        if (!$busy) { break }
        if ((Get-Date) -ge $limit) { throw "Still busy. Retry newsroom stop." }
        Start-Sleep -Seconds 1
    } while ($true)
    if (!$process.HasExited) {
        Stop-Process -InputObject $process -ErrorAction Stop
        if (!$process.WaitForExit(5000)) { throw 'Process did not stop.' }
    }
}

$mutex = New-Object Threading.Mutex($false, 'Local\AI-Newsroom-Manual-Development')
if (!$mutex.WaitOne(0)) { throw 'Another newsroom command is running.' }
try {
    foreach ($name in $roles.Keys) {
        $task = $folder.GetTask($name)
        $def = $task.Definition
        if ($def.Actions.Count -ne 1 -or $def.Actions.Item(1).WorkingDirectory -ne $root -or
            $def.Triggers.Count -or !$task.Enabled -or $def.Settings.RestartCount) {
            throw "Manual mode not installed for $name."
        }
        $tasks[$name] = $task
    }
    $initial = Get-NewsroomProcesses
    $cycle = "$root\storage\framework\newsroom-cycle.txt"
    $startedAt = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds()
    if ($Command -eq 'start') {
        $callback = 'AI Newsroom G0 Callback'
        if (!$initial[$callback].Count -and !(Test-NewsroomPort 0)) { throw 'Port 18081 is occupied.' }
        foreach ($name in $roles.Keys) {
            if ($initial[$name].Count -gt 1 -or ($initial[$name].Count -and $tasks[$name].State -ne 4)) {
                throw "Unmanaged process for $name. Check newsroom status."
            }
        }
        foreach ($name in $roles.Keys) {
            if ($tasks[$name].State -eq 3 -and !$initial[$name].Count) {
                $null = $tasks[$name].Run($null)
            }
        }
        Start-Sleep -Seconds 3
    }
    if ($Command -eq 'stop') {
        foreach ($name in @('AI Newsroom G0 Callback','AI Newsroom G1 Scheduler','AI Newsroom G1 Redis')) {
            if ($tasks[$name].State -notin 2,4) { continue }
            if ($name -eq 'AI Newsroom G1 Redis' -and $initial[$name].Count) {
                if ($initial[$name].Count -ne 1) { throw 'Multiple queue workers detected.' }
                $worker = Get-Process -Id $initial[$name][0].ProcessId -ErrorAction SilentlyContinue
                if ($worker) {
                    & $php "$root\artisan" queue:restart --no-interaction *> $null
                    if ($LASTEXITCODE -ne 0 -or !$worker.WaitForExit(75000)) {
                        throw 'Queue worker did not drain. Check Redis and retry newsroom stop.'
                    }
                }
            } elseif ($initial[$name].Count -eq 1) {
                Stop-NewsroomChild $tasks[$name] $initial[$name][0]
            } elseif (!$initial[$name].Count) {
                $tasks[$name].Stop(0)
            } else {
                throw "Multiple processes for $name."
            }
        }
        Start-Sleep -Seconds 1
    }
    $deadline = (Get-Date).AddSeconds(15)
    do {
        $processes = Get-NewsroomProcesses
        $ok = $true
        $lines = foreach ($name in $roles.Keys) {
            $count = $processes[$name].Count
            $state = $tasks[$name].State
            $running = $count -eq 1 -and $state -eq 4
            $stopped = !$count -and $state -eq 3
            if ($name -eq 'AI Newsroom G0 Callback' -and $running) {
                $running = Test-NewsroomPort $processes[$name][0].ProcessId
            }
            if ($Command -eq 'start' -and !$running -or $Command -eq 'stop' -and !$stopped -or (!$running -and !$stopped)) { $ok = $false }
            if ($running) { "[ON]  $name" } elseif ($stopped) { "[OFF] $name" } else { "[CHECK] $name ($count processes, task state $state)" }
        }
        if ($ok -or $Command -eq 'status' -or (Get-Date) -ge $deadline) { break }
        Start-Sleep -Seconds 1
    } while ($true)
    $lines
    if (!$ok) { throw "Check the tasks above. Run newsroom status." }
    if ($Command -eq 'stop') {
        Set-Content -LiteralPath $cycle -Encoding Ascii -Value "stop $([DateTimeOffset]::UtcNow.ToUnixTimeSeconds())"
    } elseif ($Command -eq 'start' -and @($roles.Keys | Where-Object { !$initial[$_].Count }).Count) {
        Set-Content -LiteralPath $cycle -Encoding Ascii -Value "start $startedAt"
    }
} finally {
    $mutex.ReleaseMutex()
    $mutex.Dispose()
}
