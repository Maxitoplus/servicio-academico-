& {
    $ErrorActionPreference = 'Stop'
    $raiz = Split-Path -Parent $PSScriptRoot
    Push-Location -LiteralPath $raiz
    try {
        if (!(Test-Path 'artisan') -or !(Test-Path 'vendor/bin/phpunit')) { throw 'Falta Laravel o PHPUnit. Comprueba composer install (incluyendo require-dev).' }
        $modulos = & php -m
        if ($LASTEXITCODE -ne 0) { throw 'Error consultando extensiones PHP.' }
        if ($modulos -notcontains 'pdo_sqlite') { php --ini; throw 'La extension pdo_sqlite no esta habilitada.' }
        if ($LASTEXITCODE -ne 0) { throw 'Falta pdo_sqlite. Ejecuta php --ini y habilita extension=pdo_sqlite en el php.ini de CLI.' }
        if (Test-Path 'bootstrap/cache/config.php') { throw 'Hay cache de configuracion. Ejecuta php artisan config:clear y repite.' }
        Write-Host '=== Sintaxis PHP ===' -ForegroundColor Cyan
        Get-ChildItem app,config,database/migrations,database/seeders,routes,tests -Recurse -File -Filter '*.php' | ForEach-Object {
            $r = & php -l $_.FullName 2>&1
            if ($LASTEXITCODE -ne 0) { throw ($r -join "`n") }
        }
        Write-Host '=== Vistas Blade compiladas ===' -ForegroundColor Cyan
        php artisan view:clear
        if ($LASTEXITCODE -ne 0) { throw 'Error limpiando vistas.' }
        php artisan view:cache
        if ($LASTEXITCODE -ne 0) { throw 'Error compilando vistas.' }
        Get-ChildItem storage/framework/views -File -Filter '*.php' | ForEach-Object {
            $r = & php -l $_.FullName 2>&1
            if ($LASTEXITCODE -ne 0) { throw ($r -join "`n") }
        }
        Write-Host '=== Pruebas HTTP y de negocio (SQLite en memoria) ===' -ForegroundColor Cyan
        php vendor/bin/phpunit --configuration phpunit.escolar.xml
        if ($LASTEXITCODE -ne 0) { throw 'La suite encontro fallos. No declares la entrega validada.' }
        Write-Host 'Pruebas aisladas correctas. Falta verificar MariaDB y los casos manuales de docs/ENTREGA.md.' -ForegroundColor Green
    } finally { Pop-Location }
}
