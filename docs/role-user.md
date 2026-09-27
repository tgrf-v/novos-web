# Role Pengguna & Kontrol Akses

Dokumen lengkap dan acuan utama hak akses sistem dapat dilihat pada [PRD.md](file:///d:/laragon/www/novos-web/docs/PRD.md).

Semua pengguna disimpan di tabel `users` dan memiliki relasi ke tabel `roles`.
Akses fitur dikontrol menggunakan Granular Permissions via tabel `permissions` dan relasi `role_permission`.

## Daftar Role

| Role | Lingkup Wewenang |
|---|---|
| Super Admin | Pemilik hak akses absolut ke seluruh sistem, modul staf, pengaturan toko, manipulasi nomor order, dan CRUD akun pengguna |
| Manager | Pengawas operasional dan eksekutif: melihat analitik dashboard, laporan keuangan, daftar pesanan, dan monitoring kesehatan mental staf |
| Admin | Pengelola harian: validasi pesanan masuk, konfirmasi pembayaran bank, penerbitan invoice & SPK, penugasan PIC staf, dan koordinasi order |
| Design | Tim desainer grafis: antrean mockup pakaian, upload berkas mockup 2D/3D, dan pemajuan status ke Menunggu SPK |
| Produksi | Tim workshop manufaktur: memproses 6 sub-tahap produksi (Printing, Jahit, QC) dan checklist kualitas |
| Customer | Pelanggan eksternal: katalog produk, wizard pemesanan kustom, keranjang belanja, tracking pesanan, ACC desain, upload bukti bayar, dan multi-alamat |

## Aturan Akses Arsitektural

1. Pemisahan Total: Pelanggan (Customer) dilarang mengakses modul staf (`/staf/*`), dan akun staf internal dialihkan ke dashboard internal jika membuka rute publik tertentu.
2. Middleware: `RoleMiddleware` diterapkan pada level rute (`role:Super Admin,Manager,Admin,Design,Produksi`).
3. Pengecekan Granular di Controller & Blade:
   - `$user->hasAccess('orders')`
   - `$user->hasFullAccess('settings')`
   - `$user->getAccessLevel('reports')`
