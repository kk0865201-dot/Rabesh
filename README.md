<div align="center">

# Rabesh · رابش

**A marketplace for used car parts in Libya. Find parts that fit your car, ask the seller, and pay cash on delivery.**

سوق قطع غيار السيارات المستعملة في ليبيا: ابحث عن القطعة المناسبة لسيارتك، واسأل التاجر، وادفع عند الاستلام.

[![Mobile CI](https://github.com/kk0865201-dot/Rabesh/actions/workflows/mobile.yml/badge.svg)](https://github.com/kk0865201-dot/Rabesh/actions/workflows/mobile.yml)
[![Backend CI](https://github.com/kk0865201-dot/Rabesh-Dashboard/actions/workflows/backend.yml/badge.svg)](https://github.com/kk0865201-dot/Rabesh-Dashboard/actions/workflows/backend.yml)
![Flutter](https://img.shields.io/badge/Flutter-stable-02569B?logo=flutter&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)
![Languages](https://img.shields.io/badge/UI-Arabic%20%7C%20English-F5A524)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

</div>

---

> **Project status:** in development. This is a Software Engineering capstone project, built in six phases.
>
> | Phase | Scope | Status |
> |---|---|---|
> | 1 | Foundation and README | 🟡 In progress |
> | 2 | Database and backend API | ⚪ Planned |
> | 3 | Web dashboards and first deployment | ⚪ Planned |
> | 4 | Mobile app | ⚪ Planned |
> | 5 | Firebase and end-to-end integration | ⚪ Planned |
> | 6 | Testing, final deployment and handover | ⚪ Planned |

## Table of contents

1. [Overview](#overview)
2. [Features by role](#features-by-role)
3. [Screenshots](#screenshots)
4. [Architecture](#architecture)
5. [Tech stack](#tech-stack)
6. [Repository structure](#repository-structure)
7. [Prerequisites](#prerequisites)
8. [Getting started](#getting-started)
9. [Environment variables](#environment-variables)
10. [Demo accounts](#demo-accounts)
11. [Running the tests](#running-the-tests)
12. [Deployment](#deployment)
13. [API reference](#api-reference)
14. [Troubleshooting and FAQ](#troubleshooting-and-faq)
15. [Roadmap and out of scope](#roadmap-and-out-of-scope)
16. [Contributing](#contributing)
17. [License](#license)
18. [Acknowledgements](#acknowledgements)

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
| **Rabesh mobile app** (Flutter) | Customer, Delivery Driver. One app that opens the customer or the driver screens depending on who logs in |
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

```mermaid
flowchart LR
  subgraph Laptop["Developer laptop"]
    APP["Rabesh mobile app<br/>Flutter, Android emulator or phone"]
  end
  subgraph Render["Render web service, Docker"]
    NGINX["Nginx"]
    LARAVEL["Laravel 12<br/>REST API and Blade panels"]
    REVERB["Laravel Reverb<br/>WebSocket"]
    NGINX --> LARAVEL
    NGINX --> REVERB
  end
  BROWSER["Merchant and admin<br/>web browser"]
  DB[("TiDB Cloud Starter<br/>MySQL-compatible")]
  CLOUD["Cloudinary<br/>part and chat photos"]
  FCM["Firebase Cloud Messaging"]
  MAPS["Google Maps app"]
  APP -- "HTTPS REST and WSS" --> NGINX
  BROWSER -- "HTTPS and WSS" --> NGINX
  LARAVEL -- "TLS 4000" --> DB
  LARAVEL -- "HTTPS upload" --> CLOUD
  LARAVEL -- "HTTP v1" --> FCM
  FCM -- "push" --> APP
  APP -- "directions link" --> MAPS
```

**How the panel and the app share data:** there is one Laravel backend and one database. Every action, whether a merchant accepting an order in the panel or a driver confirming a delivery in the app, goes through the same service layer into the same database. Everyone therefore sees the same state, and the server enforces every rule (roles, ownership, order status changes, stock).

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

The full design is in [`docs/milestones/`](docs/milestones/): the SRS (Milestone 2), and the design chapter (Milestone 3) with the class diagram, ERD, and sequence, activity, component and deployment diagrams.

## Tech stack

| Layer | Technology |
|---|---|
| Mobile app | Flutter (Dart), Provider, go_router, Dio, flutter_secure_storage, `intl` and `flutter_localizations` |
| Backend and REST API | Laravel 12 on PHP 8.2, Laravel Sanctum (token authentication), service layer |
| Web control panel | Laravel Blade, Tailwind CSS, Alpine.js, Chart.js |
| Real-time chat | Laravel Reverb (WebSocket), Laravel Echo on the panel, `dart_pusher_channels` in the app |
| Database | MySQL 8.0 (local), TiDB Cloud Starter (MySQL-compatible, hosted) |
| Push notifications | Firebase Cloud Messaging (HTTP v1) |
| Photo storage | Cloudinary |
| Maps | Google Maps directions link (no API key) |
| Hosting | Render (Docker web service) |
| API documentation | Scribe and a Postman collection |
| CI | GitHub Actions |

## Repository structure

The project uses **two repositories**:

| Repository | Contents |
|---|---|
| **Rabesh** (this one) | The whole project: mobile app, documentation, database design, and the backend as a submodule |
| [**Rabesh-Dashboard**](https://github.com/kk0865201-dot/Rabesh-Dashboard) | The Laravel backend: REST API plus the merchant and admin panels. Render deploys this repository. |

```
Rabesh/
├── backend/               ← git submodule → Rabesh-Dashboard
├── mobile/rabesh_app/     ← one Flutter app for customers and drivers
│   ├── lib/core/          ← config, theme, API client, router, locale
│   ├── lib/l10n/          ← app_ar.arb, app_en.arb
│   ├── lib/shells/        ← customer_shell.dart, driver_shell.dart
│   └── lib/features/      ← auth, vehicle_search, catalogue, cart, orders, consultations, driver, ...
├── docs/
│   ├── milestones/        ← Milestone 1, 2 and 3 documents
│   ├── diagrams/          ← UML and ERD images
│   ├── api/               ← Postman collection
│   ├── testing/           ← test cases, test report, end-to-end script
│   ├── guides/            ← merchant onboarding (Arabic), admin guide
│   ├── screenshots/
│   └── design-system.md
├── database/              ← ERD and data dictionary
├── .github/               ← CI workflow, issue and pull request templates
├── LICENSE
└── README.md
```

> **Working with the submodule:** changes to the backend are committed **inside `backend/`** and pushed to Rabesh-Dashboard first. Then, in the Rabesh root, commit the updated pointer: `git add backend`, then `git commit -m "chore: update backend"`.

## Prerequisites

| Tool | Version | Used for |
|---|---|---|
| Git | 2.40 or later | Cloning with submodules |
| PHP | 8.2 or later, with the `pdo_mysql`, `bcmath`, `intl`, `mbstring` and `openssl` extensions | Backend |
| Composer | 2.x | PHP dependencies |
| Node.js | 20 LTS | Building the panel's CSS and JavaScript |
| MySQL | 8.0 or later | Local database |
| Flutter | latest stable | Mobile app |
| Android Studio | latest, with an emulator image **that includes Google Play** | Running the app and receiving push notifications |
| Docker Desktop | latest (optional) | Testing the production image locally |
| Firebase CLI and FlutterFire CLI | latest | Connecting the app to Firebase |

Run `flutter doctor` and fix anything it reports before continuing.

## Getting started

### 1. Clone the project

```bash
git clone --recurse-submodules https://github.com/kk0865201-dot/Rabesh.git
cd Rabesh
```

If you cloned without `--recurse-submodules`, run `git submodule update --init`.

### 2. Database

Create an empty local database:

```sql
CREATE DATABASE rabesh CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env`: set `DB_DATABASE=rabesh`, `DB_USERNAME`, `DB_PASSWORD` and `DEMO_PASSWORD` (see [Environment variables](#environment-variables)). Then:

```bash
npm install
npm run build
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
```

In a **second terminal**, start the WebSocket server for the live chat:

```bash
cd backend
php artisan reverb:start
```

The panel is now at <http://localhost:8000>. Log in with one of the [demo accounts](#demo-accounts).

### 4. Cloudinary (photo storage)

1. Create a Cloudinary account and product environment.
2. Copy the **API environment variable** (`cloudinary://<key>:<secret>@<cloud-name>`) into `CLOUDINARY_URL` in `backend/.env`.

### 5. Firebase (push notifications)

```bash
npm install -g firebase-tools
firebase login
dart pub global activate flutterfire_cli
```

1. In the [Firebase console](https://console.firebase.google.com/), create a project (for example `rabesh`).
2. In `mobile/rabesh_app`, run:
   ```bash
   flutterfire configure --project=<your-firebase-project-id> --platforms=android --android-package-name=ly.rabesh.app
   ```
   This generates `lib/firebase_options.dart` and `android/app/google-services.json`.
3. For the backend, open *Project settings → Service accounts → Generate new private key*. Base64-encode the downloaded JSON and put it in `FIREBASE_CREDENTIALS_BASE64` in `backend/.env`:
   ```powershell
   [Convert]::ToBase64String([IO.File]::ReadAllBytes("path\to\service-account.json"))
   ```
   **Never commit the service-account file.** It is listed in `.gitignore`.

### 6. Mobile app (Flutter)

```bash
cd mobile/rabesh_app
flutter pub get
```

The app reads its server addresses from a small JSON file. Copy the example for local development:

```bash
cp env/local.example.json env/local.json
```

`env/local.json` (the Android emulator reaches your laptop at `10.0.2.2`):

```json
{
  "API_URL": "http://10.0.2.2:8000",
  "WS_HOST": "10.0.2.2",
  "WS_PORT": "8080",
  "WS_SCHEME": "ws",
  "WS_KEY": "<REVERB_APP_KEY from backend/.env>"
}
```

Run the app:

```bash
flutter run --dart-define-from-file=env/local.json
```

To use the deployed backend instead, create `env/render.json` with `"API_URL": "https://<your-render-host>"`, `"WS_HOST": "<your-render-host>"`, `"WS_PORT": "443"` and `"WS_SCHEME": "wss"`, then run `flutter run --dart-define-from-file=env/render.json`.

> On a **physical phone** connected by USB, use your laptop's local IP address (for example `192.168.1.20`) instead of `10.0.2.2`, with the phone on the same Wi-Fi network.

## Environment variables

**Backend (`backend/.env`).** The full list, with comments, is in [`backend/.env.example`](backend/.env.example).

| Variable | Example | Purpose |
|---|---|---|
| `APP_KEY` | generated by `key:generate` | Encryption key |
| `APP_URL` | `http://localhost:8000` | Base URL |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `ar` / `en` | Default language and fallback language |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `127.0.0.1`, `3306`, `rabesh`, … | Database connection (TiDB uses port `4000`) |
| `MYSQL_ATTR_SSL_CA` | *(empty locally)* | CA certificate path. **Required for TiDB.** |
| `SESSION_DRIVER` / `CACHE_STORE` / `QUEUE_CONNECTION` | `cookie` / `file` / `sync` | No extra database tables or worker process needed |
| `BROADCAST_CONNECTION` | `reverb` | Live chat and panel notifications |
| `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` | random strings | Reverb credentials (set by `install:broadcasting`) |
| `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME` | `localhost`, `8080`, `http` | Where browsers and the app connect |
| `VITE_REVERB_*` | copies of the values above | Values built into the panel's JavaScript |
| `CLOUDINARY_URL` | `cloudinary://…` | Photo uploads |
| `FIREBASE_CREDENTIALS_BASE64` | base64 of the service-account JSON | Sending push notifications |
| `SMS_DRIVER` | `log` | One-time codes are written to `storage/logs/laravel.log` |
| `TOKEN_IDLE_MINUTES` | `60` | A session token expires after this long without use |
| `DEMO_PASSWORD` | *(choose one)* | Password given to all seeded demo accounts |

**Mobile app (`mobile/rabesh_app/env/*.json`)**

| Key | Purpose |
|---|---|
| `API_URL` | Backend base URL |
| `WS_HOST`, `WS_PORT`, `WS_SCHEME`, `WS_KEY` | Reverb WebSocket connection for the live chat |

The `env/*.json` files are ignored by Git; only the `*.example.json` files are committed.

## Demo accounts

`php artisan migrate --seed` creates these accounts. All of them use the password you set in `DEMO_PASSWORD`.

| Role | Phone | Status | Where to log in |
|---|---|---|---|
| Customer | `0910000001` | Active | Mobile app |
| Delivery Driver | `0910000002` | Active | Mobile app |
| Merchant | `0910000003` | Active (verified) | Web panel |
| Merchant | `0910000004` | Pending verification | Web panel (shows how the pending state works) |
| Administrator | `0910000005` | Active | Web panel |

The seeders also load about 15 part categories, the vehicle reference data (`backend/database/seeders/data/vehicles.csv`) and about 40 sample parts.

## Running the tests

```bash
# Backend: feature tests (uses the database in backend/.env.testing)
cd backend
php artisan test

# Mobile: static analysis and widget tests
cd mobile/rabesh_app
flutter analyze
flutter test
```

GitHub Actions runs both suites on every pull request. The manual test cases (TC-01 to TC-12, one per use case, in both languages) and their results are in [`docs/testing/`](docs/testing/).

## Deployment

The backend and panel are deployed from **Rabesh-Dashboard** to **Render** as a Docker web service. They use **TiDB Cloud Starter** as the database and **Cloudinary** for photos.

- Every push to `main` deploys automatically. Database migrations run on every start.
- Health check: `GET /health` returns `{"status":"ok","db":"ok"}`.
- **Warm-up:** the service sleeps after about 15 minutes without traffic, and the first request then takes about a minute. Open `/health` a few minutes before a demo.
- The mobile app connects to the deployed backend through `env/render.json` (see [step 6](#6-mobile-app-flutter)). A release APK is attached to each GitHub Release.

The full steps are in the [Rabesh-Dashboard README](https://github.com/kk0865201-dot/Rabesh-Dashboard#readme).

## API reference

- **Interactive documentation:** `https://<your-render-host>/docs` (locally: <http://localhost:8000/docs>), generated by Scribe.
- **Postman collection:** [`docs/api/rabesh.postman_collection.json`](docs/api/rabesh.postman_collection.json)

Conventions:
- Every endpoint is under `/api/v1`, and every request except registration, login and password recovery needs `Authorization: Bearer <token>`.
- `Accept-Language: ar` or `en` chooses the language of messages and labels.
- Errors return a fixed `code` plus a translated `message`, for example `VEHICLE_NOT_LISTED` or `NO_COMPATIBLE_PARTS`.
- Lists come in pages of 20.
- Amounts are whole **dirhams** (1 LYD = 1000 dirhams).

## Troubleshooting and FAQ

<details>
<summary><b>The app can't reach the backend on the emulator</b></summary>

- Use `10.0.2.2`, not `localhost`. Inside the emulator, `localhost` means the emulator itself.
- Start the backend with `--host=0.0.0.0`.
- Android blocks plain `http://` by default. The project allows it **only in debug builds**, through `android/app/src/debug/AndroidManifest.xml` (`android:usesCleartextTraffic="true"`).

</details>

<details>
<summary><b>No push notifications arrive</b></summary>

- The emulator image must include **Google Play** (look for the Play Store icon in the AVD manager).
- On Android 13 and later, allow notifications when the app asks.
- Check that `FIREBASE_CREDENTIALS_BASE64` is set and that the user logged in after Firebase was configured, so the device token was saved.
- A push that fails to send never blocks an order. Check `storage/logs/laravel.log` for the error.

</details>

<details>
<summary><b>The first request to the deployed backend is very slow</b></summary>

The Render service was asleep. Wait about a minute, or open `/health` first. See [Deployment](#deployment).

</details>

<details>
<summary><b>TiDB connection error: SSL or "insecure transport"</b></summary>

TiDB requires TLS. Set `MYSQL_ATTR_SSL_CA` to the CA certificate file: on Render (Linux) it is `/etc/ssl/certs/ca-certificates.crt`; on Windows, use the path shown in TiDB's *Connect* dialog. Also use port `4000`.

</details>

<details>
<summary><b>The `backend/` folder is empty</b></summary>

The project was cloned without its submodule. Run `git submodule update --init`.

</details>

<details>
<summary><b>The live chat doesn't update</b></summary>

- Locally, `php artisan reverb:start` must be running in a second terminal.
- The `WS_*` values in `env/local.json` must match the `REVERB_*` values in `backend/.env`.

</details>

<details>
<summary><b>Where is the one-time code for password recovery?</b></summary>

In development, the SMS driver is `log`, so the code is written to `backend/storage/logs/laravel.log`.

</details>

## Roadmap and out of scope

**In this version:** the 12 use cases of the SRS, in Arabic and English.

**Planned for later** (deliberately out of scope now):
- Online payment (only cash on delivery now)
- Part requests (reverse auction), so customers can ask for parts no merchant has listed
- Integration with commercial manufacturer parts catalogues
- Returns and warranty handling after delivery
- Multi-stop route planning for drivers
- An iOS build (the code is cross-platform; the current demo targets Android)

## Contributing

This is an individual capstone project, but the workflow follows team conventions:

- **Branches:** `main` is always deployable. Work happens on short-lived branches (`feat/vehicle-search`, `fix/order-totals`) merged through pull requests.
- **Commits:** [Conventional Commits](https://www.conventionalcommits.org/), for example `feat(orders): split mixed cart per merchant (FR-6.4)`.
- **Issues:** one issue per use case or task, tracked on the GitHub Projects board, with one milestone per phase.
- **Translations:** every new text is added to **both** `app_ar.arb` and `app_en.arb` (app) or `lang/ar` and `lang/en` (panel) in the same commit.
- **Layouts:** use *start* and *end*, never left and right, so screens work in both directions. See [`docs/design-system.md`](docs/design-system.md).

## License

Released under the [MIT License](LICENSE).

## Acknowledgements

- **Libyan International Medical University**, Faculty of Information Technology
- **Supervisor:** Abdulmajid Hissen Mohamed, Ph.D.
- **Author:** Khalifa Miloud Khalifa Khalifa

Built as a Software Engineering capstone project.
