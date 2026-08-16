# Online Deployment

## Target Shape

Deploy one Laravel application behind HTTPS. It serves both the web master
portal and the Android API from the same domain:

```text
https://billing.example.com/login
https://billing.example.com/api
```

The web portal is the only place for master billing adjustments. The Android
APK uses the `/api` URL and reads the same MySQL records.

## Server Requirements

- A domain with DNS access
- Ubuntu VPS or managed PHP host with PHP 8.2+, Composer, MySQL 8, and HTTPS
- A queue worker and cron access for Meta synchronization

## Laravel Setup

1. Point the web server document root to `backend/public`.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, and the public `APP_URL` in `backend/.env`.
3. Configure production MySQL credentials, `META_ACCESS_TOKEN`, and the other Meta settings in `backend/.env`.
4. Run `composer install --no-dev --optimize-autoloader`.
5. Run `php artisan key:generate` once for a fresh environment.
6. Run `php artisan migrate --force` and create real user accounts. Do not use the demo password in production.
7. Run `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`.
8. Run `php artisan queue:work --tries=3` under Supervisor or systemd.
9. Add one cron entry: `* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1`.

## Security Baseline

- Keep `APP_DEBUG=false` and never expose the Laravel debug screen publicly.
- Use a unique production `APP_KEY`; do not reuse local environment values.
- Enable `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, and HTTPS only.
- Use a firewall: expose only ports 80/443 and SSH restricted to trusted IPs.
- Store database backups encrypted and rotate Meta access tokens regularly.
- Create strong, unique client passwords; deactivate client logins that are no longer needed.
- Keep PHP, Laravel, Composer dependencies, and the server OS patched.

## Android Release Configuration

Build the APK with the deployed API endpoint:

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://billing.example.com/api
```

Use HTTPS before sharing the APK. A user can pull to refresh a campaign or
reopen the app after a master billing change in the web portal.
