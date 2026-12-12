# Menjalankan WA Gateway di Windows dengan Laragon

Panduan ini menggunakan konfigurasi Laragon yang menjalankan Apache, PHP 8.4 Thread Safe, dan MySQL 8.0 pada port 3307. Docker tidak diperlukan.

## Runtime yang dibutuhkan

- Laragon dengan Apache aktif dan PHP 8.4 CLI/Apache terpilih.
- Ekstensi PHP: pdo_mysql, mbstring, openssl, curl, fileinfo, tokenizer, xml, ctype, dan session.
- Composer 2.
- Node.js 20 atau lebih baru dan npm.
- Rust stable melalui rustup. Di Windows gunakan target MSVC dan pasang Visual Studio 2022 Build Tools dengan workload Desktop development with C++.

PHP 8.4 kompatibel dengan kebutuhan project Laravel 13 (PHP 8.3+). PHP Thread Safe cocok untuk konfigurasi Apache berbasis modul yang digunakan Laragon.

## 1. Siapkan database MySQL

Pastikan MySQL di Laragon berstatus started dan port-nya 3307. Buka Laragon Database tool, lalu jalankan:

\`\`\`sql
CREATE DATABASE wa_gateway
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
\`\`\`

Jika instalasi MySQL Anda memakai user/password selain root tanpa password, sesuaikan nilai DB_USERNAME dan DB_PASSWORD pada file .env setelah template disalin.

## 2. Siapkan project dan environment

Letakkan repository di:

\`\`\`text
C:\laragon\www\WA_GATEWAY_WITH_LARAVEL_RUST
\`\`\`

Buka Laragon Terminal, masuk ke direktori tersebut, lalu jalankan:

\`\`\`powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-laragon.ps1
\`\`\`

Setup script akan:
- Memeriksa PHP 8.3+, ekstensi pdo_mysql, Composer, Node.js 20+, npm, dan Rust/Cargo.
- Menyalin .env.laragon.example ke .env bila .env belum ada.
- Menghasilkan APP_KEY melalui Artisan dan secret acak untuk komunikasi internal Laravel/Rust/Baileys.
- Menghasilkan password administrator acak jika ADMIN_PASSWORD belum ditentukan.
- Menyiapkan file environment service yang dibutuhkan Node dan Rust.
- Menjalankan composer install, npm install/build, cargo check, migrate, dan seeder.

Password administrator akan ditampilkan pada akhir script. Simpan password tersebut. Jangan membagikan file .env atau isi folder services/baileys/data/auth.

Bila database belum siap, buat database terlebih dahulu. Jika Anda hanya ingin menyiapkan dependencies tanpa menjalankan migration, gunakan:

\`\`\`powershell
powershell -ExecutionPolicy Bypass -File .\scripts\setup-laragon.ps1 -SkipMigrations
\`\`\`

Setelah database siap, jalankan:

\`\`\`powershell
php artisan migrate --seed
\`\`\`

## 3. Konfigurasikan Apache

Copy file laragon/wa-gateway.test.conf.example ke:

\`\`\`text
C:\laragon\etc\apache2\sites-enabled\wa-gateway.test.conf
\`\`\`

Contoh konfigurasi mengasumsikan project berada pada folder Laragon yang disebutkan sebelumnya. Bila lokasi berbeda, ubah DocumentRoot dan Directory agar menunjuk ke folder project public, bukan root repository.

Tambahkan baris berikut ke file Windows hosts jika belum tersedia (jalankan editor sebagai Administrator):

\`\`\`text
127.0.0.1 wa-gateway.test
\`\`\`

Pastikan Apache memuat mod_rewrite dan konfigurasi Directory mengizinkan AllowOverride All. File public/.htaccess sudah disertakan untuk mengarahkan URL aplikasi ke Laravel front controller.

Reload Apache melalui menu Laragon. Buka http://wa-gateway.test/up untuk memastikan Laravel bisa diakses.

## 4. Jalankan service WhatsApp

Jalankan dari root repository:

\`\`\`bat
scripts\start-laragon-services.bat
\`\`\`

Dua jendela terminal akan terbuka:
- Baileys pada 127.0.0.1:3001.
- Rust relay pada 127.0.0.1:3002.

Biarkan kedua jendela tetap berjalan. Laravel berkomunikasi dengan keduanya melalui alamat localhost. Laragon Apache menangani dashboard Laravel; Anda tidak perlu menjalankan php artisan serve.

Periksa service:
- http://127.0.0.1:3001/health
- http://127.0.0.1:3002/health
- http://wa-gateway.test/up

## 5. Catatan troubleshooting

- could not find driver: aktifkan ekstensi pdo_mysql pada PHP yang digunakan Laragon, lalu buka terminal baru dan reload Apache.
- Connection refused ke MySQL: cek status MySQL dan pastikan DB_PORT pada .env sama dengan port Laragon (gambar konfigurasi menggunakan 3307).
- BAILEYS_API_KEY must contain at least 32 characters: jalankan setup script lagi atau pastikan key yang sama terisi pada root .env dan services/baileys/.env.
- Rust relay gagal membaca environment: pastikan services/rust/.env tersedia; aplikasi Rust memuat file itu saat dijalankan dari folder service.
- URL dashboard 404 untuk selain root: pastikan Apache mod_rewrite aktif, AllowOverride All diaktifkan, dan DocumentRoot menunjuk ke folder public.
- Build Rust gagal pada Windows: pasang Visual Studio 2022 Build Tools dengan workload Desktop development with C++ dan target Rust MSVC.

## Penyimpanan sesi WhatsApp

Kredensial Baileys disimpan terpisah di services/baileys/data/auth/<session-id>. Folder ini sensitif dan diabaikan oleh Git. Jangan menghapusnya selama sesi masih digunakan; buat backup terenkripsi bila diperlukan.
