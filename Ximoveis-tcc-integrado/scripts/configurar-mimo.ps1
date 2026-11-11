<#
.SYNOPSIS
  Configura o proxy local MiMo e o Backend\.env do HomeLink.

.DESCRIPTION
  Localiza o mimo-proxy.exe, abre a página de login da Xiaomi e pede que o
  usuário copie manualmente três cookies pelo DevTools. Os valores são lidos
  em campos ocultos, nunca são exibidos no terminal e são gravados apenas no
  .env ignorado pelo Git.

.PARAMETER ProxyDirectory
  Pasta que contém mimo-proxy.exe. Quando omitida, tenta os locais usuais e,
  se necessário, solicita o caminho.

.PARAMETER Force
  Solicita os cookies novamente mesmo quando o proxy já está configurado.

.PARAMETER NoBrowser
  Não abre a página da MiMo automaticamente.
#>
param(
    [string]$ProxyDirectory,
    [switch]$Force,
    [switch]$NoBrowser
)

$ErrorActionPreference = 'Stop'

$Root = Split-Path -Parent $PSScriptRoot
$Backend = Join-Path $Root 'Backend'
$BackendEnv = Join-Path $Backend '.env'

function Info($text) { Write-Host "    $text" }
function Ok($text) { Write-Host "    $text" -ForegroundColor Green }

function Get-DotEnvValue([string]$Path, [string]$Name) {
    if (-not (Test-Path -LiteralPath $Path)) { return $null }

    $prefix = $Name + '='
    foreach ($line in [IO.File]::ReadAllLines($Path)) {
        if ($line.StartsWith($prefix, [StringComparison]::Ordinal)) {
            return $line.Substring($prefix.Length).Trim().Trim('"', "'")
        }
    }
    return $null
}

function Set-DotEnvValue([string]$Path, [string]$Name, [string]$Value) {
    $lines = if (Test-Path -LiteralPath $Path) {
        [Collections.Generic.List[string]]::new([IO.File]::ReadAllLines($Path))
    } else {
        [Collections.Generic.List[string]]::new()
    }

    $prefix = $Name + '='
    $first = -1
    for ($index = $lines.Count - 1; $index -ge 0; $index--) {
        if ($lines[$index].StartsWith($prefix, [StringComparison]::Ordinal)) {
            if ($first -eq -1) {
                $first = $index
            } else {
                $lines.RemoveAt($index)
                $first--
            }
        }
    }

    $newLine = $prefix + $Value
    if ($first -ge 0) { $lines[$first] = $newLine } else { $lines.Add($newLine) }
    [IO.File]::WriteAllLines($Path, $lines, [Text.UTF8Encoding]::new($false))
}

function ConvertFrom-Secret([Security.SecureString]$Secret) {
    $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($Secret)
    try { return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer) }
    finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer) }
}

function Read-CookieValue([string]$Name) {
    while ($true) {
        $secure = Read-Host "Cole o Value de $Name (o texto ficará oculto)" -AsSecureString
        $value = (ConvertFrom-Secret $secure).Trim()
        if ($value.Length -ge 2 -and
            (($value.StartsWith('"') -and $value.EndsWith('"')) -or
             ($value.StartsWith("'") -and $value.EndsWith("'")))) {
            $value = $value.Substring(1, $value.Length - 2)
        }
        if ($value) { return $value }
        Write-Host 'O valor não pode ficar vazio.' -ForegroundColor Yellow
    }
}

function Quote-DotEnv([string]$Value) {
    return '"' + $Value.Replace('\', '\\').Replace('"', '\"') + '"'
}

function New-LocalApiKey {
    $bytes = New-Object byte[] 32
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return 'hl-' + [Convert]::ToBase64String($bytes).TrimEnd('=').Replace('+', '-').Replace('/', '_')
}

if (-not (Test-Path -LiteralPath $BackendEnv)) {
    $example = Join-Path $Backend '.env.example'
    if (-not (Test-Path -LiteralPath $example)) { throw 'Backend\.env.example não encontrado.' }
    Copy-Item -LiteralPath $example -Destination $BackendEnv
    Ok 'Backend\.env criado'
}

# Procura primeiro o caminho já configurado, depois pastas usuais próximas.
$candidates = [Collections.Generic.List[string]]::new()
if ($ProxyDirectory) { $candidates.Add($ProxyDirectory) }
$configuredExe = Get-DotEnvValue $BackendEnv 'AI_LOCAL_SERVER'
if ($configuredExe) { $candidates.Add((Split-Path -Parent $configuredExe)) }
$candidates.Add((Join-Path (Split-Path -Parent $Root) 'mimo-ai-proxy'))
$candidates.Add((Join-Path $Root 'mimo-ai-proxy'))
$candidates.Add('C:\mimo-ai-proxy')

$ProxyDirectory = $null
foreach ($candidate in $candidates) {
    if ($candidate -and (Test-Path -LiteralPath (Join-Path $candidate 'mimo-proxy.exe'))) {
        $ProxyDirectory = (Resolve-Path -LiteralPath $candidate).Path
        break
    }
}

while (-not $ProxyDirectory) {
    $answer = Read-Host 'Informe a pasta onde mimo-proxy.exe foi extraído'
    $answer = $answer.Trim().Trim('"')
    if (Test-Path -LiteralPath (Join-Path $answer 'mimo-proxy.exe')) {
        $ProxyDirectory = (Resolve-Path -LiteralPath $answer).Path
    } else {
        Write-Host 'mimo-proxy.exe não foi encontrado nessa pasta.' -ForegroundColor Yellow
    }
}

$ProxyExe = Join-Path $ProxyDirectory 'mimo-proxy.exe'
$ProxyEnv = Join-Path $ProxyDirectory '.env'
$ProxyExample = Join-Path $ProxyDirectory '.env.example'
Info "proxy encontrado em $ProxyDirectory"

if (-not (Test-Path -LiteralPath $ProxyEnv)) {
    if (Test-Path -LiteralPath $ProxyExample) {
        Copy-Item -LiteralPath $ProxyExample -Destination $ProxyEnv
    } else {
        [IO.File]::WriteAllText($ProxyEnv, '', [Text.UTF8Encoding]::new($false))
    }
}

$serviceToken = Get-DotEnvValue $ProxyEnv 'SERVICE_TOKEN'
$userId = Get-DotEnvValue $ProxyEnv 'USER_ID'
$chatbotPh = Get-DotEnvValue $ProxyEnv 'XIAOMI_CHATBOT_PH'
$placeholders = @('seu_service_token_aqui', 'seu_user_id_aqui', 'seu_ph_aqui')
$alreadyConfigured = $serviceToken -and $userId -and $chatbotPh -and
    ($placeholders -notcontains $serviceToken) -and
    ($placeholders -notcontains $userId) -and
    ($placeholders -notcontains $chatbotPh)

if (-not $alreadyConfigured -or $Force) {
    Write-Host ''
    Write-Host 'Login e cookies da Xiaomi MiMo' -ForegroundColor Cyan
    Write-Host '  1. Entre na conta na página que será aberta.'
    Write-Host '  2. Pressione F12 e abra Application (ou Aplicativo).'
    Write-Host '  3. Abra Cookies > https://aistudio.xiaomimimo.com.'
    Write-Host '  4. Copie somente a coluna Value dos três nomes solicitados.'
    Write-Host '  Não copie as aspas externas e nunca envie esses valores a outra pessoa.' -ForegroundColor Yellow

    if (-not $NoBrowser) { Start-Process 'https://aistudio.xiaomimimo.com/' }
    [void](Read-Host 'Depois de fazer login e abrir a lista de cookies, pressione ENTER')

    $serviceToken = Read-CookieValue 'xiaomichatbot_serviceToken'
    $userId = Read-CookieValue 'userId'
    $chatbotPh = Read-CookieValue 'xiaomichatbot_ph'

    Set-DotEnvValue $ProxyEnv 'SERVICE_TOKEN' (Quote-DotEnv $serviceToken)
    Set-DotEnvValue $ProxyEnv 'USER_ID' (Quote-DotEnv $userId)
    Set-DotEnvValue $ProxyEnv 'XIAOMI_CHATBOT_PH' (Quote-DotEnv $chatbotPh)
    Ok 'cookies gravados no .env privado do proxy'
} else {
    Ok 'cookies do proxy já configurados; valores existentes mantidos'
}

$apiKey = Get-DotEnvValue $ProxyEnv 'API_KEY'
if (-not $apiKey -or $apiKey -eq 'your-secret-key') { $apiKey = New-LocalApiKey }

Set-DotEnvValue $ProxyEnv 'PORT' '3000'
Set-DotEnvValue $ProxyEnv 'API_KEY' (Quote-DotEnv $apiKey)
Set-DotEnvValue $ProxyEnv 'DB_PATH' './mimo.db'

$portableExe = $ProxyExe.Replace('\', '/')
Set-DotEnvValue $BackendEnv 'AI_PROVIDER' 'openai'
Set-DotEnvValue $BackendEnv 'AI_BASE_URL' 'http://127.0.0.1:3000/v1'
Set-DotEnvValue $BackendEnv 'AI_API_KEY' (Quote-DotEnv $apiKey)
Set-DotEnvValue $BackendEnv 'AI_MODEL' 'mimo-v2.6-flash'
Set-DotEnvValue $BackendEnv 'AI_TIMEOUT' '60'
Set-DotEnvValue $BackendEnv 'AI_LOCAL_SERVER' (Quote-DotEnv $portableExe)

Ok 'Backend\.env configurado para o proxy MiMo'
Write-Host ''
Write-Host 'Configuração concluída. O iniciar.bat ligará o proxy automaticamente.' -ForegroundColor Green
Write-Host 'Se o proxy já estava aberto, feche a janela dele e execute iniciar.bat novamente.'
