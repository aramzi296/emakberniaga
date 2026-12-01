Kerjakan Fase 5 MVP Dapur Bukit Tempayan langsung di repositori ini. Gunakan hasil Fase 1–4, PHP 8.3, CodeIgniter 4, dan PostgreSQL.

Baca architecture.md, terutama bagian “Keputusan MVP”. Periksa checkout, skema pesanan, aturan batch, autentikasi, dan akses lapak yang sudah ada. Gunakan kembali komponen yang sesuai. Jika perlu melengkapi skema, tambahkan migrasi baru yang aman untuk data yang sudah ada.

1. Halaman pesanan pembeli dan penjual
   - Buat “Pesanan Saya” untuk riwayat dan detail pesanan milik pembeli. Buat halaman pesanan masuk di “Lapak Saya” untuk penjual.
   - Tampilkan kode, status dalam bahasa Indonesia, rincian item, total COD, metode dan alamat serah terima, jadwal atau jam siap, serta tenggat respons selama pesanan masih menunggu. Gunakan data yang disimpan saat checkout.
   - Tampilkan aksi sesuai status dan peran. Periksa ulang kepemilikan dan status di server untuk setiap aksi. Lindungi formulir dengan CSRF.

2. Transisi status
   - Pesanan siap jual dimulai dari `PENDING` (“Menunggu Penjual”). Jika diterima sebelum tenggat, ubah ke `PREPARING` (“Disiapkan”).
   - Pesanan pre-order yang diterima sebelum tenggat dan batas pemesanan masuk `SCHEDULED` (“Dijadwalkan”). Penjual memindahkannya ke `PREPARING` saat mulai menyiapkan pesanan. Pertahankan salinan jadwal yang disepakati saat checkout.
   - Dari `PREPARING`, penjual dapat mengubah pesanan ambil sendiri ke `READY_FOR_PICKUP` (“Siap Diambil”) atau pesanan antar ke `DELIVERING` (“Sedang Diantar”). Penjual menandai `COMPLETED` (“Selesai”) setelah serah terima.
   - Penjual dapat menolak dan pembeli dapat membatalkan selama pesanan masih `PENDING` dan tenggat belum tercapai. Jika tenggat sudah tercapai, proses pesanan sebagai kedaluwarsa. Simpan ketiganya sebagai `CANCELLED` dengan alasan yang membedakan penolakan, pembatalan pembeli, dan kedaluwarsa.

3. Kedaluwarsa dan pengembalian stok
   - Gunakan satu logika perubahan status untuk aksi web dan proses kedaluwarsa. Dalam transaksi PostgreSQL, kunci pesanan, periksa lagi status dan tenggat, lalu ubah status. Penerimaan yang diproses setelah tenggat harus ditolak, meskipun proses kedaluwarsa belum berjalan.
   - Untuk setiap perpindahan sah dari `PENDING` ke `CANCELLED`, kembalikan jumlah dari setiap item ke batch asal dalam transaksi yang sama. Kembalikan stok meskipun batch sudah tutup, tanpa membuka batch kembali. Pastikan pengiriman ulang dan aksi bersamaan tidak mengembalikan stok dua kali.
   - Buat perintah Spark untuk memproses pesanan `PENDING` yang sudah mencapai tenggat. Perintah harus aman dijalankan ulang atau bersamaan. Verifikasi dengan menjalankannya di database pengujian. Pemasangan jadwal di lingkungan penerapan masuk Fase 6.

4. Koordinasi WhatsApp
   - Setelah pesanan diterima, tampilkan tombol `wa.me` untuk pembeli dan penjual yang berhak membuka pesanan. Gunakan nomor pihak lain yang sudah dinormalisasi. Batasi fase ini pada tautan langsung untuk koordinasi serah terima.

5. Verifikasi
   - Uji alur siap jual dan pre-order sampai selesai, termasuk jalur ambil sendiri dan diantar. Uji bahwa perubahan jadwal penawaran tidak mengubah jadwal yang tampil pada pesanan lama.
   - Uji akses lintas akun, transisi yang tidak sah, penerimaan tepat saat atau setelah tenggat, serta visibilitas tombol WhatsApp sebelum dan sesudah pesanan diterima.
   - Uji penolakan, pembatalan, dan kedaluwarsa, termasuk pengembalian stok ke batch yang sudah tutup. Dengan PostgreSQL pengujian, jalankan skenario bentrok antara penerimaan, pembatalan, dan proses kedaluwarsa. Pastikan hanya satu transisi sah yang menang dan stok dikembalikan tepat sekali jika hasil akhirnya `CANCELLED`.

Laporkan file yang berubah, migrasi tambahan jika ada, cara menjalankan perintah kedaluwarsa, keputusan yang belum ditetapkan di architecture.md, dan hasil verifikasi yang benar-benar dijalankan.