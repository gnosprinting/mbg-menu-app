<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('golden_hour_batch', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->string('nama_batch', 60)->default('Batch 1');
            $t->unsignedSmallInteger('hari_siklus')->nullable();
            $t->unsignedSmallInteger('toleransi_menit')->default(30);
            $t->unsignedSmallInteger('batas_jam_konsumsi')->default(4);
            $t->string('jam_konsumsi_terakhir', 5)->nullable(); // HH:MM
            $t->string('batas_konsumsi_akhir', 5)->nullable();  // HH:MM
            $t->string('jam_matang_pertama', 5)->nullable();    // HH:MM
            $t->text('catatan')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index('tanggal');
        });

        Schema::create('golden_hour_rute', function (Blueprint $t) {
            $t->id();
            $t->foreignId('batch_id')->constrained('golden_hour_batch')->cascadeOnDelete();
            $t->string('nama_mobil', 40)->default('Mobil 1');
            $t->unsignedSmallInteger('urutan_antar')->default(1); // FIFO: 1 = paling awal diantar
            $t->unsignedSmallInteger('urutan_muat')->default(1);  // LIFO: 1 = paling dalam (muat duluan)
            $t->unsignedBigInteger('lokasi_id')->nullable();
            $t->string('nama_kpm', 120);
            $t->unsignedInteger('jumlah_porsi')->default(0);
            $t->string('jam_konsumsi', 5);         // HH:MM
            $t->string('batas_konsumsi', 5);       // jam_konsumsi + toleransi
            $t->string('batas_angkut_ompreng', 5); // jam_konsumsi + toleransi
            $t->timestamps();
            $t->index(['batch_id', 'nama_mobil', 'urutan_antar'], 'idx_gh_rute_batch_mobil');
        });

        Schema::create('suhu_makanan_log', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->unsignedSmallInteger('kloter')->default(1);
            $t->string('tahap', 20); // masak | pendinginan | pemorsian
            $t->string('kategori_menu', 40)->default('Lauk');
            $t->string('nama_menu', 140);
            $t->string('waktu_mulai', 5)->nullable();
            $t->string('waktu_selesai', 5)->nullable();
            $t->unsignedSmallInteger('durasi_menit')->nullable();
            $t->decimal('suhu_ruang', 5, 1)->nullable();

            // Ulangan 1
            $t->string('u1_waktu', 5)->nullable();
            $t->decimal('u1_t1', 5, 1)->nullable();
            $t->decimal('u1_t2', 5, 1)->nullable();
            $t->decimal('u1_t3', 5, 1)->nullable();
            $t->decimal('u1_rata', 5, 1)->nullable();
            $t->string('u1_foto', 220)->nullable();

            // Ulangan 2
            $t->string('u2_waktu', 5)->nullable();
            $t->decimal('u2_t1', 5, 1)->nullable();
            $t->decimal('u2_t2', 5, 1)->nullable();
            $t->decimal('u2_t3', 5, 1)->nullable();
            $t->decimal('u2_rata', 5, 1)->nullable();
            $t->string('u2_foto', 220)->nullable();

            // Ulangan 3
            $t->string('u3_waktu', 5)->nullable();
            $t->decimal('u3_t1', 5, 1)->nullable();
            $t->decimal('u3_t2', 5, 1)->nullable();
            $t->decimal('u3_t3', 5, 1)->nullable();
            $t->decimal('u3_rata', 5, 1)->nullable();
            $t->string('u3_foto', 220)->nullable();

            $t->string('status', 20)->default('aman'); // aman | peringatan | deviasi
            $t->text('catatan')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index(['tanggal', 'tahap']);
        });

        Schema::create('suhu_distribusi_log', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->unsignedBigInteger('lokasi_id')->nullable();
            $t->string('nama_sekolah', 140);
            $t->string('waktu_berangkat', 5)->nullable();
            $t->string('waktu_tiba', 5)->nullable();
            $t->unsignedSmallInteger('durasi_menit')->nullable();
            $t->decimal('suhu_tiba', 5, 1)->nullable();
            $t->string('foto', 220)->nullable();
            $t->string('status', 20)->default('aman');
            $t->text('catatan')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index('tanggal');
        });

        Schema::create('suhu_ruang_log', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->string('periode', 40)->default('Periode 1');
            $t->string('jenis_ruang', 30)->default('freezer'); // freezer | chiller | gudang_kering | ruang_pendingin
            $t->string('nama_unit', 80)->default('Freezer 1');
            $t->unsignedTinyInteger('sesi')->default(1); // 1 = dini hari, 2 = pagi/siang
            $t->string('jam', 5)->nullable();
            $t->decimal('suhu', 5, 1)->nullable();
            $t->string('foto', 220)->nullable();
            $t->boolean('libur')->default(false);
            $t->string('status', 20)->default('aman');
            $t->text('catatan')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index(['jenis_ruang', 'tanggal']);
        });

        Schema::create('haccp_catatan_harian', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->unique();
            $t->text('kendala')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
        });

        Schema::create('kalibrasi_alat_log', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->string('waktu', 5)->nullable();
            $t->string('jenis_alat', 30); // termometer | timbangan_digital | timbangan_duduk
            $t->string('nama_merek', 120);
            $t->string('kapasitas', 40)->nullable();
            $t->decimal('nilai_acuan', 8, 2)->default(0);
            $t->decimal('nilai_ukur', 8, 2);
            $t->decimal('selisih', 8, 2)->default(0);
            $t->decimal('batas_toleransi', 8, 2)->default(0.5);
            $t->string('hasil', 20)->default('akurat'); // akurat | tidak_akurat
            $t->text('tindakan')->nullable();
            $t->string('petugas', 80)->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index(['tanggal', 'jenis_alat']);
        });

        Schema::create('bank_sampel_log', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->unsignedTinyInteger('pengantaran_ke')->default(1);
            $t->string('nama_makanan', 140);
            $t->unsignedSmallInteger('berat_gram')->default(100);
            $t->decimal('suhu_simpan', 4, 1)->default(4.0);
            $t->date('disimpan_sampai');
            $t->string('status', 20)->default('tersimpan'); // tersimpan | dimusnahkan | diuji_lab
            $t->string('foto', 220)->nullable();
            $t->string('petugas', 80)->nullable();
            $t->text('catatan')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index(['tanggal', 'status']);
        });

        Schema::create('organoleptik_log', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->string('tahap', 30)->default('sebelum_antar'); // sebelum_antar | saat_tiba | sebelum_konsumsi
            $t->string('lokasi_nama', 120)->nullable();
            $t->string('nama_makanan', 140);
            $t->unsignedTinyInteger('skor_warna')->default(5);
            $t->unsignedTinyInteger('skor_aroma')->default(5);
            $t->unsignedTinyInteger('skor_rasa')->default(5);
            $t->unsignedTinyInteger('skor_tekstur')->default(5);
            $t->string('kesimpulan', 20)->default('aman'); // aman | tidak_aman
            $t->string('foto', 220)->nullable();
            $t->string('petugas', 80)->nullable();
            $t->text('keterangan')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamps();
            $t->index(['tanggal', 'tahap']);
        });

        Schema::create('haccp_rencana_meta', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('siklus_id')->nullable()->index();
            $t->date('periode_dari')->nullable();
            $t->date('periode_sampai')->nullable();
            $t->text('tim_json')->nullable();
            $t->date('diagram_dikonfirmasi_tgl')->nullable();
            $t->string('diagram_dikonfirmasi_oleh', 100)->nullable();
            $t->text('diagram_temuan')->nullable();
            $t->date('validasi_tgl')->nullable();
            $t->string('validasi_oleh', 100)->nullable();
            $t->text('validasi_catatan')->nullable();
            $t->text('riwayat_revisi_json')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'haccp_rencana_meta',
            'organoleptik_log',
            'bank_sampel_log',
            'kalibrasi_alat_log',
            'haccp_catatan_harian',
            'suhu_ruang_log',
            'suhu_distribusi_log',
            'suhu_makanan_log',
            'golden_hour_rute',
            'golden_hour_batch',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
