# PRD Sistem Pengaduan Pelanggan Berbasis Web

**Versi:** 1.1 sebagai acuan pengembangan rilis pertama  
**Tanggal:** 24 November 2026  
**Produk:** Sistem pengaduan gangguan layanan air  
**Pembaca:** Product Owner, developer, QA, dan pengelola layanan

## 1. Tujuan dan lingkup rilis

Pelanggan dapat melaporkan gangguan air dan memantau statusnya melalui browser. Admin dapat memverifikasi pengaduan, mengirimkan tugas kepada petugas lapangan, memeriksa hasil pekerjaan, dan menutup pengaduan. Petugas dapat melihat tugasnya dan melaporkan pekerjaan langsung dari ponsel.

Rilis pertama mencakup registrasi pelanggan, login dan logout untuk ketiga peran, data master kecamatan, pengiriman dan pelacakan pengaduan, verifikasi, penugasan, pelaporan hasil, pemeriksaan admin, dan penyelesaian. Dashboard admin berfungsi sebagai antrean kerja. Dashboard petugas berfungsi sebagai daftar tugas pribadi.

PDF menetapkan fitur dan tiga status pelanggan. PRD ini menetapkan detail implementasi, termasuk validasi, hak akses, aturan transaksi, dan pengalaman seluler. Keputusan operasional yang masih memerlukan data atau persetujuan dicatat pada bagian 12. [Referensi fitur](Sistem%20Pengaduan%20Pelanggan%20Berbasis%20Web.pdf)

### Hasil yang diharapkan

- Pelanggan yang baru mendaftar dapat membuat pengaduan dari ponsel dan menemukan kembali pengaduan melalui akunnya.
- Admin dapat menentukan tindakan berikutnya dari daftar dan detail pengaduan.
- Petugas dapat menemukan lokasi dan konteks gangguan, lalu mengirim hasil dari halaman tugas.
- Pengelola dapat menelusuri siapa yang memverifikasi, menugaskan, memproses, mengirim hasil, memeriksa hasil, dan menyelesaikan pengaduan.

## 2. Pengguna dan hak akses

| Kemampuan | Pelanggan | Admin | Petugas Lapangan |
| --- | --- | --- | --- |
| Registrasi publik | Membuat akun Pelanggan | — | — |
| Login dan logout | Ya | Ya | Ya |
| Mengirim pengaduan | Ya | — | — |
| Membuka daftar dan detail pengaduan | Milik sendiri | Seluruh pengaduan | Yang ditugaskan kepadanya |
| Verifikasi, penugasan, dan mulai proses | — | Ya | — |
| Mengirim atau memperbarui hasil penanganan | — | — | Tugas sendiri yang memenuhi syarat |
| Memeriksa hasil dan menandai selesai | — | Ya | — |
| Membuka riwayat | Timeline status milik sendiri | Riwayat lengkap pengaduan | Status tugas dan hasilnya sendiri |

Satu akun memiliki satu peran. Registrasi publik selalu membuat peran Pelanggan. Operator berwenang menyiapkan akun Admin dan Petugas Lapangan melalui prosedur internal. Semua permintaan baca dan tulis, termasuk aksi Livewire, diperiksa di server terhadap peran dan cakupan objek. Daftar dibatasi sejak query. Detail di luar cakupan pengguna diperlakukan sebagai tidak ditemukan. [Laravel Authorization](https://laravel.com/docs/13.x/authorization)

## 3. Alur pengaduan dan aturan bisnis

### 3.1 Status dan tahap kerja

Status pengaduan yang terlihat oleh pelanggan terdiri dari **Menunggu**, **Diproses**, dan **Selesai**. Tahap kerja pada dashboard admin dibentuk dari status, waktu verifikasi, penugasan, dan hasil pemeriksaan.

| Status | Kondisi pengaduan | Tindakan yang tersedia |
| --- | --- | --- |
| Menunggu | Baru dikirim | Admin memilih **Verifikasi**. |
| Menunggu | Sudah diverifikasi | Admin memilih petugas aktif dan menyimpan penugasan. |
| Menunggu | Petugas sudah ditugaskan | Admin memilih **Mulai Proses**. Petugas dapat membaca detail tugas. |
| Diproses | Pekerjaan berlangsung | Petugas yang ditugaskan mengisi tindakan dan hasil penanganan. |
| Diproses | Hasil sudah dikirim | Admin memeriksa versi hasil yang tampil. Petugas dapat memperbarui hasil sampai admin mencatat pemeriksaan. |
| Diproses | Hasil sudah diperiksa | Admin dapat memilih **Tandai Selesai**. Hasil terkunci untuk perubahan. |
| Selesai | Pengaduan sudah ditutup | Pengguna yang berhak dapat melihat pengaduan sebagai riwayat. |

### 3.2 Tindakan dan perubahan data

| Tindakan | Prasyarat | Efek setelah berhasil |
| --- | --- | --- |
| Kirim pengaduan | Pelanggan aktif, input valid, kecamatan aktif | Buat pengaduan berstatus `waiting`, nomor referensi unik, dan event pengiriman. |
| Verifikasi | Admin aktif, status `waiting`, belum diverifikasi | Simpan waktu dan identitas admin. Catat event verifikasi. |
| Tugaskan petugas | Admin aktif, sudah diverifikasi, status `waiting`, belum memiliki penugasan | Buat satu penugasan kepada akun Petugas Lapangan aktif. Catat event penugasan. |
| Mulai proses | Admin aktif, status `waiting`, verifikasi dan penugasan tersedia, petugas masih aktif | Ubah status ke `in_progress` dan catat event perubahan status. |
| Kirim hasil | Petugas aktif yang ditugaskan, status `in_progress`, hasil belum ada | Simpan tindakan dan hasil sebagai versi 1. Catat event pengiriman hasil. |
| Perbarui hasil | Petugas aktif yang ditugaskan, status `in_progress`, hasil belum diperiksa, versi form sesuai | Perbarui tindakan dan hasil, naikkan nomor versi, serta catat event perubahan. |
| Catat pemeriksaan | Admin aktif, status `in_progress`, hasil tersedia dan belum diperiksa, versi yang tampil sesuai | Simpan waktu dan identitas pemeriksa, lalu kunci hasil dan catat event pemeriksaan. |
| Tandai selesai | Admin aktif, status `in_progress`, hasil sudah diperiksa | Ubah status ke `completed`, simpan waktu penyelesaian, dan catat event penutupan. |

Pelanggan melihat waktu pengiriman, mulai diproses, dan selesai ketika tahap tersebut tercapai. Riwayat admin juga mencakup tindakan internal dan identitas pelaku. Petugas melihat waktu penugasan, status tugas, hasilnya sendiri, dan apakah hasil sudah diperiksa.

### 3.3 Integritas dan permintaan berulang

- Perubahan pengaduan dan event terkait ditulis dalam satu transaksi MySQL. Kegagalan di tengah proses membatalkan seluruh transaksi.
- Aksi pada pengaduan yang sama mengambil lock pada baris pengaduan sebelum memeriksa ulang kondisi yang menentukan transisi. Pemeriksaan versi melindungi hasil pekerjaan dari penimpaan dan memastikan admin memeriksa versi yang benar. [MySQL InnoDB Locking Reads](https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html)
- Setiap form pengaduan memiliki token pengiriman unik yang disimpan bersama data pengaduan. Setelah memeriksa akun dan format token, server mencari pengiriman terdahulu berdasarkan pasangan pelanggan dan token sebelum memeriksa ulang kondisi yang dapat berubah, seperti status aktif kecamatan. Jika pengiriman sudah sukses, server mengembalikan pengaduan yang sama. Form baru memperoleh token baru.
- Unique constraint menjaga satu penugasan per pengaduan dan satu laporan hasil per penugasan. Pengulangan atau konflik aksi admin dan petugas menampilkan keadaan terbaru tanpa membuat event sukses tambahan.
- Sebelum tindakan disimpan, server memeriksa kondisi terkini. Jika data berubah sejak halaman dibuka, tampilkan pesan seperti **“Data pengaduan sudah berubah. Muat ulang untuk melihat tindakan yang tersedia.”** Input yang sedang diedit tetap ada selama halaman terbuka.

## 4. Kebutuhan fungsional

| ID | Kebutuhan | Kriteria penerimaan |
| --- | --- | --- |
| FR-01 | Registrasi pelanggan | Pengunjung mengisi nama, username, dan password. Sistem menyimpan akun Pelanggan dengan password ter-hash, lalu mengarahkan ke halaman login. Username duplikat ditampilkan sebagai kesalahan pada field. |
| FR-02 | Login berdasarkan username | Kredensial yang valid membuka **Pengaduan Saya**, **Antrean Pengaduan**, atau **Tugas Saya** sesuai peran. Kredensial salah menampilkan pesan umum. Percobaan berulang dikenai pembatasan. |
| FR-03 | Logout | Pengguna keluar melalui tindakan POST, sesi diakhiri, dan halaman login ditampilkan. Tab yang mencoba memuat halaman terlindungi kembali diarahkan ke login. |
| FR-04 | Buat pengaduan | Pelanggan mengisi jenis gangguan dan deskripsi, memilih kecamatan, lalu menggunakan lokasi perangkat atau mengetik alamat atau patokan. Penyimpanan sukses membuka detail dengan nomor referensi dan status Menunggu. Retry dari form yang sama menampilkan pengaduan yang sama. |
| FR-05 | Pantau pengaduan sendiri | Daftar menampilkan pengaduan milik pelanggan, terbaru terlebih dahulu, dengan paginasi. Detail menampilkan data awal dan timeline status. Akses ke pengaduan pengguna lain menghasilkan halaman tidak ditemukan. |
| FR-06 | Antrean admin | Admin melihat daftar lintas pelanggan dengan status, tahap kerja, kecamatan, tanggal masuk, dan petugas bila sudah ditugaskan. Filter status dan kecamatan dapat digabung dan dipertahankan saat berpindah halaman. |
| FR-07 | Verifikasi laporan | Admin membaca detail pengaduan dan menyimpan verifikasi. UI menampilkan waktu verifikasi dan membuka tindakan penugasan. Verifikasi bersamaan tercatat satu kali. |
| FR-08 | Tugaskan petugas | Admin memilih akun petugas aktif untuk pengaduan terverifikasi. Tugas muncul pada dashboard petugas terpilih. Identitas pemberi tugas dan waktu penugasan tercatat. |
| FR-09 | Mulai proses | Admin dapat mengubah pengaduan yang sudah ditugaskan menjadi Diproses. Pelanggan melihat status baru saat memuat ulang dan form hasil tersedia untuk petugas yang bertugas. |
| FR-10 | Lihat tugas lapangan | Petugas melihat daftar dan detail tugasnya, termasuk kecamatan, jenis gangguan, lokasi, dan deskripsi. Tugas selesai dapat dibuka melalui filter riwayat. |
| FR-11 | Laporkan hasil penanganan | Petugas memasukkan tindakan dan hasil. Setelah berhasil, UI menampilkan bahwa hasil menunggu pemeriksaan admin. Sebelum pemeriksaan tercatat, petugas dapat memperbarui hasil yang sama dari versi terbaru. |
| FR-12 | Periksa hasil | Admin melihat isi dan versi hasil. Jika versi berubah, admin diminta membuka hasil terbaru sebelum mengonfirmasi pemeriksaan. Setelah pemeriksaan tercatat, hasil menjadi hanya-baca. |
| FR-13 | Selesaikan pengaduan | Admin dapat menandai Selesai setelah pemeriksaan tercatat. Pelanggan melihat status Selesai, petugas melihat tugas di riwayat, dan event penutupan tercatat sekali. |
| FR-14 | Sediakan data pendukung | Operator dapat menyiapkan akun internal dan memasukkan data kecamatan melalui prosedur yang terdokumentasi. Hanya kecamatan aktif yang tampil untuk pengaduan baru. Catatan lama tetap merujuk ke kecamatan semula. |

### 4.1 Form dan validasi

| Form | Field | Aturan awal |
| --- | --- | --- |
| Daftar | Nama | Wajib, 2–100 karakter setelah trim. |
| Daftar dan login | Username | Registrasi 3–32 karakter, memakai huruf Latin, angka, titik, garis bawah, atau tanda hubung. Trim dan normalisasi ke huruf kecil. Unique constraint pada nilai tersimpan. |
| Daftar | Password | Wajib, 12–128 karakter. Mendukung paste, password manager, dan tombol tampilkan atau sembunyikan. Simpan melalui Laravel Hash dengan driver Argon2id pada runtime target. |
| Login | Password | Wajib. Gunakan password sebagaimana dimasukkan. Validasi panjang minimum hanya berlaku pada pembuatan password. |
| Pengaduan | Kecamatan | Wajib. Pilih satu kecamatan aktif yang tersedia di data master. |
| Pengaduan | Jenis gangguan | Teks wajib, maksimal 100 karakter setelah trim. |
| Pengaduan | Metode lokasi | Ketik Manual sebagai default atau Lokasi Saat Ini. Pemilihan lokasi perangkat memerlukan tindakan pengguna untuk meminta izin browser. |
| Pengaduan | Alamat atau patokan | Teks maksimal 255 karakter setelah trim. Wajib pada metode manual dan opsional saat memakai titik perangkat. |
| Pengaduan | Koordinat | Wajib berpasangan saat memakai titik perangkat. Lintang antara −90 dan 90, bujur antara −180 dan 180. Pada metode manual, simpan alamat tanpa koordinat. |
| Pengaduan | Deskripsi | Teks wajib, maksimal 2.000 karakter setelah trim. |
| Penugasan | Petugas Lapangan | Wajib. Akun aktif dengan peran Petugas Lapangan. |
| Hasil penanganan | Tindakan dan hasil | Dua field teks wajib. Masing-masing maksimal 2.000 karakter setelah trim. Pembaruan membawa versi hasil yang sedang diedit. |

Server menolak input wajib yang hanya berisi spasi. Pesan validasi dalam Bahasa Indonesia ditampilkan dekat field dan dapat dibaca teknologi bantu. Kendala menyimpan data ditampilkan di dekat tindakan utama. Field bisnis dipertahankan saat percobaan berikutnya dalam sesi halaman yang sama.

## 5. UI dan UX

### 5.1 Navigasi dan halaman

Route berikut adalah kontrak navigasi awal. Nama layar di UI memakai Bahasa Indonesia.

| Area | Route | Isi utama dan tindakan |
| --- | --- | --- |
| Publik | `/masuk`, `/daftar` | Login dan registrasi. Setelah login, buka halaman awal sesuai peran. |
| Semua peran | `/akun` | Nama, username, peran, dan tombol Keluar. |
| Pelanggan | `/pelanggan/pengaduan` | Tombol **Buat Pengaduan**, daftar pribadi, dan status terbaru. |
| Pelanggan | `/pelanggan/pengaduan/buat` | Form satu kolom. Tindakan **Kirim Pengaduan**. |
| Pelanggan | `/pelanggan/pengaduan/{reference}` | Nomor referensi, status, isi laporan, dan timeline status. |
| Admin | `/admin/pengaduan` | Antrean pengaduan dengan filter status dan kecamatan, urut terbaru lebih dahulu. |
| Admin | `/admin/pengaduan/{reference}` | Ringkasan, pelapor, penugasan, hasil penanganan, riwayat, dan tindakan sesuai tahap. Konfirmasi saat menutup laporan. |
| Petugas | `/petugas/tugas` | Tugas yang diberikan kepadanya. Tampilan awal memprioritaskan tugas aktif. Filter riwayat menampilkan tugas selesai. |
| Petugas | `/petugas/tugas/{reference}` | Lokasi dan konteks gangguan di atas. Tindakan **Isi Hasil Penanganan** atau **Perbarui Hasil** tersedia sesuai kondisi. |

### 5.2 Prioritas di ponsel

- **Navigasi.** Gunakan menu bawah pada ponsel dan layar sempit dengan label dan indikator aktif. Pelanggan memiliki Pengaduan, Buat, dan Akun. Petugas memiliki Tugas, Riwayat, dan Akun. Admin memiliki Antrean, Menunggu, Diproses, dan Akun. Desktop menggunakan sidebar.
- **Pelanggan.** Tempatkan tombol **Buat Pengaduan** dekat judul. Setiap item daftar memuat jenis gangguan, kecamatan, tanggal, dan status. Seluruh teks penting dapat dibaca pada lebar 320 piksel CSS. Pengaduan yang baru tersimpan langsung membuka halaman detail. Form memisahkan informasi gangguan dan lokasi. Jika izin lokasi ditolak atau titik belum ditemukan, pelanggan dapat beralih ke alamat manual dengan isian yang sudah diketik tetap tersedia.
- **Petugas.** Tempatkan lokasi, kecamatan, dan jenis gangguan sebelum deskripsi dan form. Alamat panjang dapat membungkus ke baris berikutnya. Saat laporan memiliki koordinat, petugas yang ditugaskan dapat membuka titik melalui tautan peta. Form tindakan dan hasil menggunakan textarea satu kolom. Tombol simpan tetap dapat dijangkau saat keyboard aktif.
- **Admin.** Gunakan tabel pada desktop dan daftar ringkasan pada layar sempit. Item di kedua layout menyediakan akses detail, status, dan tahap kerja. Filter memiliki label dan indikator aktif.
- **Tampilan konsisten.** Gunakan palet netral dengan satu warna aksen, satu aksi primer per layar atau bagian aktif, tipografi dasar 16 piksel CSS, dan grid spasi 4 atau 8 piksel. Gunakan label teks bersama warna pada status. Navigasi pelanggan dan petugas menggunakan header ringkas dan label menu yang jelas.

### 5.3 Keadaan layar dan aksesibilitas

| Keadaan | Perilaku yang diharapkan |
| --- | --- |
| Daftar kosong | Pelanggan mendapat arahan **Buat Pengaduan**. Petugas melihat pesan bahwa tugas aktif belum tersedia. Admin dapat menghapus filter jika hasil pencarian kosong. |
| Mengirim atau menyimpan | Tombol memberi umpan balik proses dan mencegah penekanan ganda selama permintaan aktif. Hasil dikonfirmasi setelah server menyimpan transaksi. |
| Validasi gagal | Tampilkan pesan per field, pertahankan data yang sudah diisi, dan arahkan fokus ke kesalahan pertama atau ringkasan validasi. |
| Koneksi terputus atau hasil belum diketahui | Pertahankan input selama halaman terbuka. Tampilkan opsi coba lagi dan gunakan token pengiriman yang sama untuk form pengaduan. Konflik data pada hasil penanganan menampilkan keadaan terbaru. |
| Sukses | Sampaikan perubahan yang terjadi. Contoh setelah petugas menyimpan hasil adalah **“Hasil penanganan tersimpan dan menunggu pemeriksaan admin.”** |
| Sesi kedaluwarsa | Jelaskan bahwa pengguna perlu masuk kembali. Jangan menampilkan detail terlindungi setelah sesi berakhir. Pengguna dapat membuka kembali alur sesuai hak akses setelah login. |

Target aksesibilitas rilis adalah **WCAG 2.2 AA** untuk alur inti. Gunakan label form yang dapat diakses, urutan tab logis, fokus yang terlihat, pesan status yang dapat diumumkan pembaca layar, dan kontras minimal 4,5:1 untuk teks normal. Target sentuh untuk tombol dan kontrol utama adalah minimal **44 × 44 piksel CSS** sebagai standar produk. Verifikasi reflow, zoom, pembesaran teks, pengoperasian keyboard, dan kondisi keyboard virtual terbuka. [WCAG 2.2](https://www.w3.org/TR/WCAG22/)

## 6. Tech stack dan arsitektur

| Bagian | Ketetapan |
| --- | --- |
| Backend | Laravel 13.x, Composer 2, dan session authentication dengan username. [Laravel 13](https://laravel.com/docs/13.x/releases) · [Autentikasi Laravel](https://laravel.com/docs/13.x/authentication) |
| PHP | PHP 8.6 sebagai target pengembangan. Per 24 November 2026, PHP 8.6.0 merupakan rilis stabil terbaru dan tabel dukungan Laravel 13 masih mencantumkan PHP hingga 8.5. Sebelum memilih runtime produksi, jalankan pemeriksaan dependensi Composer, ekstensi, dan pengujian aplikasi pada PHP 8.6. PHP 8.5 tersedia sebagai opsi deployment yang tercantum dalam dukungan Laravel, dengan keputusan runtime dicatat sebelum rilis. [Rilis PHP](https://www.php.net/downloads.php) · [Matriks dukungan Laravel](https://laravel.com/docs/13.x/releases) |
| Antarmuka | Blade, Livewire 4, Tailwind CSS, dan Vite. [Laravel Starter Kits](https://laravel.com/docs/13.x/starter-kits) |
| Database | MySQL 8.4 LTS, InnoDB, `utf8mb4`, Laravel Eloquent dan migrations, driver `pdo_mysql`, serta `DB_CONNECTION=mysql`. [MySQL 8.4](https://dev.mysql.com/doc/refman/8.4/en/) · [Laravel Database](https://laravel.com/docs/13.x/database) |
| Pengujian dan kualitas | PHPUnit untuk unit dan feature test, pengujian browser untuk alur inti, dan Laravel Pint untuk format kode. |

### 6.1 Batas modul

- **Identity** menangani registrasi pelanggan, autentikasi, peran, dan penyediaan akun internal.
- **Complaints** menangani pengaduan, verifikasi, penugasan, status, hasil penanganan, dan audit.
- **Districts** menyediakan data master kecamatan dan daftar kecamatan aktif.

Gunakan modular monolith. Pertahankan direktori standar Laravel untuk konfigurasi, route, migrations, dan views. Modul aplikasi dapat diletakkan pada `app/Modules`. Struktur lapisan digunakan sesuai kebutuhan tiap modul.

~~~text
app/Modules/
  Identity/
  Complaints/
    Domain/
    Application/
    Infrastructure/
    Presentation/
  Districts/
database/migrations/
resources/views/
routes/web.php
tests/Unit/
tests/Feature/
~~~

### 6.2 Arah dependensi dan tanggung jawab

| Lapisan | Isi dan tanggung jawab |
| --- | --- |
| `Domain` | Status pengaduan dan aturan transisi dalam PHP murni. Masukan untuk keputusan domain mencakup keadaan verifikasi, penugasan, dan pemeriksaan hasil. |
| `Application` | Use case dan kontrak penyimpanan yang dibutuhkan use case. Menjalankan aturan domain dan mengoordinasikan penyimpanan serta audit dalam transaksi. |
| `Infrastructure` | Model dan query Eloquent, implementasi kontrak aplikasi, transaksi MySQL, dan binding service container. Untuk layar daftar, query paginasi dapat langsung membentuk data tampilan dengan filter akses yang sesuai. |
| `Presentation` | Route, Form Request atau validasi Livewire, pemeriksaan akses, pemanggilan use case, dan penyajian hasil di Blade. |

Arah dependensi aturan bisnis mengarah ke dalam. `Presentation` memanggil `Application`, `Application` menggunakan `Domain`, dan `Infrastructure` mengimplementasikan kontrak dari `Application`. Gunakan use case `SubmitComplaint`, `VerifyComplaint`, `AssignOfficer`, `StartProcessing`, `SubmitHandlingResult`, `UpdateHandlingResult`, `ReviewHandlingResult`, dan `CompleteComplaint` sebagai titik masuk tindakan. Semua entry point untuk tindakan yang sama memanggil aturan yang sama.

## 7. Model data

| Tabel | Kolom inti | Constraint dan relasi |
| --- | --- | --- |
| `users` | `id`, `name`, `username`, `password`, `role`, `is_active`, timestamps | PK bigint. Username unik dan dinormalisasi. Peran `customer`, `admin`, atau `field_officer`. |
| `districts` | `id`, `code`, `name`, `is_active`, timestamps | PK bigint. Kode wilayah unik. Kecamatan nonaktif tetap dapat dibaca dari pengaduan lama. |
| `complaints` | `id`, `reference`, `customer_id`, `district_id`, `disturbance_type`, `location`, `latitude`, `longitude`, `description`, `status`, `submission_token`, `verified_by`, `verified_at`, `completed_at`, timestamps | PK bigint. Referensi publik unik. Token unik per pelanggan. FK pelanggan dan pemeriksa verifikasi ke `users`, FK kecamatan ke `districts`. Status awal `waiting`. Kolom koordinat bertipe DECIMAL dengan enam angka desimal dan bersifat nullable. Kolom verifikasi dan penyelesaian bersifat nullable sampai tindakan terkait dilakukan. |
| `complaint_assignments` | `id`, `complaint_id`, `officer_id`, `assigned_by`, `assigned_at` | PK bigint. `complaint_id` unik dan merupakan FK ke pengaduan. Petugas dan pemberi tugas merujuk ke `users`. |
| `handling_reports` | `id`, `assignment_id`, `action_taken`, `result`, `version`, `submitted_at`, `updated_at`, `reviewed_by`, `reviewed_at` | PK bigint. `assignment_id` unik dan merupakan FK ke penugasan. Versi awal 1. Kolom pemeriksaan nullable sampai admin mencatat pemeriksaan. Pemeriksa merujuk ke `users`. |
| `complaint_events` | `id`, `complaint_id`, `actor_id`, `event_type`, `from_status`, `to_status`, `report_version`, `occurred_at` | PK bigint. FK pengaduan dan pelaku. Kolom status dan versi diisi sesuai jenis event. Riwayat ditambahkan secara append-only melalui aplikasi. |

- Gunakan referensi publik berupa ULID yang ditampilkan sebagai **Nomor Pengaduan**. Hak akses tetap diperiksa terhadap pengaduan yang dirujuk.
- Simpan waktu dalam UTC. Gunakan zona waktu layanan untuk UI. Konfigurasi awal menggunakan `Asia/Jakarta`.
- Terapkan foreign key untuk menjaga penelusuran data. Penonaktifan akun atau kecamatan mempertahankan referensi historis.
- Indeks awal mengikuti pola daftar. Gunakan `(customer_id, created_at, id)` untuk pengaduan pelanggan, `(status, created_at, id)` dan `(district_id, created_at, id)` untuk filter admin, `(officer_id, assigned_at, id)` untuk daftar petugas, serta `(complaint_id, occurred_at, id)` untuk riwayat. Periksa dengan `EXPLAIN` menggunakan data uji representatif sebelum menambah indeks.
- Gunakan jenis event `complaint_submitted`, `complaint_verified`, `officer_assigned`, `processing_started`, `handling_result_submitted`, `handling_result_updated`, `handling_result_reviewed`, dan `complaint_completed`. Metadata mencatat pelaku, waktu, dan status atau versi yang relevan. Isi laporan ditampilkan dari tabel pengaduan dan versi hasil terkini sesuai hak akses.

## 8. Keamanan, kinerja, dan operasional

### 8.1 Keamanan dan privasi

- Gunakan Laravel Hash untuk password, regenerasi sesi saat login, dan invalidasi sesi saat logout. Terapkan HTTPS, cookie sesi yang sesuai untuk produksi, CSRF untuk aksi tulis, dan rate limiting pada login serta registrasi. Kredensial disimpan melalui pengelolaan secret lingkungan. [Autentikasi Laravel](https://laravel.com/docs/13.x/authentication)
- Periksa peran, status akun, kepemilikan, dan penugasan di request server yang relevan. Aksi kritis memeriksa kembali prasyarat di transaksi. Pengguna yang dinonaktifkan kehilangan akses pada permintaan berikutnya.
- Render teks pengguna dengan escaping Blade dan gunakan binding parameter pada query. Gunakan akun database aplikasi dengan hak sesuai kebutuhan runtime dan hak migrasi yang dikelola terpisah.
- Batasi data yang dikirim ke browser sesuai peran. Petugas menerima detail yang perlu untuk pekerjaan. Pelanggan menerima timeline status miliknya. Log operasional menggunakan referensi dan kode error tanpa isi pengaduan, kredensial, atau lokasi.
- Siapkan prosedur pemulihan akun berbasis identitas yang diverifikasi oleh pengelola layanan. Pemilik layanan menetapkan mekanisme verifikasi sebelum peluncuran karena registrasi memakai username dan password.

### 8.2 Kinerja dan pemantauan

- Gunakan paginasi server. Batas awal 15 item per halaman untuk pelanggan dan petugas serta 25 untuk admin. Urutan menggunakan waktu dan ID sebagai pemecah seri agar stabil.
- Ambil kolom dan relasi yang diperlukan tiap halaman. Periksa jumlah query pada antrean admin dan daftar tugas agar tidak tumbuh mengikuti jumlah baris yang ditampilkan.
- Gunakan ukuran aset yang ringan dan pengiriman form yang ringkas. Catat hasil pengujian pada simulasi koneksi seluler dan bandingkan dengan target LCP ≤ 2,5 detik, INP ≤ 200 ms, dan CLS ≤ 0,1. Pantau persentil ke-75 ketika data pengguna nyata tersedia. [Web Vitals](https://web.dev/articles/vitals)
- Pantau error aplikasi, kegagalan login, konflik perubahan data, dan jumlah pengaduan menurut status. Metrik operasional awal dapat menghitung waktu pengiriman hingga Diproses serta waktu pengiriman hingga Selesai dari event. Target SLA ditetapkan pemilik layanan.

### 8.3 Kesiapan operasional

- Gunakan konfigurasi terpisah untuk development, testing, staging, dan production. Integration dan feature test yang mengakses database memakai MySQL 8.4 dengan database khusus `sistem_pengaduan_test`.
- Dokumentasikan instalasi, konfigurasi `pdo_mysql` dan Argon2id, migration, import data kecamatan, pembuatan akun internal, dan pembuatan ulang data uji.
- Siapkan backup database dan uji pemulihan pada lingkungan terisolasi sebelum peluncuran. Pemilik layanan menentukan jadwal backup, retensi data, serta waktu pemulihan sesuai kebutuhan operasional.
- Lakukan deployment produksi setelah persetujuan pemilik layanan dan verifikasi konfigurasi target, kesehatan aplikasi, serta prosedur pemulihan.

## 9. Skenario QA prioritas

| ID | Skenario | Hasil yang diharapkan |
| --- | --- | --- |
| QA-01 | Pelanggan mendaftar, login, membuat pengaduan, lalu logout | Login diarahkan sesuai peran. Pengaduan tersimpan satu kali dengan status Menunggu dan dapat dibuka kembali setelah login. |
| QA-02 | Registrasi duplikat, kecamatan nonaktif, atau input wajib kosong | Validasi jelas dan data invalid tidak tersimpan. |
| QA-03 | Pelanggan mencoba membuka pengaduan pelanggan lain. Petugas membuka atau mengubah tugas petugas lain | Detail di luar cakupan tidak ditemukan. Perubahan, event, dan data terlindungi tidak muncul pada respons. |
| QA-04 | Admin mencoba menugaskan sebelum verifikasi, memulai proses sebelum penugasan, atau menyelesaikan sebelum pemeriksaan | Server menolak aksi dan keadaan pengaduan tetap konsisten. |
| QA-05 | Admin memverifikasi dan menugaskan. Petugas membuka tugas sebelum dan sesudah admin memulai proses | Tugas terlihat setelah penugasan. Form hasil tersedia setelah status Diproses. |
| QA-06 | Petugas mengirim hasil. Admin memeriksa lalu menutup dari halaman detail | Isi hasil tersimpan, tindakan tercatat, pelanggan melihat Selesai, dan tugas berada di riwayat petugas. |
| QA-07 | Dua request mengirim form yang sama atau dua admin mengajukan penugasan bersamaan | Satu pengaduan per token, satu penugasan per pengaduan, dan satu event sukses untuk aksi yang valid. |
| QA-08 | Petugas memperbarui hasil setelah admin membuka versi lama | Pemeriksaan versi lama ditolak. Admin dapat memeriksa versi terbaru. |
| QA-09 | Simulasikan kegagalan menyimpan event setelah perubahan status | Perubahan status dan event dibatalkan bersama. |
| QA-10 | Pengguna membuka layar pada 320, 375, 390, 768, dan 1280 piksel CSS | Konten inti terbaca tanpa scroll horizontal. Pada mobile, pengguna dapat menyelesaikan form dengan keyboard virtual terbuka. |
| QA-11 | Navigasi keyboard, pembaca layar, zoom, dan koneksi terganggu | Fokus dan label terbaca. Pesan validasi dan hasil aksi dapat dipahami. Retry dari form yang sama membawa token yang sama. |
| QA-12 | Akun internal dinonaktifkan saat memiliki sesi aktif | Permintaan berikutnya ditolak atau diarahkan untuk mengakhiri sesi. Pengaduan historis tetap dapat ditelusuri oleh admin. |
| QA-13 | Jalankan migration, alur utama, dan pemeriksaan dependensi pada runtime rilis | Database MySQL 8.4 terisolasi, ekstensi tersedia, dan proses instalasi dapat diulang dari basis data kosong. |
| QA-14 | Uji navigasi bawah dan pengajuan dengan lokasi perangkat atau manual | Tab aktif mengikuti peran dan halaman. Izin lokasi diminta setelah tindakan pengguna. Koordinat valid tersimpan. Jika izin ditolak, pelanggan tetap dapat mengajukan dengan alamat manual dengan isian yang sudah diketik. |

Jalankan unit test untuk aturan transisi dan feature test untuk use case, otorisasi, serta integritas transaksi. Uji konkurensi melalui koneksi database terpisah pada MySQL. Untuk penerimaan UI, jalankan alur utama pelanggan dan petugas di Safari iOS dan Chrome Android, serta alur admin di browser desktop. Catat versi browser, perangkat atau simulator, dan bukti hasil untuk QA.

## 10. Urutan implementasi

| Tahap | Pekerjaan | Hasil yang dapat diperiksa |
| --- | --- | --- |
| 1. Fondasi | Scaffold Laravel, konfigurasi PHP dan MySQL, struktur modul, migrations awal, layout responsif, dan data uji | Aplikasi dapat dijalankan di lingkungan development dan tes MySQL terisolasi tersedia. |
| 2. Identitas dan pelanggan | Registrasi, login, logout, role policy, daftar kecamatan, pengiriman pengaduan, daftar dan detail pelanggan | Pelanggan dapat membuat dan melihat pengaduan sendiri dari ponsel. |
| 3. Antrean admin | Daftar dan filter, verifikasi, penugasan, dan mulai proses | Admin dapat mendorong pengaduan Menunggu hingga Diproses dan petugas menerima tugasnya. |
| 4. Penanganan dan penyelesaian | Layar petugas, hasil dan pembaruan versi, pemeriksaan admin, penyelesaian, dan timeline | Satu pengaduan dapat melewati seluruh alur sampai Selesai dan tercatat dalam audit. |
| 5. Penerimaan dan persiapan rilis | QA lintas peran dan perangkat, pengujian konflik, cek kompatibilitas runtime, uji restore, dan UAT | Hasil tes, keputusan runtime, serta kesiapan operasional terdokumentasi. |

## 11. Kriteria siap rilis

- Semua kebutuhan FR-01 sampai FR-14 terpenuhi dan skenario QA prioritas memiliki hasil yang tercatat.
- Pelanggan, Admin, dan Petugas menuntaskan satu skenario dari pembuatan pengaduan hingga Selesai pada staging dengan data uji.
- Akses silang akun, aksi di luar urutan, dan pengulangan request telah diuji melalui jalur aplikasi dan MySQL.
- Tampilan pelanggan dan petugas lolos pemeriksaan seluler, termasuk form, fokus, keyboard virtual, status, dan pemulihan dari kegagalan koneksi.
- Runtime produksi, ekstensi PHP, dan hasil pemeriksaan dependensi tercatat. Migration dan prosedur pemulihan sudah diverifikasi pada lingkungan terisolasi.
- Data kecamatan, penyediaan akun petugas, pemulihan akun, dan penanggung jawab operasional disetujui sebelum aplikasi dibuka untuk pelanggan.

## 12. Asumsi implementasi dan keputusan operasional

| Topik | Dasar implementasi | Keputusan yang perlu tersedia |
| --- | --- | --- |
| Data wilayah | Kecamatan dipilih dari data master. Jenis gangguan berupa teks sesuai PDF. | Pemilik layanan memberikan kode, nama, dan cakupan kecamatan sebelum UAT. |
| Penugasan | Rilis pertama memakai satu penugasan per pengaduan. | Pemilik layanan menentukan prosedur eskalasi ketika petugas yang sudah ditugaskan berhalangan. Jika pengalihan perlu dilakukan di aplikasi, aturan tersebut perlu disepakati sebelum menerapkan constraint penugasan. |
| Koreksi hasil | Petugas dapat memperbarui hasil sampai pemeriksaan tercatat. Setelah itu hasil menjadi hanya-baca. | Pemilik layanan menentukan prosedur operasional untuk koreksi setelah pemeriksaan bila kasus tersebut terjadi. |
| Akun internal dan pemulihan | Operator berwenang menyediakan akun Admin dan Petugas melalui prosedur internal. | Pemilik layanan menetapkan penanggung jawab akun dan cara memverifikasi identitas untuk pemulihan akun. |
| Jam layanan, SLA, dan retensi | Waktu disimpan dalam UTC. UI menggunakan WIB sebagai default awal. Sistem mencatat durasi dan waktu tindakan dari audit. | Pemilik layanan menetapkan zona waktu layanan, SLA, aturan retensi data, serta target pemulihan. |
| Runtime produksi | Target development PHP 8.6 dan MySQL 8.4 LTS. | Tim teknis mencatat versi runtime berdasarkan kompatibilitas, ketersediaan hosting, dan hasil pengujian. |
