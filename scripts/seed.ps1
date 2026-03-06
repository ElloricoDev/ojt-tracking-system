$ErrorActionPreference = 'Stop'

Set-Location "$PSScriptRoot\..\backend"
php artisan db:seed
