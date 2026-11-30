# ERD: Favorit Produk

## Tabel `product_favorites`

| Kolom | Tipe | Null | Aturan |
|---|---|---|---|
| `id` | BIGINT unsigned | Tidak | Primary key, auto-increment |
| `user_id` | BIGINT unsigned | Tidak | Foreign key ke `users.id`, cascade saat user dihapus |
| `product_id` | BIGINT unsigned | Tidak | Foreign key ke `products.id`, cascade saat produk dihapus |
| `created_at` | TIMESTAMP | Ya | Waktu favorit dibuat |
| `updated_at` | TIMESTAMP | Ya | Waktu favorit diperbarui |

Pasangan (`user_id`, `product_id`) unik: satu pengguna hanya dapat menyimpan
produk yang sama satu kali.

## Relasi

- `users.id` 1 — 0..N `product_favorites.user_id`
- `products.id` 1 — 0..N `product_favorites.product_id`
- Pengguna dan produk berelasi N — N melalui `product_favorites`.
