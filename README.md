Banking Information System (BIS)
================================

Sistem informasi perbankan dengan 3 komponen dalam satu repositori:

1. core/          - Core Banking (Laravel + Filament). Back-office admin dan API internal.
2. channel/       - Web Channel (Laravel Livewire). Antara nasabah, memanggil Core Gateway ke core/.
3. mobile/        - Aplikasi Flutter. Memanggil API channel (/api/v1).

Arsitektur singkat: mobile -> channel (/api/v1) -> core (/api/internal/v1, ditandatangani HMAC).

----------------------------------------
Prasyarat
----------------------------------------
- PHP 8.3+ dan Composer (untuk core/ dan channel/)
- Node.js + npm (untuk build aset channel)
- Flutter SDK (untuk mobile/)

----------------------------------------
Cara menjalankan
----------------------------------------

### 1. Core Banking (core/) — port 8001
cd core
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --port=8001

Buka http://localhost:8001/admin
Health check: GET http://localhost:8001/api/internal/v1/health

### 2. Web Channel (channel/) — port 8000
cd channel
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
npm install --ignore-scripts   (atau npm install)
npm run build
php artisan serve --port=8000

Buka http://localhost:8000
Pastikan CORE_BASE_URL=http://localhost:8001 di .env agar channel bisa memanggil core.

### 3. Mobile (mobile/)
cd mobile
flutter pub get
flutter run   (pilih emulator/device)

Pastikan base URL API di mobile menunjuk ke channel (localhost:8000) atau ganti sesuai jaringan emulator.

----------------------------------------
Akun demo (core/, password semua: password)
----------------------------------------
Email               | Peran
admin@bis.test      | Admin
staf@bis.test       | Staf Kredit
analis@bis.test     | Analis Kredit
komite@bis.test     | Komite
teller@bis.test     | Teller

Seeder juga menyiapkan Chart of Accounts, produk Kredit Multiguna, satu nasabah,
dan pinjaman demo (Diajukan, Verifikasi, Analisis, Disetujui).

----------------------------------------
Pengujian
----------------------------------------
core/ : php artisan test --compact
channel/: php artisan test   (pest)
mobile/: flutter test

----------------------------------------
Catatan
----------------------------------------
File ini baru dibuat. Tidak ada file lain di repositori yang diubah.
