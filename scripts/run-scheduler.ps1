param(
    [Parameter(Mandatory = $true)]
    [string]$PhpPath
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$artisanPath = Join-Path $projectRoot 'artisan'
$logPath = Join-Path $projectRoot 'storage/logs/scheduler.log'
if (-not (Test-Path -LiteralPath $PhpPath -PathType Leaf)) {
    throw 'The configured PHP executable does not exist.'
}
Set-Location -LiteralPath $projectRoot
if ((Test-Path -LiteralPath $logPath) -and (Get-Item -LiteralPath $logPath).Length -gt 5MB) {
    Move-Item -LiteralPath $logPath -Destination ($logPath + '.previous') -Force
}
& $PhpPath $artisanPath schedule:run --no-interaction *>> $logPath
exit $LASTEXITCODE
