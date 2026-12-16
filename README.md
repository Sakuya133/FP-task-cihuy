# Task Manager

Aplikasi manajemen tugas untuk Final Project PBKK, dibuat dengan Laravel 12, Blade, Tailwind CSS 4, dan MySQL.

## Fitur

- Register, login, dan logout (login dan register dibatasi 5 percobaan per menit, password minimal 8 karakter)
- Dua role: **admin** dan **user**
- CRUD task, lengkap dengan assign ke user lain
- CRUD kategori dan CRUD user (khusus admin)
- Validasi input dengan Form Request
- Dashboard statistik: total, per status, per prioritas, overdue, deadline 7 hari ke depan, dan grafik Chart.js
- Cari judul/deskripsi, filter status, prioritas, kategori, dan rentang deadline, sort, serta pagination
- Laporan PDF sesuai filter yang aktif
- Tampilan responsif untuk desktop dan mobile

## Hak Akses

| Aksi | Admin | Pembuat task | Assignee |
|---|---|---|---|
| Lihat dan edit task | Semua task | Ya | Ya |
| Hapus task | Semua task | Ya | Tidak |
| Ganti assignee | Semua task | Ya | Tidak |
| Kelola kategori dan user | Ya | Tidak | Tidak |

Akses yang tidak sah mendapat halaman **403**.

## ERD

```mermaid
erDiagram
    USERS ||--o{ TASKS : "membuat (creator_id)"
    USERS |o--o{ TASKS : "di-assign (assigned_to)"
    CATEGORIES |o--o{ TASKS : "mengelompokkan (category_id)"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "admin / user"
    }
    CATEGORIES {
        bigint id PK
        string name
        string description
    }
    TASKS {
        bigint id PK
        string title
        text description
        enum priority "low / medium / high"
        enum status "todo / in_progress / done"
        date due_date
        bigint creator_id FK
        bigint assigned_to FK
        bigint category_id FK
    }
```

## Menjalankan dengan Docker

Yang dibutuhkan hanya Docker dan Docker Compose. Port 8000 dan 3306 harus kosong.

```bash
cp .env.example .env
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm node          # build CSS dan JS
docker compose up -d
docker compose exec app php artisan migrate:fresh --seed
```

Buka http://localhost:8000. Port aplikasi dan database hanya bisa diakses dari komputer itu sendiri.

Konfigurasi ini untuk development. Kalau di-hosting, set `APP_ENV=production` dan `APP_DEBUG=false`, ganti password database, pakai HTTPS dengan `SESSION_SECURE_COOKIE=true`, dan jangan jalankan seeder akun demo.

Perintah lain:

```bash
docker compose exec app php artisan test   # jalankan test
docker compose run --rm node               # build ulang setelah ubah CSS/JS/view
docker compose down                        # matikan
```

Container berjalan sebagai user dengan ID 1000. Kalau ID user kamu berbeda (cek dengan `id -u`), ubah baris `user:` di `docker-compose.yml`.

## Menjalankan Manual (tanpa Docker)

Yang dibutuhkan:

- PHP 8.2 atau lebih baru, dengan extension `pdo_mysql`, `pdo_sqlite` (untuk test), `mbstring`, `dom`
- Composer
- Node.js 20.19 atau lebih baru
- MySQL 8

Langkahnya:

1. Buat database: `CREATE DATABASE task_manager;`
2. Salin env: `cp .env.example .env`, lalu sesuaikan `DB_USERNAME` dan `DB_PASSWORD`.
3. Jalankan:

```bash
composer install
php artisan key:generate
php artisan migrate:fresh --seed
npm ci
npm run build
php artisan serve
```

4. Test: `php artisan test` (memakai SQLite di memori, jadi database MySQL tidak tersentuh).

## Deploy ke Server

Butuh server Linux dengan Docker dan Docker Compose. Konfigurasinya terpisah di `docker-compose.prod.yml`.

```bash
git clone https://github.com/Sakuya133/FP-task-cihuy.git
cd FP-task-cihuy
cp .env.production.example .env.production
chmod 600 .env.production
```

Isi `.env.production`:

1. `DB_PASSWORD`, buat dengan `openssl rand -hex 24`.
2. `APP_KEY`, buat dengan `echo "base64:$(openssl rand -base64 32)"`.
3. Pilih opsi A (domain), B (IP saja), atau C (sudah ada reverse proxy). Untuk opsi A, DNS domain harus mengarah ke server dan port 80 serta 443 terbuka.

Jalankan:

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production up -d --build
docker compose -f docker-compose.prod.yml --env-file .env.production exec app php artisan migrate --force
```

Membuat admin pertama: daftar lewat halaman Register, lalu jadikan admin (ganti emailnya):

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production exec app \
  php artisan tinker --execute="App\Models\User::where('email', 'kamu@contoh.com')->update(['role' => 'admin']);"
```

Catatan:

- **Jangan jalankan seeder di server.** Akun demo memakai password yang tertulis di repo ini.
- Halaman Register terbuka untuk siapa saja yang bisa mengakses server.
- `APP_KEY` dan `DB_PASSWORD` jangan diganti setelah aplikasi dipakai.
- Update versi: `git pull`, lalu ulangi dua perintah "Jalankan" di atas.
- Backup database:

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production exec -T db \
  sh -c 'mysqldump --no-tablespaces -u task_manager -p"$MYSQL_PASSWORD" task_manager' > backup.sql
```

## Test Bareng Teman (Cloudflare Quick Tunnel)

Membuat link publik sementara tanpa akun Cloudflare dan tanpa buka port. Siapkan `.env.production` seperti di bagian deploy, dengan `COMPOSE_PROFILES=` (kosong), `APP_URL=http://localhost:8080`, dan `SESSION_SECURE_COOKIE=true`. Lalu:

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production --profile tunnel up -d --build
docker compose -f docker-compose.prod.yml --env-file .env.production logs tunnel | grep trycloudflare.com
```

Matikan setelah selesai:

```bash
docker compose -f docker-compose.prod.yml --env-file .env.production --profile tunnel down
```

Link berubah setiap kali tunnel dinyalakan ulang. Siapa pun yang tahu link-nya bisa membuka aplikasi.

## Akun Demo

Dibuat oleh seeder. Password semua akun: `password`.

| Role | Email |
|---|---|
| Admin | admin@example.com |
| User | budi@example.com |
| User | sari@example.com |

Deadline data contoh dihitung dari tanggal saat seeder dijalankan. Jalankan `migrate:fresh --seed` sebelum demo supaya angka overdue dan 7 hari ke depan tetap masuk akal.
