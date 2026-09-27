# PRODUCT REQUIREMENTS DOCUMENT (PRD) — SISTEM NOVOS WEB

---

## 1. Ringkasan Eksekutif & Profil Bisnis

- Nama Sistem: Novos Web Application
- Pemilik Bisnis: CV Merdeka Berdikari (Merek Dagang: NOVOS)
- Model Bisnis: Konveksi & Manufaktur Custom Apparel (Jersey Olahraga, Jaket, Kemeja PDL/PDH, Kaos, Bawahan, dan Aksesoris)
- Karakteristik Operasional: 100% Pesanan Kustom (Made-to-Order). Tidak melayani transaksi instan produk jadi.
- Metode Pembayaran: Manual Transfer Bank (BCA, Mandiri, BNI, BRI) dengan skema Uang Muka (DP) dan Pelunasan sebelum pengiriman.

---

## 2. Arsitektur Sistem & Stack Teknologi

### 2.1 Backend & Database
- Framework: Laravel 13.x (PHP 8.3+)
- Database Engine: MySQL 8.x
- ORM: Eloquent ORM dengan strict relationships
- Authentication: Laravel Breeze (Session-based, stateful web guard)
- Dokumen & Cetak: DomPDF (Barryvdh\DomPDF) untuk ekspor Invoice, Surat Perintah Kerja (SPK), dan Laporan Finansial

### 2.2 Frontend & UI System
- Template Engine: Blade Components
- Utility CSS: Tailwind CSS v3.4 + DaisyUI v5.5
- Micro-Interactivity: Alpine.js v3.4 (Reaktif tanpa full SPA reload)
- Icons: Lucide Icons
- Notifikasi / Dialog Interaktif: SweetAlert2 (Konfirmasi pembatalan, persetujuan, notifikasi sistem)
- File Upload Handler: FilePond dengan plugin (Image Preview, File Validate Type, File Validate Size, EXIF Orientation)
- Lightbox & Image Viewer: PhotoSwipe v5.4
- Drag-and-Drop: SortableJS (pengurutan hirarki dan prioritas)

### 2.3 Standar Styling & Desain
- Tema Default: Monochromatic (Hitam, Putih, Slate/Zinc Gray solid) yang bersih dan profesional.
- Bebas Gradasi: Penggunaan warna solid untuk menjaga konsistensi produksi dan cetak.
- Tanpa Emoji: Seluruh antarmuka, label, dan konten sistem menggunakan icon berbasis vektor (Lucide).

---

## 3. Matriks Peran & Kontrol Akses (RBAC)

Sistem menerapkan Role-Based Access Control (RBAC) dengan pemetaan izin granular via tabel `permissions` dan `role_permission`.

### 3.1 Daftar Peran
1. Super Admin: Pemilik hak akses absolut ke seluruh modul sistem, pengaturan toko, manipulasi nomor pesanan, dan manajemen akun pengguna.
2. Manager: Pengawas operasional dan analitik. Memiliki akses ke Dashboard, Laporan Finansial, Daftar Pesanan, dan Pantauan Mental Check Pegawai.
3. Admin: Eksekutor operasional harian. Bertanggung jawab atas validasi pesanan masuk, konfirmasi pembayaran, penerbitan invoice/SPK, dan koordinasi antar divisi.
4. Design: Tim desainer grafis. Bertugas memproses mockup, merevisi aset desain, dan meneruskan berkas ke status cetak SPK.
5. Produksi: Tim manufaktur lapangan. Bertanggung jawab atas alur bertahap: Printing, Jahit, Finishing, hingga Quality Control (QC).
6. Customer: Pengguna eksternal yang melakukan kustomisasi, tracking pesanan, ACC mockup desain, pembayaran DP/pelunasan, dan manajemen alamat pengiriman.

### 3.2 Granular Permissions Matrix
- `dashboard`: Akses analitik ringkasan metrik.
- `summary`: Akses rekapitulasi cepat status dan performa.
- `orders`: Pengelolaan penuh pesanan masuk, item roster, dan status logistik.
- `design`: Manajemen antrean mockup dan berkas desain.
- `production`: Pengelolaan tugas produksi bertahap dan checklist QC.
- `products`: Manajemen katalog produk dan spesifikasi referensi.
- `mental-check`: Akses kuesioner harian dan log micro-break staf.
- `notifications`: Pusat notifikasi internal.
- `reports`: Ekspor data penjualan, rekapitulasi keuangan, dan turn-around time.
- `categories`: Manajemen kategori dan builder skema atribut kustom.
- `settings`: Konfigurasi profil perusahaan, rekening bank, hero banner, dan prioritas layanan.
- `users`: Hak eksklusif Super Admin untuk CRUD staf dan pelanggan.

---

## 4. Struktur Database & Model Data Terkini

### 4.1 Tabel Autentikasi & Pengguna
- `roles`: `id`, `name`, `timestamps`
- `permissions`: `id`, `name`, `slug`, `description`, `timestamps`
- `role_permission`: `role_id`, `permission_id`, `access_level` (none, view, full)
- `users`: `id`, `role_id`, `name` (unique identifier), `fullname`, `public_title`, `email` (unique), `password`, `phone`, `address`, `avatar`, `sort_order`, `is_active`, `last_active_at`, `email_verified_at`, `remember_token`, `timestamps`
- `customer_addresses`: `id`, `user_id`, `label`, `recipient_name`, `phone`, `province_id`, `city_id`, `district_id`, `postal_code`, `full_address`, `is_primary`, `timestamps`

### 4.2 Tabel Katalog & Kustomisasi Dinamis
- `categories`: `id`, `parent_id` (nullable, untuk subkategori), `name`, `icon`, `description`, `base_price`, `attributes_schema` (JSON skema atribut dinamis), `form_config` (JSON konfigurasi wizard pemesanan), `timestamps`
- `products`: `id`, `category_id`, `name`, `description`, `price`, `image`, `image_belakang`, `images` (JSON gallery), `min_qty`, `production_days`, `is_active`, `theme_color`, `product_attributes` (JSON nilai spesifikasi bawaan), `timestamps`
- `product_ratings`: `id`, `product_id`, `user_id`, `rating`, `timestamps`
- `reviews`: `id`, `order_id`, `product_id`, `user_id`, `rating`, `comment`, `images` (JSON), `timestamps`
- `wishlists`: `id`, `user_id`, `product_id`, `timestamps`

### 4.3 Tabel Transaksi & Alur Pesanan
- `orders`: `id`, `user_id`, `assignee_id` (relasi staf PIC), `order_number` (format NVS-YYYYMMDD-XXX), `status` (enum alur pesanan), `production_stage` (enum sub-tahap produksi), `priority` (normal, express, super_express), `notes`, `admin_notes`, `total_price`, `confirmed_at`, `share_token` (token akses tracking publik), `timestamps`
- `order_items`: `id`, `order_id`, `size`, `qty`, `price_per_item`, `subtotal`, `timestamps`
- `order_item_details`: `id`, `order_id`, `order_item_id`, `player_name`, `player_number`, `size`, `customizations` (JSON opsi kustom per item), `price`, `timestamps`
- `design_requests`: `id`, `order_id`, `team_name`, `nama_artikel`, `nama_pemesan`, `logo` (path file), `design_files` (JSON berkas desain tim internal), `primary_color`, `secondary_color`, `motif`, `collar_style`, `material`, `additional_notes`, `customizations` (JSON spek dinamis), `priority`, `timestamps`
- `payments`: `id`, `order_id`, `amount`, `dp_amount`, `status` (pending, success, failed, expired), `payment_method`, `payment_proof` (path file bukti transfer), `paid_at`, `timestamps`
- `order_status_histories`: `id`, `order_id`, `status`, `changed_by`, `notes`, `timestamps`
- `order_invoices`: `id`, `order_id`, `file_path`, `file_name`, `file_type`, `uploaded_by`, `timestamps`
- `carts`: `id`, `user_id`, `product_id` (nullable untuk custom non-katalog), `category_id`, `form_data` (JSON), `qty`, `price`, `is_selected`, `timestamps`

### 4.4 Tabel Kesehatan Mental Pegawai (Workforce Well-being)
- `daily_mental_checks`: `id`, `user_id`, `check_date`, `answers` (JSON 5 skor pertanyaan), `total_score`, `category` (baik, perlu_perhatian, perlu_pendampingan), `need_help` (boolean), `help_note`, `timestamps`
- `micro_breaks`: `id`, `user_id`, `check_date`, `checklist` (JSON 8 aktivitas peregangan), `score`, `level` (rendah, sedang, tinggi), `eval` (JSON 3 refleksi diri), `catatan_membantu`, `catatan_kendala`, `timestamps`
- `mental_health_posters`: `id`, `title`, `image_path`, `is_active`, `sort_order`, `timestamps`
- `poster_settings`: `id`, `key`, `value`, `timestamps`

### 4.5 Tabel Konfigurasi & Pendukung
- `settings`: `id`, `key`, `value`, `timestamps` (Profil toko, jam operasional, akun bank, persentase DP, biaya/estimasi prioritas, hero banner)
- `notifications`: `id`, `user_id`, `title`, `message`, `type`, `url`, `is_read`, `timestamps`
- `wilayah`: `kode` (hierarkis: 2 digit provinsi, 5 digit kabupaten/kota, 8 digit kecamatan), `nama`

---

## 5. Alur Hidup Pesanan (Order Lifecycle)

```
[1. CUSTOMER]
Mengisi Formulir Pemesanan (/pesan) atau Checkout Keranjang (/cart)
- Spesifikasi desain & unggah logo
- Roster nama pemain, nomor punggung, dan ukuran baju
- Pemilihan alamat pengiriman & opsi prioritas (Normal/Express/Super Express)
- Pesanan dibuat -> Status: menunggu_pembayaran
       |
       v
[2. CUSTOMER & ADMIN - VALIDASI & DP]
- Customer menyetujui rincian pesanan -> Status: dikonfirmasi
- Customer melakukan transfer DP (minimal sesuai pengaturan, default 40%)
- Customer mengunggah bukti bayar di halaman /tracking
- Admin memverifikasi bukti bayar -> Status: disetujui / di_design
       |
       v
[3. DIVISI DESIGN]
- Tim Desainer melihat antrean pesanan pada /staf/design
- Desainer mengunggah mockup 2D/3D jersey (tampak depan, belakang, detail)
- Mockup selesai -> Status: menunggu_spk
       |
       v
[4. ADMIN - SPK GENERATION]
- Admin memeriksa hasil desain bersama spesifikasi teknis
- Admin menerbitkan / menyetujui SPK (Surat Perintah Kerja)
- Status beralih ke: tahap_produksi / siap_cetak
       |
       v
[5. DIVISI PRODUKSI - TAHAPAN MANUFAKTUR]
Staf produksi memproses status bertahap via /staf/produksi:
1. proses_printing   -> Pengecekan layout dan print sublimasi
2. selesai_printing  -> Kain berpola selesai dicetak
3. proses_jahit      -> Perakitan potongan pola kain, kerah, dan rib
4. selesai_jahit     -> Pakaian terakit sempurna
5. proses_qc         -> Pemeriksaan kontrol kualitas
6. selesai_qc        -> Verifikasi 4 Checklist Wajib:
                       [x] Kerapihan jahitan
                       [x] Bebas cacat kain/noda
                       [x] Kesesuaian ukuran roster
                       [x] Kesesuaian elemen desain
       |
       v
[6. ADMIN & CUSTOMER - PELUNASAN & PENGIRIMAN]
- Setelah lolos QC -> Status: pelunasan
- Customer mengunggah bukti pelunasan sisa tagihan
- Admin mengonfirmasi pelunasan dan menyiapkan logistik pengiriman
- Pesanan dikirim dan diterima -> Status: selesai
       |
Catatan: Pembatalan pesanan (dibatalkan) hanya dapat dilakukan oleh Admin / Super Admin dengan pencatatan alasan di order_status_histories.
```

---

## 6. Spesifikasi Fitur Sisi Customer (Front Office)

### 6.1 Beranda (`/`)
- Hero Section: Display mockup dinamis, CTA pemesanan cepat, dan indikator garansi.
- Showcase Kategori: Akses visual ke Jersey, Jaket, PDL/PDH, Kaos Polo, Celana, dan Aksesoris.
- Simulasi Kustomisasi: Preview kombinasi warna dan tipe kerah jersey.
- Ulasan & Testimoni: Menampilkan ulasan autentik pelanggan yang terverifikasi dari pesanan selesai.

### 6.2 Katalog Produk & Detail (`/katalog`, `/katalog/{id}`)
- Filter produk berdasarkan kategori dan pencarian nama.
- Detail spesifikasi bawaan produk (bahan baku standar, varian kerah, jahitan).
- Ulasan bintang dan komentar pelanggan per produk.
- Tombol Wishlist interaktif.
- Navigasi langsung: "Pesan Model Ini" yang otomatis membawa parameter spesifikasi ke halaman wizard pemesanan.

### 6.3 Panduan Ukuran (`/panduan-ukuran`)
- Tabel dimensi ukuran fisik (Panjang x Lebar) untuk size S, M, L, XL, XXL, 3XL, hingga 4XL.
- Petunjuk cara mengukur pakaian secara akurat.

### 6.4 Formulir Pemesanan Kustom Multi-Step (`/pesan`)
- Langkah 1 (Tipe Produk): Memilih jalur custom dari nol atau menggunakan basis produk katalog.
- Langkah 2 (Pilihan Kategori): Integrasi skema atribut dinamis (kategori Jersey memunculkan opsi kerah/motif; kategori Kemeja memunculkan opsi saku/pangkat).
- Langkah 3 (Detail Spesifikasi & Roster):
  * Pengisian identitas tim, nama artikel, warna primer dan sekunder.
  * Unggah berkas logo resolusi tinggi via FilePond.
  * Tabel Roster Massal: Pengisian nomor punggung, nama punggung, dan ukuran baju per pcs.
  * Fitur Download Template Excel dan Upload Roster Excel untuk kemudahan order tim besar.
- Langkah 4 (Alamat Pengiriman):
  * Pemilihan alamat tersimpan atau input alamat baru.
  * Dropdown bertingkat wilayah Indonesia (Provinsi -> Kabupaten/Kota -> Kecamatan).
- Langkah 5 (Prioritas & Review Tagihan):
  * Pilihan SLA produksi: Normal (10-14 hari), Express (4-9 hari), Super Express (1-3 hari).
  * Kalkulasi otomatis total biaya berdasarkan kuantitas, harga dasar, dan biaya prioritas.
  * Informasi rekening bank tujuan transfer.
  * Opsi: "Pesan Langsung" atau "Simpan ke Keranjang".

### 6.5 Keranjang Belanja (`/cart`)
- Daftar item pesanan tersimpan lengkap dengan ringkasan roster dan kustomisasi.
- Modifikasi kuantitas, perubahan ukuran, dan penghapusan item.
- Seleksi checkbox untuk checkout parsial.

### 6.6 Pelacakan Pesanan Terpadu (`/tracking`)
- Pencarian status via nomor pesanan unik (`NVS-YYYYMMDD-XXX`).
- Timeline visual interaktif yang mencerminkan posisi status di workshop secara real-time.
- Pratinjau berkas desain hasil olahan tim kreatif.
- Form Persetujuan Desain (ACC) atau Permintaan Revisi langsung dari customer.
- Pengunggahan bukti transfer DP dan Pelunasan.
- Fitur Share Tracking Token: Pembuatan URL publik (`/tracking/shared/{token}`) yang dapat dibagikan kepada rekan satu tim tanpa perlu login.

### 6.7 Profil Pengguna & Buku Alamat (`/profile`)
- Pembaruan nama, kontak WhatsApp, dan kata sandi akun.
- Manajemen multi-alamat pengiriman (tambah, edit, hapus, set alamat utama).
- Tab Riwayat Pembelian dengan status terkini dan tautan Invoice.
- Form pemberian rating dan ulasan pesanan yang telah berstatus `selesai`.

### 6.8 Notifikasi In-App Customer (`/notifikasi`)
- Peringatan sistem saat pesanan divalidasi, desain siap di-ACC, status produksi berganti, dan konfirmasi pembayaran diterima.
- Indikator unread badge dan tombol tandai semua dibaca.

### 6.9 Invoice Digital (`/invoice/{orderNumber}`)
- Tampilan nota resmi digital mencakup identitas pelanggan, detail pesanan, rincian per ukuran, rincian DP terbayar, dan sisa tagihan.
- Fitur Cetak / Simpan ke format PDF resmi.

---

## 7. Spesifikasi Fitur Sisi Internal (Back Office / Staff)

Akses root: `/staf/` dengan proteksi middleware `auth` dan `role`.

### 7.1 Dashboard Analitik (`/staf/dashboard`)
- Kartu Ringkasan KPI: Total pesanan masuk, pesanan aktif dalam pengerjaan, estimasi omset, dan pesanan selesai.
- Grafik Distribusi Status: Chart interaktif pergerakan pesanan bulanan dan mingguan.
- Tabel Pesanan Mendesak: Daftar antrean dengan prioritas Express dan Super Express.

### 7.2 Manajemen Daftar Pesanan (`/staf/daftar-pesanan`)
- Tabel komprehensif seluruh pesanan dengan filter status, rentang tanggal, dan pencarian cepat.
- Ekspor massal ke format CSV dan Microsoft Excel.
- Tindakan langsung: Penugasan staf PIC (Assignee), verifikasi pembayaran, dan pembaruan nomor pesanan.

### 7.3 Halaman Detail Pesanan Internal (`/staf/detail-pesanan/{orderNumber}`)
- Audit trail lengkap riwayat perubahan status dari `order_status_histories`.
- Pengelolaan status pembayaran: Pending, Success, Failed, serta pencatatan nominal DP yang telah diverifikasi masuk ke rekening.
- Editor Roster Item: Staf berwenang dapat merevisi data nama punggung, nomor, dan ukuran jika customer mengajukan koreksi manual.
- Modul SPK (Surat Perintah Kerja):
  * Generate otomatis PDF SPK untuk panduan potong, print, dan jahit di workshop.
  * Unggah dan arsip berkas lampiran SPK fisik/digital.
  * Kolom catatan instruksi khusus produksi.
- Modul Arsip Invoice: Unggah dokumen pendukung penagihan kustom dan hapus berkas lampiran.

### 7.4 Divisi Desain (`/staf/design`)
- Tampilan antrean kerja visual khusus tim desainer grafis.
- Fitur unggah mockup pakaian tampak depan, tampak belakang, dan detail ornamen.
- Validasi status desain sebelum diteruskan ke admin untuk penerbitan SPK.

### 7.5 Divisi Produksi (`/staf/produksi`)
- Dashboard lini produksi pabrik.
- Kontrol tahapan bertahap (Printing -> Jahit -> QC).
- Modal checklist QC wajib (Jahitan, Cacat, Ukuran, Desain) sebelum pesanan dapat dialihkan ke status pelunasan/selesai.

### 7.6 Kelola Produk & Referensi (`/staf/kelola-produk`)
- Form CRUD katalog produk siap pakai.
- Unggah multi-gambar galeri produk.
- Pengaturan tabel referensi spesifikasi (pilihan standar jenis kain, model kerah, dan pola jahitan lengan).

### 7.7 Kelola Kategori & Skema Atribut Dinamis (`/staf/kategori`)
- Pembuatan kategori produk baru (Jersey, Jaket, Kemeja, Kaos, Celana, Aksesoris).
- Dynamic Schema Builder: Penentuan atribut kustom unik per kategori dalam format JSON (misal: penambahan opsi saku zipper pada jaket atau opsi resleting kerah pada jersey).
- Pengaturan harga dasar manufaktur per kategori (`base_price`).

### 7.8 Manajemen Akun Staf (`/staf/kelola-pengguna` — Super Admin)
- Pembuatan dan pemeliharaan akun staf dan hak peran (Manager, Admin, Design, Produksi).
- Konfigurasi jabatan publik (`public_title`) yang muncul di laporan dan antarmuka.
- Pengaturan urutan staf (`sort_order`) dan saklar aktif/nonaktif akun.

### 7.9 Laporan & Analitik Finansial (`/staf/laporan`)
- Laporan komprehensif performa penjualan, volume barang terproduksi, dan ringkasan penerimaan uang muka serta pelunasan.
- Filter kustom berdasarkan tanggal, peran, dan status order.
- Unduh laporan dalam 3 format: CSV, Excel (.xlsx), dan PDF (.pdf).

### 7.10 Pengaturan Sistem & Toko (`/staf/pengaturan`)
- Profil Perusahaan: Nama usaha, alamat workshop, WhatsApp resmi, email, dan akun media sosial.
- Jam Operasional: Jam kerja hari kerja, Sabtu, dan Minggu/Libur.
- Rekening Bank Perusahaan: Konfigurasi bank penerima (Nama Bank, Nomor Rekening, Atas Nama).
- Konfigurasi Finansial: Persentase minimal DP (default 40%).
- SLA Prioritas: Biaya tambahan dan estimasi durasi untuk kategori Normal, Express, dan Super Express.
- Banner Hero Management: Unggah aset visual banner untuk halaman Beranda, Tentang Kami, dan Katalog.

---

## 8. Modul Khusus: Daily Mental Check & Micro-Break Staf

Untuk mendukung operasional konveksi padat karya dan menjaga kesejahteraan mental perajin/staf, sistem mengintegrasikan modul kesehatan mental internal:

### 8.1 Daily Mental Check-In
- Kuesioner berkala 5 pertanyaan terstruktur setiap hari kerja.
- Kalkulasi skor otomatis yang mengklasifikasikan kondisi staf menjadi:
  * `Baik`: Kondisi prima untuk bekerja.
  * `Perlu Perhatian`: Tingkat kelelahan sedang.
  * `Perlu Pendampingan`: Staf membutuhkan penyesuaian beban kerja atau sesi konseling internal.
- Tombol darurat: Permintaan bantuan langsung (`need_help`) disertai catatan kendala personal.

### 8.2 Log Micro-Break
- 8 item aktivitas relaksasi mikro di tempat kerja (peregangan leher, pergelangan tangan, istirahat mata, hidrasi).
- Catatan evaluasi mandiri mengenai faktor yang membantu maupun kendala di ruang kerja.

### 8.3 Poster Kesehatan Mental & Edukasi
- Galeri poster afirmasi dan edukasi ergonomi kerja.
- Fitur rotasi otomatis poster di dashboard staf yang dikelola oleh Super Admin.
- Pengaturan jam pengingat harian (Reminder Times) via push alert lokal.

---

## 9. Matriks Gap Analysis: Dokumentasi Lama vs Realitas Sistem

| Aspek / Fitur | Dokumentasi Lama (`docs/`) | Implementasi Aktual di Sistem | Keterangan Status |
|---|---|---|---|
| Modul Chat | Chat room per pesanan (`chats`, `chat_messages`) | Tabel chat telah dihapus (`drop_chats_and_chat_messages_tables.php`). Komunikasi diarahkan via revisi tracking, notifikasi in-app, dan WhatsApp resmi. | Diganti dengan model asynchronous tracking notes. |
| Fitur Kesehatan Staf | Stress Test pegawai lama | Tabel stress test dihapus (`drop_stress_test_tables.php`). Digantikan oleh `daily_mental_checks`, `micro_breaks`, dan `mental_health_posters`. | Upgrade ke sistem kesehatan mental modern. |
| Skema Kategori & Atribut | Kategori statis, hanya spesifikasi jersey kaku | Kategori dinamis dengan `attributes_schema` JSON dan form wizard konfigurasi dinamis. | Mendukung ekspansi multi-produk konveksi. |
| Item Roster Pemain | Hanya catatan ukuran umum | Tabel `order_item_details` lengkap: Nama Pemain, Nomor Punggung, Ukuran, Kustomisasi individual, dan Harga per pcs. Didukung impor Excel. | Upgrade signifikan pada detail manufaktur. |
| Keranjang Belanja | Belum ada di dokumen | Modul `carts` aktif: simpan beberapa rancangan pesanan dan checkout massal. | Fitur baru terintegrasi. |
| Status Pesanan | 9 status dasar tanpa SPK & Pelunasan | 11 status lengkap mencakup `menunggu_spk`, `tahap_produksi`, dan `pelunasan`. Tahap produksi memiliki 6 sub-tahap dan 4 poin checklist QC. | Flow operasional jauh lebih ketat dan realistis. |
| Uang Muka (DP) | Statis 10% | Persentase dinamis via tabel settings (`min_dp_percentage`, saat ini diatur 40% di database). | Fleksibel sesuai kebijakan kas perusahaan. |
| Akses Kontrol (RBAC) | Role statis berbasis string | Tabel `permissions` dan `role_permission` dengan granular check (`hasAccess`, `hasFullAccess`). | Keamanan enterprise level. |
| Tracking Publik | Harus login customer | Public shared token (`/tracking/shared/{token}`) memungkinkan tracking transparan tanpa login. | Kemudahan bagi tim olahraga. |
| Ulasan & Penilaian | Belum ada | Tabel `reviews`, `product_ratings`, dan `wishlists` telah diimplementasikan. | Meningkatkan social proof katalog. |
| Manajemen Invoice | Hanya view dasar | Multi-file invoice upload, simpan DP manual, dan ekspor PDF resmi DomPDF. | Tertib administrasi finansial. |

---

## 10. Rekomendasi & Rencana Revisi Tahap Selanjutnya

1. Sinkronisasi Dokumentasi Khusus:
   - Perbarui file `docs/fitur.md`, `docs/flow-pesanan.md`, `docs/database.md`, `docs/status-pesanan.md`, dan `docs/catatan-client.md` agar seluruh referensi internal selaras dengan PRD utama ini.
2. Refactoring Komponen Blade Kompleks:
   - File `pemesanan.blade.php` (203 KB) dan `profile.blade.php` (163 KB) sebaiknya dipecah menjadi sub-komponen modular agar memudahkan pemeliharaan jangka panjang.
3. Optimasi Pengujian Otomatis:
   - Perbaiki konfigurasi PHP CLI di Laragon (aktifkan ekstensi `php_zip` dan `pdo_sqlite`) agar pengujian Dusk dan PHPUnit dapat dijalankan secara lokal tanpa kendala dependensi driver.
4. Validasi Kebutuhan Revisi Pengguna:
   - Menunggu arahan eksplisit dari pengguna mengenai fitur spesifik mana yang hendak direvisi pada iterasi berikutnya.
