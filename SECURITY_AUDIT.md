# Audit keamanan

Audit 9 Desember 2026. Perbaikan di-commit ke branch main (commit a703501 dan sesudahnya).

## Pemeriksaan dan temuan

- Ditemukan empat kredensial lokal pada `.env` root: kunci aplikasi dan
  password database/Grafana. Nilainya diganti terlebih dahulu dengan nilai
  acak. `.env` diabaikan Git; berkas itu tidak terlacak dan pencarian riwayat
  untuk berkas tersebut tidak menemukan commit yang memuatnya.
- `.gitignore` root ternyata berisi sintaks PowerShell, bukan pola ignore
  langsung; pola di dalamnya bekerja sebagian secara kebetulan. Isinya
  diperbaiki menjadi aturan Git yang valid, mengecualikan `.env` dan
  mengizinkan `.env.example`. Contoh konfigurasi root ditambahkan tanpa
  nilai rahasia.
- Dockerfile backend sebelumnya memakai tag PHP dan Composer yang mengambang,
  berjalan sebagai root, dan tidak menetapkan kepemilikan file runtime.
  Tag versi dipatok, ownership `storage`, `bootstrap/cache`, dan `database`
  disetel untuk `www-data`, lalu container berjalan sebagai pengguna itu.
- Image nginx frontend sebelumnya memakai tag `alpine` mengambang dan port
  80. Versinya dipatok; nginx sekarang berjalan sebagai `nginx` di port 8080.
  `.dockerignore` pada kedua build context menutup `.git`, `.env`,
  `node_modules`, dan pengujian.
- Compose tidak lagi mem-publish port backend dan cAdvisor: keduanya hanya
  diperlukan antar-container. Port 8080 frontend dipertahankan untuk memakai
  aplikasi; 9090 Prometheus dan 3000 Grafana dipertahankan untuk UI pemantauan.
  Ketiganya dibatasi ke loopback host.

## Validasi dan batasan

- Bukti pemeriksaan kredensial: `.env` root ditolak oleh
  `git ls-files --error-unmatch .env` dan `git log --all -- .env` kosong;
- pola assignment rahasia yang umum diperiksa pada seluruh ref Git serta
  berkas terlacak, tanpa menyalin nilainya ke laporan. Tidak ada kecocokan.
- Workflow Trivy ditambahkan untuk setiap push dan jadwal mingguan (Senin
  03:23 UTC), dengan severity `CRITICAL,HIGH` dan `ignore-unfixed`.
- Kedua image berhasil dibangun. `whoami` di container memberi `www-data`
  (backend) dan `nginx` (frontend); ketiga direktori runtime backend terbukti
  writable dan `nginx -t` berhasil.
- `docker compose config --quiet`, frontend type-check/build, dan 15 tes backend
  (45 assertion) berhasil. Composer audit dan npm audit bersih.
- Hasil Trivy lokal
  memakai versi 0.69.3 dan setelan workflow (CRITICAL/HIGH,
  `ignore-unfixed`). Setelah dependensi diperbarui, hasil akhir: 0 temuan
  vulnerability pada `composer.lock` dan `package-lock.json`, 0 temuan rahasia
  CRITICAL/HIGH, dan 0 misconfiguration pada kedua Dockerfile. Pemindaian
  secret mengecualikan `.env` lokal.
- Pemindaian pertama menemukan 3 HIGH yang dapat diperbaiki: dua advisori
  Laravel (`CVE-2026-142610`, `CVE-2026-142612`) dan satu `follow-redirects`
  (`CVE-2026-116689`). Laravel dinaikkan ke 12.76.0 dan `follow-redirects`
  ke 1.16.3. Composer audit juga menemukan `symfony/yaml` rentan
  (`CVE-2026-123792`); versinya dinaikkan ke 7.4.25. Composer dan npm audit
  kini bersih.
- Workflow belum dijalankan di GitHub karena runner Actions organisasi sedang
  tidak aktif; file workflow tersedia untuk dijalankan saat runner pulih.

## Sengaja dibiarkan

- `privileged: true` pada cAdvisor serta mount host yang read-only tetap
  diperlukan untuk metrik host/container pada konfigurasi saat ini, tetapi
  memperbesar dampak kompromi cAdvisor. Batasi akses host/daemon dan evaluasi
  penggantian jika metrik tersebut tidak dibutuhkan.
- Versi image tetap berupa tag versi yang dipatok, bukan digest; tag versi
  mencegah upgrade tak disengaja tetapi bukan jaminan identitas artefak.
- `APP_ENV=local` dan `APP_DEBUG=true` tetap untuk penggunaan UTS lokal saja;
  keduanya harus diubah sebelum aplikasi dipublikasikan.
- Kredensial Grafana yang telah diganti pada `.env` tidak otomatis mengganti
  password volume Grafana yang sudah diinisialisasi. Ubah password melalui
  Grafana atau buat ulang volume hanya setelah mencadangkan data.
