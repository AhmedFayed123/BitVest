# BitVest Mobile

Flutter mobile client for BitVest, a cryptocurrency portfolio and trading graduation project. The app communicates with the Laravel API using JSON over HTTP.

- API and Docker setup: [Ahmed-dagger/Crypto](https://github.com/Ahmed-dagger/Crypto)

## Highlights

- Feature-oriented Flutter app structure
- Market, favourites, portfolio, wallet, and transaction screens
- Sign-in, registration, profile, OTP, and Google sign-in integration points
- P2P and simulated futures flows
- Arabic and English localization
- Dio-based API client and local preference/storage services

Some integrations require provider credentials and a running API. This academic project is not configured for real-money trading by default.

## Run

Install Flutter SDK 3.29.2 and an Android emulator. First, clone the API repository and start its Docker stack:

```powershell
git clone https://github.com/Ahmed-dagger/Crypto.git
cd Crypto
docker compose up --build
```

In a separate terminal, from this Flutter project directory run:

```powershell
flutter pub get
flutter run
```

The default API URL is for an Android emulator. For a physical Android device, point the app at your computer's local network IP:

```powershell
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:18080/api/
```

Replace the sample IP and keep the trailing slash. See the API repository's README for Docker commands and setup details.

## Build

```powershell
flutter build apk --release
```

To build against a different backend, pass the same `--dart-define=API_BASE_URL=...` option to the build command.
