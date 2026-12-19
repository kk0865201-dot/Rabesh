<div align="center">

# Rabesh · رابش

**A marketplace for used car parts in Libya. Find parts that fit your car, ask the seller, and pay cash on delivery.**

سوق قطع غيار السيارات المستعملة في ليبيا: ابحث عن القطعة المناسبة لسيارتك، واسأل التاجر، وادفع عند الاستلام.

[![Backend CI](https://github.com/kk0865201-dot/Rabesh/actions/workflows/backend.yml/badge.svg)](https://github.com/kk0865201-dot/Rabesh/actions/workflows/backend.yml)
[![Mobile CI](https://github.com/kk0865201-dot/Rabesh/actions/workflows/mobile.yml/badge.svg)](https://github.com/kk0865201-dot/Rabesh/actions/workflows/mobile.yml)
![Flutter](https://img.shields.io/badge/Flutter-stable-02569B?logo=flutter&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Languages](https://img.shields.io/badge/UI-Arabic%20%7C%20English-F5A524)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

</div>

---

> **Project status:** in development. This is a Software Engineering capstone project, built in six phases. **The whole system runs locally on one Windows laptop**: backend, database, web panels and the Android emulator.
>
> | Phase | Scope | Status |
> |---|---|---|
> | 1 | Foundation and README | ✅ Done (`v0.1`) |
> | 2 | Database and backend API | ✅ Done (`v0.2`) |
> | 3 | Web dashboards and local run setup | ✅ Done (`v0.3`) |
> | 4 | Mobile app | ⚪ Planned |
> | 5 | Firebase and end-to-end integration | ⚪ Planned |
> | 6 | Testing, final release and handover | ⚪ Planned |

## Table of contents

1. [Overview](#overview)
2. [Features by role](#features-by-role)
3. [Screenshots](#screenshots)
4. [Architecture](#architecture)
5. [Tech stack](#tech-stack)
6. [Repository structure](#repository-structure)
7. [Prerequisites (Windows)](#prerequisites-windows)
8. [Getting started](#getting-started)
9. [Running everything on the laptop](#running-everything-on-the-laptop)
10. [Environment variables](#environment-variables)
11. [Demo accounts](#demo-accounts)
12. [Running the tests](#running-the-tests)
13. [Backups](#backups)
14. [API reference](#api-reference)
15. [Troubleshooting and FAQ](#troubleshooting-and-faq)
16. [Roadmap and out of scope](#roadmap-and-out-of-scope)
17. [Contributing](#contributing)
18. [License](#license)
19. [Acknowledgements](#acknowledgements)

---

## Overview

In Libya, used spare parts are traded in a market known locally as *Rabesh*. It runs through scattered scrap yards and informal social-media groups. There is no shared inventory and no way to check whether a part fits, so buyers travel from yard to yard without knowing whether a part exists or will fit their car.

**Rabesh** puts this trade online as a third-party marketplace: it lists, matches and coordinates, but owns no stock.

- **Smart vehicle matching.** The customer picks the make, model, year, engine, trim and fuel type of their car, then the part type. They see only parts recorded as compatible with that exact vehicle.
- **Expert consultation.** The customer can chat live with the merchant about a part's condition and fit before buying.
- **Managed delivery.** Orders are paid **cash on delivery**. Registered drivers collect the part, deliver it and record the cash.

The system has **two front-ends for four roles**, served by **one backend and one database**:

| Front-end | Used by |
|---|---|
| **Rabesh mobile app** (Flutter, Android) | Customer, Delivery Driver. One app that opens the customer or the driver screens depending on who logs in |
| **Rabesh web control panel** (Laravel Blade) | Merchant, Administrator |

Both front-ends are in **Arabic (default, right to left) and English (left to right)**, and the user can switch at any time.

## Features by role

The use-case numbers (UC-xx) follow the project's Software Requirements Specification.

<details open>
<summary><b>👤 Customer (mobile app)</b></summary>

- Register, log in, manage the profile, recover the password with a one-time code (UC-01, UC-02)
- **Search parts by vehicle specifications** using linked lists, so only combinations that exist can be chosen. **My Garage** remembers the car. (UC-04)
- Browse the catalogue by keyword or category, with filters for city, price, condition and make; view the part details; save favourites (UC-05)
- Ask the merchant in a **live consultation chat**, with photos (UC-03)
- Cart (one order per merchant), cash-on-delivery checkout, and a **status timeline** with push notifications at every change (UC-06)
- Rate the merchant after delivery (UC-07)

</details>

<details>
<summary><b>🚚 Delivery Driver (mobile app)</b></summary>

- See assigned deliveries with the pickup store, the address, the customer's phone and the **cash due** (UC-08)
- Confirm collection, open the route in Google Maps, record the delivery and the cash collected
- Record a failed attempt or a refusal (the order is returned), with a reason

</details>

<details>
<summary><b>🏪 Merchant (web panel)</b></summary>

- Register a store (the account waits for verification by the Administrator) (UC-01)
- Manage listings: details, condition grade, price, stock, **1 to 8 photos**, and the **compatible vehicles** (UC-09)
- Accept or reject incoming orders and mark them prepared (UC-10)
- Consultation inbox with live messages (UC-03)
- Dashboard with key figures and a chart of the last 7 days

</details>

<details>
<summary><b>🛡️ Administrator (web panel)</b></summary>

- Verify merchants; suspend or reinstate accounts and listings; hide reviews that break the content policy (UC-12)
- Assign prepared orders to drivers by city and workload, and see flagged deliveries (UC-11)
- Maintain the part categories and the **vehicle reference data** (UC-12)
- Full **audit log** of administrative actions and order status changes

</details>

## Screenshots

> Screenshots will be added in Phase 6.

| Screen | Arabic | English |
|---|---|---|
| Vehicle search | `docs/screenshots/vehicle-search-ar.png` | `docs/screenshots/vehicle-search-en.png` |
| Part details with the fitment badge | `docs/screenshots/part-details-ar.png` | `docs/screenshots/part-details-en.png` |
| Order timeline | `docs/screenshots/order-timeline-ar.png` | `docs/screenshots/order-timeline-en.png` |
| Driver: delivery details | `docs/screenshots/driver-delivery-ar.png` | `docs/screenshots/driver-delivery-en.png` |
| Merchant: listing form | `docs/screenshots/merchant-listing-ar.png` | `docs/screenshots/merchant-listing-en.png` |
| Admin: deliveries | `docs/screenshots/admin-deliveries-ar.png` | `docs/screenshots/admin-deliveries-en.png` |

**Demo:** `docs/screenshots/demo.gif`

## Architecture

Everything runs on **one Windows laptop**. Only push notifications (Firebase) and Google Maps need the internet.

```mermaid
flowchart LR
  subgraph Laptop["Development laptop, Windows 11"]
    EDGE["Microsoft Edge<br/>merchant and admin panels"]
    EMU["Android emulator<br/>Rabesh app"]
    LARAVEL["Laravel 12, PHP 8.4<br/>REST API and Blade panels<br/>port 8000"]
    REVERB["Laravel Reverb<br/>WebSocket, port 8080"]
    DB[("MySQL 8.4<br/>port 3306")]
    FILES["storage/app/public<br/>part and chat photos"]
    EDGE -- "HTTP and WS, localhost" --> LARAVEL
    EDGE -- "WS" --> REVERB
    EMU -- "HTTP, 10.0.2.2" --> LARAVEL
    EMU -- "WS, 10.0.2.2" --> REVERB
    LARAVEL --> DB
    LARAVEL --> FILES
    LARAVEL -- "broadcast" --> REVERB
  end
  PHONE["Real phone, optional<br/>same Wi-Fi"]
  FCM["Firebase Cloud Messaging"]
  MAPS["Google Maps"]
  PHONE -. "HTTP and WS, laptop IP" .-> LARAVEL
  LARAVEL -- "HTTPS, internet" --> FCM
  FCM -- "push" --> EMU
  EMU -- "directions link" --> MAPS
```

**How the panel and the app share data:** there is one Laravel backend and one MySQL database. Every action, whether a merchant accepting an order in the panel or a driver confirming a delivery in the app, goes through the same service layer into the same database. Everyone therefore sees the same state, and the server enforces every rule (roles, ownership, order status changes, stock).

**One app, two roles:** after login, the app opens the section for the account's role.

```mermaid
flowchart TD
  S["Splash"] --> T{"Saved session?"}
  T -- "no" --> L["Login or Register"]
  T -- "yes" --> R{"Role"}
  L --> R
  R -- "customer" --> C["Customer section<br/>Home, Search, Cart, Orders, Profile"]
  R -- "driver" --> D["Driver section<br/>Assigned deliveries, Profile"]
  R -- "merchant or admin" --> W["Message: use the web panel"]
```

The server checks the role on every request, and the app's router also blocks one role from opening the other role's screens.

The design diagrams from Milestone 3 (class diagram, ERD, sequence, activity, component and deployment diagrams) are in [`docs/diagrams/`](docs/diagrams/).

## Tech stack

| Layer | Technology |
|---|---|
| Mobile app | Flutter (Dart), Provider, go_router, Dio, flutter_secure_storage, `intl` and `flutter_localizations` |
| Backend and REST API | Laravel 12 on PHP 8.4 (from Laravel Herd), Laravel Sanctum (token authentication), service layer |
| Web control panel | Laravel Blade, Tailwind CSS, Alpine.js, Chart.js |
| Real-time chat | Laravel Reverb (WebSocket), Laravel Echo on the panel, `dart_pusher_channels` in the app |
| Database | MySQL 8.4 LTS, on the laptop |
| Photo storage | Laravel `public` disk (`backend/storage/app/public`) |
| Push notifications | Firebase Cloud Messaging (HTTP v1) |
| Maps | Google Maps directions link (no API key) |
| API documentation | Scribe and a Postman collection |
| CI | GitHub Actions (runs the tests on GitHub) |

## Repository structure

```
Rabesh/
├── backend/               ← Laravel 12: REST API, merchant and admin panels, Reverb
├── mobile/rabesh_app/     ← one Flutter app for customers and drivers
│   ├── env/               ← emulator.example.json, phone.example.json
│   └── lib/               ← core/, l10n/ (app_ar.arb, app_en.arb), shells/, features/
├── scripts/
│   ├── start-dev.ps1      ← starts MySQL check, Laravel, Reverb and the emulator
│   └── backup-db.ps1      ← dumps the database into backups/
├── docs/
│   ├── milestones/        ← Milestone 1, 2 and 3 documents
│   ├── diagrams/          ← UML and ERD images
│   ├── api/               ← Postman collection
│   ├── testing/           ← test cases, test report, end-to-end script
│   ├── guides/            ← merchant onboarding (Arabic), admin guide
│   ├── screenshots/
│   └── design-system.md
├── database/              ← ERD and data dictionary
├── .github/workflows/     ← backend.yml, mobile.yml
├── LICENSE
└── README.md
```

## Prerequisites (Windows)

| Tool | Version | Used for | Get it |
|---|---|---|---|
| **Laravel Herd** | latest | PHP 8.4 and Composer 2 (with every PHP extension the project needs) | [herd.laravel.com](https://herd.laravel.com/windows) |
| **MySQL Community Server** | **8.4 LTS** | Database | [dev.mysql.com/downloads/mysql](https://dev.mysql.com/downloads/mysql/). During setup choose *Development Computer*, port 3306, Windows service, startup type *Manual*. |
| **Node.js** | 22 or later (24 LTS recommended) | Building the panel's CSS and JavaScript | [nodejs.org](https://nodejs.org/) |
| **Flutter** | latest stable | Mobile app | [docs.flutter.dev](https://docs.flutter.dev/get-started/install/windows/mobile) |
| **Android Studio** | latest | Android SDK and emulator. Create an emulator with a **Google APIs** system image (FCM push notifications need its Google services). Android 13 on a small screen is light: see [Troubleshooting](#troubleshooting-and-faq). | [developer.android.com/studio](https://developer.android.com/studio) |
| **Git** | 2.40 or later | Version control | [git-scm.com](https://git-scm.com/) |
| **Firebase CLI** and **FlutterFire CLI** | latest | Connecting the app to Firebase | `npm install -g firebase-tools`, then `dart pub global activate flutterfire_cli` |
| HeidiSQL *(optional)* | latest | Viewing the database | [heidisql.com](https://www.heidisql.com/) |
| VS Code *(recommended)* | latest | Editor. Extensions: Flutter, Dart, Laravel, PHP Intelephense, Tailwind CSS IntelliSense | [code.visualstudio.com](https://code.visualstudio.com/) |

Then run:

```powershell
flutter doctor --android-licenses
flutter doctor
```

The Android items must show ✓. Warnings about **Chrome** and **Visual Studio** can be ignored, because they are only needed for Flutter's web and Windows desktop targets.

**Hardware:** 16 GB of RAM is enough if heavy apps (games, other Android emulators such as BlueStacks) are closed while the Android emulator runs.

## Getting started

### 1. Clone the project

```powershell
git clone https://github.com/kk0865201-dot/Rabesh.git
cd Rabesh
```

### 2. Database

Start MySQL (an administrator PowerShell: `net start MySQL84`, or *Services → MySQL84 → Start*). Then, in the MySQL client or HeidiSQL:

```sql
CREATE DATABASE rabesh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'rabesh'@'localhost' IDENTIFIED BY '<choose-a-password>';
GRANT ALL PRIVILEGES ON rabesh.* TO 'rabesh'@'localhost';
CREATE DATABASE rabesh_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON rabesh_test.* TO 'rabesh'@'localhost';
```

### 3. Backend (Laravel)

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Edit `backend\.env`: set `DB_PASSWORD` (the password chosen above) and `DEMO_PASSWORD` (see [Environment variables](#environment-variables)). Then:

```powershell
php artisan storage:link
npm install
npm run build
php artisan migrate --seed
```

### 4. Firebase (push notifications)

1. In the [Firebase console](https://console.firebase.google.com/), create a project (for example `rabesh`).
2. In `mobile\rabesh_app`, run:
   ```powershell
   firebase login
   flutterfire configure --project=<your-firebase-project-id> --platforms=android --android-package-name=ly.rabesh.app
   ```
   This generates `lib/firebase_options.dart` and `android/app/google-services.json`.
3. For the backend, open *Project settings → Service accounts → Generate new private key*. Save the file **outside the repository**, for example `C:\Users\<you>\.rabesh\firebase-service-account.json`, and set `FIREBASE_CREDENTIALS` in `backend\.env` to that path. **Never commit this file.**

### 5. Mobile app (Flutter)

```powershell
cd mobile\rabesh_app
flutter pub get
Copy-Item env\emulator.example.json env\emulator.json
```

Put the value of `REVERB_APP_KEY` from `backend\.env` into `WS_KEY` in `env\emulator.json`:

```json
{
  "API_URL": "http://10.0.2.2:8000",
  "WS_HOST": "10.0.2.2",
  "WS_PORT": "8080",
  "WS_SCHEME": "ws",
  "WS_KEY": "<REVERB_APP_KEY from backend/.env>"
}
```

The Android emulator reaches the laptop at `10.0.2.2`.

## Running everything on the laptop

**One command** (from the repository root):

```powershell
.\scripts\start-dev.ps1
```

The script checks that MySQL is running (and offers to start it), opens a window for Laravel on port 8000 and opens <http://localhost:8000/health>. Add `-Emulator` to start the Android emulator too. A second window for Reverb (live chat, port 8080) is added in Phase 5.

Build the panel once before the first start (`npm install; npm run build` in `backend`), and again after changing its CSS or JavaScript.

**Photo uploads:** PHP allows only 2 MB per file by default. The script raises the limit to 6 MB with `backend\php\rabesh.ini`; if you start the server by hand, set the same first, as in the table below.

**Or start each part by hand:**

| Part | Command (in its own terminal) | Address |
|---|---|---|
| MySQL | `net start MySQL84` (administrator) | `localhost:3306` |
| Laravel: API and panels | `cd backend; $env:PHP_INI_SCAN_DIR = ";$PWD\php"; php artisan serve --no-reload --host=0.0.0.0 --port=8000` | <http://localhost:8000> |
| Reverb: live chat | `cd backend; php artisan reverb:start --host=0.0.0.0 --port=8080` | `ws://localhost:8080` |
| Vite (only while editing the panel's CSS or JavaScript) | `cd backend; npm run dev` | `localhost:5173` |
| Android emulator | `flutter emulators --launch <emulator-name>` | – |
| Rabesh app | `cd mobile\rabesh_app; flutter run --dart-define-from-file=env/emulator.json` | – |

Open the **merchant panel** at <http://localhost:8000/merchant> and the **admin panel** at <http://localhost:8000/admin>. To be logged in as the merchant and the admin at the same time, use a normal Edge window for one and an **InPrivate** window for the other.

> Laravel's `composer run dev` command doesn't work on Windows, because it needs the `pcntl` PHP extension, which Windows doesn't have. Use the script or the separate commands above.

### Using a real phone instead of the emulator

1. Connect the phone and the laptop to the **same Wi-Fi network**, and find the laptop's IP address with `ipconfig` (*IPv4 Address*, for example `192.168.1.20`).
2. Copy `env\phone.example.json` to `env\phone.json` and put that address in `API_URL` and `WS_HOST`.
3. Allow the two ports through Windows Firewall. Run this once in an **administrator** PowerShell:
   ```powershell
   New-NetFirewallRule -DisplayName "Rabesh dev (8000, 8080)" -Direction Inbound -Protocol TCP -LocalPort 8000,8080 -Profile Private -Action Allow
   ```
4. Run `flutter run --dart-define-from-file=env/phone.json`.

## Environment variables

**Backend (`backend\.env`).** The full list, with comments, is in `backend/.env.example`.

| Variable | Value on the laptop | Purpose |
|---|---|---|
| `APP_KEY` | generated by `key:generate` | Encryption key |
| `APP_URL` | `http://localhost:8000` | Base URL. Photo links are built from each request's own address, so they work from the emulator too. |
| `APP_DEBUG` | `true` while developing, `false` for the demo | Error details |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `ar` / `en` | Default and fallback language |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT` | `mysql`, `127.0.0.1`, `3306` | MySQL connection |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `rabesh`, `rabesh`, *(your password)* | MySQL database and user |
| `FILESYSTEM_DISK` | `public` | Photos are saved in `storage/app/public` |
| `SESSION_DRIVER` / `CACHE_STORE` / `QUEUE_CONNECTION` | `file` / `file` / `sync` | No extra tables or worker process needed |
| `BROADCAST_CONNECTION` | `reverb` | Live chat and panel notifications |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` | random strings (set by `install:broadcasting`) | Reverb credentials |
| `REVERB_SERVER_HOST` / `REVERB_SERVER_PORT` | `0.0.0.0` / `8080` | Where Reverb listens |
| `REVERB_HOST` / `REVERB_PORT` / `REVERB_SCHEME` | `localhost` / `8080` / `http` | Where the panel connects |
| `VITE_REVERB_*` | copies of the values above | Built into the panel's JavaScript (run `npm run build` after changing them) |
| `FIREBASE_CREDENTIALS` | path to the service-account JSON, outside the repository | Sending push notifications |
| `SMS_DRIVER` | `log` | One-time codes are written to `storage/logs/laravel.log` |
| `TOKEN_IDLE_MINUTES` | `60` | A session token expires after this long without use |
| `DEMO_PASSWORD` | *(choose one)* | Password given to all seeded demo accounts |

**Mobile app (`mobile\rabesh_app\env\*.json`).** Only the `*.example.json` files are committed.

| Key | Emulator | Real phone |
|---|---|---|
| `API_URL` | `http://10.0.2.2:8000` | `http://<laptop-IP>:8000` |
| `WS_HOST` | `10.0.2.2` | `<laptop-IP>` |
| `WS_PORT` / `WS_SCHEME` | `8080` / `ws` | `8080` / `ws` |
| `WS_KEY` | `REVERB_APP_KEY` | `REVERB_APP_KEY` |

## Demo accounts

`php artisan migrate --seed` creates these accounts. All of them use the password you set in `DEMO_PASSWORD`.

| Role | Phone | Status | Where to log in |
|---|---|---|---|
| Customer | `0910000001` | Active | Mobile app |
| Delivery Driver | `0910000002` | Active | Mobile app |
| Merchant | `0910000003` | Active (verified) | Web panel |
| Merchant | `0910000004` | Pending verification | Web panel (shows how the pending state works) |
| Administrator | `0910000005` | Active | Web panel |
| Merchant (second store) | `0910000006` | Active (verified) | Web panel; lets one cart hold parts from two stores |

The seeders also load 15 part categories, 153 vehicle variants (`backend/database/seeders/data/vehicles.csv`) and 32 sample parts with placeholder photos. The vehicle list and the delivery fees in `backend/config/rabesh.php` are sample values for development.

## Running the tests

```powershell
# Backend: feature tests (uses the rabesh_test database)
cd backend
php artisan test

# Mobile: static analysis and widget tests
cd mobile\rabesh_app
flutter analyze
flutter test
```

GitHub Actions runs both suites on every pull request. The manual test cases (TC-01 to TC-12, one per use case, in both languages) and their results are in [`docs/testing/`](docs/testing/).

## Backups

```powershell
.\scripts\backup-db.ps1
```

This saves `backups\rabesh-YYYYMMDD-HHmm.sql`, using the database settings in `backend\.env`, and keeps the last 30 files. The script's header shows how to run it every day with Task Scheduler. The `backups\` folder is not committed. To restore a backup into an empty database:

```powershell
cmd /c "mysql -u rabesh -p rabesh < backups\rabesh-20270128-1800.sql"
```

Photos are not in the database. Back up `backend\storage\app\public` together with the `.sql` file.

## API reference

- **Interactive documentation:** run `php artisan scribe:generate` once in `backend`, then open <http://localhost:8000/docs>.
- **Postman collection:** [`docs/api/rabesh.postman_collection.json`](docs/api/rabesh.postman_collection.json)
- **Health check:** <http://localhost:8000/health>

Conventions:
- Every endpoint is under `/api/v1`, and every request except registration, login, password recovery and the city list needs `Authorization: Bearer <token>`.
- `Accept-Language: ar` or `en` chooses the language of messages and labels.
- Errors return a fixed `code` plus a translated `message`, for example `VEHICLE_NOT_LISTED` or `NO_COMPATIBLE_PARTS`.
- Lists come in pages of 20.
- Placing an order needs an `Idempotency-Key` header, so that a repeated request cannot order twice.
- Amounts are whole **dirhams** (1 LYD = 1000 dirhams).

## Troubleshooting and FAQ

<details>
<summary><b>The app can't reach the backend on the emulator</b></summary>

- Use `10.0.2.2`, not `localhost`. Inside the emulator, `localhost` means the emulator itself.
- Start Laravel with `--host=0.0.0.0`.
- The backend uses plain `http://`, which Android blocks by default. The app's manifest allows it (`android:usesCleartextTraffic="true"`). If you created the Flutter project yourself, add that attribute.

</details>

<details>
<summary><b>Photos show in the browser but not in the app</b></summary>

Run `php artisan storage:link` once. Photo links are built from the address of each request, so check that the app's `API_URL` is the address it really uses (`10.0.2.2` on the emulator).

</details>

<details>
<summary><b>The app seems to start and then disappear on the emulator</b></summary>

Some emulators have a second virtual screen, and the app can open there while the main screen stays on the home page. Start it on the main screen:

```powershell
adb shell am start --display 0 -n ly.rabesh.app/ly.rabesh.rabesh_app.MainActivity
```

To remove the second screen, open the emulator's *Extended controls → Displays*.

</details>

<details>
<summary><b>No push notifications arrive</b></summary>

- The emulator must use a **Google APIs** or **Google Play** system image. A plain Android (AOSP) image has no Google services.
- On Android 13 and later, allow notifications when the app asks.
- The laptop needs internet access, because Firebase is an online service.
- Check that `FIREBASE_CREDENTIALS` points to the service-account file, and that the user logged in after Firebase was set up.
- A push that fails never blocks an order. The error is in `backend\storage\logs\laravel.log`.

</details>

<details>
<summary><b>"SQLSTATE[HY000] [2002] No connection could be made"</b></summary>

MySQL isn't running. Start it with `net start MySQL84` (administrator) or from *Services*.

</details>

<details>
<summary><b>The live chat doesn't update</b></summary>

- `php artisan reverb:start --host=0.0.0.0 --port=8080` must be running.
- `WS_KEY` in the app's `env\*.json` must equal `REVERB_APP_KEY`.
- After changing any `REVERB_*` value, run `npm run build` again.

</details>

<details>
<summary><b>The emulator is slow, or the laptop runs out of memory</b></summary>

Close heavy apps (games, Discord, BlueStacks) and keep Android Studio closed while the emulator runs (start it with `flutter emulators --launch`), or use a real phone.

The project is developed on a light emulator: Android 13 with Google APIs (no Play Store) and a 720 × 1280 screen. To create the same one (the tools are in `Android\Sdk\cmdline-tools\latest\bin`):

```powershell
sdkmanager "system-images;android-33;google_apis;x86_64"
```
```powershell
avdmanager create avd -n Rabesh_Light -k "system-images;android-33;google_apis;x86_64" -d small_phone
```

</details>

<details>
<summary><b>`composer run dev` fails</b></summary>

It needs the `pcntl` extension, which PHP on Windows doesn't have. Use `scripts\start-dev.ps1` or the separate commands in [Running everything on the laptop](#running-everything-on-the-laptop).

</details>

<details>
<summary><b>Where is the one-time code for password recovery?</b></summary>

The SMS driver is `log`, so the code is written to `backend\storage\logs\laravel.log`.

</details>

## Roadmap and out of scope

**In this version:** the 12 use cases of the SRS, in Arabic and English, running locally.

**Planned for later** (deliberately out of scope now):
- Hosting on a server with HTTPS
- Online payment (only cash on delivery now)
- Part requests (reverse auction), so customers can ask for parts no merchant has listed
- Integration with commercial manufacturer parts catalogues
- Returns and warranty handling after delivery
- Multi-stop route planning for drivers
- An iOS build (the code is cross-platform; the current demo targets Android)

## Contributing

This is an individual capstone project, but the workflow follows team conventions:

- **Branches:** `main` always works. Work happens on short-lived branches (`feat/vehicle-search`, `fix/order-totals`) merged through pull requests.
- **Commits:** [Conventional Commits](https://www.conventionalcommits.org/), for example `feat(orders): split mixed cart per merchant (FR-6.4)`.
- **Issues:** one issue per use case or task, on the GitHub Projects board, with one milestone per phase.
- **Translations:** every new text goes into **both** `app_ar.arb` and `app_en.arb` (app), or `lang/ar` and `lang/en` (panel), in the same commit.
- **Layouts:** use *start* and *end*, never left and right, so screens work in both directions. See [`docs/design-system.md`](docs/design-system.md).
- **Secrets:** `.env` files, `env/*.json`, `google-services.json` and the Firebase service-account file are never committed.

## License

Released under the [MIT License](LICENSE).

## Acknowledgements

- **Libyan International Medical University**, Faculty of Information Technology
- **Supervisor:** Abdulmajid Hissen Mohamed, Ph.D.
- **Author:** Khalifa Miloud Khalifa Khalifa

Built as a Software Engineering capstone project.
