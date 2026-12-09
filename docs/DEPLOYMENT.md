# Panduan Deployment — Huaiwen PC

Target: server **Ubuntu 22.04/24.04 LTS** dengan **Virtualmin** dan web server **Nginx**, PHP-FPM, MySQL/MariaDB.

> Ganti `example.com`, user `huaiwen`, dan path `/home/huaiwen/...` sesuai server Anda.

---

## 1. Persyaratan server

| Komponen | Versi |
|---|---|
| PHP | **8.3** atau lebih baru (Laravel 13 butuh ≥ 8.3) |
| Composer | 2.x |
| MySQL / MariaDB | MySQL 8.0+ / MariaDB 10.6+ |
| Node.js | 20 LTS (hanya untuk build aset; boleh di komputer lokal) |
| Nginx | 1.18+ |

### Extension PHP wajib

`bcmath ctype curl dom fileinfo gd mbstring openssl pdo pdo_mysql tokenizer xml zip intl exif`

```bash
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-gd php8.3-bcmath php8.3-intl php8.3-exif unzip git
php -m | grep -Ei "gd|pdo_mysql|zip|intl|fileinfo"
```

- **GD dengan dukungan WebP** wajib — gambar produk otomatis dikonversi ke WebP. Cek: `php -r 'var_dump(gd_info()["WebP Support"]);'` → `true`.
- Atur `upload_max_filesize = 12M` dan `post_max_size = 16M` di `/etc/php/8.3/fpm/php.ini` (atau via Virtualmin → PHP Options), lalu `sudo systemctl reload php8.3-fpm`.

### Instalasi Composer

```bash
cd ~ && curl -sS https://getcomposer.org/installer -o composer-setup.php
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer
composer --version
```

---

## 2. Membuat Virtual Server di Virtualmin

1. **Virtualmin → Create Virtual Server**
   - Domain utama: `example.com`  — atau subdomain: `pc.example.com` (lihat bagian 9).
   - Aktifkan: *Nginx website*, *MySQL database*, *SSL website*.
2. Virtualmin membuat user Linux (mis. `huaiwen`), home `/home/huaiwen`, dan database.
3. **Edit Databases** → catat nama database, user, dan password (atau buat baru dengan charset `utf8mb4`, collation `utf8mb4_unicode_ci`).

Membuat database manual (opsional):

```sql
CREATE DATABASE huaiwen_pc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'huaiwen_pc'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON huaiwen_pc.* TO 'huaiwen_pc'@'localhost';
FLUSH PRIVILEGES;
```

---

## 3. Upload kode aplikasi

Struktur yang disarankan — kode di luar web root, hanya folder `public` yang diekspos:

```
/home/huaiwen/public_html/huaiwen-pc/        ← kode Laravel
/home/huaiwen/public_html/huaiwen-pc/public  ← document root Nginx
```

```bash
sudo -u huaiwen -i
cd ~/public_html
git clone <url-repository> huaiwen-pc        # atau upload ZIP lalu extract
cd huaiwen-pc
composer install --no-dev --optimize-autoloader
```

### Build aset frontend

Di server (jika Node.js tersedia):

```bash
npm ci && npm run build
```

Atau build di komputer lokal (`npm run build`) lalu upload folder `public/build/` ke server. Font Inter & Plus Jakarta Sans ikut di-*self-host* di `public/build`.

---

## 4. Konfigurasi `.env`

```bash
cp .env.example .env
php artisan key:generate
nano .env
```

Nilai penting untuk produksi:

```dotenv
APP_NAME="Huaiwen PC"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com
APP_TIMEZONE=Asia/Jakarta

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=huaiwen_pc
DB_USERNAME=huaiwen_pc
DB_PASSWORD=GANTI_PASSWORD_KUAT

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
CACHE_STORE=database          # atau redis bila tersedia
QUEUE_CONNECTION=sync         # aplikasi tidak memakai antrian
FILESYSTEM_DISK=public

TRUSTED_PROXIES=127.0.0.1
WARRANTY_RATE_PER_MINUTE=10
WARRANTY_RATE_PER_DAY=200

# Akun administrator awal (hapus ADMIN_PASSWORD setelah seeding!)
ADMIN_NAME="Administrator"
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=
```

> ⚠️ `APP_DEBUG` **harus** `false` di produksi. File `.env` tidak boleh ikut di-commit ke repository.
> `APP_ENV=production` juga membuat `robots.txt` mengizinkan indexing; di environment lain (local/staging) semua halaman diblokir dari mesin pencari.

---

## 5. Migrasi, seeder & akun administrator

```bash
php artisan migrate --force
php artisan db:seed --force
```

`db:seed` di produksi membuat **roles**, **kategori** (Desktop PC, All-in-One PC), **atribut spesifikasi**, dan **super administrator** dari `ADMIN_EMAIL`. Jika `ADMIN_PASSWORD` kosong, password acak dibuat dan **ditampilkan sekali** di terminal — catat lalu ganti setelah login (Admin → Profile & Password).

Data dummy (6 produk + 12 SN, berlabel "(Demo)") **tidak** di-seed di produksi. Bila perlu untuk uji coba:

```bash
php artisan db:seed --class=DemoDataSeeder --force
```

Membuat administrator tambahan dari terminal:

```bash
php artisan huaiwen:create-admin --name="Nama" --email=nama@example.com
```

---

## 6. Storage link & permission folder

```bash
php artisan storage:link

# Pemilik file = user virtual server; PHP-FPM Virtualmin berjalan sebagai user tsb.
chown -R huaiwen:huaiwen ~/public_html/huaiwen-pc
find ~/public_html/huaiwen-pc -type f -exec chmod 644 {} \;
find ~/public_html/huaiwen-pc -type d -exec chmod 755 {} \;
chmod -R 775 storage bootstrap/cache
chmod 600 .env
```

Jika PHP-FPM berjalan sebagai `www-data` (bukan user domain):

```bash
sudo chown -R huaiwen:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

---

## 7. Nginx virtual host

Contoh lengkap: [`docs/nginx/huaiwen-pc.conf`](nginx/huaiwen-pc.conf).

Di Virtualmin: **Web Configuration → Website Options / Edit Configuration Files**:

1. Ubah `root` menjadi `/home/huaiwen/public_html/huaiwen-pc/public`.
2. Pastikan blok berikut ada (front controller Laravel):

   ```nginx
   location / {
       try_files $uri $uri/ /index.php?$query_string;
   }
   location ~ /\.(?!well-known).* { deny all; }
   client_max_body_size 12M;
   ```
3. Sesuaikan `fastcgi_pass` dengan socket PHP-FPM yang dibuat Virtualmin untuk domain tersebut.
4. Uji & reload:

   ```bash
   sudo nginx -t && sudo systemctl reload nginx
   ```

---

## 8. SSL / HTTPS

Virtualmin → pilih domain → **Server Configuration → SSL Certificate → Let's Encrypt**:

1. Centang `example.com` dan `www.example.com`.
2. Klik **Request Certificate**. Virtualmin memperpanjang otomatis.
3. Aktifkan redirect HTTP→HTTPS: **Web Configuration → Website Redirects** atau gunakan blok `return 301` pada contoh konfigurasi.
4. Pastikan `APP_URL=https://example.com` — aplikasi lalu memaksa semua URL (canonical, sitemap, Open Graph) memakai `https://`.

Tanpa Virtualmin: `sudo apt install certbot python3-certbot-nginx && sudo certbot --nginx -d example.com -d www.example.com`.

---

## 9. Domain utama vs subdomain

**Domain utama** (`https://example.com`)
- Buat virtual server untuk `example.com`, `root` → `.../huaiwen-pc/public`, `APP_URL=https://example.com`.

**Subdomain** (`https://pc.example.com`)
- Virtualmin → pilih domain induk → **Create Virtual Server → Sub-server**, domain `pc.example.com`.
- Tambahkan DNS record `A pc → IP server` (Virtualmin membuatnya otomatis bila DNS dikelola Virtualmin).
- Upload kode ke home sub-server (mis. `/home/huaiwen/domains/pc.example.com/public_html/huaiwen-pc`), set `root` ke folder `public` di dalamnya.
- `APP_URL=https://pc.example.com`, request SSL Let's Encrypt untuk `pc.example.com`.

> Jangan memasang aplikasi di sub-folder (`example.com/huaiwen`) — gunakan domain atau subdomain sendiri agar URL, sitemap, dan canonical konsisten.

---

## 10. Optimasi cache Laravel (setiap deploy)

```bash
php artisan optimize          # config, route, view, event cache
php artisan icons:cache       # cache ikon Lucide
```

Setelah mengubah `.env` atau kode, jalankan ulang:

```bash
php artisan optimize:clear && php artisan optimize && php artisan icons:cache
```

Rekomendasi tambahan:
- Aktifkan **OPcache** (`opcache.enable=1`, `opcache.validate_timestamps=0` di produksi lalu reload PHP-FPM setiap deploy).
- Gzip/Brotli dan cache aset statis sudah ada di contoh Nginx.

---

## 11. Queue & scheduler

Aplikasi **tidak membutuhkan** queue worker maupun scheduler: import/export berjalan sinkron dan status garansi dihitung langsung dari tanggal. `QUEUE_CONNECTION=sync` aman digunakan.

Jika kelak menambah job terjadwal, tambahkan cron (Virtualmin → Scheduled Cron Jobs):

```cron
* * * * * cd /home/huaiwen/public_html/huaiwen-pc && php artisan schedule:run >> /dev/null 2>&1
```

---

## 12. Prosedur update / deploy ulang

```bash
cd ~/public_html/huaiwen-pc
php artisan down --refresh=15
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # atau upload public/build hasil build lokal
php artisan migrate --force
php artisan optimize:clear && php artisan optimize && php artisan icons:cache
php artisan up
```

Backup sebelum update: database (Virtualmin → Backup and Restore) dan folder `storage/app/public` (gambar produk, logo).

---

## 13. Google Search Console

1. Buka https://search.google.com/search-console → **Add property → URL prefix** → `https://example.com/`.
2. Pilih metode **HTML tag**, salin nilai `content="…"`.
3. Admin → **SEO Settings** → tempel di *Google Search Console verification code* → **Save** (boleh tempel seluruh tag `<meta>`, kode diekstrak otomatis).
4. Kembali ke Search Console → **Verify**.
5. Menu **Sitemaps** → submit `sitemap.xml`.
6. **URL Inspection** → *Request indexing* untuk homepage dan halaman produk utama.

Catatan: proses crawling, indexing, dan ranking sepenuhnya ditentukan Google (umumnya beberapa hari–minggu). Aplikasi menyiapkan metadata, structured data, sitemap, dan robots.txt agar mudah diindeks, namun tidak dapat menjamin posisi di hasil pencarian.

---

## 14. Checklist pasca-deploy

- [ ] `https://example.com` terbuka dengan gembok SSL, HTTP & www ter-redirect.
- [ ] `APP_DEBUG=false`, `APP_ENV=production`.
- [ ] `https://example.com/robots.txt` berisi `Sitemap:` dan `Disallow: /admin`.
- [ ] `https://example.com/sitemap.xml` valid & berisi produk.
- [ ] Login `/admin/login` berhasil, password awal sudah diganti, `ADMIN_PASSWORD` dihapus dari `.env`.
- [ ] Upload gambar produk berhasil (cek `storage:link` & permission).
- [ ] Pengecekan SN di `/warranty-check` berjalan; percobaan berulang cepat mendapat pesan rate limit.
- [ ] `https://example.com/.env` mengembalikan 403/404.
- [ ] Search Console terverifikasi dan sitemap ter-submit.
