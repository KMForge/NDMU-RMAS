$ErrorActionPreference = 'Stop'

composer install
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
if (-not (Test-Path -LiteralPath '.env')) {
    Copy-Item -LiteralPath '.env.example' -Destination '.env'
}
if (-not (Select-String -LiteralPath '.env' -Pattern '^APP_KEY\s*=\s*[^\s#]' -Quiet)) {
    php artisan key:generate --no-interaction
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}
php artisan migrate --seed --force
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
npm.cmd install
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
npm.cmd run build
exit $LASTEXITCODE
