# Foto produk untuk HuaiwenProductSeeder

Taruh satu foto utama per produk di folder ini, dengan nama file = **Model Number** di label kemasan:

| Model Number | Nama file |
|---|---|
| MA008 | `MA008.jpg` |

- Format: `.jpg`, `.jpeg`, `.png` atau `.webp`, minimal 300×300 px (disarankan ≥ 1000 px).
- Saat seeding, foto otomatis dikonversi ke WebP + thumbnail dan disimpan di `storage/app/public/products`.
- Produk yang sudah punya foto (misalnya di-upload lewat Admin) tidak akan ditimpa.
- Tanpa foto, website menampilkan ilustrasi placeholder.
