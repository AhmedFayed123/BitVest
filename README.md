# BitVest

**A cryptocurrency portfolio and trading application built with Flutter, Laravel, and MySQL.**

BitVest brings a mobile client and a REST API together for account access, market browsing, portfolio tools, and simulated trading. Docker Compose provides a repeatable local API and database setup.

> Graduation project / portfolio project. Payment, Google sign-in, email delivery, and some market-data features depend on credentials from their respective providers. Trading and wallet features in this project are for demonstration and are not connected to a real exchange account by default.

## Project overview

| Component | Technologies | Purpose |
| --- | --- | --- |
| Mobile app (repository root) | Flutter, Dart, GetX, Dio | Cross-platform crypto portfolio and trading interface |
| API (`Crypto/`) | PHP 8.3, Laravel 11, Sanctum | Authentication and application REST endpoints |
| Database | MySQL 8 | Users, wallets, orders, transactions, P2P ads, and futures simulation data |
| Local development | Docker Compose | Starts the API and database together with persistent volumes |

## Features

- Account registration, OTP verification flows, sign-in, and profile management
- Market screens for crypto assets, favourites, search, news, and price charts
- Portfolio and wallet views, transaction history, and buy/sell flows
- P2P advertisement and trade flows
- Futures wallet and position simulation
- Arabic and English interface support, onboarding, and biometric-auth building blocks
- Token-protected API routes using Laravel Sanctum

External provider credentials may be needed to use selected integrations. No real funds should be used with this academic demo.

## Architecture

```mermaid
flowchart LR
    User[User] --> App[Flutter mobile app]
    App -->|HTTP JSON /api| API[Laravel REST API]
    API --> DB[(MySQL 8)]
    API -. optional provider credentials .-> External[Market data / email / payments]
```

## Run locally

### 1. Start the API and database

Install Docker Desktop and start it. From the project root:

```powershell
docker compose up --build
```

The API is served at `http://localhost:18080`; its health endpoint is `http://localhost:18080/up`. MySQL is exposed on port `3307` for local database tools. Laravel waits for the database and runs migrations during startup.

To stop the services, press `Ctrl+C`, then run `docker compose down`. Data is kept in named Docker volumes. To delete local database and uploaded-file data as well, run `docker compose down --volumes`.

Optional local Docker passwords are in the root `.env.example`. These defaults are for local development only.

The local Compose stack seeds a demo account on startup: `demo@bitvest.local` / `BitVestLocal2026!`. Change these values in the root `.env` before running if you prefer different local credentials.

### 2. Run the mobile app

Install Flutter SDK 3.29.2 and an Android emulator. From the repository root:

```powershell
flutter pub get
flutter run
```

The default API URL targets the Android emulator. For a physical Android device on the same Wi-Fi, use your computer's LAN IP:

```powershell
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:18080/api/
```

Replace `192.168.1.10` with your computer's address. Keep the trailing slash. You can set a different URL for another simulator or target with the same `API_BASE_URL` define.

### Handy Docker commands

```powershell
docker compose logs -f api
docker compose logs -f db
docker compose exec api php artisan migrate:status
docker compose down
```

## Project structure

```text
.
├── lib/                     # Flutter mobile application
├── Crypto/                  # Laravel API
├── docker-compose.yml       # Local API + MySQL services
├── .env.example             # Safe local configuration defaults
└── README.md
```

## CV summary

**BitVest — Cryptocurrency Portfolio & Trading App** · Flutter, Dart, Laravel, PHP, MySQL, Docker

Built a cross-platform cryptocurrency app with a Flutter client and Laravel REST API. Implemented authentication flows, market and portfolio screens, wallet and transaction features, P2P trading flows, and a futures-position simulator; containerized the API and MySQL for local development with Docker Compose.

Adjust the CV wording to match the parts you personally built and can demonstrate.
