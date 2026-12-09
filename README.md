# Huaiwen PC — Corporate Product Catalog & Warranty Verification

Website resmi Huaiwen PC: katalog **Desktop PC** dan **All-in-One PC**, pengecekan **spesifikasi & garansi berdasarkan Serial Number (SN)**, serta dashboard administrator lengkap.

**Stack:** Laravel 13 · PHP 8.3 · MySQL/MariaDB · Blade · Tailwind CSS 4 · Alpine.js · Lucide Icons · Chart.js · OpenSpout (Excel/CSV) · PHPUnit

---

## Fitur

### Website publik
| Halaman | URL |
|---|---|
| Homepage (hero, kategori, produk unggulan, keunggulan, banner cek garansi, about) | `/` |
| Katalog produk (filter kategori, search nama/model, sorting, pagination) | `/products` |
| Halaman kategori | `/products/category/desktop-pc`, `/products/category/all-in-one-pc` |
| Detail produk (spesifikasi dinamis, fitur, info garansi, Contact Support) | `/products/{slug}` |
| **Warranty Check / verifikasi SN** | `/warranty-check` |
| About Us · Contact Us | `/about-us` · `/contact-us` |
| Sitemap XML · Robots | `/sitemap.xml` · `/robots.txt` |

### Verifikasi garansi (fitur utama)
- Pencarian **exact match** SN (tidak case-sensitive, spasi diabaikan) — tidak ada pencarian parsial, sehingga SN lain tidak bisa ditebak/di-enumerasi.
- Status **Active / Expired / Pending / Invalid** **selalu dihitung dari tanggal** (tidak disimpan di database).
- Tanggal akhir = tanggal mulai + durasi bulan (otomatis), sisa hari dihitung otomatis.
- Hanya data publik yang ditampilkan — nama pelanggan, tanggal beli, dan catatan internal **tidak pernah** dikirim ke publik.
- Rate limit per IP (default 10/menit, 200/hari), respons `noindex` + `no-store`, tidak ada API publik daftar SN.
- Progressive enhancement: dengan JS hasil dimuat via AJAX (loading skeleton); tanpa JS form tetap berfungsi.

### Dashboard administrator (`/admin`)
- **Dashboard**: total produk, Desktop, AIO, SN terdaftar, garansi aktif/expired/pending, grafik status garansi, produk per kategori, registrasi SN 6 bulan, produk paling banyak didaftarkan.
- **Product Management**: CRUD, upload gambar (re-encode ke WebP + thumbnail), status Draft/Published, featured, SEO per produk, **spesifikasi dinamis** (tambah/hapus/urutkan baris, highlight).
- **Product Categories** & **Product Specifications** (master atribut spesifikasi).
- **Serial Number Management**: CRUD, SN unik, model mengikuti produk, tanggal akhir & status dihitung live, data internal (pelanggan, tanggal beli, catatan).
- **Warranty Management**: filter Active/Pending/Expired, produk, rentang tanggal (start/end), pencarian SN, detail garansi.
- **Import / Export**: import SN dari **Excel (.xlsx) / CSV** dengan validasi per baris + laporan baris berhasil/gagal, opsi update SN yang sudah ada, template unduhan, export SN & produk ke XLSX/CSV (aman dari formula injection).
- **Administrators** & **Roles & Permissions** (4 role bawaan, role kustom).
- **Activity Logs** (login, gagal login, perubahan data, import, export, pengaturan).
- **Website Settings** (identitas, logo, favicon, hero, about/visi/misi, kontak, sosial media) & **SEO Settings** (title/description default, OG image, verifikasi Google Search Console & Bing, panduan GSC).

### SEO
Title & meta description unik per halaman, canonical, meta robots, Open Graph, Twitter Card, heading terstruktur (satu H1), alt text di semua gambar, URL bersih, breadcrumb, JSON-LD **Organization, WebSite (SearchAction), Product, BreadcrumbList** (tanpa harga/rating/review palsu), sitemap otomatis, robots.txt dinamis (non-produksi otomatis `Disallow: /`).

### Keamanan
CSRF, escaping Blade (XSS), Eloquent/query binding (SQL injection), Form Request validation, middleware `auth` + `admin`, Gate permission + Policy, password hashing (bcrypt) & kebijakan password kuat, rate limiting (login, cek SN, import), upload aman (validasi tipe & dimensi, re-encode GD, SVG ditolak), activity log, session regenerate, security headers, tidak ada password yang di-hardcode.

---

## Instalasi lokal (Laragon / Windows)

```powershell
cd D:\laragon\www\huaiwen-pc
composer install
npm install
copy .env.example .env      # lalu sesuaikan DB_* dan ADMIN_*
php artisan key:generate
php artisan migrate --seed  # roles, kategori, atribut spesifikasi, super admin + data demo (non-produksi)
php artisan storage:link
npm run build               # atau: npm run dev
php artisan serve           # http://127.0.0.1:8000  — atau via Laragon: http://huaiwen-pc.test
```

**Akun admin awal** dibuat dari `ADMIN_EMAIL` / `ADMIN_PASSWORD` di `.env`. Jika `ADMIN_PASSWORD` kosong, password acak dicetak sekali di terminal saat seeding. Membuat admin lain: `php artisan huaiwen:create-admin`.

**Data demo** (berlabel "(Demo)"): 3 Desktop PC, 3 All-in-One PC, 12 SN dengan status campuran, mis. `HWPC20260001` (aktif, 01 Jan 2026 – 01 Jan 2028), `HWPC20240004` (expired), `HWPC20260005` (pending).

## Testing

```powershell
php artisan test
```

67 test (413 assertion) mencakup: login/logout & rate limit login, CRUD produk + upload gambar + validasi file, CRUD kategori & atribut spesifikasi, tambah/edit/hapus SN, SN duplikat, pencarian SN (ditemukan/tidak/parsial/AJAX), perhitungan garansi (aktif, expired, pending, batas tanggal, overflow bulan), import CSV/XLSX + laporan gagal, export & template, metadata SEO/JSON-LD, sitemap, robots, verifikasi GSC, XSS/SQL injection, security headers, permission per role, manajemen admin & role, settings. Test memakai SQLite in-memory (database MySQL tidak tersentuh).

## Deployment

Lihat **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)** (Ubuntu + Virtualmin + Nginx, SSL, domain utama & subdomain, optimasi, Google Search Console) dan contoh konfigurasi **[docs/nginx/huaiwen-pc.conf](docs/nginx/huaiwen-pc.conf)**.

## Struktur penting

```
app/Enums/WarrantyStatus.php          Status garansi + label/warna
app/Models/WarrantyRecord.php         Perhitungan tanggal akhir, status, sisa hari, scope status
app/Services/SerialImportService.php  Import Excel/CSV + validasi per baris
app/Services/ImageService.php         Upload aman → WebP + thumbnail
app/Support/Seo.php                   Meta, OG, canonical, breadcrumb, JSON-LD
app/Http/Controllers/WarrantyCheckController.php  Endpoint publik cek SN
app/Http/Controllers/Admin/*          Dashboard & seluruh modul admin
config/permissions.php                Daftar permission (Gate)
resources/views/components/*          Komponen Blade reusable (product card, form, badge, dll.)
database/seeders/*                    Roles, katalog, admin awal, data demo
tests/                                Feature & unit tests
```
