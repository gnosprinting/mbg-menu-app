<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('haccp_checklist_template', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('urutan')->default(1);
            $t->string('kode', 20)->default('PRP'); // CCP 1..6 | PRP Ketat | PRP
            $t->string('titik_kontrol', 140);
            $t->string('batas', 200);
            $t->string('sumber_auto', 30)->nullable(); // suhu_ruang | suhu_masak | suhu_pendinginan | suhu_pemorsian | distribusi | kalibrasi | sampel_org
            $t->boolean('aktif')->default(true);
            $t->timestamps();
            $t->index(['aktif', 'urutan']);
        });

        if (Schema::hasTable('haccp_log') && ! Schema::hasColumn('haccp_log', 'template_id')) {
            Schema::table('haccp_log', function (Blueprint $t) {
                $t->unsignedBigInteger('template_id')->nullable()->after('tanggal');
                $t->index(['tanggal', 'template_id'], 'idx_haccp_tgl_tpl');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('haccp_log') && Schema::hasColumn('haccp_log', 'template_id')) {
            Schema::table('haccp_log', function (Blueprint $t) {
                $t->dropIndex('idx_haccp_tgl_tpl');
                $t->dropColumn('template_id');
            });
        }
        Schema::dropIfExists('haccp_checklist_template');
    }
};
