# ID Hospital Today Surgery

오늘의 성형 관리/노출용 PHP 프로젝트입니다.

## Local

PHP 8.2와 MariaDB/MySQL이 필요합니다.

환경변수 예시는 `.env.example`을 참고하세요.

```powershell
$env:IDH_DB_HOST="127.0.0.1"
$env:IDH_DB_PORT="3306"
$env:IDH_DB_NAME="id_today_surgery"
$env:IDH_DB_USER="root"
$env:IDH_DB_PASSWORD="your-local-password"
```

## Build

운영 배포용 파일은 `dist` 폴더에 생성합니다.

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\tools\build_dist.ps1
```

`dist`에는 minified JS/CSS와 웹 접근 차단용 `.htaccess`가 포함됩니다.

## Database

스키마는 `database/schema.sql`에 있습니다.
운영 DB 비밀번호와 서버 접속 정보는 Git에 올리지 않습니다.
