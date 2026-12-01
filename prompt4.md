Kerjakan Fase 4 MVP Dapur Bukit Tempayan langsung di repositori ini. Gunakan hasil Fase 1–3, PHP 8.3, CodeIgniter 4, dan PostgreSQL.

Baca architecture.md dan periksa skema, autentikasi, katalog, serta aturan ketersediaan batch yang sudah ada. Gunakan bagian “Keputusan MVP” jika ada perbedaan dengan bagian lain. Jika skema perlu dilengkapi, buat migrasi baru yang aman untuk data yang sudah ada.

1. Keranjang dari katalog
   - Tambahkan aksi “Masukkan ke Keranjang” pada penawaran yang bisa dipesan. Simpan ID batch dan jumlah porsi. Pembeli bisa mengubah jumlah atau menghapus item.
   - Batasi satu keranjang ke satu lapak dan satu jadwal serah terima. Pisahkan penawaran siap jual dan pre-order. Jika produk yang ditambahkan tidak cocok dengan isi keranjang, minta konfirmasi sebelum mengganti keranjang.
   - Pertahankan keranjang saat pengunjung masuk ke akun. Checkout hanya dapat diselesaikan setelah login.

2. Ringkasan checkout
   - Tawarkan “Ambil Sendiri” atau “Diantar” sesuai metode yang didukung oleh semua batch di keranjang. Gunakan alamat pengambilan dari lapak atau alamat antar pembeli, sesuai pilihan.
   - Tampilkan rincian item, harga, jadwal atau perkiraan jam siap, ongkos antar, dan total sebelum tombol “Buat Pesanan”. Gunakan COD dan hitung semua nilai di server.
   - Jika harga, biaya, jadwal, atau ketersediaan berubah sejak ringkasan ditampilkan, beri tahu pembeli dan minta konfirmasi ulang atas rincian terbaru sebelum membuat pesanan.

3. Pembuatan pesanan atomik dan idempoten
   - Saat pembeli mengirim checkout, periksa ulang kepemilikan dan kesesuaian data, status lapak, harga, metode serah terima, serta masa berlaku dan stok batch. Gunakan WIB untuk aturan tanggal jual dan batas pre-order.
   - Kunci baris batch dengan `SELECT ... FOR UPDATE` dalam urutan ID yang konsisten. Dalam transaksi PostgreSQL yang sama, buat pesanan dan itemnya serta kurangi stok atau kuota. Jika salah satu langkah gagal, rollback seluruh transaksi.
   - Buat pesanan dengan status awal `PENDING` (“Menunggu Penjual”). Simpan ID batch asal pada setiap item beserta salinan nama produk dan harga satuan. Simpan juga metode, alamat, ongkos, total, dan salinan jadwal serah terima yang disetujui pembeli.
   - Hitung tenggat respons dari konfigurasi aplikasi. Untuk pre-order, gunakan tenggat paling awal antara tenggat respons penjual dan batas pemesanan batch yang terkait. Jika durasi uji coba belum diputuskan, gunakan nilai sementara yang dapat diubah dan catat dalam laporan.
   - Gunakan kunci idempotensi unik per pembeli dan per percobaan checkout. Pengiriman ulang, termasuk dua permintaan bersamaan dengan kunci yang sama, harus mengembalikan pesanan yang sama tanpa mengurangi stok lagi. Tangani pengiriman ulang meski keranjang sudah dikosongkan. Tolak pemakaian ulang kunci dengan rincian berbeda.
   - Setelah transaksi berhasil, arahkan pembeli ke halaman konfirmasi yang hanya dapat dibuka oleh pemilik pesanan. Tampilkan kode pesanan, status awal, rincian serah terima, dan tenggat respons penjual.

4. Verifikasi
   - Uji alur dari katalog sampai konfirmasi untuk menu siap jual dan pre-order, termasuk pilihan ambil sendiri dan diantar.
   - Uji bahwa keranjang bertahan setelah login dan aturan satu lapak serta satu jadwal berlaku di server.
   - Uji penolakan checkout saat lapak tutup, batch kedaluwarsa, stok kurang, atau rincian berubah setelah ringkasan ditampilkan.
   - Gunakan PostgreSQL pengujian untuk membuktikan bahwa dua checkout yang berebut porsi terakhir tidak membuat stok negatif, pengiriman ulang tidak menggandakan pesanan, dan kegagalan transaksi tidak meninggalkan pesanan parsial atau stok berkurang.
   - Uji bahwa pembeli lain tidak bisa membuka halaman konfirmasi pesanan tersebut.

Batasi fase ini pada keranjang, checkout COD, dan konfirmasi awal. Penerimaan, penolakan, pembatalan, kedaluwarsa otomatis, pengembalian stok, pelacakan status, dan tombol koordinasi WhatsApp masuk Fase 5.

Laporkan file yang berubah, migrasi tambahan jika ada, asumsi tentang ongkos antar dan tenggat respons, serta hasil verifikasi yang benar-benar dijalankan.