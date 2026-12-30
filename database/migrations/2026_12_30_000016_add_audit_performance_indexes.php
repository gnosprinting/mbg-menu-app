<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('haccp_log')) {
            Schema::table('haccp_log', function (Blueprint $t) {
                $t->index('status', 'idx_haccp_log_status');
            });
        }
        if (Schema::hasTable('audit_log')) {
            Schema::table('audit_log', function (Blueprint $t) {
                $t->index('peran', 'idx_audit_log_peran');
            });
        }
        if (Schema::hasTable('pm_alergi')) {
            Schema::table('pm_alergi', function (Blueprint $t) {
                $t->index(['lokasi_id', 'kategori_id'], 'idx_pm_alergi_lok_kat');
            });
        }
        if (Schema::hasTable('riwayat_unduhan')) {
            Schema::table('riwayat_unduhan', function (Blueprint $t) {
                $t->index('created_at', 'idx_riwayat_unduhan_created');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('haccp_log')) {
            Schema::table('haccp_log', fn (Blueprint $t) => $t->dropIndex('idx_haccp_log_status'));
        }
        if (Schema::hasTable('audit_log')) {
            Schema::table('audit_log', fn (Blueprint $t) => $t->dropIndex('idx_audit_log_peran'));
        }
        if (Schema::hasTable('pm_alergi')) {
            Schema::table('pm_alergi', fn (Blueprint $t) => $t->dropIndex('idx_pm_alergi_lok_kat'));
        }
        if (Schema::hasTable('riwayat_unduhan')) {
            Schema::table('riwayat_unduhan', fn (Blueprint $t) => $t->dropIndex('idx_riwayat_unduhan_created'));
        }
    }
};
