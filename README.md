# LaporAir

Aplikasi pengaduan gangguan air untuk pelanggan, admin, dan petugas lapangan. Pelanggan mengirim laporan dan melihat status. Admin memverifikasi, menugaskan, dan menyelesaikan pengaduan. Petugas membuka tugas dan melaporkan hasil dari ponsel. [PRD](PRD.md)

## Runtime dan database

- PHP 8.6 dengan PDO MySQL, mbstring, DOM, dan Argon2id. Constraint Composer juga mencakup PHP 8.5 untuk opsi kompatibilitas yang dicatat di PRD.
- Laravel 13, Composer 2, Livewire 4, Node.js 26 LTS, Tailwind CSS, dan Vite.
- MySQL 8.4 LTS dengan InnoDB dan utf8mb4.

### Menjalankan pada Mac ini

Instance MySQL development menggunakan socket lokal di bawah direktori runtime pengguna. Jalankan dari folder proyek saat membuka terminal baru.

~~~sh
export PATH="$HOME/.local/share/laporair/php-8.6.0/bin:$PATH"
php artisan serve --host=127.0.0.1 --port=8186
~~~

Jika MySQL development sedang berhenti, jalankan instance khusus proyek berikut sebelum menjalankan Artisan.

~~~sh
laporair_runtime="$HOME/.local/share/laporair"
laporair_mysql="$laporair_runtime/mysql-8.4.13.1-macos15-arm64"
"$laporair_mysql/bin/mysqld" --no-defaults \
  --basedir="$laporair_mysql" --datadir="$laporair_runtime/mysql-data" \
  --socket="$laporair_runtime/mysql.sock" --pid-file="$laporair_runtime/mysql.pid" \
  --log-error="$laporair_runtime/mysql.log" --skip-networking --mysqlx=OFF \
  --innodb-buffer-pool-size=128M --daemonize
~~~

Buka [aplikasi lokal](http://127.0.0.1:8186). Pelanggan dapat mendaftar dari halaman login. Akun Admin dan Petugas untuk preview tersimpan di file akun lokal dalam direktori runtime pengguna. Kecamatan berlabel **Contoh** digunakan untuk preview dan pengujian lokal.

### Menyiapkan instalasi native baru

1. Buat database \`sistem_pengaduan\` dan akun MySQL khusus untuk aplikasi pada server development.
2. Salin \`.env.example\` ke \`.env\`, lalu isi host, port, database, username, dan password. Untuk MySQL yang memakai socket Unix, isi \`DB_SOCKET\`.
3. Jalankan perintah berikut dari folder aplikasi.

~~~sh
composer install
php artisan key:generate
php artisan migrate
npm ci --no-bin-links
npm run build
php artisan serve --host=127.0.0.1 --port=8186
~~~

Pada volume exFAT, Composer dapat gagal mengekstrak paket. Jika itu terjadi, jalankan instalasi dependensi pada volume APFS menggunakan salinan \`composer.json\` dan \`composer.lock\`, salin direktori \`vendor\` yang lengkap ke folder proyek, lalu jalankan \`composer dump-autoload\` dari folder proyek. Skrip npm memanggil Vite langsung sehingga dapat berjalan pada volume yang tidak menyediakan symlink.

## Lokasi pengaduan dan navigasi ponsel

Pelanggan dapat mengetik alamat atau memilih **Lokasi Saat Ini**. Izin browser diminta saat tombol **Ambil Lokasi Perangkat** ditekan. Mode perangkat menyimpan lintang dan bujur saat pengaduan berhasil dikirim. Pelanggan dapat menambahkan patokan dan memilih ulang titik sebelum mengirim. Gunakan HTTPS saat aplikasi diakses dari perangkat lain agar browser dapat menyediakan lokasi. Preview dari localhost dapat memakai lokasi dengan izin browser.

Koordinat ditampilkan pada detail pengaduan untuk pelapor, admin, dan petugas yang ditugaskan. Tautan **Buka di Peta** membuka Google Maps saat dipilih. Pengaduan manual dan pengaduan lama tetap dapat dibuka dengan alamat yang tersimpan.

Menu bawah pada layar sempit mengikuti peran. Buka tab **Akun** untuk melihat akun aktif dan keluar.

## Data kecamatan dan akun internal

Gunakan CSV UTF-8 dengan header berikut. Setiap kode wilayah unik dan nilai aktif berupa 1 atau 0. Impor ulang memperbarui kode yang cocok dan mempertahankan referensi pengaduan yang sudah ada. Gunakan data wilayah yang disetujui pengelola layanan untuk staging dan produksi.

~~~csv
code,name,is_active
DEMO-UTARA,Kecamatan Contoh Utara,1
~~~

~~~sh
php artisan laporair:kecamatan /path/ke/kecamatan.csv
php artisan laporair:akun admin admin.layanan "Admin Layanan"
php artisan laporair:akun field_officer petugas.01 "Petugas Lapangan 01"
~~~

Terminal meminta password secara tersembunyi. Berikan akses terminal serta database operasional kepada operator yang berwenang. Prosedur pemulihan akun mengikuti mekanisme verifikasi identitas yang ditetapkan pengelola layanan.

## Pengujian

Siapkan database MySQL **\`sistem_pengaduan_test\`** dengan akun yang hanya dapat mengakses database tersebut. Salin \`.env.testing.example\` ke \`.env.testing\`, lalu isi akun dan endpoint MySQL testing.

~~~sh
php artisan key:generate --env=testing
php artisan migrate --env=testing
php artisan test
php vendor/bin/pint --test
npm run build
~~~

Feature test memeriksa nama database aktual dan versi MySQL sebelum menulis data. Tes konkurensi memakai proses terpisah dan menyimpan fixture sintetis di database testing. Tambahkan file tes baru ke \`phpunit.xml\` agar pemindaian pada volume exFAT melewati metadata AppleDouble.

Untuk penerimaan, jalankan satu pengaduan dari ketiga peran sesuai bagian QA dalam PRD. Pada staging, periksa keyboard virtual dan pembaca layar di perangkat yang dipakai pelanggan dan petugas. Catat hasil pengukuran performa dengan data dan jaringan yang representatif.

## Arsitektur

- \`app/Modules/Identity\` mengelola peran dan autentikasi.
- \`app/Modules/Complaints\` memisahkan aturan domain, use case, adapter MySQL, dan presentasi.
- \`app/Modules/Districts\` mengelola akses data master kecamatan.
- \`resources/views\` memuat layout, komponen Blade, dan formulir Livewire.
- \`database/migrations\` mendefinisikan skema dan constraint.

Penggantian status, versi hasil, dan event audit diproses melalui use case yang sama untuk setiap entry point. Transaksi InnoDB dan lock pada pengaduan mencegah perubahan status yang bertabrakan. Pelanggan dan petugas hanya dapat membuka objek yang ada dalam cakupan akun mereka.

## Persiapan staging dan produksi

Gunakan document root \`public/\`, HTTPS, \`APP_DEBUG=false\`, \`SESSION_SECURE_COOKIE=true\`, dan secret khusus lingkungan. Gunakan akun migrasi terpisah bila hak akses runtime dibatasi. Aktifkan pemantauan log aplikasi, kegagalan login, dan kesehatan MySQL. Ringkasan operasional dapat dihitung dari status pengaduan dan waktu event, dengan akses sesuai kebijakan layanan.

Sebelum peluncuran, pilih runtime produksi, verifikasi backup dan restore pada lingkungan terisolasi, gunakan daftar kecamatan resmi, tetapkan pengelolaan akun serta retensi data, dan lakukan UAT. Penugasan rilis pertama mengikuti PRD dengan satu petugas per pengaduan. Tentukan prosedur eskalasi saat petugas berhalangan sebelum operasional.

