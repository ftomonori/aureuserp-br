<#
.SYNOPSIS
    Atualiza a instancia Docker de teste (http://localhost:8086) com uma branch do GitHub (padrao: master).

.DESCRIPTION
    Compara o ultimo commit da branch no GitHub com o commit gravado na imagem aureuserp-br:master.
    Se mudou (ou se a imagem e de outra branch): reconstroi a imagem, recria o container mantendo o banco e roda as migrations.
    Se o build falhar, o container atual continua rodando. Log em storage/logs/deploy-master.log.
    Executado a cada 5 minutos pela tarefa agendada "AureusERP-BR deploy master".

.PARAMETER Branch
    Branch do GitHub a publicar, ex.: claude/minha-feature. Padrao: master.

.PARAMETER Force
    Reconstroi mesmo que o commit nao tenha mudado.

.EXAMPLE
    powershell -File docker/test/deploy-master.ps1 -Branch claude/minha-feature
#>
param(
    [string]$Branch = 'master',
    [switch]$Force
)

$ErrorActionPreference = 'Continue'

$repoDir = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$repoUrl = 'https://github.com/ftomonori/aureuserp-br.git'
$composeFile = 'compose.test.yml'
$imageName = 'aureuserp-br:master'
$containerName = 'aureuserp-br'
$logFile = Join-Path $repoDir 'storage\logs\deploy-master.log'

function Write-DeployLog([string]$message) {
    $line = '{0} {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $message
    Add-Content -Path $logFile -Value $line -Encoding utf8
    Write-Output $line
}

function Invoke-Logged([string]$command) {
    cmd /c "$command >> `"$logFile`" 2>&1"

    return $LASTEXITCODE -eq 0
}

Set-Location $repoDir

cmd /c 'docker info >nul 2>&1'
if ($LASTEXITCODE -ne 0) {
    exit 0
}

$remoteCommit = ((git ls-remote $repoUrl "refs/heads/$Branch") -split '\s+')[0]
if (-not $remoteCommit) {
    Write-DeployLog "ERRO: nao consegui ler a branch $Branch no GitHub."
    exit 1
}

$deployedCommit = ''
$imageLabelsJson = docker image inspect $imageName --format '{{json .Config.Labels}}' 2>$null
if ($LASTEXITCODE -eq 0 -and $imageLabelsJson) {
    $deployedCommit = ($imageLabelsJson | ConvertFrom-Json).'app.commit'
}

if (($remoteCommit -eq $deployedCommit) -and -not $Force) {
    exit 0
}

Write-DeployLog "Atualizando para $Branch @ $remoteCommit (imagem atual: $deployedCommit)"
$env:APP_COMMIT = $remoteCommit
$env:APP_REF = $Branch

if (-not (Invoke-Logged "docker compose -f $composeFile build app")) {
    Write-DeployLog 'ERRO: build falhou; o container atual continua rodando.'
    exit 1
}

if (-not (Invoke-Logged "docker compose -f $composeFile up -d app")) {
    Write-DeployLog 'ERRO: nao consegui recriar o container.'
    exit 1
}

$healthStatus = ''
for ($attempt = 0; $attempt -lt 100; $attempt++) {
    $healthStatus = docker inspect $containerName --format '{{.State.Health.Status}}' 2>$null
    if ($healthStatus -eq 'healthy') {
        break
    }
    Start-Sleep -Seconds 3
}

if ($healthStatus -ne 'healthy') {
    Write-DeployLog "ERRO: container nao ficou saudavel (status: $healthStatus)."
    exit 1
}

if (-not (Invoke-Logged "docker exec -u www-data $containerName php artisan migrate --force --no-interaction")) {
    Write-DeployLog 'ERRO: migrations falharam.'
    exit 1
}

Invoke-Logged 'docker image prune -f --filter "label=app.commit"' | Out-Null

Write-DeployLog "OK: instancia em http://localhost:8086 atualizada para $Branch @ $remoteCommit"
