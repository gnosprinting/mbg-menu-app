<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function addIndex(string $table, array $columns, string $name): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        try {
            Schema::table($table, function (Blueprint $t) use ($columns, $name) {
                $t->index($columns, $name);
            });
        } catch (\Throwable) {
            // Index sudah ada; lewati agar migrasi idempoten di MySQL maupun SQLite.
        }
    }

    public function up(): void
    {
        $this->addIndex('pengaturan', ['kunci'], 'idx_pengaturan_kunci');
        $this->addIndex('bahan', ['nama'], 'idx_bahan_nama');
        $this->addIndex('bahan', ['kelompok'], 'idx_bahan_kelompok');
        $this->addIndex('bahan', ['mentah'], 'idx_bahan_mentah');
        $this->addIndex('menu_bahan', ['menu_hari_id'], 'idx_menu_bahan_mh');
        $this->addIndex('menu_bahan', ['bahan_id'], 'idx_menu_bahan_b');
        $this->addIndex('menu_tambahan', ['menu_hari_id', 'kategori_id'], 'idx_menu_tambahan_mh_k');
        $this->addIndex('menu_tambahan', ['bahan_id'], 'idx_menu_tambahan_b');
        $this->addIndex('bahan_versi', ['bahan_id', 'berlaku_sampai'], 'idx_bahan_versi_aktif');
        $this->addIndex('penerima_kategori', ['lokasi_id', 'berlaku_sampai'], 'idx_pk_lok_aktif');
        $this->addIndex('penerima_kategori', ['kategori_id', 'berlaku_sampai'], 'idx_pk_kat_aktif');
        $this->addIndex('alergen_pm', ['pm_alergi_id'], 'idx_alergen_pm_pm');
        $this->addIndex('alergen_pm', ['alergen_id'], 'idx_alergen_pm_al');
        $this->addIndex('alergen_bahan', ['bahan_id'], 'idx_alergen_bahan_b');
        $this->addIndex('alergen_bahan', ['alergen_id'], 'idx_alergen_bahan_al');
        $this->addIndex('haccp_log', ['tanggal', 'status'], 'idx_haccp_tgl_st');
        $this->addIndex('sisa_makanan', ['tanggal'], 'idx_sisa_tgl');
        $this->addIndex('po', ['status'], 'idx_po_status');
        $this->addIndex('stok_mutasi', ['tanggal'], 'idx_stok_mutasi_tgl');
    }

    public function down(): void
    {
        // Index performa tidak perlu di-drop saat rollback ringan.
    }
};
