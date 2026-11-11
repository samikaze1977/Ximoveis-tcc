<#
.SYNOPSIS
  Instala o HomeLink num Windows sem nenhum pré-requisito.

.DESCRIPTION
  Baixa o que faltar para dentro de .runtime\ (PHP 8.4, Composer, Node.js),
  sem instalar nada no sistema e sem precisar de administrador. Cada download
  é conferido pelo checksum oficial. Depois instala as dependências, cria o
  .env, o banco SQLite, roda as migrações e cria o administrador.

  Pode ser rodado de novo a qualquer momento: o que já estiver pronto é pulado.

.PARAMETER Demo
  Também cria os dados de demonstração (anúncios, casas perto da praia e de
  escola, denúncias). Recomendado para apresentar o sprint.

.PARAMETER Iniciar
  Ao final, sobe o sistema (API + site) e abre o navegador.

.PARAMETER ConfigurarMimo
  Abre um assistente para configurar o proxy local MiMo. O login acontece no
  navegador e o usuário cola somente os três cookies solicitados.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File scripts\instalar.ps1 -Demo -Iniciar
#>
param(
    [switch]$Demo,
    [switch]$ConfigurarMimo,
    [switch]$Iniciar
)

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'   # a barra de progresso deixa o download ~10x mais lento no PS 5.1
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$Root     = Split-Path -Parent $PSScriptRoot
$Runtime  = Join-Path $Root '.runtime'
$Backend  = Join-Path $Root 'Backend'
$Frontend = Join-Path $Root 'Front-end'
$PhpDir   = Join-Path $Runtime 'php'
$Php      = Join-Path $PhpDir 'php.exe'
$Composer = Join-Path $Runtime 'composer.phar'
$NodeDir  = Join-Path $Runtime 'node'

function Step($text) { Write-Host "`n==> $text" -ForegroundColor Cyan }
function Ok($text)   { Write-Host "    $text" -ForegroundColor Green }
function Info($text) { Write-Host "    $text" }

function Get-Text($url) {
    # Invoke-WebRequest do PS 5.1 devolve bytes para text/plain; baixar para arquivo evita isso
    $tmp = [IO.Path]::GetTempFileName()
    try { Invoke-WebRequest $url -OutFile $tmp -UseBasicParsing; return [IO.File]::ReadAllText($tmp) }
    finally { Remove-Item $tmp -ErrorAction SilentlyContinue }
}

function Get-Verified($url, $target, $sha256) {
    Info "baixando $url"
    Invoke-WebRequest $url -OutFile $target -UseBasicParsing
    $actual = (Get-FileHash $target -Algorithm SHA256).Hash.ToLower()
    if ($actual -ne $sha256.ToLower()) {
        Remove-Item $target -ErrorAction SilentlyContinue
        throw "Checksum não confere para $url. O arquivo foi descartado; tente de novo."
    }
    Ok 'checksum conferido'
}

function Invoke-Native($exe, [string[]]$arguments, $workdir) {
    Push-Location $workdir
    try {
        & $exe @arguments
        if ($LASTEXITCODE -ne 0) { throw "Falhou: $exe $($arguments -join ' ') (código $LASTEXITCODE)" }
    } finally { Pop-Location }
}

New-Item -ItemType Directory -Force $Runtime | Out-Null

# --------------------------------------------------------------------- PHP 8.4
Step 'PHP 8.4'
if (-not (Test-Path $Php)) {
    $releases = Invoke-RestMethod 'https://windows.php.net/downloads/releases/releases.json'
    $zip = $releases.'8.4'.'nts-vs17-x64'.zip
    if (-not $zip) { throw 'Não encontrei o PHP 8.4 em windows.php.net.' }
    $archive = Join-Path $Runtime 'php.zip'
    Get-Verified "https://windows.php.net/downloads/releases/$($zip.path)" $archive $zip.sha256
    Expand-Archive $archive $PhpDir -Force
    Remove-Item $archive
} else { Ok 'já baixado' }

# O PHP para Windows depende do Visual C++ 2015-2022; um Windows recém-formatado
# pode não ter. Confere pela DLL: rodar o php.exe sem ela abre uma janela de
# erro do Windows que trava o script até alguém clicar em OK.
$vcDll = Join-Path $env:WINDIR 'System32\vcruntime140.dll'
$vcOk = (Test-Path $vcDll) -and ([version](Get-Item $vcDll).VersionInfo.FileVersion.Split(' ')[0] -ge [version]'14.30')
if (-not $vcOk) {
    Step 'Visual C++ Redistributable (exigido pelo PHP)'
    $vc = Join-Path $Runtime 'vc_redist.x64.exe'
    Invoke-WebRequest 'https://aka.ms/vs/17/release/vc_redist.x64.exe' -OutFile $vc -UseBasicParsing
    $sig = Get-AuthenticodeSignature $vc
    if ($sig.Status -ne 'Valid' -or $sig.SignerCertificate.Subject -notmatch 'Microsoft Corporation') {
        Remove-Item $vc; throw 'A assinatura do instalador do Visual C++ não é da Microsoft. Abortado.'
    }
    Info 'instalando (o Windows vai pedir permissão de administrador)...'
    Start-Process $vc -ArgumentList '/install', '/quiet', '/norestart' -Verb RunAs -Wait
    & $Php -n -v | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'O PHP ainda não abre. Instale o Visual C++ 2015-2022 x64 manualmente e rode de novo.' }
}

# Certificados HTTPS: sem eles o PHP não fala com Gemini, Google Maps nem com o Composer
$cacert = Join-Path $PhpDir 'cacert.pem'
if (-not (Test-Path $cacert)) {
    $expected = (Get-Text 'https://curl.se/ca/cacert.pem.sha256').Split(' ')[0]
    Get-Verified 'https://curl.se/ca/cacert.pem' $cacert $expected
}

$ext = (Join-Path $PhpDir 'ext') -replace '\\', '/'
$ca = $cacert -replace '\\', '/'
@"
; gerado por scripts/instalar.ps1
extension_dir="$ext"
extension=curl
extension=fileinfo
extension=gd
extension=mbstring
extension=openssl
extension=pdo_sqlite
extension=sqlite3
extension=zip
curl.cainfo="$ca"
openssl.cafile="$ca"
memory_limit=512M
; o upload chega antes do script rodar e não conta aqui; sobra para a
; otimização do modelo 3D (até 30 s, GLTF_OPTIMIZE_TIMEOUT) e a gravação,
; com folga para o plano B sempre guardar o original
max_execution_time=120
; modelo 3D até 50 MB (MODEL_3D_MAX_MB); a requisição leva o modelo e até 8 fotos de 5 MB
upload_max_filesize=55M
post_max_size=100M
; avisos do PHP vão para o log (janela da API), não para a resposta: impressos
; antes dela, viravam um "200" ilegível e o envio grande parecia ter dado certo
display_errors=Off
log_errors=On
date.timezone=America/Sao_Paulo
"@ | Set-Content (Join-Path $PhpDir 'php.ini') -Encoding ASCII
Ok ((& $Php -r 'echo PHP_VERSION;') + ' pronto')

# -------------------------------------------------------------------- Composer
Step 'Composer'
if (-not (Test-Path $Composer)) {
    $expected = (Get-Text 'https://getcomposer.org/download/latest-stable/composer.phar.sha256sum').Split(' ')[0]
    Get-Verified 'https://getcomposer.org/download/latest-stable/composer.phar' $Composer $expected
} else { Ok 'já baixado' }

# ---------------------------------------------------------------------- Node.js
Step 'Node.js'
$node = $null
$systemNode = Get-Command node -ErrorAction SilentlyContinue
if ($systemNode) {
    $major = [int]((& node -v).TrimStart('v').Split('.')[0])
    if ($major -ge 18) { $node = $systemNode.Source; Ok "usando o Node instalado ($(& node -v))" }
}
if (-not $node) {
    if (-not (Test-Path (Join-Path $NodeDir 'node.exe'))) {
        # numa variável antes do filtro: no PS 5.1 o Invoke-RestMethod passa a
        # lista inteira como um objeto só pelo pipe, e o filtro não a percorre
        $releases = Invoke-RestMethod 'https://nodejs.org/dist/index.json'
        $lts = ($releases | Where-Object { $_.lts } | Select-Object -First 1).version
        $file = "node-$lts-win-x64.zip"
        $sums = Get-Text "https://nodejs.org/dist/$lts/SHASUMS256.txt"
        $expected = ($sums -split "`n" | Where-Object { $_ -match [regex]::Escape($file) } | Select-Object -First 1).Split(' ')[0]
        $archive = Join-Path $Runtime 'node.zip'
        Get-Verified "https://nodejs.org/dist/$lts/$file" $archive $expected
        Expand-Archive $archive $Runtime -Force
        Remove-Item $archive
        Rename-Item (Join-Path $Runtime "node-$lts-win-x64") 'node'
    }
    $node = Join-Path $NodeDir 'node.exe'
    Ok "usando o Node portátil ($(& $node -v))"
}
$env:Path = (Split-Path $node) + ';' + $env:Path
$npm = Join-Path (Split-Path $node) 'npm.cmd'
if (-not (Test-Path $npm)) { $npm = 'npm.cmd' }

# -------------------------------------------------------------------- Back-end
Step 'Dependências do back-end (composer install)'
Invoke-Native $Php @($Composer, 'install', '--no-interaction', '--prefer-dist', '--no-progress') $Backend

Step 'Configuração do back-end (.env e banco)'
$envFile = Join-Path $Backend '.env'
if (-not (Test-Path $envFile)) {
    Copy-Item (Join-Path $Backend '.env.example') $envFile
    Invoke-Native $Php @('artisan', 'key:generate', '--force') $Backend
    Ok '.env criado a partir do .env.example'
} else { Ok '.env já existe (mantido)' }

$db = Join-Path $Backend 'database\database.sqlite'
if (-not (Test-Path $db)) { New-Item -ItemType File $db | Out-Null; Ok 'banco SQLite criado' }
foreach ($dir in 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs') {
    New-Item -ItemType Directory -Force (Join-Path $Backend $dir) | Out-Null
}

Invoke-Native $Php @('artisan', 'migrate', '--force') $Backend

# idempotente: cria o administrador e a cidade só se ainda não existirem
Invoke-Native $Php @('artisan', 'db:seed', '--class=DbSeeder', '--force') $Backend
Ok 'administrador: admin@admin.com / Admin/1977'

if ($Demo) {
    Invoke-Native $Php @('artisan', 'db:seed', '--class=DemoSeeder', '--force') $Backend
}

# Pasta copiada ou movida: o link continua apontando para o caminho antigo e
# fotos e modelos 3D dão 404. O storage:link --force não troca a junction.
$StorageLink = Join-Path $Backend 'public\storage'
$StorageTarget = Join-Path $Backend 'storage\app\public'
$LinkItem = Get-Item $StorageLink -Force -ErrorAction SilentlyContinue
if ($LinkItem -and "$($LinkItem.Target)".TrimEnd('\') -ne $StorageTarget) {
    cmd /c rmdir "$StorageLink"
    $LinkItem = $null
}
if (-not $LinkItem) {
    Invoke-Native $Php @('artisan', 'storage:link') $Backend
}

# --------------------------------------------------- Otimizador de modelos 3D
# O back-end usa o glTF Transform (Node) para comprimir o .glb enviado. Só as
# dependências de produção: o Vite do Laravel não é usado.
Step 'Otimizador de modelos 3D (npm ci no back-end)'
Invoke-Native $npm @('ci', '--omit=dev', '--no-audit', '--no-fund') $Backend

# ------------------------------------------------------------------- Front-end
Step 'Dependências do front-end (npm ci)'
Invoke-Native $npm @('ci', '--no-audit', '--no-fund') $Frontend

# -------------------------------------------------------------- IA local MiMo
if ($ConfigurarMimo) {
    Step 'Configuração da IA local MiMo'
    & (Join-Path $PSScriptRoot 'configurar-mimo.ps1')
}

Write-Host "`nInstalação concluída." -ForegroundColor Green
Write-Host '  Iniciar o sistema: dê dois cliques em iniciar.bat (ou scripts\iniciar.ps1)'
Write-Host '  Site: http://localhost:5173    Admin: admin@admin.com / Admin/1977'
if ($Demo) { Write-Host '  Contas demo: demo@homelink.test / Demo@1234' }
Write-Host '  IA e Google Maps são opcionais: veja INSTALACAO.md, seção "Configurar a IA".'

if ($Iniciar) { & (Join-Path $PSScriptRoot 'iniciar.ps1') }
