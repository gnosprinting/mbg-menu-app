<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengganti_alergi')) {
            Schema::create('pengganti_alergi', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siklus_id');
                $table->unsignedSmallInteger('hari');
                $table->unsignedBigInteger('pm_alergi_id');
                $table->string('menu_pengganti', 160);
                $table->string('catatan', 255)->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['siklus_id', 'hari', 'pm_alergi_id'], 'pengganti_alergi_unik');
            });
        }

        if (! Schema::hasTable('riwayat_unduhan')) {
            Schema::create('riwayat_unduhan', function (Blueprint $table) {
                $table->id();
                $table->string('berkas', 160);
                $table->string('jenis', 20);
                $table->string('periode', 80)->nullable();
                $table->unsignedInteger('ukuran')->default(0);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_nama', 120)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_unduhan');
        Schema::dropIfExists('pengganti_alergi');
    }
};
