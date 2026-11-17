<#
.SYNOPSIS
  Coloca as chaves do Google (e da HERE) nos arquivos .env do HomeLink.

.DESCRIPTION
  Pergunta, uma a uma, as chaves de que o mapa, o Street View, o ponto no mapa
  e o "Continuar com o Google" precisam. Qualquer pergunta pode ser deixada em
  branco: o que já está no .env é mantido, e o recurso sem chave simplesmente
  fica desligado (o site continua funcionando).

    Backend\.env      GOOGLE_CLIENT_ID    login e cadastro com o Google
                      HERE_API_KEY        localizar o endereço (geocodificação)
    Front-end\.env    VITE_GOOGLE_MAPS_API_KEY  mapa, ponto no mapa e Street View
                      VITE_GOOGLE_MAPS_MAP_ID   mapa de anúncios

  Os valores só são gravados nos .env (ignorados pelo Git). Rode de novo
  quando quiser trocar uma chave.
#>
$ErrorActionPreference = 'Stop'

$Root = Split-Path -Parent $PSScriptRoot
$BackendEnv = Join-Path $Root 'Backend\.env'
$FrontendEnv = Join-Path $Root 'Front-end\.env'

function Get-DotEnvValue([string]$Path, [string]$Name) {
    if (-not (Test-Path -LiteralPath $Path)) { return '' }
    foreach ($line in [IO.File]::ReadAllLines($Path)) {
        if ($line.StartsWith($Name + '=', [StringComparison]::Ordinal)) {
            return $line.Substring($Name.Length + 1).Trim().Trim('"', "'")
        }
    }
    return ''
}

function Set-DotEnvValue([string]$Path, [string]$Name, [string]$Value) {
    $lines = [Collections.Generic.List[string]]::new()
    if (Test-Path -LiteralPath $Path) { $lines.AddRange([IO.File]::ReadAllLines($Path)) }
    $found = $false
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i].StartsWith($Name + '=', [StringComparison]::Ordinal)) {
            $lines[$i] = "$Name=$Value"
            $found = $true
        }
    }
    if (-not $found) { $lines.Add("$Name=$Value") }
    [IO.File]::WriteAllLines($Path, $lines, [Text.UTF8Encoding]::new($false))
}

function Ask([string]$Path, [string]$Name, [string]$Title, [string]$Where) {
    $current = Get-DotEnvValue $Path $Name
    Write-Host ''
    Write-Host $Title -ForegroundColor Cyan
    Write-Host "    $Where"
    $hint = if ($current) { ' (Enter mantém o valor atual)' } else { ' (Enter pula)' }
    $answer = (Read-Host "    $Name$hint").Trim()
    if ($answer) {
        Set-DotEnvValue $Path $Name $answer
        Write-Host '    Gravado.' -ForegroundColor Green
    } elseif ($current) {
        Write-Host '    Mantido.'
    } else {
        Write-Host '    Pulado: este recurso fica desligado por enquanto.' -ForegroundColor Yellow
    }
}

if (-not (Test-Path -LiteralPath $BackendEnv)) {
    $example = Join-Path $Root 'Backend\.env.example'
    if (Test-Path -LiteralPath $example) { Copy-Item $example $BackendEnv }
}
if (-not (Test-Path -LiteralPath $FrontendEnv)) {
    $example = Join-Path $Root 'Front-end\.env.example'
    if (Test-Path -LiteralPath $example) { Copy-Item $example $FrontendEnv }
}

Write-Host 'Configuração do Google no HomeLink' -ForegroundColor Green
Write-Host 'Guia completo: GOOGLE-CONFIGURACAO.md'

Ask $BackendEnv 'GOOGLE_CLIENT_ID' '1/4  Login com o Google' `
    'Google Cloud > APIs e serviços > Credenciais > ID do cliente OAuth (Aplicativo da Web)'
Ask $FrontendEnv 'VITE_GOOGLE_MAPS_API_KEY' '2/4  Mapa, ponto no mapa e Street View' `
    'Google Cloud > Credenciais > Chave de API, com a "Maps JavaScript API" ativada'
Ask $FrontendEnv 'VITE_GOOGLE_MAPS_MAP_ID' '3/4  Map ID do mapa de anúncios (opcional em desenvolvimento)' `
    'Google Cloud > Google Maps Platform > Gerenciamento de mapas > ID do mapa'
Ask $BackendEnv 'HERE_API_KEY' '4/4  Localizar o endereço no mapa (HERE)' `
    'https://platform.here.com > Access Manager > Apps > API keys'

Write-Host ''
Write-Host 'Pronto. Feche e abra o HomeLink (iniciar.bat) para valer.' -ForegroundColor Green
