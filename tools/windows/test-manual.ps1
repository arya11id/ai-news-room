# Integration test. Run when the three project tasks are stopped and EnvKit is ready.
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path -LiteralPath "$PSScriptRoot\..\..").Path
function Assert-NewsroomState([string]$Command, [string]$Expected) {
    $lines = @(newsroom $Command)
    if ($LASTEXITCODE -ne 0 -or @($lines | Where-Object { $_.StartsWith("[$Expected]") }).Count -ne 3) {
        throw "Unexpected result for newsroom $Command"
    }
}
Assert-NewsroomState status OFF
try {
    Assert-NewsroomState start ON
    Assert-NewsroomState start ON
    & node "$root\tests\G0\listener.mjs"
    if ($LASTEXITCODE -ne 0) { throw 'Listener checks failed' }
} finally {
    Assert-NewsroomState stop OFF
}
Assert-NewsroomState stop OFF
Write-Output 'Manual mode passed. All three tasks are stopped.'
