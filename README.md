# Qavya — Platform SaaS Undangan Digital Multi-Acara (Laravel 11 + DOKU)

Platform SaaS undangan digital siap komersialisasi untuk **EO, WO, MUA, korporat, maupun personal** yang mendukung **Pernikahan, Acara Resmi/Korporat (Summit/Gala/Seminar), Pesta & Ulang Tahun, hingga Aqiqah & Syukuran** — lengkap dengan **10 tema interaktif** (termasuk tema ala Netflix, Spotify, Executive Summit, Neon Soirée, & Serene Syukuran), efek parallax mobile & desktop, pembayaran **DOKU Checkout**, panel **Superadmin**, promo **bonus gratis setelah transaksi pertama**, voucher diskon, dan program **Affiliate Referral (komisi 10%)**.

---

## Fitur Utama

### 1. 10 Tema Undangan Multi-Acara Siap Pakai (Ganti 1-Klik)
**Kategori Pernikahan (7 Tema):**
- **Japandi Arch & Warm Sun** — Parallax 5-layer taman & paviliun travertine
- **Royal Javanese Heritage** — Parallax Pendopo Joglo, Merapi senja & pohon kamboja
- **Botanical Sage Garden** — Parallax gerbang bunga mawar putih terbuka
- **Bali Sunset & Terracotta** — Parallax pantai senja Bali, palem & villa sunset
- **Celestial Midnight Gala** — Parallax malam berbintang, lentera & bokeh emas
- **Cinema Stream (ala Netflix)** — Layar *"Siapa yang menonton?"*, intro tirai sinematik, billboard Top 10 & episode kisah cinta
- **Wedding Playlist (ala Spotify)** — Cover *Now Playing*, intro piringan vinyl berputar, tracklist acara, lirik kisah cinta & pemutar musik lengket di bawah layar

**Kategori Non-Pernikahan (3 Tema Baru):**
- **Executive Summit & Formal Gala (`corporate`)** — Undangan resmi korporat, seminar, pelantikan, & gala dinner bernuansa Navy & Champagne Gold dengan **Rundown Timeline** & konfirmasi delegasi
- **Neon Soirée & Birthday Bash (`party`)** — Cover **VIP Digital Party Pass** bernuansa Midnight Neon & Magenta untuk ulang tahun, Sweet 17, anniversary, & rooftop gathering
- **Serene Aqiqah & Syukuran (`syukuran`)** — Desain lengkung Pearl & Emerald Sage lengkap dengan **Ayat Suci & Doa Aqiqah (Arab Amiri)**, susunan acara tasyakuran, & doa restu

### 2. Fitur Undangan & Dashboard User (Multi-Acara & Multi-Klien)
- **1 Akun = Banyak Undangan & Jenis Acara** — Cocok untuk EO, WO, MUA, & Korporat (pindah kelola undangan langsung dari sidebar; form otomatis menyesuaikan Pernikahan vs Non-Pernikahan).
- **Section Ayat & Rohani Lintas Agama** — Tepat setelah tab Umum & Tema, lengkap dengan preset cepat (Islam QS. Ar-Rum:21 & Adz-Dzariyat:49 dengan tulisan Arab font *Amiri*, Kristen, Katolik, Hindu, Buddha, Universal) & live preview.
- **Informasi Acara + Dresscode** — Akad, Resepsi, Google Maps, plus **Dresscode** (pilihan beberapa warna + preset palet + upload beberapa foto contoh busana dengan Lightbox zoom).
- **Our Story, Video Pre-Wedding, Galeri HD, Amplop Digital & QRIS**.
- **Daftar Tamu & Kirim WhatsApp 1-Klik** — Bulk import, ekspor CSV, template WA personal, serta fitur opsional **Mode Privat (1 Undangan = 1 Perangkat)** lengkap dengan pengecualian tamu **Rombongan (Multi-Device)** & tombol Reset Perangkat.
- **RSVP & Buku Tamu Scrollable** — Dilindungi anti-spam (honeypot, rate-limit, anti-duplikat).
- **Lupa & Reset Password** — `/forgot-password` & `/reset-password/{token}`.

### 3. Payment Gateway DOKU, Superadmin & Affiliate
- **Pembayaran per Pasangan via DOKU Checkout (Jokul)** — User isi data pasangan dulu, lalu bayar via QRIS / Virtual Account / E-Wallet DOKU. Jika `DOKU_CLIENT_ID` & `DOKU_SECRET_KEY` kosong, otomatis memakai **DOKU Sandbox Simulator** lokal untuk uji coba.
- **Panel Superadmin (`/admin`):**
  - **Paket & Harga (`/admin/packages`)** — Atur harga & **toggle switch ON/OFF tiap fitur** per paket (tema premium, mode privat, video, galeri, musik custom, batas tamu/foto, bonus gratis per paket) — otomatis ditegakkan di sistem & sinkron ke Landing Page.
  - **Dashboard Bonus Gratis Pasangan (`/admin/bonus-promo`)** — Aktif/nonaktifkan fitur **Gratis 3 Pasangan Setelah Transaksi Pertama**, ubah jumlah gratis, pantau & sesuaikan kuota per user.
  - **Diskon & Voucher (`/admin/discounts`)** — Buat kode promo persen/nominal, min. transaksi, batas kuota & masa berlaku.
  - **Transaksi DOKU (`/admin/orders`)** — Pantau invoice & verifikasi manual darurat.
  - **Affiliate & Komisi (`/admin/affiliates`)** — User daftar pakai kode referral dapat diskon di transaksi pertama; pemberi kode referral dapat **komisi 10%** dari transaksi pertama user baru tersebut, lengkap dengan **kode bank + rekening pencairan** & tombol **Tandai Cair**.

---

## Struktur Direktori

```text
.
├── docker-compose.yml          # Orkestrasi Docker (app, nginx, mysql, phpmyadmin)
├── README.md                   # Panduan instalasi & deploy ini
└── wedding-saas/               # Aplikasi Laravel 11
    ├── .env.example
    ├── Dockerfile
    ├── docker/
    │   ├── entrypoint.sh
    │   ├── nginx/default.conf
    │   └── php/uploads.ini
    ├── app/
    ├── database/migrations/
    ├── public/
    └── resources/views/
```

---

## Menjalankan di Lokal (Docker)

Pastikan **Docker** dan **Docker Compose** sudah terpasang. Semua perintah dijalankan dari **folder root** (tempat `docker-compose.yml` berada).

### 1. Siapkan file `.env`
```bash
cp wedding-saas/.env.example wedding-saas/.env
```
Sesuaikan konfigurasi di `wedding-saas/.env` bila diperlukan (untuk uji lokal tanpa API key DOKU, biarkan `DOKU_CLIENT_ID` kosong agar otomatis menggunakan simulator lokal).

### 2. Build & Jalankan Container
```bash
docker compose up -d --build
```
Container `undanganku-app` akan otomatis memasang `vendor` (jika belum ada), membuat `APP_KEY` & symlink `storage`, menunggu MySQL siap, menjalankan `php artisan migrate --force`, dan mengisi data awal (`db:seed`).

> Ingin menyalakan **phpMyAdmin** di port `8081` juga? Jalankan:
> ```bash
> docker compose --profile tools up -d
> ```

### 3. Akses Aplikasi
- **Landing Page:** http://localhost:8787
- **Live Demo Tema:** http://localhost:8787/demo/japandi (tersedia 10 tema: `japandi`, `javanese`, `botanical`, `bali`, `celestial`, `netflix`, `spotify`, `corporate`, `party`, `syukuran`)
- **Dashboard User:** http://localhost:8787/login
- **Panel Superadmin:** http://localhost:8787/admin
- **MySQL Forward Port (lokal):** `127.0.0.1:3301`
- **phpMyAdmin (opsional `--profile tools`):** http://localhost:8081

### Akun Default Hasil Seeder
| Role | Email | Password |
| :--- | :--- | :--- |
| **Superadmin** | `admin@undanganku.id` | `admin123` |
| **Demo EO/WO** | `demo@undanganku.id` | `password` |

> **Penting:** Segera ubah password Superadmin sebelum aplikasi dibuka untuk publik!

---

## Panduan Deploy ke Server Production (VPS Ubuntu / Debian)

### 1. Clone & Siapkan Environment
```bash
git clone <URL_REPO_ANDA> undanganku
cd undanganku
cp wedding-saas/.env.example wedding-saas/.env
nano wedding-saas/.env
```

Ubah variabel penting berikut di `wedding-saas/.env`:
```env
APP_NAME="Qavya"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domainanda.com

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=undanganku
DB_USERNAME=undanganku
DB_PASSWORD=GANTI_PASSWORD_KUAT_DISINI

# SMTP Email (wajib agar fitur Lupa / Reset Password mengirim email asli)
MAIL_MAILER=smtp
MAIL_HOST=smtp.domainanda.com
MAIL_PORT=587
MAIL_USERNAME=noreply@domainanda.com
MAIL_PASSWORD=PASSWORD_SMTP_ANDA
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@domainanda.com"
MAIL_FROM_NAME="${APP_NAME}"

# DOKU Checkout Production (Jokul)
DOKU_CLIENT_ID=BRN-XXXX-XXXXXXXXX
DOKU_SECRET_KEY=SK-XXXXXXXXXXXXXXXXXXXX
DOKU_IS_PRODUCTION=true
DOKU_PAYMENT_DUE_MINUTES=60
```

> Untuk mengubah password root MySQL & port yang di-ekspos Docker, buat file `.env` kecil di **root** (sebelah `docker-compose.yml`):
> ```env
> APP_PORT=8787
> DB_FORWARD_PORT=3301
> DB_DATABASE=undanganku
> DB_USERNAME=undanganku
> DB_PASSWORD=GANTI_PASSWORD_KUAT_DISINI
> DB_ROOT_PASSWORD=GANTI_ROOT_PASSWORD_KUAT
> AUTO_SEED=true
> ```
> *(Setelah deploy pertama berhasil, ubah `AUTO_SEED=false` agar seeder tidak dijalankan ulang.)*

### 2. Jalankan Docker Compose di Server
```bash
docker compose up -d --build
```

### 3. Optimasi Cache Laravel (Selalu Jalankan sebagai `www-data`!)
```bash
docker exec -u www-data undanganku-app php artisan config:cache
docker exec -u www-data undanganku-app php artisan route:cache
docker exec -u www-data undanganku-app php artisan view:cache
```

### 4. Pasang Reverse Proxy Nginx + SSL HTTPS (Certbot)
Contoh konfigurasi `/etc/nginx/sites-available/undanganku`:
```nginx
server {
    listen 80;
    server_name domainanda.com www.domainanda.com;
    client_max_body_size 25M;

    location / {
        proxy_pass http://127.0.0.1:8787;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```
Aktifkan site & pasang SSL gratis Let's Encrypt:
```bash
sudo ln -s /etc/nginx/sites-available/undanganku /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d domainanda.com -d www.domainanda.com
```

### 5. Konfigurasi DOKU Dashboard (Webhook & QRIS)
1. Login ke **DOKU Dashboard** (Sandbox / Production).
2. Buka **Developers → API Keys**, salin `Client-Id` & `Secret Key` ke `wedding-saas/.env`.
3. Daftarkan **HTTP Notification / Webhook URL**:
   ```text
   https://domainanda.com/webhooks/doku
   ```
4. Untuk mengaktifkan **QRIS**, buka **Settings → Service → Add Service → QR Payment → QRIS → Activate**.

---

## Perintah Pemeliharaan & Troubleshooting

- **Update kode terbaru di server:**
  ```bash
  git pull
  docker exec -u www-data undanganku-app php artisan migrate --force
  docker exec -u www-data undanganku-app php artisan optimize:clear
  docker exec -u www-data undanganku-app php artisan config:cache
  docker exec -u www-data undanganku-app php artisan route:cache
  docker exec -u www-data undanganku-app php artisan view:cache
  ```
- **Jika muncul `Permission denied` pada folder `storage/`:**
  ```bash
  docker exec undanganku-app sh -c "chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache"
  ```
- **Melihat log aplikasi:**
  ```bash
  docker compose logs -f app
  ```
