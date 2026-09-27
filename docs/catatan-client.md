# Catatan Klien — Novos

Dokumen lengkap dan acuan utama spesifikasi dapat dilihat pada [PRD.md](file:///d:/laragon/www/novos-web/docs/PRD.md).

## Profil Usaha
- Nama: NOVOS (CV Merdeka Berdikari)
- Bidang: Konveksi pakaian custom & jersey olahraga
- Model Operasional: 100% Custom Order (Made-to-Order)

## Keputusan Bisnis Terkonfirmasi
- Pembayaran manual via Transfer Bank (BCA, Mandiri, BNI, BRI).
- Skema pembayaran menggunakan Uang Muka (DP) dan Pelunasan sebelum pesanan dikirim. Persentase minimal DP bersifat dinamis dari Pengaturan Toko (saat ini 40%).
- Penomoran pesanan berformat `NVS-YYYYMMDD-XXX` (contoh: `NVS-20260903-001`).
- Multi-ukuran dan roster massal (Nama Pemain, Nomor Punggung, Size, Catatan Kustom) didukung penuh, termasuk impor via berkas Excel.
- Pembatalan pesanan hanya boleh dilakukan oleh Admin atau Super Admin melalui pencatatan audit di `order_status_histories`.
- Fitur Pelacakan Publik (Shared Token Tracking) disediakan agar pemesan dapat membagikan progres langsung kepada rekan tim tanpa perlu membuat akun login.
- Fitur Kesehatan Kerja Staf (Daily Mental Check & Micro-Break) aktif untuk menjaga kebugaran dan kesejahteraan mental perajin konveksi.

## Keputusan Teknis
- Backend: Laravel 13 MVC murni dengan Eloquent relationship.
- Frontend Admin & Pelanggan: Custom Blade + Tailwind CSS + DaisyUI + Alpine.js (tanpa Filament/Livewire).
- Notifikasi: Sistem in-app notifications interaktif.
- Dokumen Cetak: DomPDF untuk ekspor Invoice resmi dan Surat Perintah Kerja (SPK).
