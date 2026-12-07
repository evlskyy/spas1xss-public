<p align="left">
  <img src="https://img.shields.io/badge/LANGUAGE-ID-red" alt="Indonesian">
  <img src="https://img.shields.io/badge/LICENSE-MIT-blue" alt="MIT">
</p>

<p align="center">
  <img src="assets/spas1xss-hero.svg" alt="spas1XSS⁵" width="1000">
</p>

<h1 align="center">iamskyXSS⁵ 🖤️</h1>

<p align="center"><em>Public-safe clone · Blind XSS collector</em></p>

<hr>

> **Status:** Public-safe template spas1XSS⁵. Untuk pengujian pada domain/akun milik sendiri atau dengan izin tertulis. Data tidak ikut repo; akun dibuat di server.

<p align="center"><em>"inspired by:ezXSS https://github.com/ssl/ezxss."</em></p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.1%2B-blue" alt="PHP 8.1+">
  <img src="https://img.shields.io/badge/TELEGRAM-ALERTS-blue" alt="Telegram alerts">
  <img src="https://img.shields.io/badge/DOCKER-ready-blue" alt="Docker">
  <img src="https://img.shields.io/badge/2FA-TOTP-blue" alt="2FA TOTP">
</p>

## Catatan legal

> **LEGAL & ETHICAL — BACA INI**
> - Hanya gunakan pada domain/akun/halaman yang **milik Anda sendiri** atau yang Anda punya **izin tertulis** untuk menguji.
> - Jangan menginjeksi payload ke situs pihak ketiga, aplikasi publik, atau sistem orang lain.
> - Versi publik ini **tidak** memasukkan fitur penangkapan password/kredensial, cookie, localStorage/sessionStorage, atau session hijacking. Payload mengirim URL, judul, DOM, User-Agent, referer, dan ukuran layar.
> - Snapshot DOM masih bisa memuat data sensitif dari halaman target. Jangan pakai target yang tidak Anda hakasi.
> - Pengguna bertanggung jawab atas kepatuhan hukum (UU PDP, GDPR, hukum setempat). Alat ini "apa adanya", tanpa jaminan; penulis tidak bertanggung jawab atas penyalahgunaan.

## Fitur

- **Blind XSS collector:** payload unik, endpoint `beacon.php`, dashboard, detail report (DOM + metadata), Notes, profil.
- **2FA Google Authenticator (TOTP):** 8 kode pemulihan sekali pakai, aktifkan per akun.
- **Alert Telegram:** login berhasil/gagal, login menunggu 2FA, 2FA berhasil/gagal, 2FA aktif/dinonaktifkan.
- **Bahasa ID/EN**, foto profil, Notes, CRUD payload.

Versi publik ini sengaja hanya mengumpulkan metadata + DOM. Tidak ada form penangkapan password, tidak ada pengambilan cookie/session.

## Kebutuhan

- Linux (PC/laptop/server), PHP 8.1+ (CLI/FPM), ekstensi `mbstring`, `curl` untuk Telegram (jika tidak ada, butuh `allow_url_fopen=1`).
- Web server Apache2 atau Nginx.
- Folder data writable oleh user PHP (`www-data` di umumnya), **di luar docroot**.
- HTTPS disarankan.

## Struktur

```
spas1xss-clone/        folder app (docroot)
  *.php                app
  lib/                 auth, store, layout, i18n, totp, telegram
  assets/              CSS/JS
  bin/init.php         CLI: buat/reset akun (tidak diakses web)
spas1xss-data/         data JSON + avatars/ + telegram.json (di luar docroot)
```

Folder data dibuat otomatis oleh `config.php` kalau belum ada, tapi lebih aman dibuat manual (lihat di bawah).

## Instalasi dari awal

### Umum

1. Upload/extract folder app ke server. Contoh: `/var/www/spas1xss-clone`.
2. Buat folder data (sibling, di luar docroot):

```bash
sudo mkdir -p /var/www/spas1xss-data
sudo chown www-data:www-data /var/www/spas1xss-data
sudo chmod 750 /var/www/spas1xss-data
```

Ganti `www-data` dengan user PHP (cek `ps aux | grep php-fpm` atau `apache2 -v`).

3. Buat akun admin pertama dari SSH/terminal server, bukan lewat browser:

```bash
cd /var/www/spas1xss-clone
sudo -u www-data php bin/init.php admin
```

Skrip meminta password tersembunyi (minimal 8 karakter). Simpan password. Reset nanti: `sudo -u www-data php bin/init.php admin --update`. Username `admin` hanya contoh; gunakan username kuat.

4. Konfigurasi web server sesuai salah satu bagian Apache2/Nginx/Docker.
5. Buka `https://domain Anda/login.php`, login, aktifkan 2FA, atur Telegram.
6. `bin/init.php` hanya CLI; jangan diakses web.

### Apache2

```bash
sudo apt update
sudo apt install apache2 php libapache2-mod-php php-mbstring php-curl
sudo a2enmod rewrite
```

Buat `/etc/apache2/sites-available/spas1xss.conf`:

```apache
<VirtualHost *:80>
    ServerName spas1.example.com
    DocumentRoot /var/www/spas1xss-clone

    <Directory /var/www/spas1xss-clone>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/spas1xss-error.log
    CustomLog ${APACHE_LOG_DIR}/spas1xss-access.log combined
</VirtualHost>
```

Aktifkan, tes, reload:

```bash
sudo a2ensite spas1xss
sudo a2dissite 000-default   # opsional
sudo apache2ctl configtest
sudo systemctl reload apache2
```

HTTPS:

```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d spas1.example.com
```

Pastikan `spas1xss-data` berada **di luar** `DocumentRoot` (contoh: data `/var/www/spas1xss-data`, docroot `/var/www/spas1xss-clone`). Jangan taruh data di dalam docroot.

### Nginx

```bash
sudo apt update
sudo apt install nginx php-fpm php-mbstring php-curl
sudo systemctl enable --now php8.2-fpm nginx   # sesuaikan versi PHP
```

Buat `/etc/nginx/sites-available/spas1xss`:

```nginx
server {
    listen 80;
    server_name spas1.example.com;
    root /var/www/spas1xss-clone;
    index index.php index.html;

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    location ~ ^/(bin|lib)/ { deny all; }
    location = /config.php { deny all; }
    location ~ /\.(?!well-known) { deny all; }
}
```

Aktifkan:

```bash
sudo ln -s /etc/nginx/sites-available/spas1xss /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

HTTPS:

```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d spas1.example.com
```

Folder data sama seperti di atas: `/var/www/spas1xss-data`, owner `www-data`, di luar root docroot.

### Docker

File `Dockerfile`, `docker-compose.yml`, dan `.env.example` menyertai.

```bash
cp .env.example .env
# edit .env: isi TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID jika mau alert
docker compose up -d --build
docker compose exec --user www-data spas1xss php bin/init.php admin
```

Buka `http://localhost:8080/login.php` (atau domain Anda). Data tersimpan di volume `spas1xss-data`. `docker compose down` tidak menghapus data; `docker compose down -v` menghapus volume (hati-hati). Untuk production, pasang reverse proxy HTTPS dan jangan exposed port tanpa HTTPS.

## Setelah instalasi

### 2FA (Google Authenticator)

1. Login -> avatar kanan atas -> Pengaturan.
2. "Autentikasi dua faktor (2FA)" -> sandi saat ini -> Mulai 2FA.
3. Masukkan key base32 ke Google Authenticator (TOTP); bisa ketik manual.
4. Masukkan kode 6 digit -> Aktifkan 2FA. Simpan 8 kode pemulihan sekali tampil.
5. Login berikutnya: password -> kode 6 digit atau kode pemulihan (satu kali pakai).
6. Nonaktifkan/regenerasi: butuh sandi + kode 2FA saat ini.

2FA default off; aktifkan untuk akun admin.

### Alert Telegram

1. @BotFather -> `/newbot` -> token bot.
2. Kirim `/start` ke bot, lalu ambil chat ID:
   `https://api.telegram.org/bot<TOKEN>/getUpdates` (lihat `chat.id`).
3. Login -> Pengaturan -> "Alert Telegram" -> token, chat ID, username bot (opsional) -> Simpan konfigurasi -> Test kirim.
4. Token disimpan di `spas1xss-data/telegram.json` (0600, di luar docroot) atau env `TELEGRAM_BOT_TOKEN`/`TELEGRAM_CHAT_ID` (lebih aman untuk production). Jangan commit file ini. Username bot opsional (hanya referensi; pengirim memakai token + chat ID).
5. Alert otomatis: login berhasil/gagal, login menunggu 2FA, 2FA berhasil/gagal, 2FA aktif/dinonaktifkan.

## Keamanan & catatan

- Data di `spas1xss-data/` bersifat sensitif (users bcrypt, payloads, reports DOM, token Telegram). Backup; jangan commit; jangan taruh di docroot.
- Beacon unauthenticated; payload slug acak. Jangan publikasikan app tanpa proteksi admin/HTTPS; data report bisa berisi DOM target.
- `bin/`, `lib/`, dan `config.php` ditolak akses web (`.htaccess`/Nginx). `bin/init.php` hanya CLI.
- Pemakaian sah: hanya target milik/izin. Tidak ada fitur kredensial/session. Risiko penyalahgunaan ada pada pengguna.
- Lisensi MIT; lihat `LICENSE.en.md` (utama) dan `LICENSE.id.md`.
--------------------------------------------------------------------------------------------------------------------------------------------

©copyright2026 iamskyXSS⁵ made with 🖤️
