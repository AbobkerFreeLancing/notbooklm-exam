$ErrorActionPreference = 'Stop'

composer install --no-dev --optimize-autoloader
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

npm ci; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }; npm run build
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

php artisan migrate --force
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

php artisan config:cache
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

php artisan route:cache
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

php artisan view:cache
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
