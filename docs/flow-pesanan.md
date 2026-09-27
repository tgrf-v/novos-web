# Flow Pesanan Novos

Dokumen lengkap dan acuan utama alur transaksi dapat dilihat pada [PRD.md](file:///d:/laragon/www/novos-web/docs/PRD.md).

## Diagram Alur Lengkap

```
[CUSTOMER]
1. Mengisi Formulir Pesanan (/pesan) atau Checkout Keranjang (/cart)
   - Identitas pemesan, nama artikel, warna, dan logo
   - Spesifikasi atribut kategori (kerah, bahan, potongan, lengan)
   - Roster massal (Nama, Nomor, Ukuran) via form atau impor file Excel
   - Alamat pengiriman & pemilihan prioritas (Normal / Express / Super Express)
   ↓
   Pesanan tersimpan → status: menunggu_pembayaran
   Notifikasi in-app otomatis terkirim ke customer

[CUSTOMER & ADMIN]
2. Customer membuka halaman Profil atau Tracking
   - Menyetujui detail pesanan → status: dikonfirmasi
   - Transfer pembayaran Uang Muka (DP) sesuai persentase pengaturan toko
   - Mengunggah bukti transfer bank di halaman tracking
   ↓
3. Admin memverifikasi pembayaran DP di Dashboard
   - Admin mengubah status pembayaran menjadi Success & mencatat nominal DP
   - Status pesanan berlanjut → status: disetujui / di_design
   Notifikasi in-app dikirim ke customer: "Pesanan telah disetujui dan masuk tahap desain."

[TIM DESAIN]
4. Tim Desainer menerima antrean pesanan di /staf/design
   - Mengunggah mockup digital (depan, belakang, detail)
   - Memajukan status pengerjaan desain
   ↓
   Desain selesai diunggah → status: menunggu_spk

[ADMIN & WORKSHOP]
5. Admin melakukan review hasil desain dan menerbitkan SPK
   - Admin menyiapkan Surat Perintah Kerja (SPK)
   - Status pesanan dialihkan → status: tahap_produksi (atau siap_cetak)

[TIM PRODUKSI]
6. Tim Produksi memproses tahapan manufaktur di /staf/produksi
   - Sub-tahap 1: proses_printing (Cetak sublimasi pola kain)
   - Sub-tahap 2: selesai_printing
   - Sub-tahap 3: proses_jahit (Penjahitan apparel)
   - Sub-tahap 4: selesai_jahit
   - Sub-tahap 5: proses_qc (Pemeriksaan kualitas fisik)
   - Sub-tahap 6: selesai_qc dengan validasi 4 Checklist Wajib:
     [x] Kerapihan jahitan
     [x] Bebas cacat bahan / noda
     [x] Kesesuaian ukuran dan roster pemain
     [x] Kesesuaian warna dan elemen desain
   ↓
   Lolos QC → status pesanan: pelunasan

[CUSTOMER & ADMIN]
7. Pelunasan dan Pengiriman
   - Customer menerima notifikasi untuk pelunasan sisa tagihan
   - Customer mengunggah bukti transfer pelunasan
   - Admin mengonfirmasi pelunasan dan mengirimkan paket pesanan
   ↓
   Pesanan selesai diterima → status: selesai
```

## Catatan Aturan Khusus
- Setiap perubahan status dicatat secara permanen di tabel `order_status_histories`.
- Pembatalan pesanan (`dibatalkan`) hanya dapat dilakukan oleh otoritas Admin atau Super Admin dengan mencatat alasan pembatalan.
- Customer dapat membagikan status pengerjaan pesanan ke publik melalui fitur Share Token (`/tracking/shared/{token}`) tanpa mewajibkan anggota tim memiliki akun.
