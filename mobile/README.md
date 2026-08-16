# Meta Ads Billing Android App

Flutter Android client for the private Meta Ads Billing workspace.

## Current features

- Secure login, session restoration, and logout
- Live dashboard summary with reporting date filters
- Spend, lead, CPL, payable, received, and balance totals
- Searchable and status-filtered campaign list
- Read-only campaign detail with performance and billing breakdown
- Read-only billing settings and payment history
- Pull-to-refresh and paginated campaign loading
- Overview and campaign list refresh when the app returns to the foreground
- Account identity and role display

## Local setup

The default API URL targets the host machine from an Android emulator:

```text
http://10.0.2.2:8000/api
```

Start the Laravel API from the workspace root:

```bash
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

Run the Android app:

```bash
cd mobile
flutter run
```

For a physical device, pass the host machine's LAN address:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
```

Use HTTPS for production builds. Local cleartext HTTP is enabled only in the
Android debug manifest.

## Web Master Portal

Billing adjustments happen only in the Laravel web portal, not the Android app:

```text
http://127.0.0.1:8000/login
```

After an admin saves a master billing change in the portal, pull to refresh a
campaign detail in the app or reopen the app to fetch the shared backend data.

Seeded local credentials:

```text
Email: admin@example.com
Password: password
```

## Verification

```bash
flutter analyze
flutter test
flutter build apk --debug
```
