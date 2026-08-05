<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM(
            'menunggu_validasi','menunggu_pembayaran','dikonfirmasi',
            'disetujui','di_design','siap_cetak','menunggu_spk',
            'diproduksi','pelunasan','selesai','dibatalkan'
        ) NOT NULL DEFAULT 'menunggu_validasi'");

        DB::statement("ALTER TABLE order_status_histories MODIFY COLUMN status ENUM(
            'menunggu_validasi','menunggu_pembayaran','dikonfirmasi',
            'disetujui','di_design','siap_cetak','menunggu_spk',
            'diproduksi','pelunasan','selesai','dibatalkan'
        ) NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE orders SET status = 'selesai' WHERE status = 'pelunasan'");
        DB::statement("UPDATE order_status_histories SET status = 'selesai' WHERE status = 'pelunasan'");

        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM(
            'menunggu_validasi','menunggu_pembayaran','dikonfirmasi',
            'disetujui','di_design','siap_cetak','menunggu_spk',
            'diproduksi','selesai','dibatalkan'
        ) NOT NULL DEFAULT 'menunggu_validasi'");

        DB::statement("ALTER TABLE order_status_histories MODIFY COLUMN status ENUM(
            'menunggu_validasi','menunggu_pembayaran','dikonfirmasi',
            'disetujui','di_design','siap_cetak','menunggu_spk',
            'diproduksi','selesai','dibatalkan'
        ) NOT NULL");
    }
};
