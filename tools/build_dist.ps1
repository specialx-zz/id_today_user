$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$dist = Join-Path $root 'dist'
$assetVersion = Get-Date -Format 'yyyyMMddHHmmss'
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)

if (Test-Path -LiteralPath $dist) {
    Remove-Item -LiteralPath $dist -Recurse -Force
}

New-Item -ItemType Directory -Force -Path $dist | Out-Null

$copyDirs = @('admin', 'assets', 'config', 'uploads')
foreach ($dir in $copyDirs) {
    Copy-Item -LiteralPath (Join-Path $root $dir) -Destination (Join-Path $dist $dir) -Recurse -Force
}

foreach ($file in @('index.php', 'today.php', 'includes.php', 'landing.php')) {
    Copy-Item -LiteralPath (Join-Path $root $file) -Destination (Join-Path $dist $file) -Force
}

$jsSrc = Join-Path $root 'assets\js\today-surgery.js'
$jsMin = Join-Path $dist 'assets\js\today-surgery.min.js'
npx terser $jsSrc --compress --mangle --output $jsMin | Out-Null

$cssSrc = Join-Path $root 'assets\css\today-surgery.css'
$cssMin = Join-Path $dist 'assets\css\today-surgery.min.css'
$css = Get-Content -Raw -LiteralPath $cssSrc
$css = [regex]::Replace($css, '/\*[\s\S]*?\*/', '')
$css = [regex]::Replace($css, '\s+', ' ')
$css = [regex]::Replace($css, '\s*([{}:;,>])\s*', '$1')
$css = [regex]::Replace($css, ';}', '}')
$css.Trim() | Set-Content -LiteralPath $cssMin -Encoding UTF8 -NoNewline

Remove-Item -LiteralPath (Join-Path $dist 'assets\js\today-surgery.js') -Force
Remove-Item -LiteralPath (Join-Path $dist 'assets\css\today-surgery.css') -Force

$phpFiles = Get-ChildItem -LiteralPath $dist -Recurse -File | Where-Object { $_.Extension -ieq '.php' }
foreach ($file in $phpFiles) {
    $content = Get-Content -Raw -LiteralPath $file.FullName -Encoding UTF8
    $content = $content -replace '/assets/css/today-surgery\.css\?v=[0-9a-z]+', "/assets/css/today-surgery.min.css?v=$assetVersion"
    $content = $content -replace '/assets/js/today-surgery\.js\?v=[0-9a-z]+', "/assets/js/today-surgery.min.js?v=$assetVersion"
    [System.IO.File]::WriteAllText($file.FullName, $content, $utf8NoBom)
}

$distDbConfig = @'
<?php
declare(strict_types=1);

return [
    'host' => getenv('IDH_DB_HOST') ?: getenv('DB_HOST') ?: 'mariadb',
    'port' => (int) (getenv('IDH_DB_PORT') ?: getenv('DB_PORT') ?: 3306),
    'database' => getenv('IDH_DB_NAME') ?: getenv('DB_NAME') ?: 'id_today_surgery',
    'username' => getenv('IDH_DB_USER') ?: getenv('DB_USER') ?: 'id_today_user',
    'password' => getenv('IDH_DB_PASSWORD') ?: getenv('DB_PASSWORD') ?: 'CHANGE_ME',
    'charset' => getenv('IDH_DB_CHARSET') ?: 'utf8mb4',
];
'@
[System.IO.File]::WriteAllText((Join-Path $dist 'config\database.php'), $distDbConfig, $utf8NoBom)

$rootHtaccess = @'
Options -Indexes

<FilesMatch "\.(sql|json|bak|map|log|env|ini|ps1|sh)$">
    Require all denied
</FilesMatch>

<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(tools|database|data|tmp-upload-test)(/|$) - [F,L]
</IfModule>
'@
Set-Content -LiteralPath (Join-Path $dist '.htaccess') -Value $rootHtaccess -Encoding ASCII -NoNewline

$configHtaccess = @'
Require all denied
'@
Set-Content -LiteralPath (Join-Path $dist 'config\.htaccess') -Value $configHtaccess -Encoding ASCII -NoNewline

$uploadsHtaccess = @'
Options -Indexes

<FilesMatch "\.(php|php[0-9]?|phtml|phar|cgi|pl|py|sh)$">
    Require all denied
</FilesMatch>
'@
Set-Content -LiteralPath (Join-Path $dist 'uploads\.htaccess') -Value $uploadsHtaccess -Encoding ASCII -NoNewline

$blockedExtensions = [System.Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
foreach ($ext in @('.map', '.sql', '.bak', '.ps1', '.sh', '.env', '.log')) {
    [void] $blockedExtensions.Add($ext)
}
Get-ChildItem -LiteralPath $dist -Recurse -File | Where-Object {
    $blockedExtensions.Contains($_.Extension)
} | ForEach-Object {
    Remove-Item -LiteralPath $_.FullName -Force
}

Write-Output "dist=$dist"
Write-Output "asset_version=$assetVersion"
