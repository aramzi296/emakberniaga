# Dapur Bukit Tempayan

Fase 6 menyiapkan demo lokal, PWA, dan panduan penerapan untuk alur katalog sampai penyelesaian pesanan COD.

## Menjalankan secara lokal

1. Siapkan PHP 8.3, Composer, dan server PostgreSQL. Jalankan `php -v` dan `php --ri pgsql`. Jika `pgsql` belum aktif, gunakan `php --ini` untuk mencari `php.ini`, aktifkan `extension=pgsql`, lalu ulangi pemeriksaan. Composer juga memeriksa ekstensi yang diperlukan CodeIgniter.
2. Dengan akun administrator PostgreSQL, jalankan perintah berikut dari sesi interaktif `psql`. Perintah `\password` meminta kata sandi secara interaktif.

   ```sql
   CREATE ROLE dapur_app LOGIN;
   \password dapur_app
   CREATE DATABASE dapur_bukit_tempayan OWNER dapur_app;
   ALTER DATABASE dapur_bukit_tempayan SET timezone TO 'Asia/Jakarta';
   ```

3. Dari folder proyek, jalankan `composer install`, lalu salin `.env.example` ke `.env` (PowerShell: `Copy-Item .env.example .env`). Isi nama database, pengguna, kata sandi, host, dan port sesuai instalasi. Migrasi menggunakan nama tabel tanpa awalan dalam skema `public`.
4. Jalankan perintah berikut dan buka [server lokal](http://localhost:8080/).

   ```sh
   php spark migrate
   php spark db:seed CategorySeeder
   php spark serve
   ```

Seeder dapat diulang dan mempertahankan kategori yang sudah ada dengan slug yang sama.

## Akun web

- Daftar di `/daftar` dengan nomor WhatsApp Indonesia, kata sandi, nama, perumahan, dan alamat blok/rumah. Nomor disimpan dalam format `628…`. Setelah mendaftar, masuk di `/masuk` untuk membuka `/profil`.
- Nomor WhatsApp dipakai sebagai identitas login. Status verifikasi warga oleh admin ditampilkan di profil. Lapak hanya dapat diakses oleh pemilik yang tercatat di `shops.user_id` dan rute `/admin` hanya dapat diakses oleh peran `ADMIN`.
- Jalankan `php spark migrate` saat memperbarui instalasi Fase 1. Migrasi `AddUserPasswordHash` mempertahankan akun yang ada. Akun lama dengan hash kosong perlu diberi kredensial secara terkontrol oleh pengelola sebelum bisa masuk. Formulir daftar mempertahankan nomor yang sudah terdaftar.
- Pada instalasi HTTPS, atur `app.baseURL` ke URL HTTPS dan aktifkan `cookie.secure` serta `app.forceGlobalSecureRequests`.

## Lupa kata sandi

Fitur tersedia melalui **Lupa kata sandi?** pada halaman masuk, atau `/lupa-kata-sandi`.

1. Pengguna memasukkan nomor WhatsApp terdaftar. Jawaban tidak mengungkap apakah nomor tersebut memiliki akun. Permintaan dibatasi untuk mencegah penyalahgunaan.
2. Admin membuka **Pemulihan akun** di `/admin/pemulihan`, memverifikasi kepemilikan nomor melalui komunikasi dengan pemilik akun, lalu mencentang konfirmasi verifikasi dan mengisi catatan. Nama dan alamat saja tidak cukup sebagai bukti kepemilikan.
3. Admin memilih **Terbitkan tautan pemulihan**. Tautan rahasia ditampilkan pada halaman hasil penerbitan dan dapat disalin atau dibuka melalui tombol WhatsApp ke nomor akun terdaftar. Pengiriman WhatsApp dilakukan secara manual oleh admin; aplikasi belum menggunakan gateway otomatis. Admin tidak membuat atau mengetahui kata sandi baru pengguna.
4. Pengguna membuka tautan dan mengisi kata sandi baru beserta konfirmasinya. Tautan berlaku 30 menit dan hanya dapat digunakan satu kali. Setelah berhasil, semua sesi login lama ditolak dan pengguna masuk kembali memakai kata sandi baru.

Token disimpan sebagai hash di database dan dikirim dalam fragmen URL (`#...`) agar tidak masuk query log server. Halaman reset memerlukan JavaScript untuk membaca token dan menghapusnya dari URL. Pengguna yang memuat ulang formulir perlu membuka kembali tautan asli dari admin. Halaman pemulihan tidak boleh di-cache dan menggunakan kebijakan tanpa referrer.

Permintaan berulang tidak mencabut tautan yang masih berlaku. Admin dapat menerbitkan ulang setelah kedaluwarsa atau memilih **Tolak dan cabut tautan** untuk menghentikan pemulihan. Akun nonaktif tidak dapat dipulihkan melalui fitur ini. Audit admin menyimpan penerbitan/penolakan dan alasannya tanpa menyimpan token atau hash token. Penyelesaian dicatat pada permintaan pemulihan. Pastikan ada admin yang dapat dihubungi; pemulihan ini memerlukan bantuan admin aktif, termasuk untuk akun admin lain.

Migrasi `AddPasswordRecovery` menambahkan tabel permintaan dan versi kredensial pada pengguna. Jalankan `php spark migrate` saat memperbarui instalasi. Pastikan `app.baseURL` sesuai domain HTTPS produksi sebelum membagikan tautan. Pengujian fitur termasuk dalam `php tests/admin.php`, dengan skema database, cache pembatasan percobaan, dan sesi uji yang terpisah.

## Panel admin

Panel tersedia di `/admin`. Jalankan `php spark migrate` pada instalasi yang diperbarui. Untuk menetapkan admin pertama, daftarkan akun melalui `/daftar`, lalu jalankan dari terminal server dengan nomor akun yang benar:

```sh
php spark admin:grant 6281234567890
```

Perintah hanya berlaku jika belum ada admin aktif dan tidak membuat atau mengganti kata sandi. Setelahnya masuk melalui `/masuk`, buka **Profil → Halaman Admin**. Penambahan admin berikutnya dilakukan melalui menu **Warga & akun**. Admin aktif terakhir tidak dapat dinonaktifkan atau diturunkan perannya.

- **Ringkasan:** pesanan yang dibuat hari ini dalam WIB, nilai pesanan selesai, lapak buka, warga menunggu verifikasi, dan pesanan melewati tenggat.
- **Warga & akun:** cari warga, perbaiki profil, verifikasi warga, aktifkan/nonaktifkan akun, dan ubah peran. Nomor login tidak diubah melalui panel ini. Akun nonaktif kehilangan akses sesi yang sudah terbuka dan tidak dapat masuk lagi.
- **Lapak:** perbaiki nama/deskripsi, buka/tutup, dan tangguhkan lapak. Penjual tidak dapat membatalkan penangguhan dengan membuka lapaknya sendiri.
- **Produk:** ubah nama/deskripsi, harga, kategori, foto, dan status arsip. Harga pada pesanan yang sudah dibuat tetap tersimpan. Foto lama dipertahankan ketika admin menggantinya untuk mendukung penelusuran riwayat.
- **Batch & stok:** sesuaikan stok dengan angka tambah/kurang, ubah tanggal dan jadwal WIB, serta buka/tutup batch. Batch di luar masa jual tidak dapat dibuka. Jadwal pesanan lama tetap tersimpan; batas pemesanan pre-order yang diperpendek juga membatasi tenggat pesanan yang masih menunggu, sesuai alur pesanan aplikasi.
- **Pesanan:** cari semua pesanan dan filter status, lihat item/alamat/jadwal, jalankan tahapan pesanan, batalkan pesanan yang masih menunggu, serta konfirmasi COD dibayar setelah pesanan selesai. Pembatalan mengembalikan stok satu kali. Pesanan yang sudah diterima tidak memiliki pembatalan paksa.
- **Kategori:** tambah, ubah, atau arsipkan. Produk dan kategori arsip serta lapak yang ditangguhkan/pemiliknya nonaktif tidak muncul di katalog dan tidak dapat dipesan melalui keranjang lama.
- **Pengaturan:** ongkos antar dan tenggat respons penjual disimpan di database. Sebelum pertama kali disimpan, nilai menggunakan konfigurasi `.env`. Pesanan lama mempertahankan ongkos dan tenggatnya.
- **Laporan transaksi:** rekap berdasarkan tanggal pembuatan pesanan dalam WIB dan unduh CSV. Nilai per status dipisahkan; pesanan selesai tidak otomatis berarti COD sudah dibayar.
- **Aktivitas admin:** alasan wajib, identitas admin, waktu, serta data sebelum/sesudah. Catatan disimpan dalam transaksi yang sama dengan perubahan. Hash kata sandi tidak dimasukkan ke catatan. Formulir lama ditolak bila data telah berubah sejak dibuka.

Panel tidak menyediakan penghapusan permanen data transaksi. Pembuatan akun, lapak, produk, dan batch tetap melalui alur aplikasi yang sudah ada; admin mengelola data tersebut melalui panel.

Jalankan pengujian integrasi dengan `php tests/admin.php`. Pengujian membuat skema PostgreSQL sementara, menguji migrasi, konsistensi stok, akses, CSRF, halaman HTTP, laporan, dan audit, lalu menghapus skema tersebut. Data aplikasi pada skema `public` tidak diubah. Untuk pemeriksaan visual manual dengan data uji, gunakan `php tests/admin.php --preview`; tekan Enter di terminal setelah selesai agar server dan skema sementara dibersihkan.

## Lapak dan katalog

- Terapkan migrasi dan jalankan `php spark db:seed CategorySeeder` agar pilihan kategori tersedia. Warga terverifikasi dapat membuat satu lapak dari **Lapak Saya**. Untuk uji coba, pengelola menetapkan status verifikasi warga secara terkontrol. Pemilik lapak yang sudah tercatat dapat mengelola lapaknya.
- Tambahkan produk, buat batch, lalu buka lapak untuk menampilkan penawaran. **Jual Lagi Hari Ini** menambah batch harian baru. Setiap batch tetap tercatat dan dapat ditutup sendiri. Katalog menampilkan penawaran per batch, dengan tanggal dan batas pemesanan dalam WIB. Filter memakai kategori dan perumahan dari data aplikasi.
- Foto menerima JPEG, PNG, dan WebP dengan batas 5 MB dan 12 megapiksel. Aktifkan GD dengan dukungan WebP dan Fileinfo, atur `upload_max_filesize` minimal `5M` serta `post_max_size` minimal `8M`, lalu pastikan proses PHP dapat membuat dan menulis folder `public/uploads/products`.
- Migrasi `AddBatchCreationKey` menambahkan kunci pengiriman unik per produk untuk menjaga satu hasil per pengiriman formulir. Batch lama tetap memiliki kunci kosong.

## Keranjang dan checkout COD

- Keranjang tersimpan di sesi. Satu keranjang memakai satu lapak, satu jenis pesanan siap jual atau pre-order, rentang waktu yang sama, dan minimal satu metode serah terima yang didukung semua item. Untuk produk siap jual tanpa jam siap, perkiraan jam akan dikonfirmasi penjual.
- Alamat pengambilan diambil dari profil pemilik lapak. Alamat antar diambil dari profil pembeli. Checkout menyimpan alamat dan jadwal yang disetujui.
- Nilai sementara ongkos antar adalah Rp 3.000 per pesanan dan tenggat respons penjual 10 menit. Keduanya dapat diubah melalui `checkout.deliveryFee` dan `checkout.sellerResponseMinutes` di `.env`. Untuk ambil sendiri ongkosnya nol. Tenggat pre-order juga dibatasi oleh batas pemesanan paling awal dalam keranjang.
- Migrasi `AddCheckoutFingerprint` menyimpan sidik ringkasan pesanan untuk memeriksa pengiriman ulang. Aktifkan dengan `php spark migrate`.

## Pengelolaan pesanan

- Pembeli membuka **Pesanan Saya**. Pemilik lapak membuka **Lapak Saya** lalu **Pesanan masuk**. Setiap detail menampilkan harga item, alamat, dan jadwal yang disalin saat checkout.
- Pesanan yang ditolak, dibatalkan pembeli, atau kedaluwarsa mengembalikan stok ke batch asal. Tombol WhatsApp tersedia selama pesanan aktif setelah diterima.
- Jalankan \`php spark orders:expire\` untuk memproses pesanan menunggu yang sudah mencapai tenggat. Untuk pre-order, batas yang dipakai adalah tenggat yang tersimpan atau batas pemesanan batch asal yang lebih awal. Perintah mencatat jumlah yang diproses dan keluar dengan kode gagal jika ada pesanan yang belum berhasil diproses. Perintah dapat dijalankan ulang.

## Menjalankan demo

Dari database lokal atau pengujian yang terpisah, arahkan `.env` ke database tersebut, lalu jalankan:

```sh
php spark migrate
php spark demo:seed
php spark serve
```

Gunakan `CI_ENVIRONMENT = development` untuk demo lokal. Seeder sudah mengisi kategori. Menjalankannya kembali memakai akun, lapak, produk, dan riwayat demo yang sama. Batch harian dan slot pre-order baru dibuat saat periode sebelumnya lewat. Contoh pesanan menunggu baru dibuat jika contoh sebelumnya telah diproses atau melewati tenggat dan stok masih tersedia. Jika sisa hari tinggal beberapa detik, slot hari ini tersedia lagi setelah tanggal berganti.

| Akun fiktif | Nomor untuk login |
| --- | --- |
| Pembeli Demo | `62800000000000000001` |
| Penjual Melati Demo | `62800000000000000002` |
| Penjual Kenanga Demo | `62800000000000000003` |
| Penjual Cemara Demo | `62800000000000000004` |

Kata sandi keempatnya **`DapurDemo!2026`**. Identitas tersebut khusus login demo. Halaman pesanan menyembunyikan tautan koordinasi jika salah satu pihak memakai akun demo.

1. Buka **Menu Hari Ini** sebagai tamu, masukkan **Nasi Uduk Demo** ke keranjang, lalu lanjut ke checkout. Masuk sebagai Pembeli Demo dan buat pesanan COD dengan **Ambil Sendiri**.
2. Di profil browser terpisah, masuk sebagai Penjual Melati Demo. Buka **Lapak Saya → Pesanan masuk**, buka pesanan baru, lalu pilih **Terima pesanan**, **Tandai siap diambil**, dan **Tandai selesai**. Lihat statusnya kembali dari **Pesanan Saya** pembeli.
3. Ulangi dengan **Bolu Kukus Pre-order Demo** untuk besok dan pilih **Diantar**. Setelah menerima, penjual memilih **Mulai siapkan**, **Mulai antar**, dan **Tandai selesai**.

## PWA dan penerapan

- Arahkan document root ke `public/`. Gunakan PHP 8.3 dengan PostgreSQL melalui ekstensi `pgsql`, serta GD dengan WebP dan Fileinfo untuk foto. Beri izin tulis untuk `writable/` dan `public/uploads/products/` kepada proses aplikasi.
- Gunakan sertifikat HTTPS valid. Isi `.env` dengan `CI_ENVIRONMENT = production`, `app.baseURL = 'https://domain-anda/'`, `cookie.secure = true`, dan `app.forceGlobalSecureRequests = true`. Isi `database.default.hostname`, `port`, `database`, `username`, serta `password` dengan kredensial aplikasi PostgreSQL. Uji rute melalui HTTPS sebelum mengaktifkan redirect di belakang proxy.
- Dari direktori proyek, jalankan `composer install --no-dev --optimize-autoloader`, `php spark migrate`, `php spark migrate:status`, lalu `php spark db:seed CategorySeeder` untuk kategori produksi.
- Buka situs HTTPS atau localhost di browser yang mendukung, lalu gunakan menu pemasangan aplikasi. PWA menyimpan font, stylesheet, ikon, dan halaman offline. Katalog, stok, serta halaman akun dan transaksi selalu meminta jaringan. Naikkan versi cache di `public/sw.js` saat mengubah aset yang diprecache.

Contoh crontab pengguna aplikasi, dengan jalur disesuaikan pada server:

```cron
CRON_TZ=Asia/Jakarta
*/5 * * * * cd /srv/dapur-tempayan && /usr/bin/php spark batches:close-daily >> writable/logs/cron-batches.log 2>&1
* * * * * cd /srv/dapur-tempayan && /usr/bin/php spark orders:expire >> writable/logs/cron-orders.log 2>&1
```

Perintah batch menutup batch harian berumur lewat tanggal jual WIB. Pembacaan katalog memberlakukan pergantian tanggal WIB dan cutoff pre-order langsung. Jalankan kedua perintah sekali sebagai pengguna cron saat memasang konfigurasi. Pantau keluaran ringkas, status keluar selain nol, file log cron di atas, dan `writable/logs/log-*.log`. Jalankan ulang bila proses sempat gagal.

## Menguji rollback

Buat database kosong terpisah dengan pemilik yang sama, misalnya `dapur_bukit_tempayan_test`. Arahkan `database.default.database` ke database tersebut dan periksa kembali pengaturannya sebelum menjalankan perintah berikut. Jika semua migrasi dipasang dalam satu batch, rollback default menghapus ketujuh tabel beserta isinya. Rollback batch tersendiri Fase 2 menghapus kredensial web. Rollback batch tersendiri Fase 3 menghapus kunci pengiriman batch. Rollback batch tersendiri Fase 4 menghapus sidik ringkasan untuk validasi pengiriman ulang.

```sh
php spark migrate
php spark migrate:rollback
php spark migrate
php spark db:seed CategorySeeder
php spark migrate:status
```
