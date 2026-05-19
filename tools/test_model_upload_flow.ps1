$ErrorActionPreference = 'Stop'

$root = 'D:\xampp\htdocs'
$tmp = Join-Path $root 'tmp-upload-test'
New-Item -ItemType Directory -Force -Path $tmp | Out-Null

Add-Type -AssemblyName System.Drawing

function New-TestJpg($path, $w, $h, $colorName) {
    $bmp = New-Object System.Drawing.Bitmap($w, $h)
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.Clear([System.Drawing.Color]::FromName($colorName))
    $font = New-Object System.Drawing.Font('Arial', 30)
    $g.DrawString((Split-Path $path -Leaf), $font, [System.Drawing.Brushes]::White, 20, 20)
    $bmp.Save($path, [System.Drawing.Imaging.ImageFormat]::Jpeg)
    $g.Dispose()
    $bmp.Dispose()
    $font.Dispose()
}

function DbScalar($sql) {
    $mysql = Get-DbSettings
    $env:MYSQL_PWD = $mysql.Password
    (& 'D:\xampp\mysql\bin\mysql.exe' -h $mysql.Host -P $mysql.Port -u $mysql.User $mysql.Database -N -B -e $sql).Trim()
}

function DbRows($sql) {
    $mysql = Get-DbSettings
    $env:MYSQL_PWD = $mysql.Password
    & 'D:\xampp\mysql\bin\mysql.exe' -h $mysql.Host -P $mysql.Port -u $mysql.User $mysql.Database -N -B -e $sql
}

function Get-DbSettings {
    [PSCustomObject]@{
        Host = if ($env:IDH_DB_HOST) { $env:IDH_DB_HOST } else { '127.0.0.1' }
        Port = if ($env:IDH_DB_PORT) { $env:IDH_DB_PORT } else { '3306' }
        Database = if ($env:IDH_DB_NAME) { $env:IDH_DB_NAME } else { 'id_today_surgery' }
        User = if ($env:IDH_DB_USER) { $env:IDH_DB_USER } else { 'root' }
        Password = if ($env:IDH_DB_PASSWORD) { $env:IDH_DB_PASSWORD } else { '' }
    }
}

function PostCurl($argsList) {
    $out = & curl.exe -sS -o NUL -w '%{http_code} %{redirect_url}' @argsList
    if ($LASTEXITCODE -ne 0) {
        throw "curl failed: $out"
    }
    return $out
}

$profile1 = Join-Path $tmp 'same-source.jpg'
$profile2 = Join-Path $tmp 'same-source-replace.jpg'
$gallery1 = Join-Path $tmp 'gallery-source.jpg'
$gallery2 = Join-Path $tmp 'gallery-source-replace.jpg'
New-TestJpg $profile1 120 120 'Teal'
New-TestJpg $profile2 120 120 'Purple'
New-TestJpg $gallery1 900 1200 'SteelBlue'
New-TestJpg $gallery2 900 1200 'Crimson'

$beforeModels = DbScalar "SELECT COUNT(*) FROM today_models"
$beforeFiles = DbScalar "SELECT COUNT(*) FROM today_files"
$beforeUploadFiles = (Get-ChildItem -Recurse -File (Join-Path $root 'uploads')).Count
$slug = 'codex-folder-test-' + (Get-Date -Format 'yyyyMMddHHmmss')

$createArgs = @(
    '-X', 'POST', 'http://127.0.0.1:8088/admin/save.php',
    '-F', 'id=0',
    '-F', 'name=FolderTest',
    '-F', "slug=$slug",
    '-F', 'status=open',
    '-F', 'gallery_effect=fade',
    '-F', 'contract_start=2026-05-19',
    '-F', 'contract_end=2029-05-19',
    '-F', "profile_image=@$profile1;filename=same-source.jpg",
    '-F', "image_file_0=@$gallery1;filename=same-source.jpg",
    '-F', "image_file_1=@$gallery1;filename=same-source.jpg",
    '-F', "image_file_2=@$gallery1;filename=same-source.jpg",
    '-F', "image_file_3=@$gallery1;filename=same-source.jpg",
    '-F', "image_file_4=@$gallery1;filename=same-source.jpg"
)

Write-Output ('CREATE_HTTP ' + (PostCurl $createArgs))
$id = DbScalar "SELECT id FROM today_models WHERE slug='$slug'"
if (-not $id) {
    throw 'created model not found'
}

$createdPaths = @(DbRows "SELECT profile_image FROM today_models WHERE id=$id UNION ALL SELECT path FROM today_model_images WHERE model_id=$id ORDER BY 1")
$createdInFolder = @($createdPaths | Where-Object { $_ -like "uploads/models/$id/*" }).Count
$uniqueNames = @($createdPaths | ForEach-Object { Split-Path $_ -Leaf } | Sort-Object -Unique).Count
$sortOrders = DbScalar "SELECT GROUP_CONCAT(sort_order ORDER BY sort_order) FROM today_models"
Write-Output "CREATED id=$id paths=$($createdPaths.Count) inModelFolder=$createdInFolder uniqueNames=$uniqueNames sortOrders=$sortOrders"

$oldProfile = DbScalar "SELECT profile_image FROM today_models WHERE id=$id"
$oldFirst = DbScalar "SELECT path FROM today_model_images WHERE model_id=$id AND sort_order=1"
$imagePaths = @(DbRows "SELECT path FROM today_model_images WHERE model_id=$id ORDER BY sort_order")

$editArgs = @(
    '-X', 'POST', 'http://127.0.0.1:8088/admin/save.php',
    '-F', "id=$id",
    '-F', 'name=FolderTestEdited',
    '-F', "slug=$slug",
    '-F', 'status=hidden',
    '-F', 'gallery_effect=cube',
    '-F', 'contract_start=2026-05-19',
    '-F', 'contract_end=2029-05-19',
    '-F', "current_profile=$oldProfile",
    '-F', "profile_image=@$profile2;filename=same-source.jpg",
    '-F', "image_file_0=@$gallery2;filename=same-source.jpg"
)
foreach ($p in $imagePaths) {
    $editArgs += @('-F', "image_path[]=$p")
}

Write-Output ('EDIT_HTTP ' + (PostCurl $editArgs))
$newProfile = DbScalar "SELECT profile_image FROM today_models WHERE id=$id"
$newFirst = DbScalar "SELECT path FROM today_model_images WHERE model_id=$id AND sort_order=1"
$oldProfileDeleted = -not (Test-Path (Join-Path $root ($oldProfile -replace '/', '\')))
$oldFirstDeleted = -not (Test-Path (Join-Path $root ($oldFirst -replace '/', '\')))
Write-Output "EDIT newProfile=$newProfile newFirst=$newFirst oldProfileDeleted=$oldProfileDeleted oldFirstDeleted=$oldFirstDeleted"

$pathsBeforeDelete = @(DbRows "SELECT profile_image FROM today_models WHERE id=$id UNION ALL SELECT path FROM today_model_images WHERE model_id=$id ORDER BY 1")
Write-Output ('DELETE_HTTP ' + (PostCurl @('-X', 'POST', 'http://127.0.0.1:8088/admin/action.php', '-F', 'action=delete', '-F', "id=$id")))
$remainingModel = DbScalar "SELECT COUNT(*) FROM today_models WHERE id=$id"
$remainingRows = DbScalar "SELECT COUNT(*) FROM today_files WHERE path IN ('$($pathsBeforeDelete -join "','")')"
$remainingDisk = @($pathsBeforeDelete | Where-Object { Test-Path (Join-Path $root ($_ -replace '/', '\')) }).Count
$afterModels = DbScalar "SELECT COUNT(*) FROM today_models"
$afterFiles = DbScalar "SELECT COUNT(*) FROM today_files"
$afterUploadFiles = (Get-ChildItem -Recurse -File (Join-Path $root 'uploads')).Count
$afterSort = DbScalar "SELECT GROUP_CONCAT(sort_order ORDER BY sort_order) FROM today_models"
Write-Output "DELETE remainingModel=$remainingModel remainingRows=$remainingRows remainingDisk=$remainingDisk"
Write-Output "COUNTS before=$beforeModels/$beforeFiles/$beforeUploadFiles after=$afterModels/$afterFiles/$afterUploadFiles sortOrders=$afterSort"
