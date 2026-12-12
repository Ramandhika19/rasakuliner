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

Email ke `rasanasional3d4@gmail.com` menyertakan tombol **TERIMA SELLER** dan **TOLAK SELLER**. Tautan membuka halaman konfirmasi; status database baru berubah setelah keputusan dikonfirmasi. Token berlaku 48 jam dan hanya dapat digunakan satu kali. Setelah keputusan, email hasil diterima/ditolak dikirim ke alamat pendaftar.

Sebelum memakai fitur ini pada database yang sudah ada, import file `database/migrations/20261108_seller_email_actions.sql` melalui phpMyAdmin. File tersebut membuat tabel token keputusan email.

## Verifikasi pendaftaran Seller melalui email

Alur pendaftaran:
1. Calon Seller mengisi formulir `/daftar-seller`.
2. Data dibuat dengan status `pending`; role Seller belum diberikan dan pengguna belum bisa login.
3. Sistem mengirim pemberitahuan ke email admin.
4. Admin login melalui `/login-seller`, lalu membuka `/admin/seller`.
5. Admin memilih Accept atau Reject. Jika disetujui, status menjadi `verified` dan role Seller diberikan. Jika ditolak, alasan penolakan disimpan.
6. Sistem mengirim email keputusan kepada pendaftar. Login Seller hanya berhasil jika status sudah `verified`.

### Konfigurasi SMTP Gmail

Aplikasi menggunakan Gmail SMTP melalui SSL:
- `host = smtp.gmail.com`
- `port = 465`
- `username = alamat Gmail pengirim` (contoh: `rasanasional3d4@gmail.com`)
- `password = Google App Password 16 karakter` (bukan password login Gmail).
- `from_email = alamat Gmail pengirim yang sama dengan username`
- `from_name = RasaKuliner`
- `admin_email = alamat Gmail admin penerima notifikasi`
- `app_url = http://localhost/rasakuliner/public` (sesuaikan domain).

Password dibaca dari environment variable `RASAKULINER_SMTP_PASSWORD`; jika tidak tersedia, aplikasi memakai nilai `password` pada `app/config/config.ini`. Jangan unggah App Password ke GitHub. Aktifkan 2-Step Verification pada akun Google, lalu buat App Password dari pengaturan keamanan akun Google. Jika menu App Password tidak tersedia, periksa kebijakan akun Google/Workspace.

Gmail pengirim dan penerima notifikasi admin pada konfigurasi saat ini adalah `rasanasional3d4@gmail.com`. Pastikan akun Gmail pengirim dapat mengirim email dan App Password benar. Periksa log error PHP/Apache jika pengiriman gagal.

### Menyiapkan akun admin
Hanya akun dengan email `rasanasional3d4@gmail.com` yang dapat membuka panel verifikasi dan memproses pendaftaran Seller. Buat akun admin satu kali dengan email tersebut melalui phpMyAdmin/SQL. Buat hash password dari terminal PHP terlebih dahulu:
```bash
php -r "echo password_hash('GANTI_PASSWORD_KUAT', PASSWORD_DEFAULT), PHP_EOL;"
```
Salin hasil hash, lalu jalankan SQL berikut dan ganti nama, email, serta hash password:
```sql
INSERT INTO users (nama, email, password_hash, status)
VALUES ('Administrator', 'rasanasional3d4@gmail.com', 'TEMPEL_HASH_DI_SINI', 'active');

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

## Promo voucher setelah rating

1. Import `database/migrations/20261212_promo_vouchers.sql` melalui phpMyAdmin setelah backup database.
2. Seller terverifikasi membuka `/seller/promo`, memilih produk yang sudah disetujui, lalu mengajukan diskon (persentase atau nominal), periode, dan kuota.
3. Admin membuka `/admin/promo` untuk menyetujui atau menolak promo. Hanya promo yang disetujui dan sedang berlaku yang tampil di detail produk.
4. User memberikan rating dan ulasan pertama pada produk. Jika tersedia promo aktif, sistem menerbitkan satu kode voucher unik untuk user tersebut pada promo itu. Mengubah review yang sudah ada tidak menerbitkan voucher baru.
5. Kode dan QR tampil di bagian ulasan pada detail produk. Seller membuka `/seller/voucher/redeem` untuk memindai QR atau memasukkan kode, lalu menandai voucher sudah digunakan. Validasi hanya berlaku untuk produk milik Seller tersebut dan satu kali pakai.
6. Pastikan library QR code dan pemindai QR dapat dimuat dari CDN saat halaman dibuka. Jika kamera tidak tersedia/diizinkan, Seller tetap bisa memasukkan kode secara manual.

Catatan: Voucher hanya diterbitkan untuk rating pertama setelah migration dipasang; review lama tidak otomatis memperoleh voucher. Import migration sebelum menguji alur promo.
