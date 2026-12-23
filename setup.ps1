param([ValidateRange(1024,65535)][int]$Port=8003)
$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
if (!(Test-Path .env)) {
    $settings = Get-Content .env.example -Raw
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    foreach ($key in 'APP_KEY','DB_PASSWORD','MYSQL_ROOT_PASSWORD') {
        $bytes = New-Object byte[] 32
        $rng.GetBytes($bytes)
        $value = [BitConverter]::ToString($bytes).Replace('-','')
        if ($key -eq 'APP_KEY') { $value = 'base64:' + [Convert]::ToBase64String($bytes) }
        $settings = $settings -replace "(?m)^$key=\r?$","$key=$value"
    }
    $rng.Dispose()
    $day = (Get-Date).AddDays(1).ToString('yyyy-MM-dd')
    if ($day -lt '2026-12-25') { $day='2026-12-25' }
    $settings = $settings.Replace('localhost:8003',"localhost:$Port") + "`nAPP_PORT=$Port`nTRAVEL_DEMO_DATE=$day`n"
    [IO.File]::WriteAllText((Join-Path $PSScriptRoot '.env'),$settings,[Text.UTF8Encoding]::new($false))
}
function Invoke-TravelCompose {
    docker compose @args
    if ($LASTEXITCODE -ne 0) { throw 'Docker Compose failed' }
}
Invoke-TravelCompose build app
Invoke-TravelCompose up -d --wait db
Invoke-TravelCompose run --rm --no-deps app composer install --prefer-dist --no-interaction --no-progress
# Bo sung cac bang moi hon file presentation.sql. Chay lai nhieu lan khong sao.
$migrations = Get-ChildItem database/migrations/2026_12_*.php | Sort-Object Name | ForEach-Object { "--path=database/migrations/$($_.Name)" }
Invoke-TravelCompose run --rm --no-deps app php artisan migrate --force @migrations
Invoke-TravelCompose run --rm --no-deps app php artisan db:seed --class=PresentationAccountsSeeder --no-interaction
Invoke-TravelCompose up -d app scheduler
Invoke-TravelCompose port app 8000