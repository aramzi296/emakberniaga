Kerjakan Fase 3 MVP Dapur Bukit Tempayan langsung di repositori ini. Fase 1 dan 2 sudah selesai. Gunakan PHP 8.3, CodeIgniter 4, dan PostgreSQL.

Baca architecture.md dan periksa migrasi, rute, autentikasi, serta filter yang sudah ada. Gunakan bagian “Keputusan MVP” jika ada perbedaan dengan bagian lain. Gunakan kembali skema dan komponen yang tersedia. Jika perlu mengubah skema, buat migrasi baru yang aman untuk data yang sudah ada.

1. Pengelolaan lapak dan produk
   - Buat halaman “Lapak Saya” untuk melihat dan mengubah informasi lapak, membuka atau menutup lapak, serta menambah dan mengedit produk.
   - Gunakan alur pembentukan lapak yang sudah tersedia. Jika belum ada, buat alur bagi pengguna yang berhak menjadi penjual sesuai aturan proyek. Pastikan satu pengguna hanya bisa memiliki satu lapak.
   - Validasi kepemilikan lapak, produk, dan batch di server pada setiap aksi. Untuk foto produk, validasi format dan ukuran unggahan, lalu perkecil gambar sesuai pedoman di architecture.md.

2. Batch stok dan pre-order
   - Simpan informasi katalog pada products. Gunakan product_batches sebagai sumber sisa porsi dan kuota.
   - Dukung tiga jenis penawaran. Batch harian berlaku pada tanggal jual WIB, batch lintas hari seperti frozen food dapat tetap buka setelah tengah malam, dan batch pre-order berlaku sampai batas pemesanannya.
   - Buat aksi “Jual Lagi Hari Ini” yang meminta jumlah porsi dan membuat batch harian baru untuk produk tersebut. Pertahankan riwayat batch sebelumnya dan tangani pengiriman ulang formulir agar stok tidak tercatat ganda.
   - Untuk pre-order, minta kuota, tanggal dan rentang jam serah terima dalam WIB, metode yang tersedia, serta batas pemesanan. Dukung jadwal serah terima hari ini atau besok. Validasi bahwa rentang jam berurutan dan batas pemesanan tidak melewati awal waktu serah terima.
   - Gunakan aturan ketersediaan yang sama untuk katalog dan pengelolaan batch. Batch harian yang sudah melewati tanggal jual dan pre-order yang sudah mencapai batas pemesanan harus dianggap tidak berlaku saat aplikasi membacanya, meskipun proses terjadwal belum tersedia.

3. Katalog publik
   - Buat halaman “Menu Hari Ini” dan bagian “Pre-order” yang bisa dibuka tanpa login. Terapkan filter kategori dan perumahan sesuai data yang tersedia.
   - Tampilkan nama produk, foto jika tersedia, harga Rupiah, nama lapak, sisa porsi, dan jam siap jika tersedia. Pada pre-order, tampilkan jadwal serah terima, metode yang tersedia, dan batas pemesanan.
   - Sembunyikan penawaran dari lapak tutup dan batch yang sudah tidak berlaku. Tandai batch yang masih berlaku tetapi kuotanya nol sebagai “Habis”.
   - Gunakan tampilan mobile-first dan bahasa Indonesia. Lindungi formulir dengan CSRF dan escape data pengguna yang ditampilkan.

4. Verifikasi
   - Uji bahwa pengunjung tanpa login bisa membuka katalog dan penjual tidak bisa mengubah produk atau batch milik penjual lain.
   - Uji buka/tutup lapak, pembuatan batch lewat “Jual Lagi Hari Ini”, dan tampilan kuota nol.
   - Uji batas waktu WIB. Batch harian kemarin harus berhenti tampil setelah tengah malam. Batch lintas hari dapat tetap tampil. Pre-order dengan jadwal hari berikutnya tetap berlaku setelah tengah malam selama batas pemesanan belum tercapai.
   - Laporkan file yang berubah, migrasi tambahan jika ada, keputusan yang belum ditetapkan di architecture.md, dan hasil pengujian yang benar-benar dijalankan.

Batasi pekerjaan pada lapak, produk, foto, batch stok, dan katalog publik. Keranjang dan checkout COD masuk Fase 4. Pengelolaan pesanan, proses terjadwal, pemasangan PWA, dan integrasi WhatsApp mengikuti fase masing-masing.