# ARCHITECTURE.md — Hyperlocal Community Marketplace (Pasar Tetangga Digital)

## Keputusan MVP

Bagian ini menggantikan ketentuan sebelumnya jika ada perbedaan mengenai stok, pembayaran, status pesanan, dan integrasi WhatsApp. CodeIgniter 4, PostgreSQL, dan tampilan PWA mobile-first menjadi dasar rancangan.

### Alur pemesanan

1. Pembeli membuka **Menu Hari Ini** tanpa login. Katalog menampilkan sisa porsi, status siap atau pre-order, dan jam siap bila tersedia. Keranjang hanya berisi produk dari satu lapak.
2. Saat checkout, pembeli masuk ke akun, lalu memilih **Ambil Sendiri** atau **Diantar**. Tampilkan alamat yang relevan, ongkos antar bila ada, perkiraan jam siap, rincian pesanan, dan total sebelum tombol **Buat Pesanan**. MVP menggunakan COD.
3. Saat pesanan dibuat, server memeriksa ulang harga, status lapak, dan stok batch. Simpan pesanan, kurangi stok, dan buat item pesanan dalam satu transaksi. Pesanan langsung berstatus **Menunggu Penjual**. Pengiriman ulang checkout yang sama harus mengembalikan pesanan yang sudah dibuat.
4. Penjual melihat pesanan di web dan memilih **Terima** atau **Tolak**. Tetapkan tenggat respons yang terlihat oleh kedua pihak. Pembeli bisa membatalkan selama pesanan masih menunggu. Jika ditolak, dibatalkan, atau melewati tenggat, pesanan ditutup dan stok dikembalikan tepat sekali ke batch asal.
5. Setelah diterima, pesanan masuk **Disiapkan**, lalu **Siap Diambil** atau **Sedang Diantar**, sesuai pilihan pembeli. Penjual menandai **Selesai** setelah serah terima. Halaman pesanan menampilkan status, detail serah terima, dan tombol WhatsApp untuk koordinasi langsung setelah pesanan diterima.

Status MVP memulai pesanan dari PENDING. Transisi utama adalah PENDING → PREPARING → READY_FOR_PICKUP atau DELIVERING → COMPLETED. Untuk pre-order, transisi dari PENDING ke PREPARING melewati SCHEDULED setelah penjual menerima pesanan. Penolakan, pembatalan, dan kedaluwarsa dari PENDING memakai CANCELLED dengan alasan tersimpan. Perubahan status memeriksa pemilik pesanan dan status asal secara atomik. Tenggat respons penjual ditentukan saat uji coba di satu perumahan. Pre-order MVP mendukung jadwal serah terima pada hari yang sama atau hari berikutnya sesuai jadwal yang dibuka penjual.

### Stok per batch

- Simpan stok jual pada batch produk yang memiliki tanggal jual WIB, jumlah tersisa, dan status buka atau tutup. Produk menyimpan data katalog. Item pesanan menyimpan ID batch yang dipakai saat checkout.
- Checkout mengunci baris batch dengan SELECT ... FOR UPDATE. Pembatalan mengembalikan stok ke batch asal dalam transaksi yang sama dengan perubahan status pesanan, termasuk ketika batch sudah ditutup.
- Batch siap jual harian ditutup pada pergantian tanggal WIB. Batch pre-order mengikuti batas pemesanan yang ditentukan penjual. **Jual Lagi Hari Ini** membuat batch baru dengan jumlah yang dimasukkan penjual. Batch nonharian seperti frozen food dapat tetap buka lintas tanggal. Katalog dan checkout memakai batch yang masih berlaku.

### Pre-order terjadwal

- Penjual menentukan tanggal dan rentang jam serah terima (WIB), metode yang tersedia, batas waktu pemesanan, dan kuota porsi untuk setiap batch pre-order. Penawaran tampil di katalog pada bagian **Pre-order**, dengan jadwal dan batas pemesanan yang terlihat sebelum produk masuk keranjang.
- Pembeli memilih batch pre-order. Checkout menampilkan kembali jadwal dan metode serah terima. Satu pesanan memakai satu lapak dan satu jadwal serah terima. Untuk MVP, menu siap hari ini dan pre-order dibuat sebagai pesanan terpisah.
- Checkout mengunci dan mengurangi kuota batch pre-order dalam transaksi pembuatan pesanan. Batch tetap bisa menerima pesanan setelah lewat tengah malam jika batas pemesanan belum tercapai. Katalog, checkout, dan penerimaan pesanan memeriksa batas pemesanan berdasarkan WIB. Tenggat respons penjual untuk pesanan yang masih menunggu tidak boleh melampaui batas pemesanan batch.
- Penjual menerima atau menolak pesanan seperti biasa. Pesanan pre-order yang sudah diterima tampil sebagai **Dijadwalkan** sampai penjual mulai memasak dan menandainya **Disiapkan**. Simpan salinan tanggal dan rentang jam serah terima di pesanan agar perubahan jadwal pada penawaran tidak mengubah pesanan yang sudah dibuat. Pembatalan mengembalikan kuota ke batch asal tepat sekali. Batch yang sudah lewat batas pemesanan tetap tertutup bagi pesanan baru.


### Tahapan integrasi

- MVP menyediakan login web, katalog, checkout COD, pengelolaan stok, dan pengelolaan pesanan melalui web. Uji dengan beberapa penjual dalam satu perumahan. Pantau waktu respons penjual dan pesanan yang kedaluwarsa.
- Pertimbangkan login WhatsApp secara bertahap. Evaluasi notifikasi pesanan sebelum menambahkan perintah status dari chat. Konfirmasi WhatsApp, AWAITING_WA_CONFIRMATION, dan kedaluwarsa 15 menit untuk konfirmasi WA tidak berlaku pada MVP. Transfer manual dapat menyusul setelah alur COD teruji.

## 1. Project Overview & Domain Context

* **Project Name:** Dapur Bukit Tempayan (Hyperlocal Community Marketplace)
* **Target Area:** Kelurahan Bukit Tempayan, Batu Aji, Batam (Hyperlocal scope: Perumahan, Blok, RT/RW).
* **Primary Users:** Ibu-ibu rumah tangga (Penjual masakan harian/cemilan & Pembeli warga sekitar) + Admin Lingkungan (RT/RW/Karang Taruna).
* **Core Philosophy:**
  1. **Zero Friction UI:** Large typography, high contrast, minimal steps, mobile-first (PWA).
  2. **Daily Ephemeral Inventory:** Products are mostly cooked-to-order or daily batches ("Menu Hari Ini"). Daily ready batches close at midnight WIB.
  3. **User-Initiated WhatsApp First (Anti-Ban Architecture):** Never send cold outbound messages to unknown numbers. Users initiate contact via `wa.me` pre-filled deep links; GOWA Webhook replies with OTP/Magic Links and order confirmations.
  4. **Trust & Local Logistics:** Manual/COD payments and local pickup/flat-rate neighborhood delivery (no complex third-party logistics APIs).

## 2. Tech Stack (CodeIgniter 4 Monolith)

* **Framework:** CodeIgniter 4 (PHP 8.3+) — Lightweight MVC monolith, fast execution, low memory footprint, easy deployment on shared hosting or VPS.
* **Database:** PostgreSQL with the CI4 `Postgre` driver and the PHP `pgsql` extension. Interpret business schedules in `Asia/Jakarta` (WIB).
* **Frontend / Templating:** CI4 Native Views (`app/Views`) + Tailwind CSS + Alpine.js (for lightweight reactive cart, stock toggles, and modals without heavy JS build steps) + PWA Manifest & Service Worker.
* **Authentication:** Web login for the MVP. The future WhatsApp design uses a user-initiated Magic Link / OTP verified via GOWA Webhook and a long-lived CI4 Session (`30 days` expiration to minimize repeated OTP requests).
* **Storage:** Local filesystem (`public/uploads/products/`, `public/uploads/qris/`, `public/uploads/payments/`) with server-side image resizing/compression using CI4 Image Manipulation Class (`\Config\Services::image()`).
* **Messaging / Gateway (future integration):** Self-hosted **GOWA (Go-WhatsApp-Web-Multidevice)** integrated via bidirectional HTTP Webhook (`POST /webhook/gowa`) + Outbound Queue Worker.

## 3. Core Business Rules & Anti-Ban Constraints (CRITICAL FOR AI)

AI assistants generating code for this repository **MUST** enforce the following domain and anti-ban rules:

1. **User-Initiated WhatsApp Flow (Strict Anti-Ban Policy, prior integration design):**
   * **Login Flow:** Buyer/Seller clicks `"Login via WhatsApp"` on the web app $\rightarrow$ redirects to `https://wa.me/{GATEWAY_NUMBER}?text=LOGIN-{SESSION_TOKEN}`. Once GOWA receives the message, it triggers CI4's webhook, which validates the sender's `whatsapp_number` and replies with a 1-click Magic Login URL (or 6-digit OTP).
   * **Checkout Confirmation Flow:** After submitting checkout in the web UI (creating an order in `AWAITING_WA_CONFIRMATION` state), the buyer clicks `"Kirim Pesanan ke WA"` (`https://wa.me/{GATEWAY_NUMBER}?text=KONFIRMASI%20%23{ORDER_CODE}`). When the webhook receives this message, CI4 transitions the order to `PENDING` and notifies the seller.
   * **Seller Two-Way Interaction:** Sellers must save the gateway number in their contacts upon onboarding and can reply directly to gateway messages using simple keywords (e.g., `TERIMA #BT-001`, `SIAP #BT-001`) to maintain healthy 1:1 conversational ratios.
   * **Human-Like Reply & Queue:** Outbound messages must never fire instantaneously (`0ms`) or in simultaneous bursts. Replies must simulate a `1.5s–3s` delay (with optional typing presence), and queued notifications must use randomized jitter (`3s–7s`) via `whatsapp_queue`.
   * **No Promotional Broadcasts:** The transactional GOWA number must **never** be used for bulk marketing blasts.

2. **Single-Shop Checkout Constraint:**
   * A session/database shopping cart can only contain items from **ONE shop at a time**. If a buyer adds an item from a different shop, prompt to clear the current cart first.

3. **Strict Concurrency & Stock Locking (PostgreSQL Transaction):**
   * Checkout wraps stock checks and order creation in a transaction. Lock the selected batch rows with `SELECT id, remaining_stock FROM product_batches WHERE id = ? FOR UPDATE`, then check batch eligibility, deduct portions and write the order and its items in the same transaction.

4. **Daily Batch Closing & 1-Click Re-list:**
   * Daily ready batches expire at the next midnight WIB. Pre-order batches follow their cutoff and multi-day batches can stay open across calendar days.
   * "Jual Lagi Hari Ini" creates a batch with the seller's new stock quantity.

5. **Payment Simplicity (No Payment Gateway Fee):**
   * MVP uses `COD` (Cash on Delivery/Pickup). `MANUAL_TRANSFER` (static QRIS image uploaded by seller or bank account number) can follow after the COD trial.

## 4. Database Schema Specification (PostgreSQL)

### Tujuh tabel Fase 1

ID menggunakan `bigint GENERATED ALWAYS AS IDENTITY`. Nilai uang berupa rupiah bulat nonnegatif (`bigint`), kuantitas berupa `integer`, dan penanda ya/tidak berupa `boolean`. Nilai kategori status dibatasi dengan `CHECK`. Tanggal jual memakai `date` dalam WIB. Waktu absolut memakai `timestamptz`. Konversi tanggal dan jam yang dimasukkan penjual sebagai `Asia/Jakarta` sebelum menyimpannya, lalu tampilkan tanggal dan jam serah terima dalam WIB.

| Tabel | Isi dan batasan |
| :--- | :--- |
| `users` | Nomor WhatsApp unik dengan awalan `628`, nama, alamat kompleks dan blok, RT/RW opsional, peran `USER` atau `ADMIN`, status verifikasi, dan catatan waktu. |
| `shops` | Satu lapak per pemilik, nama, deskripsi opsional, penanda buka, dan catatan waktu. |
| `categories` | Nama dan slug. Slug harus unik. Seeder awal memuat Lauk Matang, Cemilan & Kue, Minuman, Frozen Food, dan Jasa. |
| `products` | Lapak, kategori, nama, deskripsi opsional, harga katalog, URL gambar opsional, dan catatan waktu. |
| `product_batches` | Produk, jenis `DAILY_READY`, `MULTI_DAY`, atau `PRE_ORDER`, tanggal jual WIB, stok/kuota tersisa, penanda buka, serta ketersediaan ambil sendiri dan antar. Jadwal siap opsional untuk batch siap jual. Pre-order memerlukan awal dan akhir serah terima pada satu tanggal WIB serta batas pemesanan paling lambat pada awal serah terima. |
| `orders` | Kode unik, pembeli, lapak, kunci idempotensi unik per pembeli, jenis `READY` atau `PRE_ORDER`, metode dan alamat serah terima, salinan jadwal, ongkos antar, total, catatan, pembayaran COD, tenggat respons dan status. Status awal `PENDING`. `CANCELLED` memerlukan alasan. |
| `order_items` | Pesanan, produk, dan batch asal. FK gabungan memastikan produk dan pesanan berada pada lapak yang sama dan batch berasal dari produk yang dipilih. Nama dan harga satuan disalin saat checkout. Jumlah harus positif dan subtotal dihitung oleh PostgreSQL. |

`sale_date` menandai awal tanggal jual dalam WIB. Untuk `DAILY_READY`, checkout memakai tanggal jual yang sama dengan tanggal checkout di WIB. Untuk `MULTI_DAY`, batch bisa terus berlaku sejak tanggal jual selama masih buka. Untuk `PRE_ORDER`, checkout dapat melewati tengah malam selama cutoff belum tercapai dan serah terima masih jatuh pada hari checkout atau hari berikutnya dalam WIB. Batch yang ditutup tetap tersedia sebagai referensi pesanan lama dan tujuan pengembalian stok.

Satu pesanan menyimpan satu jadwal dan satu alamat sesuai metode. Ongkos ambil sendiri selalu nol. Pada fase checkout, validasi kecocokan jenis, jadwal, dan metode semua batch, tetapkan tenggat respons pre-order paling lambat pada cutoff yang paling awal di antara batch terpilih, dan hitung total dari item serta ongkos antar. Pemeriksaan lintas baris tersebut dilakukan di dalam transaksi yang mengunci batch. Tenggat respons umum penjual ditetapkan saat uji coba, sesuai Keputusan MVP.

### Rancangan tabel integrasi mendatang

Transfer manual dapat memakai `shops.qris_image_url` (`varchar(255)`), `shops.bank_account_info` (`text`), dan `orders.payment_proof_url` (`varchar(255)`) sebagai kolom opsional ketika fitur tersebut ditambahkan.

#### `auth_tokens` (Replaces Cold-Outbound OTP)

| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `bigint` | Primary key, generated always as identity |
| `session_token` | `VARCHAR(32)` | Unique random token sent via `wa.me` deep link |
| `whatsapp_number` | `VARCHAR(20)` | Nullable until populated by incoming GOWA Webhook |
| `magic_code` | `VARCHAR(64)` | Secret hash returned in WA reply for 1-click web login |
| `expires_at` | `timestamptz` | Valid for 10 minutes |
| `is_verified` | `boolean` | Default: `false` (Set to `true` when webhook receives `LOGIN-{token}`) |

#### `whatsapp_queue` (Rate-Limited Outbound & Webhook Log)

| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `bigint` | Primary key, generated always as identity |
| `recipient_number` | `VARCHAR(20)` | Target WA number (`628xxx`) |
| `message_body` | `TEXT` | Dynamic message payload with slight variation |
| `message_type` | `varchar(20)` | CHECK: `USER_REPLY`, `SELLER_NOTIF`, `STATUS_UPDATE`. Prioritizes `USER_REPLY` first |
| `status` | `varchar(10)` | CHECK: `QUEUED`, `SENT`, `FAILED`. Default: `QUEUED` |
| `attempts` | `smallint` | `CHECK (attempts BETWEEN 0 AND 3)` |
| `scheduled_at` | `timestamptz` | Supports human-like jitter delay |
| `sent_at` | `timestamptz` | Nullable |

## 5. Order State Machine & GOWA Webhook Architecture

### Status pesanan MVP

```text
PENDING → PREPARING → READY_FOR_PICKUP / DELIVERING → COMPLETED
PENDING → SCHEDULED → PREPARING                     (pre-order)
PENDING → CANCELLED                                 (alasan disimpan)
```

### Rancangan terdahulu untuk konfirmasi WhatsApp

Diagram dan perintah GOWA berikut mendokumentasikan rancangan sebelum Keputusan MVP. Aktivasi alur WhatsApp mengikuti tahapan integrasi di Keputusan MVP.

```
[AWAITING_WA_CONFIRMATION] ──(Buyer sends "KONFIRMASI #BT-001" to WA)──> [PENDING]
         │                                                                 │
         │ (Auto-expire after 15 mins + Restore Stock)                     ├──(Seller accepts via Web or "TERIMA #BT-001")──> [PREPARING]
         ▼                                                                 │                                                       │
    [CANCELLED] <──(Seller cancels + Restore Stock)────────────────────────┘                                                       │
                                                                                                                                   ├──(PICKUP)───> [READY_FOR_PICKUP] ──> [COMPLETED]
                                                                                                                                   └──(DELIVERY)─> [DELIVERING] ────────> [COMPLETED]
```

### Bidirectional GOWA Webhook Commands (`POST /webhook/gowa`)

When GOWA forwards an incoming message JSON payload (`sender`, `message`), `WebhookController` parses normalized uppercase text:

1. **`LOGIN-{SESSION_TOKEN}` (From Any User):**
   * Matches `session_token` in `auth_tokens`, binds sender's `whatsapp_number`, sets `is_verified = 1`.
   * Replies after `1.5s` delay with Magic Link (`https://domain.com/auth/magic/{magic_code}`) AND/OR auto-authenticates the polling browser tab.
2. **`KONFIRMASI #{ORDER_CODE}` (From Buyer):**
   * Verifies `order.buyer_id` matches sender's `whatsapp_number` and status is `AWAITING_WA_CONFIRMATION`.
   * Updates status to `PENDING`, replies with digital receipt to Buyer, and queues notification to Seller.
3. **`TERIMA #{ORDER_CODE}` (From Seller):**
   * Verifies `order.shop_id` belongs to sender's `whatsapp_number`.
   * Updates status to `PREPARING` and replies `"Siap Bun, pesanan #BT-001 sudah masuk status Dimasak."`
4. **`SIAP #{ORDER_CODE}` (From Seller):**
   * Updates status to `READY_FOR_PICKUP` or `DELIVERING`, confirms to Seller, and queues status update to Buyer (along with direct `wa.me` link between Buyer and Seller for coordinate handoff).

## 6. Directory & Module Structure (CodeIgniter 4 Standard)

The tree describes planned modules beyond the Phase 1 foundation. WhatsApp modules follow the integration staging in Keputusan MVP.

```
app/
├── Commands/
│   ├── CloseDailyBatches.php      # Future Spark job for daily batch closing (00:00 WIB)
│   ├── ExpirePendingOrders.php    # Future Spark job for seller response deadlines
│   └── ProcessWhatsappQueue.php    # Spark CLI: `php spark wa:work` (Sends queued msgs with 3-7s jitter)
├── Config/
│   ├── Routes.php                  # Grouped routes: public, webhook, buyer, seller, admin
│   └── Filters.php                 # AuthFilter, AdminFilter, GowaWebhookFilter (IP/Secret check)
├── Controllers/
│   ├── AuthController.php          # Generates WA login deep link, polls verification, & magic login
│   ├── WebhookController.php       # Handles incoming GOWA webhook events (LOGIN, KONFIRMASI, TERIMA, SIAP)
│   ├── HomeController.php          # "Menu Hari Ini" catalog + Housing/Category filters
│   ├── CartController.php          # Session cart & atomic checkout transaction
│   ├── OrderController.php         # Buyer order tracking, WA deep link trigger, & payment proof upload
│   ├── Seller/
│   │   ├── DashboardController.php # Daily revenue summary & "Buka/Tutup Lapak" switch
│   │   ├── ProductController.php   # CRUD products + 1-click "Jual Lagi Hari Ini"
│   │   └── OrderController.php     # Incoming orders & status transitions
│   └── Admin/
│       └── ResidentController.php  # Verify warga Bukit Tempayan & manage housing complexes
├── Database/
│   ├── Migrations/                 # CI4 migration for the seven Phase 1 tables
│   └── Seeds/
│       └── CategorySeeder.php      # Default categories (Lauk Matang, Cemilan, etc.)
├── Filters/
│   ├── AuthFilter.php              # Protects logged-in routes
│   ├── AdminFilter.php             # Protects admin routes
│   └── GowaWebhookFilter.php       # Validates GOWA webhook secret header
├── Libraries/
│   ├── GowaService.php             # cURL wrapper for GOWA REST API (/send/message, /send/presence)
│   └── ImageOptimizer.php          # CI4 Image service wrapper (resize max 800px, WebP/JPEG)
├── Models/
│   ├── UserModel.php
│   ├── AuthTokenModel.php
│   ├── ShopModel.php
│   ├── CategoryModel.php
│   ├── ProductModel.php
│   ├── OrderModel.php
│   ├── OrderItemModel.php
│   └── WhatsappQueueModel.php
└── Views/
    ├── layouts/
    │   └── main.php                # Mobile-first shell + Bottom Navigation + PWA tags
    ├── auth/                       # login.php (WA Deep Link + Polling), complete_profile.php
    ├── buyer/                      # home.php, product_detail.php, cart.php, orders.php
    ├── seller/                     # dashboard.php, menu_list.php, menu_form.php, orders.php
    └── admin/                      # residents.php
public/
├── manifest.json                   # PWA Web App Manifest
├── sw.js                           # Basic Service Worker for PWA installability
└── uploads/
    ├── products/
    ├── qris/
    └── payments/
```

## 7. UI/UX & CodeIgniter Implementation Guidelines for AI

* **Language:** All user-facing UI copy and WhatsApp bot replies **MUST** be in natural, friendly Indonesian (e.g., *"Kirim Pesanan via WhatsApp"*, *"Sisa 3 Porsi"*, *"Ambil di Rumah Penjual"*).
* **Direct Peer-to-Peer Fallback:** Always include a direct `https://wa.me/{target_number}` button on active order cards so buyers and sellers can chat directly for delivery coordination without routing through the GOWA gateway.
* **Security:** Always enable CSRF protection (`$CSRFProtection = true` in `Config\Security`, exempting only `/webhook/gowa` protected by `GowaWebhookFilter`) and use `esc()` on all outputs in Views.
* **Touch Targets:** Minimum button height `48px` (`h-12` in Tailwind) with bottom navigation bar (`Menu Hari Ini`, `Pesanan Saya`, `Lapak Saya`) for thumb-friendly mobile usage.
* **Image Optimization:** Resize uploaded images on server using `\Config\Services::image()` to max width `800px` and `75%` quality immediately upon upload.
