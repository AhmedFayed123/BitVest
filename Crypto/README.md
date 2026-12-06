# BitVest

BitVest is a cryptocurrency portfolio and simulated trading graduation project. It has a Flutter mobile client and a Laravel REST API backed by MySQL.

- Mobile app: [AhmedFayed123/BitVest](https://github.com/AhmedFayed123/BitVest)
- API and local Docker stack: this repository

## Stack

- Flutter and Dart mobile client
- PHP 8.3, Laravel 11, and Laravel Sanctum API
- MySQL 8 database
- Docker Compose local development environment

## Run the API and database

Install Docker Desktop, start it, then run from this repository:

```powershell
docker compose up --build
```

The API is available at `http://localhost:18080`; the Laravel health endpoint is `http://localhost:18080/up`. MySQL is exposed at `localhost:3307`. Compose waits for a healthy database, then the API container applies migrations and starts Laravel.

On first run, the local setup creates a demo user: `demo@bitvest.local` / `BitVestLocal2026!`. These credentials are for local demonstration only. Set `BITVEST_DEMO_EMAIL`, `BITVEST_DEMO_PASSWORD`, `DB_PASSWORD`, or `DB_ROOT_PASSWORD` in a local `.env` file to override the defaults. Do not commit real credentials.

Useful commands:

```powershell
docker compose logs -f api
docker compose exec api php artisan route:list --path=api
docker compose exec api php artisan migrate:status
docker compose down
```

Named volumes preserve MySQL and Laravel storage data. Use `docker compose down --volumes` only when you also want to delete that local data.

## Run the mobile app

Clone the mobile repository separately, install Flutter 3.29.2 and an Android emulator, then from the Flutter project directory run:

```powershell
flutter pub get
flutter run
```

The Android emulator default points to the API at `http://10.0.2.2:18080/api/`. For a physical device on the same Wi-Fi, pass the computer's LAN address:

```powershell
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:18080/api/
```

Replace the example address with the computer's LAN IP. Provider-backed payment, Google sign-in, email, and market data features need their own credentials and may not be enabled in a fresh local setup. Trading and wallet flows are demonstration features, not a connection to a real exchange.
