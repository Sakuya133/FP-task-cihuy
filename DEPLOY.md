# Panduan Deploy

Langkah demi langkah memasang aplikasi ini di server Linux sampai bisa diakses orang lain.

- **Tanpa domain:** pakai Cloudflare Quick Tunnel (link sementara). Ikuti langkah 1 sampai 5.
- **Dengan domain:** lanjutkan ke langkah 6.

## 1. Siapkan server

Butuh server Linux yang tersambung internet, dengan Git, OpenSSL, Docker, dan Docker Compose.

```bash
sudo apt update && sudo apt install -y git openssl curl
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
```

Logout lalu login lagi, kemudian cek dengan `docker compose version`.

## 2. Ambil kode dan isi pengaturan

```bash
git clone https://github.com/Sakuya133/FP-task-cihuy.git
cd FP-task-cihuy
umask 077
cat > .env.production <<ENV
APP_KEY=base64:$(openssl rand -base64 32)
DB_PASSWORD=$(openssl rand -hex 24)
COMPOSE_PROFILES=
APP_URL=http://localhost:8080
SESSION_SECURE_COOKIE=true
APP_TIMEZONE=Asia/Jakarta
ENV
umask 022
```

`.env.production` berisi rahasia: jangan di-commit, dan jangan ganti `APP_KEY` atau `DB_PASSWORD` setelah aplikasi dipakai.

Supaya perintah berikutnya pendek, buat alias (ulangi setiap buka terminal baru):

```bash
alias dcp='docker compose -f docker-compose.prod.yml --env-file .env.production'
```

## 3. Jalankan aplikasi

```bash
dcp up -d --build
dcp exec app php artisan migrate --force
```

Di tahap ini aplikasi belum bisa diakses dari luar.

## 4. Buat akun

Pilih salah satu.

### Pilihan A: tanpa data contoh

Lakukan setelah langkah 5: daftar lewat halaman Register, lalu jadikan akunmu admin (ganti emailnya):

```bash
dcp exec app php artisan tinker --execute='App\Models\User::where("email", "kamu@contoh.com")->update(["role" => "admin"]);'
```

### Pilihan B: dengan data contoh (untuk demo)

Password bawaan seeder tertulis di repo public, jadi **harus diganti sebelum lanjut ke langkah 5**.

```bash
dcp exec app php artisan db:seed --force
```

Jalankan **sekali saja**. Lalu ganti password ketiga akun demo dengan password acak:

```bash
(umask 077; for nama in admin budi sari; do echo "$nama@example.com $(openssl rand -hex 8)"; done > ~/akun-aplikasi.txt)

while read -r email sandi; do
  dcp exec -T -e E="$email" -e P="$sandi" app php artisan tinker \
    --execute='App\Models\User::where("email", getenv("E"))->first()->update(["password" => getenv("P")]);' </dev/null
done < ~/akun-aplikasi.txt

cat ~/akun-aplikasi.txt
```

Sebelum lanjut, pastikan hasil perintah ini `0`:

```bash
dcp exec -T app php artisan tinker --execute='echo App\Models\User::all()->filter(fn ($u) => Hash::check("password", $u->password))->count();'
```

## 5. Buka ke internet dengan Quick Tunnel

Tidak perlu akun Cloudflare, domain, atau buka port.

```bash
dcp --profile tunnel up -d
dcp logs tunnel | grep trycloudflare.com
```

Bagikan link `https://....trycloudflare.com` yang muncul. Siapa pun yang tahu link itu bisa membukanya.

Link **berubah** setiap tunnel atau server di-restart. Kalau cukup sampai di sini, selesai.

Mematikan akses publik:

```bash
dcp --profile tunnel rm -sf tunnel
```

## 6. Pakai domain sendiri (misalnya dari Hostinger)

Syarat: server punya **IP publik** dan port 80 serta 443 bisa diakses. Cek IP server dengan `curl -4 ifconfig.me`.

Kalau server di rumah di belakang CGNAT, cara ini tidak bisa dipakai. Pilihannya Cloudflare Tunnel bernama (butuh pengaturan tambahan yang belum ada di repo ini) atau sewa VPS.

### 6.1 Atur DNS

Di hPanel Hostinger, buka domain kamu, lalu menu DNS (nama menunya bisa sedikit berbeda):

| Type | Name | Points to |
|---|---|---|
| A | `@` (atau `tasks` untuk subdomain) | IP server |

Hapus record A atau AAAA lain dengan nama yang sama. Tunggu sampai perintah ini menampilkan IP server:

```bash
getent ahostsv4 domainmu.com
```

### 6.2 Ubah pengaturan

Buka `nano .env.production`, ubah menjadi (ganti domainnya):

```
COMPOSE_PROFILES=caddy
SITE_ADDRESS=domainmu.com
APP_URL=https://domainmu.com
```

Kalau server memakai firewall `ufw`: `sudo ufw allow 80/tcp && sudo ufw allow 443/tcp`.

### 6.3 Jalankan

```bash
dcp --profile tunnel rm -sf tunnel
dcp up -d
dcp logs -f caddy
```

Sertifikat HTTPS dibuat otomatis, biasanya dalam beberapa menit. Tekan `Ctrl+C` untuk keluar dari log, lalu buka `https://domainmu.com`.

**Sudah ada Nginx atau Traefik di server?** Biarkan `COMPOSE_PROFILES=` kosong, isi `APP_URL` dengan alamat `https` domainmu, dan arahkan reverse proxy yang ada ke `http://127.0.0.1:8080`.

## 7. Cek hasilnya

- [ ] Alamat publik terbuka dengan `https`
- [ ] Bisa login, buat task, dan download PDF
- [ ] User biasa yang membuka `/users` mendapat 403
- [ ] `/.env` menghasilkan 404

## Perawatan

**Update versi terbaru** (backup dulu):

```bash
git pull
dcp up -d --build
dcp exec app php artisan migrate --force
```

**Backup database:**

```bash
dcp exec -T db sh -c 'mysqldump --no-tablespaces -u task_manager -p"$MYSQL_PASSWORD" task_manager' > backup.sql
```

**Restore** (menimpa isi database sekarang):

```bash
dcp exec -T db sh -c 'mysql -u task_manager -p"$MYSQL_PASSWORD" task_manager' < backup.sql
```

**Backup otomatis tiap jam 2 pagi:** jalankan `crontab -e`, tambahkan satu baris ini:

```
0 2 * * * cd $HOME/FP-task-cihuy && docker compose -f docker-compose.prod.yml --env-file .env.production exec -T db sh -c 'mysqldump --no-tablespaces -u task_manager -p"$MYSQL_PASSWORD" task_manager' > $HOME/backup-$(date +\%F).sql
```

**Matikan aplikasi** (data tetap tersimpan):

```bash
dcp --profile tunnel --profile caddy down
```

Jangan tambahkan `-v`, karena itu menghapus database.

**Setelah server restart**, container menyala lagi otomatis. Quick Tunnel akan mendapat link baru.

## Kalau ada masalah

| Gejala | Penyebab dan solusi |
|---|---|
| `419 Page Expired` saat login | Diakses lewat `http` padahal `SESSION_SECURE_COOKIE=true`. Pakai `https`. |
| `429 Too Many Requests` | Lebih dari 5 percobaan login per menit. Tunggu 1 menit. |
| Sertifikat HTTPS gagal | DNS belum mengarah ke server, atau port 80/443 tertutup. Cek `dcp logs caddy`. |
| Halaman 500 | Cek `dcp logs app`. |
| Link tunnel tidak bisa dibuka | Ambil link terbaru dengan `dcp logs tunnel`. |
