# Fitur Aplikasi Novos

Dokumen lengkap dan acuan utama spesifikasi dapat dilihat pada [PRD.md](file:///d:/laragon/www/novos-web/docs/PRD.md).

## 1. CUSTOMER (Front Office)
- Registrasi, Login, dan Manajemen Profil Akun
- Katalog Produk Custom dengan Filter Kategori, Pencarian, Rating Bintang, dan Ulasan
- Fitur Wishlist Produk
- Panduan Ukuran Standar (S, M, L, XL, XXL, 3XL, 4XL)
- Formulir Pemesanan Kustom Multi-Step:
  * Pemilihan produk katalog atau kustom dari nol
  * Integrasi atribut dinamis per kategori (Kerah, Bahan, Lengan, dsb)
  * Unggah logo dan materi desain via FilePond
  * Roster Pemain Massal (Nama Pemain, Nomor Punggung, Ukuran)
  * Download Template Excel Roster dan Fitur Impor Excel
  * Pilihan Prioritas Pengerjaan (Normal, Express, Super Express)
  * Dropdown Wilayah Indonesia bertingkat (Provinsi, Kota/Kabupaten, Kecamatan)
- Keranjang Belanja (Carts) untuk penyimpanan beberapa rancangan pesanan
- Pelacakan Status Pesanan Terpadu (Tracking):
  * Timeline progres pengerjaan pesanan
  * Pratinjau hasil desain tim kreatif
  * Persetujuan Mockup Desain (ACC) atau Permintaan Revisi
  * Unggah bukti transfer Uang Muka (DP) dan Pelunasan
  * Fitur Share Link Tracking Publik tanpa perlu login
- Manajemen Multi-Alamat Pengiriman
- Riwayat Pesanan dan Unduh Invoice Digital (PDF)
- Notifikasi In-App Customer

## 2. ADMIN & OPERASIONAL (Back Office)
- Login Terproteksi Role-Based Access Control (RBAC)
- Dashboard Analitik (Statistik Pesanan, Omset, dan Distribusi Status)
- Ringkasan Cepat Metrik Bisnis (Summary)
- Manajemen Daftar Pesanan (Pencarian, Filter, Assign PIC Staf, Ekspor CSV/Excel)
- Detail Pesanan Komprehensif:
  * Audit trail riwayat perubahan status
  * Konfirmasi status pembayaran (Pending, Success, Failed) dan verifikasi nominal DP
  * Koreksi dan pembaruan item roster pesanan
  * Pengelolaan Surat Perintah Kerja (SPK): Ekspor PDF SPK, unggah lampiran, dan catatan workshop
  * Pengelolaan berkas arsip invoice pelanggan
  * Pengubahan nomor pesanan (Super Admin / Manager / Admin)
- Pusat Notifikasi Internal Staf

## 3. TIM DESAIN (Division Design)
- Antrean Kerja Desain (List / Kanban)
- Unggah berkas hasil mockup pakaian (tampak depan, belakang, dan ornamen detail)
- Pengaturan prioritas antrean desain
- Memajukan status pesanan ke Menunggu SPK

## 4. TIM PRODUKSI (Division Production)
- Antrean Tugas Produksi Manufaktur
- Pembaruan status alur produksi bertahap:
  1. Proses Printing
  2. Selesai Printing
  3. Proses Jahit
  4. Selesai Jahit
  5. Proses QC
  6. Selesai QC dengan 4 Checklist Wajib (Jahitan, Cacat Kain, Ukuran Roster, Elemen Desain)
- Memajukan pesanan yang lolos QC ke tahap Pelunasan / Siap Kirim

## 5. MANAGER & SUPER ADMIN
- Hak Akses Penuh ke Seluruh Antarmuka Sistem
- Kelola Kategori Produk & Dynamic Schema Builder (Atribut JSON kustom per kategori)
- Kelola Produk Katalog & Galeri Foto
- Kelola Pengguna (Tambah/Edit Akun Staf, Penugasan Peran, Public Title, dan Urutan Tampilan)
- Laporan Bisnis Komprehensif dengan Ekspor CSV, Excel, dan PDF
- Pengaturan Toko: Profil Usaha, Rekening Bank Penerima, SLA Prioritas, Persentase Minimal DP, dan Hero Banner

## 6. WORKFORCE WELL-BEING (Daily Mental Check & Micro-Break)
- Check-in Kesejahteraan Harian Staf (Kuesioner 5 indikator kondisi kerja)
- Klasifikasi status mental: Baik, Perlu Perhatian, Perlu Pendampingan
- Tombol darurat permohonan bantuan staf (Need Help)
- Checklist 8 aktivitas peregangan mikro (Micro-Break) dan evaluasi diri
- Laporan dan rekapitulasi data kesehatan kerja untuk evaluasi pimpinan
- Galeri Poster Edukasi Ergonomi dan Kesehatan Mental dengan rotasi otomatis
