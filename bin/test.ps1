param(
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]]$PhpUnitArgs
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $projectRoot

try {
    $env:XDEBUG_MODE = 'off'

    if ($PhpUnitArgs.Count -eq 0) {
        Write-Host '==> Verification du conteneur Symfony...' -ForegroundColor Cyan
        php bin/console lint:container
        if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

        Write-Host '==> Verification des templates Twig...' -ForegroundColor Cyan
        php bin/console lint:twig templates/
        if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

        Write-Host '==> Verification des fichiers YAML...' -ForegroundColor Cyan
        php bin/console lint:yaml config/
        if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

        Write-Host '==> Verification du mapping Doctrine...' -ForegroundColor Cyan
        php bin/console doctrine:schema:validate --skip-sync
        if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
    }

    if (-not (Test-Path 'vendor/phpunit/phpunit/phpunit')) {
        Write-Host 'PHPUnit est absent (dependances --no-dev installees). Executez "composer install" pour lancer les tests.' -ForegroundColor Red
        exit 1
    }

    Write-Host '==> Execution des tests PHPUnit...' -ForegroundColor Cyan
    php bin/phpunit @PhpUnitArgs
    exit $LASTEXITCODE
}
finally {
    Pop-Location
}
