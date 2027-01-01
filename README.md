# Banking Information System (BIS)

BIS is an academic banking prototype focused on credit management, built with a separated client, middleware, and core banking architecture. Documentation is available in both English and Bahasa Indonesia below.

- [English](#english)
- [Bahasa Indonesia](#bahasa-indonesia)

---

# English

## Overview

BIS is a banking information system for a simulated private credit bank. The repository contains three components:

1. `core/` — Core Banking (Laravel + Filament). Back-office admin panel, customer/loan/ledger modules, and internal API.
2. `channel/` — Web Channel (Laravel + Livewire + Fortify). Customer web portal and REST API middleware. Calls Core through a signed gateway.
3. `mobile/` — Flutter mobile client (Riverpod, go_router, Dio). Consumes the channel API (`/api/v1`).

Request flow: `mobile / web portal -> channel (/api/v1) -> core (/api/internal/v1, HMAC-signed with service token)`.

## Modules and Latest Features

### Core Banking (`core/`)
- **CIS**: customer profile, KYC/AML checks, documents, credit history, collectibility, notifications.
- **LNS**: loan products, simulations, submission, verification, four-criteria analysis, survey and collateral, tiered approval (four-eyes), akad, disbursement, installments, payments and reversals, restructure and write-off requests, penalties/DPD, daily collectibility, PPKA provisioning.
- **GLS**: Chart of Accounts, automatic balanced journals for disbursement/payment/reversal/provision, ledger, trial balance, financial reports.
- **Banking**: simulated bank operating account and customer accounts with balances, fund transfers, top-up, and transaction mutation history.
- **Back-office (Filament)** at `/admin`: dashboards, verification, analysis, approval, disbursement, payment and receipt, credit report, financial report, bank funds, audit trail, users, roles, permissions, system parameters.
- **Internal API** at `/api/internal/v1`: health check plus customer, document, credit history, account, loan, product, simulation, installment, payment, payoff, and notification endpoints. Protected by HMAC service auth, timestamp tolerance, and idempotency on write operations.
- Scheduled command `lns:accrue-daily` (daily 00:05) and audit chain verification `audit:verify-chain`.

### Web Channel (`channel/`)
- Customer landing page with financing simulator (`LandingSimulator`).
- Customer portal: dashboard, account balance/mutation, profile, documents, credit history, loan application, loans, installments, payments, and payment receipt.
- API `/api/v1` with Sanctum token auth, throttling, and idempotency.
- **Email OTP authentication**: login requires password then 6-digit OTP; password reset uses OTP; loan payment and payoff require transaction OTP. PIN authentication has been removed.
- OTP settings in `config/otp.php` (length, attempts, resend cooldown, TTL per purpose).
- Core gateway supports `http` (real core) and `stub` driver (`CORE_DRIVER`), with HMAC signing and shared service credentials.
- Secure document file proxy between channel and core using signed internal requests.

### Mobile (`mobile/`)
- Login with email/phone + password + email OTP, registration, forgot/reset password via OTP.
- Dashboard, loan list and application, loan detail, installments, payment/payoff sheet with transaction OTP, payment receipt.
- Account balance and mutations, profile editing, documents, credit history.
- Configurable API base URL via `--dart-define=API_BASE_URL=...` (defaults: Android emulator `http://10.0.2.2:8000/api/v1`, iOS Simulator/desktop `http://localhost:8000/api/v1`).

## Prerequisites

- PHP 8.3+ and Composer (for `core/` and `channel/`)
- Node.js + npm (to build channel assets)
- Flutter SDK (for `mobile/`)
- SQLite is the default database; MySQL/PostgreSQL can be configured via `.env`

## Setup

### 1. Core Banking (`core/`) — port 8001

```bash
cd core
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=8001
```

- Open `http://localhost:8001/admin` (Filament admin uses email + password).
- Health check: `GET http://localhost:8001/api/internal/v1/health`.
- Set matching `CORE_SERVICE_TOKEN` and `CORE_SERVICE_SECRET` in both `core/.env` and `channel/.env`.
- `CHANNEL_BASE_URL=http://localhost:8000` is used by core to fetch customer document files through the channel.
- `APP_PORT=8001` in `.env` is not read by `artisan serve`; use `--port=8001` (or set `SERVER_PORT=8001`).

### 2. Web Channel (`channel/`) — port 8000

```bash
cd channel
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed --force
npm install --ignore-scripts
npm run build
php artisan serve --port=8000
```

- Open `http://localhost:8000`.
- Configure `.env`:
  - `CORE_DRIVER=http`
  - `CORE_BASE_URL=http://localhost:8001`
  - `CORE_SERVICE_TOKEN` and `CORE_SERVICE_SECRET` must match `core/.env`
  - `CORE_TIMEOUT=10`
- OTP codes are delivered by email. Configure SMTP in `.env` (the example uses Gmail SMTP with an app password) or set `MAIL_MAILER=log` locally and read the OTP code from `storage/logs/laravel.log`.
- Optional OTP tuning: `OTP_MAX_ATTEMPTS`, `OTP_RESEND_SECONDS`, `OTP_LOGIN_TTL_MINUTES`, `OTP_PASSWORD_RESET_TTL_MINUTES`, `OTP_TRANSACTION_TTL_MINUTES`.
- For UI-only development without a running core, `CORE_DRIVER=stub` is available.

### 3. Mobile (`mobile/`)

```bash
cd mobile
flutter pub get
flutter run
```

- Default API URL works with Android emulator (`10.0.2.2`) and iOS Simulator (`localhost`).
- For a physical device, override the base URL:

```bash
flutter run --dart-define=API_BASE_URL=http://<host>:8000/api/v1
```

- iOS dependencies may require `cd ios && pod install` before running.

## Demo Accounts

### Core Back-Office (`core/`, password for all: `password`)

| Email | Role |
| --- | --- |
| `admin@bis.test` | Admin |
| `staf@bis.test` | Staf Kredit |
| `analis@bis.test` | Analis Kredit |
| `komite@bis.test`, `komite2@bis.test`, `komite3@bis.test` | Komite |
| `teller@bis.test`, `teller2@bis.test` | Teller |

The seeder also prepares system parameters, Chart of Accounts, the `Kredit Multiguna` product, a demo customer (`Nasabah Demo`), a verified KYC/AML profile, documents, credit history, an active loan with paid installments and journals, plus workflow loans in statuses `Diajukan`, `Verifikasi`, `Analisis`, and `Disetujui`.

### Channel Portal (`channel/`, password: `password`)

| Email | Role |
| --- | --- |
| `nasabah@bis.test` | Nasabah |

Login requires the password first, then the 6-digit OTP sent to the configured email/log.

## Useful Commands

```bash
# Core daily accrual, penalty, DPD, collectibility, and PPKA processing
cd core && php artisan lns:accrue-daily
cd core && php artisan lns:accrue-daily --date=2026-12-31

# Verify audit trail hash chain
cd core && php artisan audit:verify-chain
```

## Testing

```bash
# Core (PHPUnit/Laravel test runner)
cd core && php artisan test --compact

# Channel (Pest)
cd channel && php artisan test

# Mobile (Flutter tests)
cd mobile && flutter test
```

## Reference Documents

- `docs/project_overview_bis.odt` — project overview, architecture, roles, requirements.
- `resource.txt` — OJK regulations and references used to align prototype features.

## Notes

- Credit history and collectibility data are simulated representations of SLIK.
- Eligibility scoring is rule-based, not automatic decisioning.
- Integration with interbank networks, national payment systems, and production SLIK is outside the prototype scope.

---

# Bahasa Indonesia

## Ringkasan

BIS adalah prototipe sistem informasi perbankan akademik yang berfokus pada pengelolaan kredit, dengan arsitektur terpisah antara client, middleware, dan core banking. Repositori ini berisi tiga komponen:

1. `core/` — Core Banking (Laravel + Filament). Back-office admin, modul nasabah/kredit/akuntansi, dan API internal.
2. `channel/` — Web Channel (Laravel + Livewire + Fortify). Portal web nasabah dan middleware REST API. Memanggil Core melalui gateway bertanda tangan.
3. `mobile/` — Aplikasi mobile Flutter (Riverpod, go_router, Dio). Mengonsumsi API channel (`/api/v1`).

Alur permintaan: `mobile / portal web -> channel (/api/v1) -> core (/api/internal/v1, ditandatangani HMAC dengan service token)`.

## Modul dan Fitur Terbaru

### Core Banking (`core/`)
- **CIS**: profil nasabah, pemeriksaan KYC/AML, dokumen, riwayat kredit, kolektibilitas, notifikasi.
- **LNS**: produk kredit, simulasi, pengajuan, verifikasi, analisis empat kriteria, survei dan agunan, persetujuan berjenjang (four-eyes), akad, pencairan, jadwal angsuran, pembayaran dan reversal, permintaan restrukturisasi dan penghapusan piutang, denda/DPD, kolektibilitas harian, PPKA.
- **GLS**: Chart of Accounts, jurnal otomatis seimbang untuk pencairan/pembayaran/reversal/provisi, buku besar, neraca saldo, laporan keuangan.
- **Banking**: rekening operasional bank dan rekening nasabah simulasi beserta saldo, transfer dana, top-up, dan riwayat mutasi transaksi.
- **Back-office (Filament)** di `/admin`: dashboard, verifikasi, analisis, persetujuan, pencairan, pembayaran dan bukti pembayaran, laporan kredit, laporan keuangan, dana bank, audit trail, pengguna, role, permission, parameter sistem.
- **API internal** di `/api/internal/v1`: health check serta endpoint nasabah, dokumen, riwayat kredit, rekening, kredit, produk, simulasi, angsuran, pembayaran, pelunasan, dan notifikasi. Diamankan dengan HMAC service auth, toleransi timestamp, dan idempotency pada operasi tulis.
- Command terjadwal `lns:accrue-daily` (harian pukul 00:05) dan verifikasi rantai audit `audit:verify-chain`.

### Web Channel (`channel/`)
- Landing page nasabah dengan simulator pembiayaan (`LandingSimulator`).
- Portal nasabah: dashboard, saldo/mutasi rekening, profil, dokumen, riwayat kredit, pengajuan kredit, daftar kredit, angsuran, pembayaran, dan bukti pembayaran.
- API `/api/v1` dengan autentikasi token Sanctum, throttling, dan idempotency.
- **Autentikasi OTP email**: login memerlukan kata sandi lalu OTP 6 digit; reset kata sandi menggunakan OTP; pembayaran dan pelunasan kredit memerlukan OTP transaksi. Autentikasi PIN telah dihapus.
- Pengaturan OTP di `config/otp.php` (panjang kode, batas percobaan, jeda kirim ulang, TTL per tujuan).
- Gateway core mendukung driver `http` (core nyata) dan `stub` (`CORE_DRIVER`), dengan tanda tangan HMAC dan kredensial layanan bersama.
- Proxy file dokumen aman antara channel dan core melalui permintaan internal bertanda tangan.

### Mobile (`mobile/`)
- Login email/nomor HP + kata sandi + OTP email, registrasi, lupa/reset kata sandi via OTP.
- Dashboard, daftar dan pengajuan kredit, detail kredit, angsuran, sheet pembayaran/pelunasan dengan OTP transaksi, bukti pembayaran.
- Saldo dan mutasi rekening, edit profil, dokumen, riwayat kredit.
- Base URL API dapat diatur dengan `--dart-define=API_BASE_URL=...` (default: emulator Android `http://10.0.2.2:8000/api/v1`, iOS Simulator/desktop `http://localhost:8000/api/v1`).

## Prasyarat

- PHP 8.3+ dan Composer (untuk `core/` dan `channel/`)
- Node.js + npm (untuk build aset channel)
- Flutter SDK (untuk `mobile/`)
- SQLite menjadi database default; MySQL/PostgreSQL dapat dikonfigurasi melalui `.env`

## Cara Menjalankan

### 1. Core Banking (`core/`) — port 8001

```bash
cd core
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=8001
```

- Buka `http://localhost:8001/admin` (admin Filament menggunakan email + kata sandi).
- Health check: `GET http://localhost:8001/api/internal/v1/health`.
- Samakan `CORE_SERVICE_TOKEN` dan `CORE_SERVICE_SECRET` di `core/.env` dan `channel/.env`.
- `CHANNEL_BASE_URL=http://localhost:8000` digunakan core untuk mengambil file dokumen nasabah melalui channel.
- `APP_PORT=8001` di `.env` tidak dibaca `artisan serve`; gunakan `--port=8001` (atau set `SERVER_PORT=8001`).

### 2. Web Channel (`channel/`) — port 8000

```bash
cd channel
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed --force
npm install --ignore-scripts
npm run build
php artisan serve --port=8000
```

- Buka `http://localhost:8000`.
- Konfigurasi `.env`:
  - `CORE_DRIVER=http`
  - `CORE_BASE_URL=http://localhost:8001`
  - `CORE_SERVICE_TOKEN` dan `CORE_SERVICE_SECRET` harus sama dengan `core/.env`
  - `CORE_TIMEOUT=10`
- Kode OTP dikirim melalui email. Konfigurasikan SMTP di `.env` (contoh memakai SMTP Gmail dengan app password) atau set `MAIL_MAILER=log` untuk lokal lalu baca kode OTP dari `storage/logs/laravel.log`.
- Penyesuaian OTP opsional: `OTP_MAX_ATTEMPTS`, `OTP_RESEND_SECONDS`, `OTP_LOGIN_TTL_MINUTES`, `OTP_PASSWORD_RESET_TTL_MINUTES`, `OTP_TRANSACTION_TTL_MINUTES`.
- Untuk pengembangan UI saja tanpa core berjalan, tersedia `CORE_DRIVER=stub`.

### 3. Mobile (`mobile/`)

```bash
cd mobile
flutter pub get
flutter run
```

- URL API default cocok untuk emulator Android (`10.0.2.2`) dan iOS Simulator (`localhost`).
- Untuk perangkat fisik, timpa base URL:

```bash
flutter run --dart-define=API_BASE_URL=http://<host>:8000/api/v1
```

- Dependensi iOS mungkin memerlukan `cd ios && pod install` sebelum menjalankan aplikasi.

## Akun Demo

### Core Back-Office (`core/`, kata sandi semua: `password`)

| Email | Peran |
| --- | --- |
| `admin@bis.test` | Admin |
| `staf@bis.test` | Staf Kredit |
| `analis@bis.test` | Analis Kredit |
| `komite@bis.test`, `komite2@bis.test`, `komite3@bis.test` | Komite |
| `teller@bis.test`, `teller2@bis.test` | Teller |

Seeder juga menyiapkan parameter sistem, Chart of Accounts, produk `Kredit Multiguna`, nasabah demo (`Nasabah Demo`), profil KYC/AML terverifikasi, dokumen, riwayat kredit, pinjaman aktif dengan angsuran terbayar dan jurnal, serta pinjaman demo pada status `Diajukan`, `Verifikasi`, `Analisis`, dan `Disetujui`.

### Portal Channel (`channel/`, kata sandi: `password`)

| Email | Peran |
| --- | --- |
| `nasabah@bis.test` | Nasabah |

Login memerlukan kata sandi terlebih dahulu, lalu OTP 6 digit yang dikirim ke email/log yang dikonfigurasi.

## Command Berguna

```bash
# Proses harian core: akrual, denda, DPD, kolektibilitas, dan PPKA
cd core && php artisan lns:accrue-daily
cd core && php artisan lns:accrue-daily --date=2026-12-31

# Verifikasi rantai hash audit trail
cd core && php artisan audit:verify-chain
```

## Pengujian

```bash
# Core (PHPUnit/Laravel test runner)
cd core && php artisan test --compact

# Channel (Pest)
cd channel && php artisan test

# Mobile (Flutter tests)
cd mobile && flutter test
```

## Dokumen Referensi

- `docs/project_overview_bis.odt` — gambaran proyek, arsitektur, peran, dan kebutuhan sistem.
- `resource.txt` — regulasi OJK dan referensi yang digunakan untuk menyelaraskan fitur prototipe.

## Catatan

- Data riwayat kredit dan kolektibilitas merupakan simulasi representasi SLIK.
- Penilaian kelayakan berbasis aturan, bukan keputusan otomatis.
- Integrasi jaringan antarbank, sistem pembayaran nasional, dan SLIK produksi di luar cakupan prototipe.
