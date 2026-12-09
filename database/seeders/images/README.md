# Foto produk untuk HuaiwenProductSeeder

Taruh satu foto utama per produk di folder ini, dengan nama file = model number:

| Produk | Nama file |
|---|---|
| Huaiwen All-in-One PC Curve | `HW-AIO-C24.jpg` |
| Huaiwen All-in-One PC Core i5 | `HW-AIO-I5.jpg` |
| Huaiwen All-in-One PC Pro | `HW-AIO-PRO.jpg` |
| Huaiwen All-in-One PC Full Set with UPS | `HW-AIO-UPS.jpg` |
| Huaiwen Mini Desktop PC | `HW-MINI-PC.jpg` |
| Huaiwen Gaming Desktop PC X99 | `HW-GMG-X99.jpg` |

- Format: `.jpg`, `.jpeg`, `.png` atau `.webp`, minimal 300×300 px (disarankan ≥ 1000 px).
- Saat seeding, foto otomatis dikonversi ke WebP + thumbnail dan disimpan di `storage/app/public/products`.
- Produk yang sudah punya foto (misalnya di-upload lewat Admin) tidak akan ditimpa.
- Tanpa foto, website menampilkan ilustrasi placeholder.
