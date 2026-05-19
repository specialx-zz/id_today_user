Write-Host "Opening SSH tunnel for id_today_surgery MariaDB..."
Write-Host "Keep this window open while using your DB client."
Write-Host ""
Write-Host "DB client settings:"
Write-Host "  Host: 127.0.0.1"
Write-Host "  Port: 3307"
Write-Host "  Database: id_today_surgery"
Write-Host "  User: id_today_user"
Write-Host ""

if (-not $env:IDH_SSH_HOST) {
    Write-Host "Set IDH_SSH_HOST first. Example: `$env:IDH_SSH_HOST='example.com'"
    exit 1
}

$sshPort = if ($env:IDH_SSH_PORT) { $env:IDH_SSH_PORT } else { '22' }
$sshUser = if ($env:IDH_SSH_USER) { $env:IDH_SSH_USER } else { 'deploy' }
$dbHost = if ($env:IDH_TUNNEL_DB_HOST) { $env:IDH_TUNNEL_DB_HOST } else { 'etfolio-mariadb' }

ssh -N -L 3307:${dbHost}:3306 -p $sshPort "${sshUser}@${env:IDH_SSH_HOST}"
