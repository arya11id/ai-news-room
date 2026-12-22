$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath "$PSScriptRoot\..\..").Path
$bin = "$env:LOCALAPPDATA\AI-Newsroom\bin"
$launcher = "$bin\newsroom.cmd"
$entry = "$PSScriptRoot\newsroom.ps1"
if (!(Test-Path -LiteralPath $entry) -or $entry -match '[^\x00-\x7f]|%') { throw 'Invalid CLI path.' }
$existing = Get-Command newsroom -ErrorAction SilentlyContinue
if ($existing -and $existing.Source -ne $launcher) { throw 'Another newsroom command already exists.' }
$service = New-Object -ComObject Schedule.Service
$service.Connect()
$folder = $service.GetFolder('\')
$checks = @{
    'AI Newsroom G0 Callback' = 'tools\windows\callback.ps1'
    'AI Newsroom G1 Scheduler' = 'schedule:work'
    'AI Newsroom G1 Redis' = 'queue:work redis'
}
$backup = "$env:LOCALAPPDATA\AI-Newsroom\startup-backup"
$null = New-Item -ItemType Directory -Force -Path $backup,$bin
foreach ($name in $checks.Keys) {
    $task = $folder.GetTask($name)
    $def = $task.Definition
    $action = $def.Actions.Item(1)
    if ($def.Actions.Count -ne 1 -or $action.WorkingDirectory -ne $root -or
        !$action.Arguments.Contains($checks[$name]) -or $def.Principal.LogonType -ne 3 -or
        $def.Settings.MultipleInstances -ne 2 -or !$task.Enabled) { throw "Unexpected task $name" }
    if (!(Test-Path -LiteralPath "$backup\$name.xml")) {
        [IO.File]::WriteAllText("$backup\$name.xml", $task.Xml, [Text.Encoding]::Unicode)
    }
}
foreach ($name in $checks.Keys) {
    $task = $folder.GetTask($name)
    $def = $task.Definition
    if ($def.Triggers.Count -or $def.Settings.RestartCount) {
        $def.Triggers.Clear()
        $def.Settings.StartWhenAvailable = $false
        [xml]$xml = $def.XmlText
        $restart = $xml.SelectSingleNode("//*[local-name()='RestartOnFailure']")
        if ($restart) { $null = $restart.ParentNode.RemoveChild($restart) }
        $null = $folder.RegisterTask($name, $xml.OuterXml, 4, $def.Principal.UserId, $null, 3)
    }
    $updated = $folder.GetTask($name).Definition
    if ($updated.Triggers.Count -or $updated.Settings.RestartCount) { throw "Could not update $name" }
    Write-Output "Manual: $name"
}
$cmd = @"
@echo off
"%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" -NoProfile -NonInteractive -ExecutionPolicy RemoteSigned -File "$entry" %*
exit /b %errorlevel%
"@
[IO.File]::WriteAllText($launcher, ($cmd -replace '\r?\n', "`r`n"), [Text.Encoding]::ASCII)
$path = [Environment]::GetEnvironmentVariable('Path','User')
if ($bin -notin ($path -split ';')) {
    [Environment]::SetEnvironmentVariable('Path', ($path.TrimEnd(';') + ';' + $bin), 'User')
}
Write-Output "Installed $launcher"
