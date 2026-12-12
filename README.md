# RasaNusantara — Phalcon MVC

## Struktur
- `app/config/config.ini` — konfigurasi aplikasi dan database
- `app/config/services.php` — service DI: database, view/Volt, URL
- `app/controllers/` — controller halaman, autentikasi, seller, dan admin
- `app/library/SmtpMailer.php` — helper SMTP Gmail
- `app/views/` — template Volt
- `public/` — front controller dan asset
- `database/rasakuliner.sql` — struktur database lengkap beserta 15 artikel kuliner
- `database/migrasi_cerita_blog.sql` — migrasi tabel artikel untuk database lama

## Verifikasi Seller langsung dari email admin

Email ke `caesarramandhika@gmail.com` menyertakan tombol **TERIMA SELLER** dan **TOLAK SELLER**. Tautan membuka halaman konfirmasi; status database baru berubah setelah keputusan dikonfirmasi. Token berlaku 48 jam dan hanya dapat digunakan satu kali. Setelah keputusan, email hasil diterima/ditolak dikirim ke alamat pendaftar.

Sebelum memakai fitur ini pada database yang sudah ada, import file `database/migrations/20261108_seller_email_actions.sql` melalui phpMyAdmin. File tersebut membuat tabel token keputusan email.

## Verifikasi pendaftaran Seller melalui email

Alur pendaftaran:
1. Calon Seller mengisi formulir `/daftar-seller`.
2. Data dibuat dengan status `pending`; role Seller belum diberikan dan pengguna belum bisa login.
3. Sistem mengirim pemberitahuan ke email admin.
4. Admin login melalui `/login-seller`, lalu membuka `/admin/seller`.
5. Admin memilih Accept atau Reject. Jika disetujui, status menjadi `verified` dan role Seller diberikan. Jika ditolak, alasan penolakan disimpan.
6. Sistem mengirim email keputusan kepada pendaftar. Login Seller hanya berhasil jika status sudah `verified`.

### Konfigurasi SMTP Brevo

Aplikasi memakai SMTP Brevo melalui STARTTLS:
- `host = smtp-relay.brevo.com`
- `port = 587`
- `username = SMTP login` yang ditampilkan pada halaman SMTP Brevo (bukan API key dan bukan otomatis alamat email).
- `password = SMTP key` dari halaman SMTP Brevo (bukan API key).
- `from_email = alamat sender yang sudah diverifikasi di Brevo`
- `from_name = RasaKuliner`
- `admin_email = alamat email admin`
- `app_url = http://localhost/rasakuliner/public` (sesuaikan domain).

Password dapat dibaca dari environment variable `RASAKULINER_SMTP_PASSWORD`; jika tidak tersedia, aplikasi memakai nilai `password` pada `app/config/config.ini`. Jangan pernah mengunggah SMTP key ke GitHub. Jika mengisi password pada config lokal, pastikan file tersebut tidak ikut dikomit. Aktifkan ekstensi PHP OpenSSL karena port 587 memerlukan STARTTLS.

Jika email gagal, periksa log error PHP/Apache. Error SMTP mencantumkan tahap yang gagal (koneksi, TLS, autentikasi, sender, atau penerima). Pastikan SMTP key dibuat di bagian SMTP Brevo, bukan di bagian API Keys, dan sender sudah diverifikasi.

### Menyiapkan akun admin
Hanya akun dengan email `caesarramandhika@gmail.com` yang dapat membuka panel verifikasi dan memproses pendaftaran Seller. Buat akun admin satu kali dengan email tersebut melalui phpMyAdmin/SQL. Buat hash password dari terminal PHP terlebih dahulu:
```bash
php -r "echo password_hash('GANTI_PASSWORD_KUAT', PASSWORD_DEFAULT), PHP_EOL;"
```
Salin hasil hash, lalu jalankan SQL berikut dan ganti nama, email, serta hash password:
```sql
INSERT INTO users (nama, email, password_hash, status)
VALUES ('Administrator', 'caesarramandhika@gmail.com', 'TEMPEL_HASH_DI_SINI', 'active');

SET @admin_id = LAST_INSERT_ID();
INSERT INTO user_roles (user_id, role_id)
SELECT @admin_id, id FROM roles WHERE slug='admin';
```
Setelah itu admin bisa login melalui halaman Login Seller yang sama; sistem akan mengarahkannya ke panel admin di `/admin/seller`.

## Menjalankan
1. Letakkan folder project di `D:/php72/htdocs/rasakuliner`.
2. Pastikan ekstensi Phalcon dan PDO MySQL aktif.
3. Import `database/rasakuliner.sql` melalui phpMyAdmin.
4. Import migration `database/migrations/20261108_seller_email_actions.sql` untuk database yang sudah ada.
5. Untuk database lama, jalankan migration yang sesuai dari folder `database/migrations/` setelah membuat backup.
6. Sesuaikan database dan SMTP di `app/config/config.ini`.
7. Buka `http://localhost/rasakuliner/public/`.

## Catatan
- Versi aplikasi ini menggunakan gaya API Phalcon yang tersedia pada instalasi project.
- Pastikan Apache mengaktifkan rewrite dan `AllowOverride All`.
- Folder cache dan folder upload harus dapat ditulis oleh Apache/PHP.


## Data kuliner, lokasi, dan ulasan

- Tabel `kuliner` menyimpan makanan/minuman, deskripsi, kategori, alamat usaha, serta satu koordinat `latitude` dan `longitude` untuk setiap produk.
- Identitas usaha dan pemilik diambil melalui relasi `kuliner.owner_user_id` ke `seller_profiles` dan `users`.
- Peta menggunakan Leaflet + OpenStreetMap dan menampilkan titik berdasarkan koordinat produk kuliner.
- Tabel `reviews` menyimpan rating dan ulasan yang terhubung langsung melalui `reviews.kuliner_id`; tidak ada pilihan cabang/tempat saat menulis review.
- Satu akun User hanya memiliki satu ulasan untuk satu produk; pengiriman ulang memperbarui ulasan sebelumnya. Seller/Admin dapat membaca ulasan.

### Migrasi database

Backup database terlebih dahulu. Untuk database lama, jalankan `database/migrations/20261116_kuliner_single_location_reviews.sql` melalui phpMyAdmin. Migration menghapus relasi lokasi pada review dan tabel `lokasi_kuliner`; alamat serta koordinat utama tetap dipertahankan di tabel `kuliner`.

Untuk instalasi baru, import `database/rasakuliner.sql` versi terbaru.