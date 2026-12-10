# Foto produk untuk HuaiwenProductSeeder

Nama file mengikuti **Model Number** di label kemasan:

| Jenis | Nama file | Contoh |
|---|---|---|
| Foto utama | `{MODEL}.jpg` | `MA008.jpg` |
| Foto galeri | `{MODEL}-2.jpg` sampai `{MODEL}-9.jpg` | `MA008-2.jpg`, `MA008-3.jpg` |

- Format: `.jpg`, `.jpeg`, `.png` atau `.webp`, minimal 300×300 px (disarankan ≥ 1000 px).
- Saat seeding, foto otomatis dikonversi ke WebP + thumbnail dan disimpan di `storage/app/public/products`.
- Produk yang sudah punya foto utama / galeri (misalnya di-upload lewat Admin) tidak akan ditimpa.
- Tanpa foto utama, website menampilkan ilustrasi placeholder.

Sumber foto: toko resmi HUAIWEN PC Store di Tokopedia (MA008, HW-AIO-I5, HW-AIO-PRO,
HW-AIO-UPS, HW-MINI-PC, HW-GMG-X99). Foto listing yang klaimnya tidak sesuai spesifikasi
produk (mis. prosesor/VGA/OS berbeda) sengaja tidak dipakai.
