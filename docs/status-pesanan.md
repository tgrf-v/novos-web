# Status Pesanan

Dokumen lengkap dan acuan utama status sistem dapat dilihat pada [PRD.md](file:///d:/laragon/www/novos-web/docs/PRD.md).

Status utama disimpan pada kolom `status` tabel `orders` sebagai tipe data enum.
Setiap perubahan status wajib dicatat pada tabel `order_status_histories`.

## Daftar Status Utama

| Status | Kode Enum | Keterangan |
|---|---|---|
| Menunggu Pembayaran | `menunggu_pembayaran` | Pesanan baru dibuat, menunggu customer menyetujui detail dan transfer DP |
| Dikonfirmasi | `dikonfirmasi` | Customer telah menyetujui rincian pesanan dan mengunggah bukti DP |
| Disetujui | `disetujui` | Pembayaran DP diverifikasi oleh Admin, siap diteruskan ke Desain |
| Di Design | `di_design` | Sedang dikerjakan oleh tim Desainer Grafis |
| Menunggu SPK | `menunggu_spk` | Desain selesai diunggah, menunggu penerbitan Surat Perintah Kerja oleh Admin |
| Siap Cetak / Tahap Produksi | `siap_cetak` / `tahap_produksi` | SPK disetujui, berkas siap naik cetak di workshop |
| Diproduksi | `diproduksi` | Pesanan sedang dalam pengerjaan aktif oleh divisi Produksi |
| Pelunasan | `pelunasan` | Barang selesai diproduksi dan lolos QC, menunggu pembayaran sisa tagihan |
| Selesai | `selesai` | Pembayaran lunas dan barang telah dikirim/diterima pelanggan |
| Dibatalkan | `dibatalkan` | Pesanan dibatalkan secara administratif oleh Admin / Super Admin |

## Sub-Tahap Divisi Produksi (`production_stage`)

Saat pesanan berada dalam fase produksi, progres dipantau melalui kolom `production_stage`:

1. `proses_printing` — Proses pencetakan layout dan sublimasi kain
2. `selesai_printing` — Hasil cetak sublimasi selesai
3. `proses_jahit` — Tahap penjahitan dan perakitan pakaian
4. `selesai_jahit` — Penjahitan pakaian selesai
5. `proses_qc` — Pemeriksaan kontrol kualitas akhir
6. `selesai_qc` — Verifikasi 4 Checklist Kualitas (Jahitan, Cacat, Ukuran, Desain)

## Matriks Wewenang Perubahan Status

| Status Awal | Status Tujuan | Wewenang Role |
|---|---|---|
| `menunggu_pembayaran` | `dikonfirmasi` | Customer (via persetujuan detail & upload DP) |
| `dikonfirmasi` | `disetujui` / `di_design` | Admin, Manager, Super Admin |
| `disetujui` | `di_design` | Admin, Design |
| `di_design` | `menunggu_spk` | Design |
| `menunggu_spk` | `tahap_produksi` / `siap_cetak` | Admin, Manager, Super Admin |
| `tahap_produksi` | `diproduksi` (sub-stages) | Produksi |
| `diproduksi` (QC lolos) | `pelunasan` | Produksi, Admin |
| `pelunasan` | `selesai` | Admin, Manager, Super Admin |
| Status apapun | `dibatalkan` | Admin, Manager, Super Admin |
