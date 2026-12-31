<?php

namespace App\Http\Controllers;

use App\Services\Siklus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ActionController — semua endpoint tulis (POST).
 *
 * Alur umum: validasi input → cek aturan bisnis → tulis dalam transaksi bila
 * melibatkan beberapa tabel → kembalikan flash message. Middleware AuditLog
 * mencatat request tulis dan menaikkan versi cache agregat.
 */
class ActionController extends Controller
{
    /** Tambah lokasi penerima baru (Sekolah atau Posyandu). */
    public function storeLokasi(Request $r)
    {
        $data = $r->validate([
            'nama' => 'required|string|max:120',
            'jenis' => 'required|in:sekolah,posyandu',
            'alamat' => 'nullable|string|max:240',
            'pagu_harian' => 'nullable|integer|min:0|max:500000000',
        ]);

        DB::table('lokasi')->insert([
            'nama' => trim($data['nama']),
            'jenis' => $data['jenis'],
            'alamat' => ! empty($data['alamat']) ? trim($data['alamat']) : null,
            'pagu_harian' => (int) ($data['pagu_harian'] ?? 0),
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('ok', ucfirst($data['jenis']).' "'.$data['nama'].'" ditambahkan.');
    }

    /** Ubah nama, jenis (Sekolah/Posyandu), alamat, atau pagu harian lokasi. */
    public function updateLokasi(Request $r, int $id)
    {
        $row = DB::table('lokasi')->find($id);
        abort_if(! $row, 404);

        $data = $r->validate([
            'nama' => 'required|string|max:120',
            'jenis' => 'required|in:sekolah,posyandu',
            'alamat' => 'nullable|string|max:240',
            'pagu_harian' => 'nullable|integer|min:0|max:500000000',
        ]);

        DB::table('lokasi')->where('id', $id)->update([
            'nama' => trim($data['nama']),
            'jenis' => $data['jenis'],
            'alamat' => ! empty($data['alamat']) ? trim($data['alamat']) : null,
            'pagu_harian' => (int) ($data['pagu_harian'] ?? 0),
            'updated_at' => now(),
        ]);

        return back()->with('ok', 'Data lokasi "'.$data['nama'].'" diperbarui.');
    }

    /** Hapus lokasi bila belum dipakai oleh data penerima atau PM alergi. */
    public function deleteLokasi(int $id)
    {
        $row = DB::table('lokasi')->find($id);
        abort_if(! $row, 404);

        $dipakai = DB::table('penerima_kategori')->where('lokasi_id', $id)->count()
            + DB::table('pm_alergi')->where('lokasi_id', $id)->count();
        if ($dipakai > 0) {
            return back()->with('galat', 'Lokasi "'.$row->nama.'" masih memiliki data penerima atau PM alergi — hapus penerima terkait terlebih dahulu.');
        }

        DB::table('penerima')->where('lokasi_id', $id)->delete();
        DB::table('lokasi')->where('id', $id)->delete();

        return back()->with('ok', 'Lokasi "'.$row->nama.'" dihapus.');
    }

    /** Tambah penerima manfaat lama (tabel penerima). */
    public function storePenerima(Request $r)
    {
        $data = $r->validate([
            'lokasi_id' => 'required|integer|exists:lokasi,id',
            'nama' => 'required|string|max:120',
            'porsi_kecil' => 'nullable|integer|min:0',
            'porsi_besar' => 'nullable|integer|min:0',
            'guru' => 'nullable|integer|min:0',
        ]);

        DB::table('penerima')->insert([
            'lokasi_id' => $data['lokasi_id'],
            'nama' => $data['nama'],
            'jenis' => DB::table('lokasi')->where('id', $data['lokasi_id'])->value('jenis'),
            'porsi_kecil' => $data['porsi_kecil'] ?? 0,
            'porsi_besar' => $data['porsi_besar'] ?? 0,
            'guru' => $data['guru'] ?? 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('ok', 'Penerima manfaat ditambahkan.');
    }

    /** Tambah bahan baru dan buka periode versi pertamanya. */
    public function storeBahan(Request $r)
    {
        $data = $r->validate([
            'nama' => 'required|string|max:120',
            'kelompok' => 'required|string|max:30',
            'energi' => 'required|numeric|min:0',
            'protein' => 'required|numeric|min:0',
            'lemak' => 'required|numeric|min:0',
            'kh' => 'required|numeric|min:0',
            'serat' => 'nullable|numeric|min:0',
            'vit_a' => 'nullable|numeric|min:0',
            'vit_b' => 'nullable|numeric|min:0',
            'natrium' => 'nullable|numeric|min:0',
            'bdd' => 'nullable|integer|min:1|max:100',
            'harga' => 'nullable|integer|min:0',
            'satuan' => 'nullable|string|max:10',
        ]);

        $id = DB::table('bahan')->insertGetId([
            'nama' => $data['nama'], 'kelompok' => $data['kelompok'],
            'energi' => $data['energi'], 'protein' => $data['protein'], 'lemak' => $data['lemak'],
            'kh' => $data['kh'], 'serat' => $data['serat'] ?? 0,
            'vit_a' => $data['vit_a'] ?? 0, 'vit_b' => $data['vit_b'] ?? 0,
            'natrium' => $data['natrium'] ?? 0, 'bdd' => $data['bdd'] ?? 100,
            'harga' => $data['harga'] ?? 0, 'satuan' => $data['satuan'] ?? 'kg',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->bukaVersiBahan($id);

        return back()->with('ok', 'Bahan ditambahkan.');
    }

    /** Buat atau ubah menu satu hari pada siklus aktif. */
    public function storeMenu(Request $r)
    {
        $maks = Siklus::panjang();
        $data = $r->validate([
            'hari' => 'required|integer|min:1|max:'.$maks,
            'tanggal' => 'nullable|date',
            'nama' => 'required|string|max:120',
            'metode' => 'nullable|string|max:60',
        ]);
        $siklus = Siklus::aktif();
        $tanggal = $data['tanggal'] ?? now()->toDateString();

        $row = DB::table('menu_hari')
            ->where('siklus_id', $siklus->id)->where('hari', $data['hari'])->first();

        if ($row) {
            DB::table('menu_hari')->where('id', $row->id)->update([
                'nama' => $data['nama'],
                'tanggal' => $tanggal,
                'metode' => $data['metode'] ?? null,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('menu_hari')->insert([
                'siklus_id' => $siklus->id,
                'hari' => $data['hari'],
                'tanggal' => $tanggal,
                'nama' => $data['nama'],
                'metode' => $data['metode'] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return redirect('/siklus')->with('ok', 'Menu hari '.$data['hari'].' disimpan.');
    }

    /** Tambahkan bahan ke menu; gram, versi, dan harga dikunci saat itu. */
    public function storeMenuBahan(Request $r)
    {
        $data = $r->validate([
            'menu_hari_id' => 'required|integer|exists:menu_hari,id',
            'bahan_id' => 'required|integer|exists:bahan,id',
            'gram' => 'nullable|numeric|min:0.1|max:5000',
            'peran' => 'required|in:pokok,hewani,nabati,sayur,buah,minyak,bumbu',
        ]);

        // Gram ditentukan aplikasi: bila field kosong (mis. JS mati), pakai profil SD 1–3.
        if (empty($data['gram'])) {
            $kolom = $data['peran'] === 'pokok' ? 'nasi' : ($data['peran'] === 'bumbu' ? 'garam' : $data['peran']);
            $sdId = DB::table('kategori')->where('kode', 'SD13')->value('id') ?? DB::table('kategori')->value('id');
            $data['gram'] = (float) (DB::table('profil_porsi')->where('kategori_id', $sdId)->value($kolom) ?? 0) ?: 50;
        }

        // Tautkan ke periode bahan yang sedang berlaku → riwayat menu tidak ikut berubah.
        $data['bahan_versi_id'] = DB::table('bahan_versi')
            ->where('bahan_id', $data['bahan_id'])->whereNull('berlaku_sampai')->value('id');

        // Harga beli dikunci saat bahan dimasukkan (nasi memakai harga beras).
        $bahan = DB::table('bahan')->find($data['bahan_id']);
        $data['harga_beli'] = $bahan && $bahan->nama === 'Nasi putih'
            ? (int) DB::table('bahan')->where('nama', 'Beras putih')->value('harga')
            : (int) ($bahan->harga ?? 0);

        DB::table('menu_bahan')->insert($data + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('ok', 'Bahan ditambahkan ke menu.');
    }

    /** Daftarkan item stok baru (bahan atau operasional) beserta batas minimum & stok awal opsional. */
    public function storeStokItem(Request $r)
    {
        $data = $r->validate([
            'nama' => 'required|string|max:120',
            'jenis' => 'required|in:bahan,operasional',
            'satuan' => 'required|string|max:20',
            'stok' => 'nullable|numeric|min:0|max:100000',
            'minimum' => 'required|numeric|min:0|max:100000',
            'harga' => 'nullable|integer|min:0|max:100000000',
        ]);

        $nama = trim($data['nama']);
        $ada = DB::table('stok_item')->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])->exists();
        if ($ada) {
            return back()->with('galat', 'Item stok "'.$nama.'" sudah terdaftar. Gunakan form ubah batas minimum atau mutasi stok.');
        }

        $stokAwal = (float) ($data['stok'] ?? 0);

        DB::transaction(function () use ($data, $nama, $stokAwal) {
            $id = DB::table('stok_item')->insertGetId([
                'nama' => $nama,
                'jenis' => $data['jenis'],
                'satuan' => trim($data['satuan']),
                'stok' => $stokAwal,
                'minimum' => (float) $data['minimum'],
                'harga' => (int) ($data['harga'] ?? 0),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($stokAwal > 0) {
                DB::table('stok_mutasi')->insert([
                    'stok_item_id' => $id,
                    'tanggal' => now()->toDateString(),
                    'jenis' => 'masuk',
                    'qty' => $stokAwal,
                    'keterangan' => 'Stok awal gudang',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('ok', 'Item stok "'.$nama.'" ditambahkan.');
    }

    /** Perbarui satuan, batas minimum pemicu PO, jenis, atau harga acuan item stok. */
    public function updateStokItem(Request $r, int $id)
    {
        $row = DB::table('stok_item')->find($id);
        abort_if(! $row, 404);

        $data = $r->validate([
            'nama' => 'required|string|max:120',
            'jenis' => 'required|in:bahan,operasional',
            'satuan' => 'required|string|max:20',
            'minimum' => 'required|numeric|min:0|max:100000',
            'harga' => 'nullable|integer|min:0|max:100000000',
        ]);

        DB::table('stok_item')->where('id', $id)->update([
            'nama' => trim($data['nama']),
            'jenis' => $data['jenis'],
            'satuan' => trim($data['satuan']),
            'minimum' => (float) $data['minimum'],
            'harga' => (int) ($data['harga'] ?? 0),
            'updated_at' => now(),
        ]);

        return back()->with('ok', 'Pengaturan item stok "'.$data['nama'].'" diperbarui.');
    }

    /** Catat mutasi stok masuk/keluar/opname (beserta opsional FEFO & pemasok) dan perbarui stok secara atomik. */
    public function storeMutasi(Request $r)
    {
        $data = $r->validate([
            'stok_item_id' => 'required|integer|exists:stok_item,id',
            'jenis' => 'required|in:masuk,keluar,opname',
            'qty' => 'required|numeric|min:0.01|max:100000',
            'keterangan' => 'nullable|string|max:120',
            'pemasok' => 'nullable|string|max:120',
            'tanggal_kedaluwarsa' => 'nullable|date',
            'tanggal_buka' => 'nullable|date',
        ]);

        DB::transaction(function () use ($data) {
            $item = DB::table('stok_item')->lockForUpdate()->find($data['stok_item_id']);
            abort_if(! $item, 404);
            $qty = (float) $data['qty'];
            $delta = match ($data['jenis']) {
                'masuk' => $qty,
                'keluar' => -abs($qty),
                'opname' => $qty - (float) $item->stok,
            };

            $row = [
                'stok_item_id' => $item->id, 'tanggal' => now()->toDateString(), 'jenis' => $data['jenis'],
                'qty' => $data['jenis'] === 'opname' ? $delta : $qty,
                'keterangan' => $data['keterangan'] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('stok_mutasi', 'pemasok')) {
                $row['pemasok'] = ! empty($data['pemasok']) ? trim((string) $data['pemasok']) : null;
                $row['tanggal_kedaluwarsa'] = $data['tanggal_kedaluwarsa'] ?? null;
                $row['tanggal_buka'] = $data['tanggal_buka'] ?? null;
            }
            DB::table('stok_mutasi')->insert($row);

            DB::table('stok_item')->where('id', $item->id)
                ->update(['stok' => max(0, (float) $item->stok + $delta), 'updated_at' => now()]);
        });

        return back()->with('ok', 'Mutasi stok dicatat.');
    }

    /** Tambah PM alergi beserta daftar alergennya. */
    public function storePmAlergi(Request $r)
    {
        $data = $r->validate([
            'lokasi_id' => 'required|integer|exists:lokasi,id',
            'nama' => 'required|string|max:120',
            'kelas' => 'nullable|string|max:20',
            'kategori_id' => 'required|integer|exists:kategori,id',
            'alergen' => 'required|array|min:1',
            'alergen.*' => 'integer|exists:alergen,id',
        ]);

        $id = DB::table('pm_alergi')->insertGetId([
            'lokasi_id' => $data['lokasi_id'], 'nama' => $data['nama'], 'kelas' => $data['kelas'] ?? null,
            'kategori_id' => $data['kategori_id'], 'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ($data['alergen'] as $a) {
            DB::table('alergen_pm')->insert(['pm_alergi_id' => $id, 'alergen_id' => $a]);
        }

        return back()->with('ok', 'PM alergi ditambahkan.');
    }

    /** Simpan menu pengganti untuk PM yang terpicu alergi pada hari tertentu. */
    public function storePenggantiAlergi(Request $r)
    {
        $maks = Siklus::panjang();
        $data = $r->validate([
            'hari' => 'required|integer|min:1|max:'.$maks,
            'pm_alergi_id' => 'required|integer|exists:pm_alergi,id',
            'menu_pengganti' => 'required|string|max:160',
            'catatan' => 'nullable|string|max:255',
        ]);

        $siklus = Siklus::aktif();
        DB::table('pengganti_alergi')->updateOrInsert(
            [
                'siklus_id' => $siklus->id,
                'hari' => $data['hari'],
                'pm_alergi_id' => $data['pm_alergi_id'],
            ],
            [
                'menu_pengganti' => trim($data['menu_pengganti']),
                'catatan' => ! empty($data['catatan']) ? trim($data['catatan']) : null,
                'updated_by' => auth()->id(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return back()->with('ok', 'Menu pengganti alergi disimpan.');
    }

    /** Bersihkan riwayat unduhan laporan. */
    public function clearRiwayatUnduhan()
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('riwayat_unduhan')) {
            DB::table('riwayat_unduhan')->delete();
        }

        return back()->with('ok', 'Riwayat unduhan dibersihkan.');
    }

    /** Simpan tambahan 3B untuk kategori hamil/menyusui/preeklampsia. */
    public function storeTambahan3b(Request $r)
    {
        $data = $r->validate([
            'menu_hari_id' => 'required|integer|exists:menu_hari,id',
            'kategori_id' => 'required|integer|exists:kategori,id',
            'bahan_id' => 'required|integer|exists:bahan,id',
            'gram' => 'required|numeric|min:0.1|max:5000',
            'metode' => 'nullable|string|max:60',
            'catatan' => 'nullable|string|max:120',
        ]);

        $kode = DB::table('kategori')->where('id', $data['kategori_id'])->value('kode');
        if (! in_array($kode, ['HAMIL', 'MENYUSUI', 'PRE'], true)) {
            return back()->with('galat', 'Tambahan 3B hanya untuk Ibu Hamil, Ibu Menyusui, dan Preeklampsia.');
        }

        $menu = DB::table('menu_hari')->where('id', $data['menu_hari_id'])->first();
        if (! $menu || (int) $menu->siklus_id !== (int) Siklus::aktif()->id) {
            return back()->with('galat', 'Menu tidak termasuk siklus yang sedang aktif.');
        }

        $kunci = [
            'menu_hari_id' => $data['menu_hari_id'],
            'kategori_id' => $data['kategori_id'],
            'bahan_id' => $data['bahan_id'],
        ];
        $nilai = [
            'gram' => $data['gram'],
            'metode' => $data['metode'] ?? null,
            'catatan' => $data['catatan'] ?? null,
            'updated_at' => now(),
        ];

        if (DB::table('menu_tambahan')->where($kunci)->exists()) {
            DB::table('menu_tambahan')->where($kunci)->update($nilai);
        } else {
            DB::table('menu_tambahan')->insert($kunci + $nilai + ['created_at' => now()]);
        }

        return back()->with('ok', 'Tambahan 3B disimpan.');
    }

    /** Hapus satu baris tambahan 3B. */
    public function deleteTambahan3b(int $id)
    {
        $hapus = DB::table('menu_tambahan')->where('id', $id)->delete();

        return back()->with($hapus ? 'ok' : 'galat', $hapus ? 'Tambahan 3B dihapus.' : 'Tambahan 3B tidak ditemukan.');
    }

    /** Simpan pengaturan identitas SPPG dan ambang perhitungan (whitelist). */
    public function updatePengaturan(Request $r)
    {
        $data = $r->validate([
            'sppg_nama' => 'nullable|string|max:120',
            'sppg_yayasan' => 'nullable|string|max:120',
            'sppg_telepon' => 'nullable|string|max:40',
            'sppg_email' => 'nullable|email|max:120',
            'sppg_alamat' => 'nullable|string|max:255',
            'target_persen' => 'required|integer|min:5|max:100',
            'buffer_belanja' => 'required|integer|min:0|max:50',
            'natrium_max' => 'required|integer|min:50|max:3000',
        ]);

        foreach ($data as $k => $v) {
            DB::table('pengaturan')->updateOrInsert(['kunci' => $k], ['nilai' => $v ?? '', 'updated_at' => now(), 'created_at' => now()]);
        }

        return back()->with('ok', 'Pengaturan disimpan.');
    }

    /** Simpan pilihan mode regulasi (Lama vs BGN 2026) dan parameter BGN — khusus Admin. */
    public function updateRegulasi(Request $r)
    {
        $data = $r->validate([
            'mode_regulasi' => 'required|in:lama,baru_2026',
            'sppg_id' => 'nullable|string|max:60',
            'pagu_kecil' => 'required|integer|min:1000|max:100000',
            'pagu_besar' => 'required|integer|min:1000|max:100000',
            'pagu_operasional' => 'required|integer|min:0|max:50000',
            'pagu_insentif' => 'required|integer|min:0|max:50000',
            'batas_lemak_max' => 'required|integer|min:10|max:60',
            'batas_natrium_umum' => 'required|integer|min:200|max:3000',
            'jadwal_3b' => 'nullable|string|max:80',
            'slhs_nomor' => 'nullable|string|max:80',
            'slhs_berlaku' => 'nullable|date',
            'kepala_sppg_nama' => 'nullable|string|max:120',
            'ahli_gizi_nama' => 'nullable|string|max:120',
            'akuntan_nama' => 'nullable|string|max:120',
        ]);

        foreach ($data as $k => $v) {
            DB::table('pengaturan')->updateOrInsert(
                ['kunci' => $k],
                ['nilai' => (string) ($v ?? ''), 'updated_at' => now(), 'created_at' => now()]
            );
        }

        \Illuminate\Support\Facades\Cache::increment('mbg.cache_version');

        $label = $data['mode_regulasi'] === 'baru_2026'
            ? 'Peraturan Baru BGN 2026 (fitur baru aktif)'
            : 'Mode Lama (standar awal)';

        return back()->with('ok', 'Mode regulasi diperbarui ke: '.$label.'.');
    }

    /** Validasi dan ubah pola/panjang siklus aktif. */
    public function updateSiklus(Request $r)
    {
        $pola = (string) $r->input('pola_siklus');
        $panjang = (int) $r->input('panjang_siklus');
        $opsi = $pola === Siklus::POLA_ENAM ? [6, 12] : [5, 10];

        if (! in_array($pola, [Siklus::POLA_LIMA, Siklus::POLA_ENAM], true)
            || ! in_array($panjang, $opsi, true)) {
            return back()->with('galat', 'Pilihan pola siklus tidak valid.');
        }

        Siklus::set($pola, $panjang);

        return back()->with('ok', 'Pola siklus diubah ke '.$pola.' · '.$panjang.' hari.');
    }

    /** Catat checklist HACCP; client_uuid mencegah duplikat dari antrian offline. */
    public function storeHaccp(Request $r)
    {
        $data = $r->validate([
            'tanggal' => 'nullable|date',
            'titik_kontrol' => 'required|string|max:120',
            'batas' => 'required|string|max:120',
            'nilai' => 'required|string|max:60',
            'status' => 'required|in:aman,deviasi',
            'tindakan' => 'nullable|required_if:status,deviasi|string|max:255',
            'client_uuid' => 'nullable|string|max:36',
        ], [
            'tindakan.required_if' => 'Tindakan korektif wajib diisi bila status deviasi.',
        ]);

        // Kiriman ulang dari antrian offline tidak boleh menggandakan baris.
        if (! empty($data['client_uuid'])
            && DB::table('haccp_log')->where('client_uuid', $data['client_uuid'])->exists()) {
            return back()->with('ok', 'Checklist HACCP sudah tersimpan sebelumnya.');
        }

        DB::table('haccp_log')->insert([
            'client_uuid' => $data['client_uuid'] ?? null,
            'tanggal' => $data['tanggal'] ?? now()->toDateString(),
            'titik_kontrol' => $data['titik_kontrol'], 'batas' => $data['batas'],
            'nilai' => $data['nilai'], 'status' => $data['status'],
            'tindakan' => $data['tindakan'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('ok', 'Checklist HACCP dicatat.');
    }

    /** Tutup deviasi HACCP dengan tindakan korektif. */
    public function tutupDeviasi(Request $r, int $id)
    {
        $data = $r->validate(['tindakan' => 'required|string|max:255']);
        $row = DB::table('haccp_log')->find($id);
        abort_if(! $row, 404);

        DB::table('haccp_log')->where('id', $id)->update([
            'tindakan' => $data['tindakan'], 'status' => 'aman', 'updated_at' => now(),
        ]);

        return back()->with('ok', 'Deviasi ditutup dengan tindakan korektif.');
    }

    /** Catat/ubah sisa makanan per tanggal dan kelompok. */
    public function storeSisa(Request $r)
    {
        $data = $r->validate([
            'tanggal' => 'nullable|date',
            'kelompok' => 'required|string|max:40',
            'disajikan' => 'required|numeric|min:0',
            'sisa' => 'required|numeric|min:0',
        ]);

        DB::table('sisa_makanan')->updateOrInsert(
            ['tanggal' => $data['tanggal'] ?? now()->toDateString(), 'kelompok' => $data['kelompok']],
            ['disajikan' => $data['disajikan'], 'sisa' => $data['sisa'],
             'updated_at' => now(), 'created_at' => now()]
        );

        return back()->with('ok', 'Sisa makanan dicatat.');
    }

    /** Buat PO manual dari baris item dengan qty dan harga bebas. */
    public function storePoManual(Request $r)
    {
        // Buang baris kosong (form menyediakan beberapa baris).
        $rows = collect($r->input('items', []))
            ->filter(fn ($it) => filled($it['nama'] ?? null))->values()->all();
        if (empty($rows)) {
            return back()->with('galat', 'Isi minimal satu item PO (nama, qty, harga).');
        }
        $r->merge(['items' => $rows]);

        $data = $r->validate([
            'catatan' => 'nullable|string|max:160',
            'items' => 'required|array|min:1|max:50',
            'items.*.nama' => 'required|string|max:120',
            'items.*.qty' => 'required|numeric|min:0.01|max:100000',
            'items.*.satuan' => 'nullable|string|max:10',
            'items.*.harga' => 'required|numeric|min:0|max:100000000',
            'items.*.stok_item_id' => 'nullable|integer|exists:stok_item,id',
        ]);

        $items = [];
        $total = 0;
        foreach ($data['items'] as $it) {
            $qty = (float) $it['qty'];
            $harga = (int) round($it['harga']);
            $sub = (int) round($qty * $harga);
            $total += $sub;
            $items[] = [
                'stok_item_id' => $it['stok_item_id'] ?? null,
                'nama' => $it['nama'], 'qty' => $qty, 'satuan' => $it['satuan'] ?? 'kg',
                'harga' => $harga, 'subtotal' => $sub,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }

        // Nomor PO atomik memakai urutan ID maksimal + suffix bila pernah ada penghapusan.
        $nomor = DB::transaction(function () use ($total, $data, $items) {
            $nextSeq = (int) DB::table('po')->max('id') + 1;
            $nomor = 'PO-'.now()->format('ymd').'-'.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
            if (DB::table('po')->where('nomor', $nomor)->exists()) {
                $nomor .= '-'.substr(bin2hex(random_bytes(2)), 0, 3);
            }
            $id = DB::table('po')->insertGetId([
                'nomor' => $nomor, 'tanggal' => now()->toDateString(), 'status' => 'menunggu',
                'total' => $total, 'catatan' => $data['catatan'] ?? 'PO manual',
                'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($items as $it) {
                DB::table('po_item')->insert(['po_id' => $id] + $it);
            }

            return $nomor;
        });

        return back()->with('ok', 'PO manual '.$nomor.' dibuat: '.count($items).' item, total Rp '.number_format($total, 0, ',', '.'));
    }

    /** Setujui PO (admin & akuntan). */
    public function setujuiPo(int $id)
    {
        $po = DB::table('po')->find($id);
        abort_if(! $po, 404);

        if ($po->status !== 'menunggu') {
            return back()->with('galat', "PO {$po->nomor} berstatus {$po->status}; hanya PO menunggu yang bisa disetujui.");
        }

        DB::table('po')->where('id', $id)->update([
            'status' => 'disetujui',
            'disetujui_oleh' => auth()->id(),
            'disetujui_pada' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('ok', "PO {$po->nomor} disetujui. Menunggu penerimaan barang oleh dapur.");
    }

    /** Tolak PO dengan alasan (admin & akuntan). */
    public function tolakPo(Request $r, int $id)
    {
        $data = $r->validate(['alasan_tolak' => 'required|string|max:160']);
        $po = DB::table('po')->find($id);
        abort_if(! $po, 404);

        if (! in_array($po->status, ['menunggu', 'disetujui'], true)) {
            return back()->with('galat', "PO {$po->nomor} sudah {$po->status} dan tidak bisa ditolak.");
        }

        DB::table('po')->where('id', $id)->update([
            'status' => 'ditolak',
            'alasan_tolak' => $data['alasan_tolak'],
            'disetujui_oleh' => auth()->id(),
            'disetujui_pada' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('ok', "PO {$po->nomor} ditolak: {$data['alasan_tolak']}");
    }

    /** Terima barang PO → stok bertambah + mutasi masuk (admin & dapur). */
    public function terimaPo(int $id)
    {
        $hasil = DB::transaction(function () use ($id) {
            // Kunci baris PO agar dua petugas tidak menerima barang yang sama bersamaan.
            $po = DB::table('po')->lockForUpdate()->find($id);
            abort_if(! $po, 404);

            if ($po->status !== 'disetujui') {
                return ['galat' => "PO {$po->nomor} berstatus {$po->status}; barang hanya bisa diterima setelah disetujui."];
            }

            $items = DB::table('po_item')->where('po_id', $id)->get();
            $masuk = 0;

            foreach ($items as $it) {
                if ((float) $it->qty <= 0) {
                    continue;
                }
                $item = $it->stok_item_id
                    ? DB::table('stok_item')->lockForUpdate()->find($it->stok_item_id)
                    : null;

                // Item PO manual yang belum terhubung ke stok_item otomatis dicocokkan atau dibuatkan master stok-nya.
                if (! $item && trim((string) $it->nama) !== '') {
                    $namaClean = trim((string) $it->nama);
                    $item = DB::table('stok_item')
                        ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($namaClean)])
                        ->lockForUpdate()
                        ->first();

                    if (! $item) {
                        $newId = DB::table('stok_item')->insertGetId([
                            'nama' => $namaClean,
                            'jenis' => 'bahan',
                            'satuan' => trim((string) ($it->satuan ?: 'kg')),
                            'stok' => 0,
                            'minimum' => 0,
                            'harga' => max(0, (int) $it->harga),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $item = DB::table('stok_item')->lockForUpdate()->find($newId);
                    }

                    if ($item) {
                        DB::table('po_item')->where('id', $it->id)->update([
                            'stok_item_id' => $item->id,
                            'updated_at' => now(),
                        ]);
                    }
                }
                if (! $item) {
                    continue;
                }

                DB::table('stok_item')->where('id', $item->id)->update([
                    'stok' => (float) $item->stok + (float) $it->qty,
                    'harga' => (int) $it->harga > 0 ? (int) $it->harga : $item->harga,
                    'updated_at' => now(),
                ]);

                DB::table('stok_mutasi')->insert([
                    'stok_item_id' => $item->id,
                    'tanggal' => now()->toDateString(),
                    'jenis' => 'masuk',
                    'qty' => (float) $it->qty,
                    'keterangan' => 'Penerimaan '.$po->nomor,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $masuk++;
            }

            DB::table('po')->where('id', $id)->update([
                'status' => 'diterima',
                'diterima_oleh' => auth()->id(),
                'diterima_pada' => now(),
                'updated_at' => now(),
            ]);

            return ['ok' => "PO {$po->nomor} diterima: {$masuk} item masuk stok.", 'masuk' => $masuk];
        });

        if (isset($hasil['galat'])) {
            return back()->with('galat', $hasil['galat']);
        }

        return back()->with('ok', $hasil['ok']);
    }

    /** Terapkan harga acuan ke bahan yang masih berharga nol. */
    public function applyHargaAcuan()
    {
        \Illuminate\Support\Facades\Artisan::call('mbg:isi-harga');

        return back()->with('ok', trim(\Illuminate\Support\Facades\Artisan::output()));
    }

    /** Tarik harga pasar terbaru (PIHPS BI) lalu perbarui harga_acuan. */
    public function tarikHargaAcuan()
    {
        \Illuminate\Support\Facades\Artisan::call('mbg:tarik-harga', ['--ringkas' => true]);
        $out = trim(\Illuminate\Support\Facades\Artisan::output());

        return back()->with(str_contains($out, 'Gagal') ? 'galat' : 'ok', $out);
    }

    /** Buat PO otomatis dari bahan yang stoknya di bawah minimum. */
    public function buatPo(Request $r)
    {
        $v = $r->validate(['catatan' => 'nullable|string|max:190']);
        $kurang = DB::table('stok_item')->whereColumn('stok', '<', 'minimum')
            ->where('jenis', 'bahan')->get();

        if ($kurang->isEmpty()) {
            return back()->with('galat', 'Tidak ada bahan di bawah minimum — PO tidak diperlukan.');
        }

        $total = 0;
        $items = [];

        foreach ($kurang as $k) {
            // Qty yang dipesan hanya selisih kekurangan sampai batas minimum.
            $qty = max(0, (float) $k->minimum - (float) $k->stok);
            $subtotal = (int) round($qty * $k->harga);
            $total += $subtotal;
            $items[] = [
                'stok_item_id' => $k->id, 'nama' => $k->nama, 'qty' => $qty,
                'satuan' => $k->satuan, 'harga' => $k->harga, 'subtotal' => $subtotal,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }

        $nomor = DB::transaction(function () use ($total, $v, $items) {
            $nextSeq = (int) DB::table('po')->max('id') + 1;
            $nomor = 'PO-'.now()->format('ymd').'-'.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
            if (DB::table('po')->where('nomor', $nomor)->exists()) {
                $nomor .= '-'.substr(bin2hex(random_bytes(2)), 0, 3);
            }
            $id = DB::table('po')->insertGetId([
                'nomor' => $nomor, 'tanggal' => now()->toDateString(), 'status' => 'menunggu',
                'total' => $total, 'catatan' => $v['catatan'] ?? null,
                'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($items as $it) {
                DB::table('po_item')->insert($it + ['po_id' => $id]);
            }

            return $nomor;
        });

        return back()->with('ok', "PO {$nomor} dibuat: {$kurang->count()} item, total Rp ".number_format($total, 0, ',', '.').'.');
    }

    /** Tambah pengguna baru dengan peran dan lokasi (menghormati kuota akun paket aktif). */
    public function storeUser(Request $r)
    {
        if (! \App\Services\Plan::canAddUser()) {
            return back()->with('galat', 'Batas maksimal akun aktif untuk paket '.\App\Services\Plan::label().' (maks '.\App\Services\Plan::maxUsers().' akun) sudah tercapai. Nonaktifkan akun lama atau upgrade paket di Teknobara.');
        }

        $data = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'peran' => 'required|in:admin,gizi,dapur,pengawas,akuntan',
            'lokasi_id' => 'nullable|integer|exists:lokasi,id',
        ]);

        DB::table('users')->insert([
            'name' => $data['name'], 'email' => $data['email'],
            'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
            'peran' => $data['peran'], 'lokasi_id' => $data['lokasi_id'] ?? null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('ok', 'Pengguna ditambahkan.');
    }

    /** Tambah kategori baru dan salin profil porsi dasar. */
    public function storeKategori(Request $r)
    {
        $data = $r->validate([
            'kode' => 'required|alpha_dash|max:10|unique:kategori,kode',
            'nama' => 'required|string|max:80',
            'akg_energi' => 'required|integer|min:0',
            'akg_protein' => 'required|numeric|min:0',
            'akg_lemak' => 'nullable|numeric|min:0',
            'akg_kh' => 'nullable|numeric|min:0',
            'target_energi' => 'nullable|numeric|min:0',
            'target_protein' => 'nullable|numeric|min:0',
        ]);

        $id = DB::table('kategori')->insertGetId($data + [
            'urutan' => (int) DB::table('kategori')->max('urutan') + 1,
            'khusus' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $base = DB::table('profil_porsi')->join('kategori', 'kategori.id', '=', 'profil_porsi.kategori_id')
            ->where('kategori.kode', 'SD13')->first();
        DB::table('profil_porsi')->insert([
            'kategori_id' => $id, 'nasi' => $base->nasi ?? 145, 'hewani' => $base->hewani ?? 45,
            'nabati' => $base->nabati ?? 35, 'sayur' => $base->sayur ?? 60, 'buah' => $base->buah ?? 70,
            'minyak' => $base->minyak ?? 5, 'garam' => $base->garam ?? 0.8, 'susu' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('ok', 'Kategori ditambahkan.');
    }

    /** Perbarui kategori dan profil gramnya. */
    public function updateKategori(Request $r, int $id)
    {
        $data = $r->validate([
            'nama' => 'required|string|max:80',
            'akg_energi' => 'required|integer|min:0',
            'akg_protein' => 'required|numeric|min:0',
            'target_energi' => 'nullable|numeric|min:0',
            'target_protein' => 'nullable|numeric|min:0',
            'nasi' => 'nullable|numeric|min:0', 'hewani' => 'nullable|numeric|min:0',
            'nabati' => 'nullable|numeric|min:0', 'sayur' => 'nullable|numeric|min:0',
            'buah' => 'nullable|numeric|min:0', 'minyak' => 'nullable|numeric|min:0',
            'garam' => 'nullable|numeric|min:0',
        ]);

        DB::table('kategori')->where('id', $id)->update([
            'nama' => $data['nama'], 'akg_energi' => $data['akg_energi'], 'akg_protein' => $data['akg_protein'],
            'target_energi' => $data['target_energi'] ?? null, 'target_protein' => $data['target_protein'] ?? null,
            'updated_at' => now(),
        ]);

        DB::table('profil_porsi')->where('kategori_id', $id)->update([
            'nasi' => $data['nasi'] ?? 0, 'hewani' => $data['hewani'] ?? 0, 'nabati' => $data['nabati'] ?? 0,
            'sayur' => $data['sayur'] ?? 0, 'buah' => $data['buah'] ?? 0, 'minyak' => $data['minyak'] ?? 0,
            'garam' => $data['garam'] ?? 0, 'updated_at' => now(),
        ]);

        return back()->with('ok', 'Kategori diperbarui.');
    }

    /** Hapus kategori bila belum dipakai penerima/PM alergi. */
    public function deleteKategori(int $id)
    {
        $dipakai = DB::table('penerima_kategori')->where('kategori_id', $id)->count()
            + DB::table('pm_alergi')->where('kategori_id', $id)->count();
        if ($dipakai > 0) {
            return back()->with('galat', 'Kategori masih dipakai penerima atau PM alergi — tidak bisa dihapus.');
        }
        DB::table('profil_porsi')->where('kategori_id', $id)->delete();
        DB::table('kategori')->where('id', $id)->delete();

        return back()->with('ok', 'Kategori dihapus.');
    }

    /** Tambah master alergen. */
    public function storeAlergen(Request $r)
    {
        $data = $r->validate(['nama' => 'required|string|max:40|unique:alergen,nama']);
        DB::table('alergen')->insert($data);

        return back()->with('ok', 'Alergen ditambahkan.');
    }

    /** Ubah nama master alergen. */
    public function updateAlergen(Request $r, int $id)
    {
        $data = $r->validate(['nama' => 'required|string|max:40|unique:alergen,nama,'.$id]);
        DB::table('alergen')->where('id', $id)->update($data);

        return back()->with('ok', 'Nama alergen diperbarui.');
    }

    /** Hapus alergen bila belum terhubung ke PM/bahan. */
    public function deleteAlergen(int $id)
    {
        $dipakai = DB::table('alergen_pm')->where('alergen_id', $id)->count()
            + DB::table('alergen_bahan')->where('alergen_id', $id)->count();
        if ($dipakai > 0) {
            return back()->with('galat', 'Alergen masih terhubung ke PM atau bahan — tidak bisa dihapus.');
        }
        DB::table('alergen')->where('id', $id)->delete();

        return back()->with('ok', 'Alergen dihapus.');
    }

    /** Simpan jumlah penerima kategori sebagai periode baru. */
    public function storePenerimaKat(Request $r)
    {
        $data = $r->validate([
            'lokasi_id' => 'required|integer|exists:lokasi,id',
            'kategori_id' => 'required|integer|exists:kategori,id',
            'jumlah' => 'required|integer|min:0',
        ]);

        $berubah = $this->catatPeriodePenerima((int) $data['lokasi_id'], (int) $data['kategori_id'], (int) $data['jumlah']);

        return back()->with('ok', $berubah
            ? 'Penerima per kategori disimpan sebagai periode baru.'
            : 'Jumlah penerima sama dengan periode aktif — tidak ada perubahan.');
    }

    /** Catat jumlah penerima sebagai periode: baris lama ditutup, baris baru dibuka. */
    private function catatPeriodePenerima(int $lokasiId, int $kategoriId, int $jumlah): bool
    {
        $aktif = DB::table('penerima_kategori')
            ->where('lokasi_id', $lokasiId)->where('kategori_id', $kategoriId)
            ->whereNull('berlaku_sampai')->first();

        if ($aktif && (int) $aktif->jumlah === $jumlah) {
            return false;
        }

        // Tutup periode lama dan buka periode baru dalam satu transaksi.
        DB::transaction(function () use ($aktif, $lokasiId, $kategoriId, $jumlah) {
            if ($aktif) {
                DB::table('penerima_kategori')->where('id', $aktif->id)
                    ->update(['berlaku_sampai' => now()->subDay()->toDateString(), 'updated_at' => now()]);
            }
            DB::table('penerima_kategori')->insert([
                'lokasi_id' => $lokasiId, 'kategori_id' => $kategoriId, 'jumlah' => $jumlah,
                'berlaku_dari' => now()->toDateString(), 'berlaku_sampai' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return true;
    }

    /** Ubah jumlah penerima; periode aktif membuat periode baru. */
    public function updatePenerimaKat(Request $r, int $id)
    {
        $data = $r->validate(['jumlah' => 'required|integer|min:0']);
        $row = DB::table('penerima_kategori')->find($id);
        abort_if(! $row, 404);

        if ($row->berlaku_sampai === null) {
            $this->catatPeriodePenerima((int) $row->lokasi_id, (int) $row->kategori_id, (int) $data['jumlah']);
        } else {
            DB::table('penerima_kategori')->where('id', $id)->update(['jumlah' => $data['jumlah'], 'updated_at' => now()]);
        }

        return redirect('/master-penerima')->with('ok', 'Jumlah penerima diperbarui — periode lama tetap tersimpan.');
    }

    /** Hapus penerima dan seluruh riwayat periodenya bila tidak punya PM alergi. */
    public function deletePenerimaKat(int $id)
    {
        $row = DB::table('penerima_kategori')->find($id);
        abort_if(! $row, 404);
        $pm = DB::table('pm_alergi')->where('lokasi_id', $row->lokasi_id)->where('kategori_id', $row->kategori_id)->count();
        if ($pm > 0) {
            return back()->with('galat', 'Penerima ini punya PM alergi terkait — hapus PM alergi dulu.');
        }
        DB::table('penerima_kategori')
            ->where('lokasi_id', $row->lokasi_id)->where('kategori_id', $row->kategori_id)->delete();

        return back()->with('ok', 'Penerima dihapus (termasuk riwayat periodenya).');
    }

    /** Buka periode baru untuk sebuah bahan memakai nilai master yang berlaku sekarang. */
    private function bukaVersiBahan(int $bahanId, ?string $dari = null): void
    {
        $b = DB::table('bahan')->find($bahanId);
        if (! $b) {
            return;
        }

        // Snapshot menyimpan nilai yang berlaku mulai hari ini; menu lama tetap aman.
        DB::table('bahan_versi')->insert([
            'bahan_id' => $b->id, 'berlaku_dari' => $dari ?? now()->toDateString(), 'berlaku_sampai' => null,
            'energi' => $b->energi, 'protein' => $b->protein, 'lemak' => $b->lemak, 'kh' => $b->kh,
            'natrium' => $b->natrium, 'serat' => $b->serat, 'vit_a' => $b->vit_a ?? 0, 'vit_b' => $b->vit_b ?? 0,
            'bdd' => $b->bdd, 'harga' => $b->harga, 'satuan' => $b->satuan,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Perbarui bahan; perubahan gizi/harga/BDD membuka periode versi baru. */
    public function updateBahan(Request $r, int $id)
    {
        $data = $r->validate([
            'nama' => 'required|string|max:120',
            'kelompok' => 'required|string|max:30',
            'energi' => 'required|numeric|min:0', 'protein' => 'required|numeric|min:0',
            'lemak' => 'required|numeric|min:0', 'kh' => 'required|numeric|min:0',
            'serat' => 'nullable|numeric|min:0', 'vit_a' => 'nullable|numeric|min:0',
            'vit_b' => 'nullable|numeric|min:0', 'natrium' => 'nullable|numeric|min:0',
            'bdd' => 'required|integer|min:1|max:100', 'harga' => 'nullable|integer|min:0',
            'satuan' => 'nullable|string|max:10', 'sp_label' => 'nullable|string|max:20',
            'urt_label' => 'nullable|string|max:40',
        ]);

        $lama = DB::table('bahan')->find($id);
        abort_if(! $lama, 404);

        // Hanya nilai gizi/harga/BDD yang dianggap perubahan periode. Nama & label tidak.
        $berubah = false;
        foreach (['energi', 'protein', 'lemak', 'kh', 'natrium', 'serat', 'vit_a', 'vit_b', 'bdd', 'harga'] as $k) {
            if (abs((float) ($data[$k] ?? 0) - (float) ($lama->$k ?? 0)) > 0.0001) {
                $berubah = true;
                break;
            }
        }
        if (($data['satuan'] ?? 'kg') !== $lama->satuan) {
            $berubah = true;
        }

        DB::transaction(function () use ($data, $id, $berubah) {
            DB::table('bahan')->where('id', $id)->update($data + ['updated_at' => now()]);

            if ($berubah) {
                // Tutup periode lama per kemarin, buka periode baru hari ini.
                DB::table('bahan_versi')->where('bahan_id', $id)->whereNull('berlaku_sampai')
                    ->update(['berlaku_sampai' => now()->subDay()->toDateString(), 'updated_at' => now()]);
                $this->bukaVersiBahan($id);
            }
        });

        return back()->with('ok', $berubah
            ? 'Bahan diperbarui. Periode baru dibuka — menu lama tetap memakai nilai periode sebelumnya.'
            : 'Bahan diperbarui (nilai gizi & harga tidak berubah, periode tetap).');
    }

    /** Hapus bahan bila tidak dipakai menu/tambahan 3B/alergen dan bukan beras acuan. */
    public function deleteBahan(int $id)
    {
        $menu = DB::table('menu_bahan')->where('bahan_id', $id)->count();
        $tambahan = DB::table('menu_tambahan')->where('bahan_id', $id)->count();
        $alergen = DB::table('alergen_bahan')->where('bahan_id', $id)->count();
        $nama = DB::table('bahan')->where('id', $id)->value('nama');

        // Beras putih dipakai perhitungan nasi→beras walau tidak punya baris menu.
        if ($nama === 'Beras putih') {
            return back()->with('galat', 'Bahan acuan nasi→beras tidak bisa dihapus.');
        }

        if ($menu + $tambahan + $alergen > 0) {
            return back()->with('galat', 'Bahan tidak bisa dihapus: dipakai di '.$menu.' baris menu, '.$tambahan.' tambahan 3B, dan '.$alergen.' relasi alergen.');
        }

        DB::transaction(function () use ($id) {
            DB::table('bahan_versi')->where('bahan_id', $id)->delete();
            DB::table('bahan')->where('id', $id)->delete();
        });

        return back()->with('ok', 'Bahan dihapus.');
    }

    /** Ubah nama/tanggal/metode satu menu. */
    public function updateMenu(Request $r, int $id)
    {
        $data = $r->validate([
            'nama' => 'required|string|max:120',
            'tanggal' => 'nullable|date',
            'metode' => 'nullable|string|max:60',
        ]);

        DB::table('menu_hari')->where('id', $id)->update($data + ['updated_at' => now()]);

        return back()->with('ok', 'Menu diperbarui.');
    }

    /** Hapus menu beserta bahan-bahannya. */
    public function deleteMenu(int $id)
    {
        DB::table('menu_bahan')->where('menu_hari_id', $id)->delete();
        DB::table('menu_hari')->where('id', $id)->delete();

        return redirect('/siklus')->with('ok', 'Menu dihapus.');
    }

    /** Keluarkan satu bahan dari menu. */
    public function deleteMenuBahan(int $id)
    {
        DB::table('menu_bahan')->where('id', $id)->delete();

        return back()->with('ok', 'Bahan dikeluarkan dari menu.');
    }

    /** Perbarui data pengguna; password hanya diubah bila diisi; cegah admin mengunci akun sendiri. */
    public function updateUser(Request $r, int $id)
    {
        $target = DB::table('users')->find($id);
        abort_if(! $target, 404);

        $data = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:120|unique:users,email,'.$id,
            'peran' => 'required|in:admin,gizi,dapur,pengawas,akuntan',
            'lokasi_id' => 'nullable|integer|exists:lokasi,id',
            'aktif' => 'nullable|boolean',
            'password' => 'nullable|string|min:6',
        ]);

        $aktif = (bool) ($data['aktif'] ?? false);
        if ((int) $id === (int) auth()->id()) {
            if (! $aktif) {
                return back()->with('galat', 'Tidak bisa menonaktifkan akun sendiri.');
            }
            if ($data['peran'] !== 'admin') {
                return back()->with('galat', 'Tidak bisa menurunkan peran Admin milik sendiri.');
            }
        }
        if ($aktif && ! $target->aktif && ! \App\Services\Plan::canAddUser()) {
            return back()->with('galat', 'Tidak dapat mengaktifkan akun: batas maksimal akun aktif untuk paket '.\App\Services\Plan::label().' (maks '.\App\Services\Plan::maxUsers().' akun) sudah tercapai.');
        }

        $upd = [
            'name' => $data['name'], 'email' => $data['email'], 'peran' => $data['peran'],
            'lokasi_id' => $data['lokasi_id'] ?? null, 'aktif' => $aktif,
            'updated_at' => now(),
        ];
        if (! empty($data['password'])) {
            $upd['password'] = \Illuminate\Support\Facades\Hash::make($data['password']);
            $upd['remember_token'] = null;
        }
        if (! $aktif) {
            $upd['remember_token'] = null;
        }
        DB::table('users')->where('id', $id)->update($upd);

        if ((! $aktif || ! empty($data['password'])) && \Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $id)->delete();
        }

        return redirect('/pengguna')->with('ok', 'Pengguna diperbarui.');
    }

    /** Aktif/nonaktifkan pengguna selain akun sendiri; cabut sesi aktif saat dinonaktifkan. */
    public function toggleUser(int $id)
    {
        $u = DB::table('users')->find($id);
        abort_if(! $u, 404);
        if ($u->id === auth()->id()) {
            return back()->with('galat', 'Tidak bisa menonaktifkan akun sendiri.');
        }
        $nextAktif = ! $u->aktif;
        if ($nextAktif && ! \App\Services\Plan::canAddUser()) {
            return back()->with('galat', 'Tidak dapat mengaktifkan akun: batas maksimal akun aktif untuk paket '.\App\Services\Plan::label().' (maks '.\App\Services\Plan::maxUsers().' akun) sudah tercapai.');
        }
        $upd = ['aktif' => $nextAktif, 'updated_at' => now()];
        if (! $nextAktif) {
            $upd['remember_token'] = null;
        }
        DB::table('users')->where('id', $id)->update($upd);
        if (! $nextAktif && \Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $id)->delete();
        }

        return back()->with('ok', 'Status pengguna diubah.');
    }

    /** Ubah kata sandi akun sendiri (seluruh peran yang sudah login). */
    public function updateOwnPassword(Request $r)
    {
        $user = auth()->user();
        abort_if(! $user, 401);

        $data = $r->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:8|max:100|confirmed',
        ], [
            'password_baru.min' => 'Kata sandi baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (! \Illuminate\Support\Facades\Hash::check($data['password_lama'], (string) $user->password)) {
            return back()->withErrors(['password_lama' => 'Kata sandi saat ini tidak sesuai.']);
        }

        DB::table('users')->where('id', $user->id)->update([
            'password' => \Illuminate\Support\Facades\Hash::make($data['password_baru']),
            'remember_token' => null,
            'updated_at' => now(),
        ]);

        // Cabut sesi perangkat lain milik akun ini agar aman.
        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $r->session()->getId())
                ->delete();
        }
        $r->session()->regenerateToken();

        return back()->with('ok', 'Kata sandi Anda berhasil diperbarui. Sesi perangkat lain telah dikeluarkan.');
    }

    /** Buat backup database terkompresi (.sql.gz) secara manual — khusus Admin paket Pro/Custom. */
    public function createBackup()
    {
        $path = \App\Console\Commands\BackupDatabase::runBackup(14);
        $kb = max(1, (int) round(filesize($path) / 1024));

        return back()->with('ok', 'Backup database berhasil dibuat: '.basename($path).' ('.$kb.' KB).');
    }

    /** Unduh berkas backup database (.sql.gz) — khusus Admin paket Pro/Custom (non-demo). */
    public function downloadBackup(string $file)
    {
        abort_if(\App\Services\Demo::enabled(), 403, 'Unduh backup database dinonaktifkan pada mode demo.');
        abort_unless(preg_match('/^mbg_backup_\d{8}_\d{6}\.sql\.gz$/', $file) === 1, 404);

        $path = \App\Console\Commands\BackupDatabase::backupDir().DIRECTORY_SEPARATOR.$file;
        abort_unless(is_file($path), 404);

        return response()->download($path, $file, [
            'Content-Type' => 'application/gzip',
        ]);
    }

    /** Unggah logo SPPG dan simpan path-nya di pengaturan (hapus logo lama agar tidak menumpuk). */
    public function uploadLogo(Request $r)
    {
        $r->validate(['logo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048']);
        $old = DB::table('pengaturan')->where('kunci', 'logo')->value('nilai');
        $path = $r->file('logo')->store('logo', 'public');
        DB::table('pengaturan')->updateOrInsert(['kunci' => 'logo'], ['nilai' => $path, 'updated_at' => now(), 'created_at' => now()]);
        if ($old && $old !== $path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
        }

        return back()->with('ok', 'Logo diperbarui.');
    }
}
