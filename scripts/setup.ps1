$ErrorActionPreference = 'Stop'

Write-Host '[1/4] Backend dependencies'
Set-Location "$PSScriptRoot\..\backend"
composer install

Write-Host '[2/4] Environment and key setup'
if (!(Test-Path '.env')) { Copy-Item '.env.example' '.env' }
php artisan key:generate

Write-Host '[3/4] Database migration + seed'
php artisan migrate:fresh --seed
php artisan storage:link

Write-Host '[4/4] Frontend dependencies'
Set-Location "$PSScriptRoot\..\frontend"
npm install
npm run build

Write-Host 'Setup complete.'
