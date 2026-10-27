<#
.SYNOPSIS
  Sobe o HomeLink: API (http://127.0.0.1:8000) e site (http://localhost:5173).

.DESCRIPTION
  Cada servidor abre na sua própria janela; feche a janela para desligá-lo.
  Usa o PHP e o Node baixados pelo scripts\instalar.ps1 (pasta .runtime).
#>
$ErrorActionPreference = 'Stop'

$Root     = Split-Path -Parent $PSScriptRoot
$Backend  = Join-Path $Root 'Backend'
$Frontend = Join-Path $Root 'Front-end'
$Php      = Join-Path $Root '.runtime\php\php.exe'
$NodeDir  = Join-Path $Root '.runtime\node'

if (-not (Test-Path $Php)) { throw 'PHP não encontrado. Rode primeiro o instalar.bat.' }
if (-not (Test-Path (Join-Path $Frontend 'node_modules'))) { throw 'Dependências do site ausentes. Rode primeiro o instalar.bat.' }

$pathPrefix = if (Test-Path (Join-Path $NodeDir 'node.exe')) { "`$env:Path = '$NodeDir;' + `$env:Path; " } else { '' }

function Test-Port($port) {
    [bool](Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue)
}

# 'artisan serve' falha com o PHP portátil no Windows ("Failed to listen");
# o servidor embutido do PHP, a partir de public\, faz o mesmo papel
if (Test-Port 8000) {
    Write-Host 'A porta 8000 já está em uso: mantendo o que está rodando nela.' -ForegroundColor Yellow
} else {
    $server = '..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    Start-Process powershell -WorkingDirectory (Join-Path $Backend 'public') -ArgumentList '-NoExit', '-Command',
        "`$Host.UI.RawUI.WindowTitle = 'HomeLink - API (feche para desligar)'; & '$Php' -S 127.0.0.1:8000 $server"
}

if (Test-Port 5173) {
    Write-Host 'A porta 5173 já está em uso: mantendo o que está rodando nela.' -ForegroundColor Yellow
} else {
    Start-Process powershell -WorkingDirectory $Frontend -ArgumentList '-NoExit', '-Command',
        "`$Host.UI.RawUI.WindowTitle = 'HomeLink - Site (feche para desligar)'; ${pathPrefix}npm.cmd run dev"
}

# Servidor de IA local (opcional): quando o Backend\.env aponta AI_BASE_URL
# para esta máquina e informa AI_LOCAL_SERVER (caminho do executável), ele
# sobe junto. Roda na pasta do próprio executável, onde ele lê a configuração.
$envFile = Join-Path $Backend '.env'
$envValues = @{}
if (Test-Path $envFile) {
    foreach ($line in Get-Content $envFile) {
        if ($line -match '^\s*([A-Z0-9_]+)\s*=\s*(.*)$') { $envValues[$Matches[1]] = $Matches[2].Trim().Trim('"', "'") }
    }
}
$aiUrl = $envValues['AI_BASE_URL']
if ($envValues['AI_PROVIDER'] -eq 'openai' -and $aiUrl -match '^https?://(127\.0\.0\.1|localhost)(:(\d+))?') {
    $aiPort = if ($Matches[3]) { [int]$Matches[3] } else { 80 }
    $aiServer = $envValues['AI_LOCAL_SERVER']
    if (Test-Port $aiPort) {
        Write-Host "Servidor de IA local já está no ar (porta $aiPort)."
    } elseif ($aiServer -and (Test-Path $aiServer)) {
        $aiArgs = $envValues['AI_LOCAL_SERVER_ARGS']
        Start-Process powershell -WorkingDirectory (Split-Path $aiServer) -ArgumentList '-NoExit', '-Command',
            "`$Host.UI.RawUI.WindowTitle = 'HomeLink - IA local (feche para desligar)'; & '$aiServer' $aiArgs"
        Write-Host "Servidor de IA local iniciado: $aiServer"
    } else {
        Write-Host "A IA aponta para $aiUrl, mas nada responde na porta $aiPort. Ligue o servidor de IA ou informe AI_LOCAL_SERVER no Backend\.env." -ForegroundColor Yellow
    }
}

Write-Host 'Aguardando os servidores...'
$deadline = (Get-Date).AddSeconds(60)
do {
    Start-Sleep -Seconds 1
    $apiUp = $false; $siteUp = $false
    try { $apiUp = (Invoke-WebRequest 'http://127.0.0.1:8000/up' -UseBasicParsing -TimeoutSec 2).StatusCode -eq 200 } catch { }
    try { $siteUp = (Invoke-WebRequest 'http://localhost:5173/' -UseBasicParsing -TimeoutSec 2).StatusCode -eq 200 } catch { }
} until (($apiUp -and $siteUp) -or (Get-Date) -gt $deadline)

if ($apiUp -and $siteUp) {
    Write-Host 'HomeLink no ar: http://localhost:5173' -ForegroundColor Green
    Start-Process 'http://localhost:5173'
} else {
    Write-Host "Algum servidor não respondeu em 60 s (API: $apiUp, site: $siteUp). Veja as janelas abertas." -ForegroundColor Red
}
