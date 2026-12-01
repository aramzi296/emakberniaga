Kerjakan Fase 6 MVP Dapur Bukit Tempayan langsung di repositori ini. Gunakan hasil Fase 1–5, PHP 8.3, CodeIgniter 4, dan PostgreSQL.

Baca architecture.md dan periksa fitur serta struktur penerapan yang sudah ada. Gunakan bagian “Keputusan MVP” jika ada perbedaan dengan bagian lain. Jalankan aplikasi untuk melihat alur pembeli dan penjual sebelum mengubahnya.

1. Siapkan data demo yang bisa dimainkan
   - Buat seeder terpisah untuk lingkungan lokal atau pengujian. Gunakan akun, alamat, nama lapak, dan produk fiktif. Cegah seeder berjalan di produksi dan pastikan menjalankannya lagi tidak menggandakan data atau menimpa data di luar demo.
   - Buat satu perumahan contoh, beberapa lapak, dan akun pembeli serta penjual yang bisa dipakai untuk login. Sediakan lapak buka dan tutup, menu siap jual dengan stok tersedia dan habis, produk lintas hari seperti frozen food, serta pre-order untuk hari ini dan besok. Hitung jadwal relatif terhadap waktu WIB saat seeder dijalankan agar katalog demo langsung berisi penawaran yang berlaku.
   - Isi riwayat pesanan dengan status yang mewakili alur pembeli dan penjual, termasuk Menunggu Penjual, Dijadwalkan, Siap Diambil atau Sedang Diantar, Selesai, dan Dibatalkan. Buat data yang konsisten dengan stok, kepemilikan, jadwal, dan tenggat. Sisakan stok agar pengguna juga bisa membuat pesanan baru.
   - Dokumentasikan perintah untuk menyiapkan demo, kredensial khusus demo, dan langkah singkat untuk mencoba checkout sebagai pembeli lalu memproses pesanan sebagai penjual. Pastikan tautan WhatsApp pada data demo tidak mengarah ke nomor warga sungguhan.

2. Lengkapi PWA dan periksa tampilan ponsel
   - Tambahkan atau lengkapi manifest, ikon, dan service worker. Daftarkan service worker melalui HTTPS atau localhost. Sediakan tampilan offline yang menjelaskan bahwa katalog dan pemesanan memerlukan koneksi.
   - Cache aset statis yang aman. Ambil katalog dan stok dari jaringan agar pembeli melihat ketersediaan terbaru. Kecualikan halaman akun, keranjang, checkout, pesanan, dan permintaan perubahan data dari cache service worker.
   - Dengan data demo, periksa navigasi dan keterbacaan pada layar ponsel dari “Menu Hari Ini” dan “Pre-order” sampai login, checkout, “Pesanan Saya”, dan “Lapak Saya”. Perbaiki hambatan yang ditemukan pada alur MVP.

3. Siapkan proses terjadwal dan penerapan
   - Tambahkan atau lengkapi perintah Spark untuk menutup batch harian yang melewati tanggal jual WIB. Pertahankan aturan batch lintas hari dan batas pemesanan pre-order. Gunakan perintah kedaluwarsa pesanan dari Fase 5.
   - Jalankan kedua perintah di PostgreSQL pengujian dan verifikasi bahwa keduanya aman dijalankan ulang. Dokumentasikan contoh jadwal, zona waktu, dan cara melihat kegagalan proses.
   - Dokumentasikan konfigurasi produksi yang diperlukan, termasuk document root `public/`, HTTPS, koneksi PostgreSQL, migrasi, dan proses terjadwal. Jika target penerapan sudah tersedia dan aksesnya sudah diberikan, verifikasi aplikasi di sana. Jika belum, siapkan konfigurasi dan lakukan verifikasi lokal.

4. Uji alur dari awal sampai akhir
   - Jalankan skenario menu siap jual dengan ambil sendiri dan pre-order dengan pengantaran. Untuk tiap skenario, mulai dari katalog publik, login saat checkout, buat pesanan COD, terima sebagai penjual, lalu selesaikan serah terima. Periksa status dan jadwal dari kedua akun.
   - Uji regresi untuk persaingan porsi terakhir, pengiriman ulang checkout, kedaluwarsa dan pengembalian stok tepat sekali, pergantian tanggal WIB, serta batas pemesanan pre-order.
   - Verifikasi manifest, pemasangan PWA pada browser yang mendukung, tampilan offline, dan bahwa data akun atau pesanan tidak muncul dari cache setelah logout.
   - Laporkan cara menjalankan demo, akun yang bisa digunakan, file yang berubah, skenario yang benar-benar diuji, dan bagian yang masih perlu diverifikasi di lingkungan penerapan.

Fase ini menyiapkan aplikasi untuk uji coba warga di Fase 7. Gunakan data fiktif untuk semua pengujian demo.