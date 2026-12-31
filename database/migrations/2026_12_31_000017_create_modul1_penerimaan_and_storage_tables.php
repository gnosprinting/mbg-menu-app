<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Log Penerimaan Bahan Baku & Kepatuhan Modul 1 BGN (SOP.11–SOP.21, SOP.25 & Manual 1)
        if (! Schema::hasTable('penerimaan_bahan_log')) {
            Schema::create('penerimaan_bahan_log', function (Blueprint $t) {
                $t->id();
                $t->date('tanggal')->index();
                $t->string('waktu', 8)->nullable();
                $t->unsignedBigInteger('po_id')->nullable()->index();
                $t->unsignedBigInteger('stok_item_id')->nullable()->index();
                $t->string('komoditas', 32)->index();
                $t->string('nama_bahan', 140);
                $t->string('pemasok', 120)->nullable();
                $t->decimal('qty', 10, 2)->nullable();
                $t->string('satuan', 20)->nullable();
                $t->boolean('sesuai_po')->default(true);
                $t->string('kondisi_suhu', 20)->default('segar'); // segar | beku | chiller | ruang
                $t->decimal('suhu_terima', 5, 1)->nullable();
                $t->string('organoleptik', 20)->default('baik'); // baik | kurang | tolak
                $t->string('catatan_organoleptik', 240)->nullable();
                $t->string('izin_edar', 80)->nullable(); // BPOM / PIRT
                $t->boolean('halal_ok')->default(true);
                $t->boolean('kemasan_utuh')->default(true);
                $t->boolean('bebas_bahaya_kimia')->default(true); // bebas formalin, boraks, Rhodamin B
                $t->boolean('wadah_food_grade')->default(true); // dipindah ke wadah food grade bersih tertutup
                $t->date('tanggal_produksi')->nullable();
                $t->date('tanggal_kedaluwarsa')->nullable()->index();
                $t->date('tanggal_buka')->nullable();
                $t->text('checklist_json')->nullable();
                $t->string('status', 20)->default('diterima')->index(); // diterima | peringatan | ditolak
                $t->boolean('dilaporkan_pemasok')->default(false);
                $t->string('foto', 255)->nullable();
                $t->text('catatan')->nullable();
                $t->string('petugas', 120)->nullable();
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamps();
            });
        }

        // 2. Tambah kelembapan (% RH ≤ 70%) pada log suhu ruang (SOP.21 Gudang Kering)
        if (Schema::hasTable('suhu_ruang_log') && ! Schema::hasColumn('suhu_ruang_log', 'kelembapan')) {
            Schema::table('suhu_ruang_log', function (Blueprint $t) {
                $t->decimal('kelembapan', 5, 1)->nullable()->after('suhu');
            });
        }

        // 3. Tambah pelacakan batch FEFO & pemasok pada mutasi stok (SOP.21 & Manual 1)
        if (Schema::hasTable('stok_mutasi')) {
            Schema::table('stok_mutasi', function (Blueprint $t) {
                if (! Schema::hasColumn('stok_mutasi', 'pemasok')) {
                    $t->string('pemasok', 120)->nullable()->after('keterangan');
                }
                if (! Schema::hasColumn('stok_mutasi', 'tanggal_kedaluwarsa')) {
                    $t->date('tanggal_kedaluwarsa')->nullable()->index()->after('pemasok');
                }
                if (! Schema::hasColumn('stok_mutasi', 'tanggal_buka')) {
                    $t->date('tanggal_buka')->nullable()->after('tanggal_kedaluwarsa');
                }
            });
        }

        // 4. Sinkronkan template CCP 1 & CCP 2 ke standar Modul 1 BGN (otomatis & idempoten)
        if (Schema::hasTable('haccp_checklist_template')) {
            DB::table('haccp_checklist_template')
                ->where('kode', 'CCP 1')
                ->update([
                    'batas' => 'Segar/Chiller 0–4 °C, Beku ≤ -18 °C, UHT plain 18–24 °C, BPOM/PIRT & Halal, kemasan utuh, bebas formalin/boraks/Rhodamin B (Modul 1 BGN)',
                    'sumber_auto' => 'penerimaan',
                    'updated_at' => now(),
                ]);

            DB::table('haccp_checklist_template')
                ->where('kode', 'CCP 2')
                ->update([
                    'batas' => 'Chiller 0–4 °C, Freezer ≤ -18 °C, Sayur daun 5–7 °C, Umbi 15–21 °C, Gudang kering ≤ 25 °C & RH ≤ 70% (rak ≥ 15 cm non-kayu), FIFO/FEFO',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_bahan_log');

        if (Schema::hasTable('suhu_ruang_log') && Schema::hasColumn('suhu_ruang_log', 'kelembapan')) {
            Schema::table('suhu_ruang_log', function (Blueprint $t) {
                $t->dropColumn('kelembapan');
            });
        }

        if (Schema::hasTable('stok_mutasi')) {
            Schema::table('stok_mutasi', function (Blueprint $t) {
                $cols = array_values(array_filter(['pemasok', 'tanggal_kedaluwarsa', 'tanggal_buka'], fn ($c) => Schema::hasColumn('stok_mutasi', $c)));
                if (! empty($cols)) {
                    $t->dropColumn($cols);
                }
            });
        }
    }
};
