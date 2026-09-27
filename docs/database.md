# Struktur Database Novos

Dokumen lengkap dan acuan utama skema basis data dapat dilihat pada [PRD.md](file:///d:/laragon/www/novos-web/docs/PRD.md).

## 1. Autentikasi, Role & Hak Akses Granular

### `roles`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| name | string | Super Admin, Manager, Admin, Design, Produksi, Customer |
| timestamps | | |

### `permissions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| name | string | Nama tampilan izin |
| slug | string, unique | dashboard, summary, orders, design, production, products, mental-check, notifications, reports, categories, settings, users |
| description | string, nullable | Penjelasan lingkup izin |
| timestamps | | |

### `role_permission`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| role_id | foreignId | Relasi ke `roles` |
| permission_id | foreignId | Relasi ke `permissions` |
| access_level | enum | `none`, `view`, `full` |
| timestamps | | |

### `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| role_id | foreignId | Relasi ke `roles` |
| name | string, unique | Username login |
| fullname | string, nullable | Nama lengkap resmi |
| public_title | string, nullable | Jabatan / gelar publik staf |
| email | string, unique | Alamat email |
| password | string | Hash kata sandi |
| phone | string, nullable | Nomor telepon / WhatsApp |
| address | text, nullable | Alamat profil |
| avatar | string, nullable | Path foto profil staf/customer |
| sort_order | integer, default 0 | Urutan tampilan staf |
| is_active | boolean, default true | Saklar aktif akun |
| last_active_at | timestamp, nullable | Waktu terakhir aktif |
| email_verified_at | timestamp, nullable | |
| remember_token | string, nullable | |
| timestamps | | |

### `customer_addresses`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| user_id | foreignId | Relasi ke `users` (customer) |
| label | string | Rumah, Kantor, Toko, dsb |
| recipient_name | string | Nama penerima paket |
| phone | string | Nomor telepon penerima |
| province_id | string | Kode provinsi wilayah |
| city_id | string | Kode kota/kabupaten |
| district_id | string | Kode kecamatan |
| postal_code | string | Kode pos |
| full_address | text | Alamat lengkap dan patokan |
| is_primary | boolean, default false | Indikator alamat utama |
| timestamps | | |

---

## 2. Katalog & Kustomisasi Produk

### `categories`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| parent_id | foreignId, nullable | Relasi ke `categories` untuk sub-kategori |
| name | string | Jersey, Jaket, Bawahan, dsb |
| icon | string, nullable | Nama icon Lucide |
| description | text, nullable | |
| base_price | decimal(10,2), default 0 | Harga dasar manufaktur |
| attributes_schema | json, nullable | Skema dinamis atribut kustom per kategori |
| form_config | json, nullable | Konfigurasi wizard form pemesanan |
| timestamps | | |

### `products`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| category_id | foreignId | Relasi ke `categories` |
| name | string | |
| description | text, nullable | |
| price | decimal(10,2) | |
| image | string, nullable | Foto utama (tampak depan) |
| image_belakang | string, nullable | Foto tampak belakang |
| images | json, nullable | Galeri foto pendukung |
| min_qty | integer, default 1 | |
| production_days | integer, nullable | Estimasi hari kerja |
| is_active | boolean, default true | |
| theme_color | string, nullable | |
| product_attributes | json, nullable | Spesifikasi teknis bawaan |
| timestamps | | |

### `product_ratings`, `reviews`, `wishlists`
- `product_ratings`: Penilaian skor bintang 1-5 per user dan produk.
- `reviews`: Ulasan teks dan lampiran foto pelanggan dari pesanan selesai.
- `wishlists`: Daftar produk tersimpan pelanggan.

---

## 3. Pesanan & Transaksi

### `orders`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| user_id | foreignId | Relasi ke `users` (customer) |
| assignee_id | foreignId, nullable | Relasi ke `users` (staf PIC yang ditugaskan) |
| order_number | string, unique | Contoh: NVS-20240601-001 |
| status | enum | menunggu_validasi, menunggu_pembayaran, dikonfirmasi, disetujui, di_design, menunggu_spk, tahap_produksi, diproduksi, pelunasan, selesai, dibatalkan |
| production_stage | enum, nullable | proses_printing, selesai_printing, proses_jahit, selesai_jahit, proses_qc, selesai_qc |
| priority | enum | normal, express, super_express |
| notes | text, nullable | Catatan dari customer |
| admin_notes | text, nullable | Catatan internal manajemen / workshop |
| total_price | decimal(10,2) | Total nilai pesanan |
| confirmed_at | timestamp, nullable | Waktu persetujuan customer |
| share_token | string, nullable, unique | Token akses pelacakan publik |
| timestamps | | |

### `order_items`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| order_id | foreignId | Relasi ke `orders` |
| size | string | Ukuran agregat (S, M, L, dsb) |
| qty | integer | Kuantitas total ukuran tersebut |
| price_per_item | decimal(10,2) | Harga per pcs |
| subtotal | decimal(10,2) | Total harga ukuran tersebut |
| timestamps | | |

### `order_item_details`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| order_id | foreignId | Relasi ke `orders` |
| order_item_id | foreignId, nullable | Relasi ke `order_items` |
| player_name | string, nullable | Nama punggung pemain |
| player_number | string, nullable | Nomor punggung |
| size | string | Ukuran individual baju |
| customizations | json, nullable | Kustomisasi opsi per item |
| price | decimal(10,2), default 0 | Harga pcs item individual |
| timestamps | | |

### `design_requests`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| order_id | foreignId | Relasi ke `orders` |
| team_name | string | Nama tim olahraga / instansi |
| nama_artikel | string, nullable | Nama model artikel |
| nama_pemesan | string, nullable | Nama perwakilan pemesan |
| logo | string, nullable | Berkas logo dari customer |
| design_files | json, nullable | Berkas mockup olahan tim desain |
| primary_color | string | Warna utama pakaian |
| secondary_color | string, nullable | Warna aksen pakaian |
| motif | string, nullable | Deskripsi motif |
| collar_style | string, nullable | Model kerah |
| material | string, nullable | Jenis bahan kain |
| additional_notes | text, nullable | |
| customizations | json, nullable | Data kustomisasi dinamis |
| priority | enum | normal, express, super_express |
| timestamps | | |

### `payments`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| order_id | foreignId | Relasi ke `orders` |
| amount | decimal(10,2) | Total tagihan |
| dp_amount | decimal(10,2), nullable | Nominal Uang Muka (DP) yang telah disetorkan |
| status | enum | pending, success, failed, expired |
| payment_method | string, nullable | Transfer Bank BCA, Mandiri, BRI, dsb |
| payment_proof | string, nullable | Berkas foto bukti transfer customer |
| paid_at | timestamp, nullable | Waktu diverifikasi admin |
| timestamps | | |

### `order_status_histories`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| order_id | foreignId | Relasi ke `orders` |
| status | string | Status baru |
| changed_by | foreignId | User yang melakukan perubahan |
| notes | text, nullable | Catatan konteks perubahan status |
| timestamps | | |

### `order_invoices`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| order_id | foreignId | Relasi ke `orders` |
| file_path | string | Path berkas invoice tersimpan |
| file_name | string | Nama asli berkas |
| file_type | string, nullable | Tipe MIME berkas |
| uploaded_by | foreignId, nullable | Relasi ke `users` |
| timestamps | | |

### `carts`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigIncrements | Primary key |
| user_id | foreignId | Relasi ke `users` |
| product_id | foreignId, nullable | Produk katalog basis (opsional) |
| category_id | foreignId, nullable | Kategori produk |
| form_data | json | Rekap formulir pesanan dan roster |
| qty | integer | Total kuantitas |
| price | decimal(10,2) | Estimasi total harga |
| is_selected | boolean, default true | Status seleksi untuk checkout |
| timestamps | | |

---

## 4. Kesehatan Mental & Kesejahteraan Pegawai

### `daily_mental_checks`
- Rekam kuesioner harian staf 5 pertanyaan, total skor, kategori kondisi (`baik`, `perlu_perhatian`, `perlu_pendampingan`), dan flag bantuan `need_help`.

### `micro_breaks`
- Log 8 aktivitas relaksasi mikro di tempat kerja, tingkat lelah, dan evaluasi diri.

### `mental_health_posters` & `poster_settings`
- Galeri poster edukasi ergonomi dan kesehatan mental beserta pengaturan rotasi otomatis.

---

## 5. Konfigurasi Toko & Wilayah

### `settings`
- Menyimpan pengaturan key-value: profil perusahaan, akun bank penerima, persentase minimal DP, biaya prioritas express, jam kerja, dan hero banner.

### `wilayah`
- Data kodifikasi wilayah resmi Indonesia (Provinsi, Kota/Kabupaten, Kecamatan) untuk seleksi alamat kirim.
