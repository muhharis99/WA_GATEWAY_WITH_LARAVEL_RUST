[CmdletBinding()]
param(
    [switch]$SkipMigrations
)

$ErrorActionPreference = "Stop"
$ProjectRoot = (Resolve-Path (Join-Path $PSScriptRoot "..")).Path
Set-Location $ProjectRoot

function Assert-Command {
    param([string]$Name)
    if (-not (Get-Command $Name -ErrorAction SilentlyContinue)) {
        throw "$Name tidak ditemukan di PATH. Buka Laragon Terminal dan pastikan runtime terkait sudah dipasang."
    }
}

function Read-EnvValue {
    param([string]$Content, [string]$Name)
    $pattern = "(?m)^" + [regex]::Escape($Name) + "=(.*)$"
    $match = [regex]::Match($Content, $pattern)
    if ($match.Success) {
        return $match.Groups[1].Value.Trim().Trim('"')
    }
    return ""
}

function Set-EnvValue {
    param([string]$Content, [string]$Name, [string]$Value)
    $pattern = "(?m)^" + [regex]::Escape($Name) + "=.*$"
    $line = $Name + "=" + $Value

    if ([regex]::IsMatch($Content, $pattern)) {
        return [regex]::Replace($Content, $pattern, $line)
    }

    return ($Content.TrimEnd() + [Environment]::NewLine + $line + [Environment]::NewLine)
}


function Merge-MissingEnvValues {
    param([string]$CurrentContent, [string]$TemplateContent)

    $missingLines = New-Object System.Collections.Generic.List[string]
    foreach ($line in ($TemplateContent -split "\r?\n")) {
        if ($line -match '^\s*([A-Za-z_][A-Za-z0-9_]*)=') {
            $key = $Matches[1]
            $pattern = "(?m)^\s*" + [regex]::Escape($key) + "="
            if (-not [regex]::IsMatch($CurrentContent, $pattern)) {
                $missingLines.Add($line)
            }
        }
    }

    if ($missingLines.Count -eq 0) {
        return $CurrentContent
    }

    $append = $missingLines -join [Environment]::NewLine
    return ($CurrentContent.TrimEnd() + [Environment]::NewLine + $append + [Environment]::NewLine)
}

function Write-Utf8NoBom {
    param([string]$Path, [string]$Content)
    $encoding = [System.Text.UTF8Encoding]::new($false)
    [System.IO.File]::WriteAllText($Path, $Content, $encoding)
}

function New-RandomSecret {
    $bytes = New-Object byte[] 48
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try {
        $rng.GetBytes($bytes)
    }
    finally {
        $rng.Dispose()
    }
    return [Convert]::ToBase64String($bytes).Replace("+", "-").Replace("/", "_").TrimEnd("=")
}

function Ensure-LocalEnvFile {
    param([string]$Path, [string]$TemplatePath)
    if (-not (Test-Path $Path)) {
        Copy-Item $TemplatePath $Path
        Write-Host "Created $Path"
    }
}

$cargoBin = Join-Path $env:USERPROFILE ".cargo\bin"
if (Test-Path (Join-Path $cargoBin "cargo.exe")) {
    # Git Bash may launch PowerShell with an older PATH inherited from before Rustup was installed.
    if (($env:Path -split ";") -notcontains $cargoBin) {
        $env:Path = "$cargoBin;$env:Path"
    }
}

Write-Host "Checking Laragon native requirements..." -ForegroundColor Cyan
foreach ($command in @("php", "composer", "node", "npm", "cargo", "rustc")) {
    Assert-Command $command
}

$phpVersionId = [int]((& php -r "echo PHP_VERSION_ID;").Trim())
if ($phpVersionId -lt 80300) {
    throw "Laravel 13 requires PHP 8.3 or newer. PHP CLI saat ini: $phpVersionId"
}

$nodeMajor = [int]((& node -p "process.versions.node.split('.')[0]").Trim())
if ($nodeMajor -lt 20) {
    throw "Baileys service requires Node.js 20 or newer."
}

$phpModules = @(& php -m)
if ($phpModules -notcontains "pdo_mysql") {
    throw "Ekstensi pdo_mysql belum aktif pada PHP CLI Laragon. Aktifkan di php.ini lalu restart terminal."
}

$rootEnvPath = Join-Path $ProjectRoot ".env"
$rootTemplatePath = Join-Path $ProjectRoot ".env.laragon.example"
Ensure-LocalEnvFile -Path $rootEnvPath -TemplatePath $rootTemplatePath
$rootEnv = [System.IO.File]::ReadAllText($rootEnvPath)
$rootTemplate = [System.IO.File]::ReadAllText($rootTemplatePath)

# Preserve values already configured by the user (especially MySQL settings),
# while adding any missing Laravel/service settings from the Laragon template.
$rootEnv = Merge-MissingEnvValues -CurrentContent $rootEnv -TemplateContent $rootTemplate
Write-Utf8NoBom -Path $rootEnvPath -Content $rootEnv

$baileysKey = Read-EnvValue -Content $rootEnv -Name "BAILEYS_API_KEY"
if ([string]::IsNullOrWhiteSpace($baileysKey) -or $baileysKey.StartsWith("CHANGE_")) {
    $baileysKey = New-RandomSecret
}
$relayKey = Read-EnvValue -Content $rootEnv -Name "RUST_RELAY_KEY"
if ([string]::IsNullOrWhiteSpace($relayKey) -or $relayKey.StartsWith("CHANGE_")) {
    $relayKey = New-RandomSecret
}
$adminPassword = Read-EnvValue -Content $rootEnv -Name "ADMIN_PASSWORD"
if ([string]::IsNullOrWhiteSpace($adminPassword) -or $adminPassword.StartsWith("CHANGE_")) {
    $adminPassword = New-RandomSecret
}

$rootEnv = Set-EnvValue -Content $rootEnv -Name "BAILEYS_API_KEY" -Value $baileysKey
$rootEnv = Set-EnvValue -Content $rootEnv -Name "RUST_RELAY_KEY" -Value $relayKey
$rootEnv = Set-EnvValue -Content $rootEnv -Name "ADMIN_PASSWORD" -Value $adminPassword
Write-Utf8NoBom -Path $rootEnvPath -Content $rootEnv

$baileysDir = Join-Path $ProjectRoot "services\baileys"
$baileysEnvPath = Join-Path $baileysDir ".env"
$baileysTemplatePath = Join-Path $baileysDir ".env.example"
Ensure-LocalEnvFile -Path $baileysEnvPath -TemplatePath $baileysTemplatePath
$baileysEnv = [System.IO.File]::ReadAllText($baileysEnvPath)
$baileysEnv = Set-EnvValue -Content $baileysEnv -Name "BAILEYS_API_KEY" -Value $baileysKey
$baileysEnv = Set-EnvValue -Content $baileysEnv -Name "AUTH_DIR" -Value "./data/auth"
Write-Utf8NoBom -Path $baileysEnvPath -Content $baileysEnv

$rustDir = Join-Path $ProjectRoot "services\rust"
$rustEnvPath = Join-Path $rustDir ".env"
$rustTemplatePath = Join-Path $rustDir ".env.laragon.example"
Ensure-LocalEnvFile -Path $rustEnvPath -TemplatePath $rustTemplatePath
$rustEnv = [System.IO.File]::ReadAllText($rustEnvPath)
$rustEnv = Set-EnvValue -Content $rustEnv -Name "RUST_RELAY_KEY" -Value $relayKey
$rustEnv = Set-EnvValue -Content $rustEnv -Name "BAILEYS_API_KEY" -Value $baileysKey
$rustEnv = Set-EnvValue -Content $rustEnv -Name "BAILEYS_URL" -Value "http://127.0.0.1:3001"
Write-Utf8NoBom -Path $rustEnvPath -Content $rustEnv

Write-Host "Installing Laravel dependencies..." -ForegroundColor Cyan
& composer install --no-interaction
if ($LASTEXITCODE -ne 0) { throw "composer install failed." }

if ([string]::IsNullOrWhiteSpace((Read-EnvValue -Content $rootEnv -Name "APP_KEY"))) {
    & php artisan key:generate
    if ($LASTEXITCODE -ne 0) { throw "php artisan key:generate failed." }
}

Write-Host "Installing and building the Baileys service..." -ForegroundColor Cyan
Push-Location $baileysDir
try {
    & npm install --no-audit --no-fund
    if ($LASTEXITCODE -ne 0) { throw "npm install failed." }
    & npm run build
    if ($LASTEXITCODE -ne 0) { throw "npm run build failed." }
}
finally {
    Pop-Location
}

Write-Host "Checking the Rust relay..." -ForegroundColor Cyan
& cargo check --manifest-path (Join-Path $rustDir "Cargo.toml")
if ($LASTEXITCODE -ne 0) { throw "cargo check failed. On Windows, install Visual Studio 2022 Build Tools with the Desktop development with C++ workload." }

if (-not $SkipMigrations) {
    Write-Host "Running database migrations and creating the administrator..." -ForegroundColor Cyan
    & php artisan migrate --seed --force
    if ($LASTEXITCODE -ne 0) {
        throw "Migration gagal. Pastikan MySQL Laragon aktif pada port DB_PORT di .env dan database DB_DATABASE sudah dibuat."
    }
}

$email = Read-EnvValue -Content $rootEnv -Name "ADMIN_EMAIL"
Write-Host ""
Write-Host "Laragon setup selesai." -ForegroundColor Green
Write-Host "Dashboard: nilai APP_URL dari file .env"
Write-Host "Admin email: $email"
Write-Host "Admin password (simpan sekarang): $adminPassword" -ForegroundColor Yellow
Write-Host "Jalankan scripts\start-laragon-services.bat untuk memulai Baileys dan Rust."
