# Panduan Deploy UndanganKu (Laravel 11) ke Server Sendiri

Aplikasi ini adalah platform SaaS undangan pernikahan digital fullstack berbasis **Laravel 11** (tanpa payment gateway) yang mencakup:
- **Landing Page Komersial** (`/`)
- **Live Demo Multi-Tema** (`/demo`, `/demo/japandi`, `/demo/javanese`, `/demo/botanical`, `/demo/bali`, `/demo/celestial`)
- **Halaman Undangan Publik** (`/u/{slug}?p=Bapak&n=Budi+Santoso`) dengan RSVP & Buku Tamu native database
- **Dashboard Pengguna** (`/dashboard`) untuk mengisi konten undangan (Tema, Mempelai, Akad/Resepsi, Maps, Our Story berlatar blur dinamis, Video Prewed, Galeri, Amplop Digital) serta mengelola **Daftar Tamu (Nama, Nomor Telepon, WhatsApp)** dan kirim undangan WA 1-klik.

---

## 0. Jalankan Cepat dengan Docker Compose (Lokal / VPS)

```bash
cd /home/daffa/wedding-invitation/daffakhairyal.github.io/wedding-saas
docker compose up -d --build
```

Container akan otomatis:
- Menyalakan **Nginx** (`:8080`), **PHP 8.3-FPM**, **MySQL 8.0** (`:3307`), dan **phpMyAdmin** (`:8081`).
- Membuat symlink `public/storage`, menjalankan `php artisan migrate`, dan mengisi data demo awal (`demo@undanganku.id` / `password`).

Akses di browser:
- Aplikasi: `http://localhost:8080`
- Live Demo 5 Tema: `http://localhost:8080/demo`
- phpMyAdmin: `http://localhost:8081` (user `undanganku`, password `secret`)

---

## 1. Persyaratan Server
- PHP >= 8.2 (ekstensi: `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `fileinfo`, `openssl`)
- MySQL / MariaDB (atau PostgreSQL)
- Composer
- Web server: Nginx atau Apache (document root diarahkan ke folder `public/`)

---

## 2. Langkah Deploy di VPS / Server

### A. Upload / Clone proyek `wedding-saas` ke server
Misalnya ke `/var/www/undanganku`.

### B. Install dependensi PHP (production)
```bash
cd /var/www/undanganku
composer install --no-dev --optimize-autoloader
```

### C. Konfigurasi `.env`
```bash
cp .env.example .env
php artisan key:generate
```
Edit `.env` dan sesuaikan domain & database server Anda:
```env
APP_NAME="UndanganKu"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=undanganku
DB_USERNAME=root
DB_PASSWORD=password_mysql_anda

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

### D. Migrasi Database & Data Demo Awal
```bash
php artisan migrate --seed --force
php artisan storage:link
```
> **Akun Demo bawaan hasil seeder:**
> - Email: `demo@undanganku.id`
> - Password: `password`
> - Link undangan demo tersimpan: `https://domain-anda.com/u/daffa-diva`

### E. Permission Folder & Optimasi Cache
```bash
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 3. Contoh Konfigurasi Nginx
```nginx
server {
    listen 80;
    server_name domain-anda.com;
    root /var/www/undanganku/public;

    index index.php index.html;

    client_max_body_size 15M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
Lalu aktifkan SSL gratis dengan Certbot:
```bash
sudo certbot --nginx -d domain-anda.com
```
