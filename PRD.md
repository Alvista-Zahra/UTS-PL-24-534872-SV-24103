# PRD: Favorit Produk

## Masalah
Pengguna yang masuk belum dapat menandai produk untuk ditinjau kembali dengan
cepat. Favorit menjadi daftar pengingat pribadi tanpa mengubah inventori.

## Penggunanya siapa
Pengguna Gudangku yang sudah masuk dan ingin menyimpan produk dari katalog.

## Out of scope
Favorit tidak membuat pesanan, tidak mengunci atau mengurangi stok, dan tidak
dibagikan antar-pengguna.

## Acceptance criteria
- Pengguna terautentikasi dapat menyimpan produk dan melihatnya di daftar
  favoritnya; pengguna lain tidak melihat daftar tersebut.
- Menyimpan produk yang sama untuk kedua kalinya oleh pengguna yang sama ditolak
  dengan HTTP 409.
- Menyimpan favorit tidak mengubah jumlah stok produk.
- Menghapus favorit mengembalikan HTTP 204; produk yang dihapus menghapus
  favorit terkait melalui foreign key.
- Permintaan daftar, simpan, atau hapus favorit tanpa autentikasi ditolak
  dengan HTTP 401.
