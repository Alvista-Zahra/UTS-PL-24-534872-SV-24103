# Plan: Favorit Produk

Setiap langkah memiliki hasil yang dapat diverifikasi secara terpisah. Satu
langkah = satu commit; commit dibuat berurutan, tanpa mengubah commit tes merah
agar tes hijau.

1. **Menetapkan kebutuhan** — `PRD.md` dan plan ini memuat empat bagian PRD,
   aturan bisnis, acceptance criteria terukur, dan urutan commit. Lulus jika
   semua bagian dan sekurangnya tiga kriteria ada. Commit:
   `docs: define personal product favorites`
2. **Menetapkan bentuk data** — `erd.md` menjelaskan tabel, kolom, dan relasi;
   migrasi menegakkan kunci gabungan serta foreign key cascade. Lulus jika
   migrasi dapat dijalankan dan constraint tercatat di skema. Commit:
   `feat: add product favorites persistence`
3. **Menetapkan kontrak API** — `openapi.yaml` mendeskripsikan endpoint favorit,
   skema payload, dan seluruh response sukses/error. Lulus jika dokumen YAML
   memuat operasi daftar, simpan, hapus dan kode statusnya. Commit:
   `docs: specify product favorites API`
4. **Membuktikan kriteria sebelum kode** — tes fitur mengirim penyimpanan
   favorit duplikat dan mengharapkan HTTP 409. Lulus jika tes ter-commit dan
   gagal karena endpoint belum tersedia. Commit:
   `test: require favorite duplicates to be rejected`
5. **Membangun fitur** — API terlindungi autentikasi dan kontrol favorit di
   frontend; tes acceptance yang sama harus hijau tanpa perubahan tes. Lulus
   jika suite tes backend dan build frontend sukses. Commit:
   `feat: add product favorites UI and API`
6. **Mendemonstrasikan hasil** — jalankan layanan dengan Docker Compose,
   tunjukkan favorit bekerja dari frontend, dan simpan bukti di `pictures/`.
   Lulus jika frontend dapat menyimpan dan membatalkan favorit serta bukti
   demo tersimpan. Commit:
   `docs: capture docker favorites demo`
