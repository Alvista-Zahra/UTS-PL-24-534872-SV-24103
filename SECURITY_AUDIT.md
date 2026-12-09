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
  image Debian penuh, berjalan sebagai root, dan membawa git serta composer
  ke image akhir. Sekarang multi-stage berbasis `php:8.3.30-cli-alpine3.23`
  dengan tag versi dipatok; git dan composer hanya ada di tahap build. Kode
  disalin dengan `COPY --chown=www-data:www-data` dan container berjalan
  sebagai `www-data` (baris USER dipertahankan, bukan dihapus).
- Image nginx frontend sebelumnya memakai tag `alpine` mengambang dan port
  80. Versinya dipatok; nginx sekarang berjalan sebagai `nginx` di port 8080.
  `.dockerignore` pada kedua build context menutup `.git`, `.env`,
  `node_modules`, dan pengujian.
- Pemindaian image dengan Trivy 0.69.3 (CRITICAL/HIGH, ignore-unfixed)
  menemukan paket OS rentan yang sudah punya tambalan: busybox dan zlib pada
  image backend, serta 14 CVE nginx (5 CRITICAL, 9 HIGH) pada image frontend.
  Backend diperbaiki dengan `apk upgrade` pada tahap runtime. Pada frontend,
  `apk upgrade` tidak membantu karena paket nginx berasal dari nginx.org dan
  cabang 1.28 sudah tidak dirawat, sehingga image dinaikkan ke
  `nginx:1.30.8-alpine3.24`. Pindai ulang: 0 temuan pada kedua image.
- Compose tidak lagi mem-publish port backend dan cAdvisor: keduanya hanya
  diperlukan antar-container. Port 8080 frontend dipertahankan untuk memakai
  aplikasi; 9090 Prometheus dan 3000 Grafana dipertahankan untuk UI pemantauan.
  Ketiganya dibatasi ke loopback host (127.0.0.1).

## Validasi dan batasan

- Bukti pemeriksaan kredensial: `.env` root ditolak oleh
  `git ls-files --error-unmatch .env` dan `git log --all -- .env` kosong;
  pola assignment rahasia yang umum diperiksa pada seluruh ref Git serta
  berkas terlacak, tanpa menyalin nilainya ke laporan. Tidak ada kecocokan.
- Workflow Trivy ditambahkan untuk setiap push dan jadwal mingguan (Senin
  03:23 UTC), dengan severity `CRITICAL,HIGH` dan `ignore-unfixed`; action
  dikunci ke commit SHA.
- Kedua image berhasil dibangun. `whoami` di container memberi `www-data`
  (backend) dan `nginx` (frontend); backend berstatus healthy dan migrasi
  database berhasil.
- `docker compose config --quiet`, frontend type-check/build, dan 15 tes backend
  (45 assertion) berhasil. Composer audit dan npm audit bersih.
- Trivy lokal (versi 0.69.3, setelan sama dengan workflow): 0 temuan
  vulnerability pada `composer.lock` dan `package-lock.json`, 0 temuan rahasia
  CRITICAL/HIGH, dan 0 misconfiguration pada kedua Dockerfile; pemindaian
  secret mengecualikan `.env` lokal.
- Pemindaian dependensi pertama menemukan 3 HIGH yang dapat diperbaiki: dua
  advisori Laravel (`CVE-2026-142610`, `CVE-2026-142612`) dan satu
  `follow-redirects` (`CVE-2026-116689`). Laravel dinaikkan ke 12.76.0 dan
  `follow-redirects` ke 1.16.3. Composer audit juga menemukan `symfony/yaml`
  rentan (`CVE-2026-123792`); versinya dinaikkan ke 7.4.25.
- Workflow belum dijalankan di GitHub karena runner Actions organisasi sedang
  tidak aktif; file workflow tersedia untuk dijalankan saat runner pulih.

## Sengaja dibiarkan

- `privileged: true` pada cAdvisor serta mount host yang read-only tetap
  diperlukan untuk metrik host/container pada konfigurasi saat ini, tetapi
  memperbesar dampak kompromi cAdvisor. Batasi akses host/daemon dan evaluasi
  penggantian jika metrik tersebut tidak dibutuhkan.
- Versi image tetap berupa tag versi yang dipatok, bukan digest; tag versi
  mencegah upgrade tak disengaja tetapi bukan jaminan identitas artefak.
  Karena itu `apk upgrade` di Dockerfile membuat hasil build bergantung pada
  waktu build; itu diterima agar tambalan OS terbaru ikut masuk.
- Folder `database/` pada backend tetap dimiliki `www-data` karena SQLite
  perlu menulis file journal di folder yang sama; kode lain tetap milik root.
- `APP_ENV=local` dan `APP_DEBUG=true` tetap untuk penggunaan UTS lokal saja;
  keduanya harus diubah sebelum aplikasi dipublikasikan.
- Kredensial Grafana dan database yang telah diganti pada `.env` tidak otomatis
  mengganti password pada volume yang sudah diinisialisasi (database sempat
  menolak login sampai volume dibuat ulang). Ubah password melalui aplikasinya
  atau buat ulang volume hanya setelah mencadangkan data.