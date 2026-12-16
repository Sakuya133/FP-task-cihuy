# Panduan Deploy

Langkah demi langkah memasang aplikasi ini di server Linux sampai bisa diakses orang lain.

Semua jalur memakai langkah 1 sampai 4. Setelah itu pilih cara membukanya ke internet:

| Kondisi | Cara | Langkah |
|---|---|---|
| Cuma mau test bareng teman | Cloudflare Quick Tunnel, link berubah tiap restart | 5 |
| Server di rumah atau di belakang NAT/CGNAT, ingin link tetap | Tailscale Funnel, alamat `*.ts.net` | 6 |
| Server punya IP publik dan kamu punya domain | Caddy atau reverse proxy yang sudah ada | 7 |

## 1. Siapkan dan cek server

Butuh server Linux yang tersambung internet, dengan Git, OpenSSL, Docker, dan Docker Compose.

```bash
sudo apt update && sudo apt install -y git openssl curl
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
```

Logout lalu login lagi, kemudian cek dengan `docker compose version`.

Sebelum lanjut, cek beberapa hal ini:

```bash
# port yang sudah dipakai (8080 dipakai aplikasi ini, 80/443 dipakai Caddy)
ss -tlnp | grep -E ':(80|443|8080)\b'

# IP lokal server vs IP publik yang terlihat dari internet
ip -4 addr | grep inet
curl -4 -s ifconfig.me; echo

# jumlah lapis NAT sampai internet
tracepath -n -m 5 1.1.1.1
```

- **Port 8080 sudah terpakai** (misalnya oleh filebrowser atau aplikasi lain): pakai port lain lewat `APP_PORT`. Lihat langkah 2.
- **IP publik dari `ifconfig.me` tidak ada di daftar `ip addr`**: server ada di belakang NAT. Langkah 7 (domain + Caddy) hanya bisa jalan kalau port forwarding di router memungkinkan. Kalau `tracepath` menunjukkan beberapa hop `192.168.x.x` atau `10.x.x.x` / `100.64.x.x` sebelum IP publik, kemungkinan besar kena double NAT atau CGNAT. Pakai langkah 5 atau 6 saja.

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

`.env.production` berisi rahasia: jangan di-commit, jangan tampilkan isinya (`cat`) di tempat yang bisa dilihat orang lain, dan jangan ganti `APP_KEY` atau `DB_PASSWORD` setelah aplikasi dipakai. Cek izinnya harus `-rw-------`:

```bash
ls -l .env.production
```

**Kalau port 8080 sudah dipakai**, tambahkan port lain dan samakan `APP_URL`-nya (contoh 8081):

```bash
sed -i 's#^APP_URL=.*#APP_URL=http://localhost:8081#' .env.production
echo 'APP_PORT=8081' >> .env.production
```

Di langkah-langkah berikutnya, ganti `8080` dengan port ini.

Setiap kali `.env.production` diubah, jalankan `dcp up -d` supaya container dibuat ulang dengan pengaturan baru.

Supaya perintah berikutnya pendek, buat alias (ulangi setiap buka terminal baru):

```bash
alias dcp='docker compose -f docker-compose.prod.yml --env-file .env.production'
```

## 3. Jalankan aplikasi

```bash
dcp up -d --build
dcp exec app php artisan migrate --force
```

Di tahap ini aplikasi belum bisa diakses dari luar. Aplikasi hanya terbuka di `127.0.0.1`, dan database tidak dibuka ke host sama sekali. Cek:

```bash
dcp ps                                   # app dan db harus "Up", db "(healthy)"
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8080/up    # harus 200
```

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

Simpan `~/akun-aplikasi.txt` hanya di server (izinnya `-rw-------`), dan jangan kirim isinya lewat chat atau grup. Setelah punya akun admin atas nama sendiri, hapus atau ganti email akun `admin@example.com` lewat menu Users.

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

## 6. Link tetap lewat Tailscale Funnel (server di belakang NAT)

Cocok untuk server rumahan yang tidak bisa port forwarding. Gratis, tidak perlu buka port, dan alamatnya **tidak berubah** walaupun server restart. Alamatnya berbentuk `https://NAMA-MESIN.NAMA-TAILNET.ts.net:8443`.

Batasan:

- Funnel **tidak bisa memakai domain sendiri**. Ini juga tidak bisa diakali dengan CNAME di DNS, karena sertifikat HTTPS-nya tidak akan cocok.
- **Jangan isi A record domain dengan IP Tailscale (`100.x.x.x`).** IP itu hanya bisa dibuka oleh perangkat yang tergabung di Tailscale-mu, bukan oleh publik.
- Port publik yang tersedia hanya `443`, `8443`, dan `10000`, masing-masing untuk satu aplikasi.

### 6.1 Persiapan

1. Server sudah terpasang Tailscale dan login (`tailscale status`).
2. Di admin console Tailscale, aktifkan **HTTPS Certificates** dan izin **Funnel** untuk mesin ini. Kalau belum aktif, perintah di 6.2 akan menampilkan link untuk mengaktifkannya.
3. Cek port Funnel yang sudah dipakai aplikasi lain, supaya tidak ditimpa:

   ```bash
   tailscale funnel status
   ```

### 6.2 Nyalakan Funnel

Perintah ini butuh `sudo`. Jalankan di **terminal SSH biasa** yang bisa menerima input password, bukan lewat prompt `!` di Claude Code atau tool lain yang tidak bisa mengetik password.

Pastikan kamu ada di **mesin yang menjalankan aplikasi**. Funnel selalu meneruskan ke `127.0.0.1` milik mesin tempat perintah itu dijalankan:

```bash
hostname                    # harus nama server aplikasi
tailscale ip -4
```

Nyalakan Funnel. Pilih port yang belum terpakai, dan perhatikan targetnya harus **`http://`**, bukan `https://`:

```bash
sudo tailscale funnel --bg --https=8443 http://127.0.0.1:8080
tailscale funnel status
```

Opsional: supaya user biasa bisa mengatur Funnel tanpa sudo, jalankan sekali `sudo tailscale set --operator=$USER`.

### 6.3 Sesuaikan APP_URL

Isi `APP_URL` dengan alamat yang tampil di `tailscale funnel status`, termasuk port-nya. Lalu buat ulang container:

```bash
sed -i 's#^APP_URL=.*#APP_URL=https://NAMA-MESIN.NAMA-TAILNET.ts.net:8443#' .env.production
dcp up -d
curl -s -o /dev/null -w '%{http_code}\n' https://NAMA-MESIN.NAMA-TAILNET.ts.net:8443/up   # harus 200
```

Kalau sebelumnya memakai Quick Tunnel, matikan supaya hanya ada satu jalan masuk:

```bash
dcp --profile tunnel rm -sf tunnel
```

Konfigurasi Funnel tersimpan oleh Tailscale. Setelah server restart, Funnel menyala lagi dengan alamat yang sama.

Mematikan akses publik:

```bash
sudo tailscale funnel --https=8443 off
```

**Masih ingin memakai domain?** Atur *redirect/forwarding* domain di hPanel Hostinger ke alamat Funnel. Domain bisa dibagikan, tapi address bar akan berubah ke alamat `ts.net`. Supaya domain tampil apa adanya, butuh VPS ber-IP publik sebagai reverse proxy (nginx atau Caddy yang meneruskan ke server lewat Tailscale), atau Cloudflare Tunnel bernama. Catatan: domain `.my.id` **tidak bisa** didaftarkan ke Cloudflare paket Free.

## 7. Pakai domain sendiri (misalnya dari Hostinger)

Syarat: server punya **IP publik** dan port 80 serta 443 bisa diakses. Cek IP server dengan `curl -4 ifconfig.me`.

Kalau server di rumah di belakang NAT/CGNAT, cara ini tidak bisa dipakai. Pakai langkah 6, Cloudflare Tunnel bernama (butuh pengaturan tambahan yang belum ada di repo ini), atau sewa VPS.

### 7.1 Atur DNS

Di hPanel Hostinger, buka domain kamu, lalu menu DNS (nama menunya bisa sedikit berbeda):

| Type | Name | Points to |
|---|---|---|
| A | `@` (atau `tasks` untuk subdomain) | IP server |

Hapus record A atau AAAA lain dengan nama yang sama. Tunggu sampai perintah ini menampilkan IP server:

```bash
getent ahostsv4 domainmu.com
```

### 7.2 Ubah pengaturan

Buka `nano .env.production`, ubah menjadi (ganti domainnya):

```
COMPOSE_PROFILES=caddy
SITE_ADDRESS=domainmu.com
APP_URL=https://domainmu.com
```

Kalau server memakai firewall `ufw`: `sudo ufw allow 80/tcp && sudo ufw allow 443/tcp`.

### 7.3 Jalankan

```bash
dcp --profile tunnel rm -sf tunnel
dcp up -d
dcp logs -f caddy
```

Sertifikat HTTPS dibuat otomatis, biasanya dalam beberapa menit. Tekan `Ctrl+C` untuk keluar dari log, lalu buka `https://domainmu.com`.

**Sudah ada Nginx atau Traefik di server?** Biarkan `COMPOSE_PROFILES=` kosong, isi `APP_URL` dengan alamat `https` domainmu, dan arahkan reverse proxy yang ada ke `http://127.0.0.1:8080`.

## 8. Cek hasilnya

Lakukan dari **alamat publik**, bukan dari `localhost`.

- [ ] Alamat publik terbuka dengan `https`
- [ ] Bisa login sebagai admin dan user biasa
- [ ] Login dengan password bawaan seeder (`password`) **ditolak**
- [ ] Dashboard terbuka, bisa tambah task, dan download PDF
- [ ] User biasa yang membuka `/users` mendapat 403
- [ ] `/.env` menghasilkan 404
- [ ] Halaman error tidak menampilkan stack trace (`APP_DEBUG` mati)
- [ ] Link dan form di halaman memakai alamat `https` yang benar (cek *view source* halaman login)

Sebagian bisa dicek dari terminal (ganti `URL`):

```bash
URL=https://alamat-publikmu
curl -s -o /dev/null -w '/up   -> %{http_code} (harus 200)\n' $URL/up
curl -s -o /dev/null -w '/.env -> %{http_code} (harus 404)\n' $URL/.env
curl -s $URL/login | grep -o 'action="[^"]*"'                 # harus https://...
dcp exec -T app php artisan tinker --execute='var_dump(config("app.debug"));'   # harus bool(false)
```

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

Jangan jalankan `db:seed` lagi di server. Seeder membuat ulang akun demo dengan password bawaan.

**Setelah server restart**, container menyala lagi otomatis, selama service Docker aktif saat boot (`systemctl is-enabled docker` harus `enabled`). Quick Tunnel akan mendapat link baru (ambil dengan `dcp logs tunnel | grep trycloudflare.com`). Alamat Tailscale Funnel dan domain tidak berubah.

## Kalau ada masalah

| Gejala | Penyebab dan solusi |
|---|---|
| `419 Page Expired` saat login | Diakses lewat `http` padahal `SESSION_SECURE_COOKIE=true`. Pakai `https`. |
| `429 Too Many Requests` | Lebih dari 5 percobaan login per menit. Tunggu 1 menit. |
| Sertifikat HTTPS gagal | DNS belum mengarah ke server, atau port 80/443 tertutup. Cek `dcp logs caddy`. |
| Halaman 500 | Cek `dcp logs app`. |
| Link tunnel tidak bisa dibuka | Ambil link terbaru dengan `dcp logs tunnel`. |
| `port is already allocated` / `address already in use` saat `dcp up` | Port 8080 dipakai aplikasi lain. Isi `APP_PORT` dengan port lain (langkah 2). |
| Link dan form mengarah ke `http://` atau `localhost` | `APP_URL` belum diganti ke alamat publik, atau container belum dibuat ulang. Ubah `APP_URL`, lalu `dcp up -d`. |
| `sudo: a terminal is required to read the password` | Perintah sudo dijalankan dari tempat yang tidak bisa mengetik password. Jalankan di terminal SSH biasa. |
| Funnel: `Access denied: serve config denied` | Butuh `sudo`, atau sekali jalankan `sudo tailscale set --operator=$USER`. |
| Funnel: `502 Bad Gateway` | Target salah tulis `https://127.0.0.1:...`. Ulangi dengan `http://`. Bisa juga Funnel dinyalakan di mesin yang salah: cek `hostname`, matikan yang salah dengan `sudo tailscale funnel --https=8443 off`. |
| Funnel: alamat tidak bisa dibuka sama sekali (timeout) | Funnel belum diizinkan di admin console Tailscale, atau dibuat di mesin lain. Cek `tailscale funnel status` di server aplikasi. |
| Cloudflare menolak domain: `.my.id is not yet supported` | Domain `.my.id` tidak didukung Cloudflare Free. Pakai langkah 6 (Funnel + redirect domain) atau VPS. |
