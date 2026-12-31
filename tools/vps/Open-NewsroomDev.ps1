# Jalankan di PowerShell Windows memakai target SSH yang sudah dikenal.
[CmdletBinding()]
param(
    [Parameter(Mandatory)]
    [ValidatePattern('^(?:[a-zA-Z0-9_][a-zA-Z0-9_.-]*@)?[a-zA-Z0-9_][a-zA-Z0-9_.-]*$')]
    [string]$SshTarget,
    [switch]$InstallCertificate
)

$ErrorActionPreference = 'Stop'
$expectedHash = '7CD5249CA4ED8B64BBBAB84F650A0CC6F6C13AAA85067BE90077A869E8795F8D'
if ($InstallCertificate) {
    $certPath = Join-Path ([IO.Path]::GetTempPath()) ([IO.Path]::GetRandomFileName() + '.cer')
    try {
        & scp.exe -o StrictHostKeyChecking=yes "${SshTarget}:.local/share/ai-newsroom/tls/newsroom-dev-ca.cer" $certPath
        if ($LASTEXITCODE -ne 0) { throw 'Gagal mengambil sertifikat publik melalui SSH.' }
        if ((Get-FileHash -LiteralPath $certPath -Algorithm SHA256).Hash -ne $expectedHash) {
            throw 'SHA-256 sertifikat berbeda. Periksa ulang dengan operator sebelum mempercayai CA.'
        }
        $certificate = Import-Certificate -FilePath $certPath -CertStoreLocation 'Cert:\CurrentUser\Root'
        Write-Host "Sertifikat development terpasang di akun Windows ini. Thumbprint $($certificate.Thumbprint)"
    } finally {
        if (Test-Path -LiteralPath $certPath) { Remove-Item -LiteralPath $certPath }
    }
}

Write-Host 'Setelah SSH tersambung buka https://127.0.0.1:18443/login di browser. Tekan Ctrl+C untuk berhenti.'
& ssh.exe -N -T -o StrictHostKeyChecking=yes -o ExitOnForwardFailure=yes -o ServerAliveInterval=30 -o ServerAliveCountMax=3 -L '127.0.0.1:18443:127.0.0.1:18443' $SshTarget
if ($LASTEXITCODE -ne 0) { throw 'Tunnel SSH berhenti. Periksa alamat SSH, kunci dan ketersediaan port lokal 18443.' }
