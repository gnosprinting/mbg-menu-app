<?php

namespace App\Http\Controllers;

use App\Services\GoldenHour;
use App\Services\Regulasi;
use App\Services\Siklus;
use App\Services\SuhuHaccp;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * HaccpController — pusat kendali 6 tab keamanan pangan SPPG:
 * 1. Checklist & SLHS (haccp_log)
 * 2. Golden Hour & Loading FIFO/LIFO (+ cetak stiker label ompreng SOP #18)
 * 3. Pemantauan Suhu Makanan 4 Tahap (Format Pilot Project BGN + Foto HP & OCR)
 * 4. Log Suhu Ruang / Freezer / Chiller 2x sehari (+ Foto HP & OCR)
 * 5. Kalibrasi Alat Ukur, Bank Sampel & Uji Organoleptik (SOP #21 & #23)
 * 6. Rencana HACCP 12 Langkah Otomatis (Codex 2022 + Perban BGN 4/2026)
 */
class HaccpController extends Controller
{
    private function bumpCache(): void
    {
        Cache::forever('mbg.cache_version', ((int) Cache::get('mbg.cache_version', 1)) + 1);
    }

    /** Normalisasi input suhu/angka Indonesia (koma ",", tanda minus Unicode "−/–") agar lolos validasi numeric. */
    private function normNumeric(Request $r, array $fields): void
    {
        $patch = [];
        foreach ($fields as $f) {
            if ($r->has($f) && is_string($r->input($f))) {
                $val = trim((string) $r->input($f));
                $val = str_replace(['−', '–', '—', ','], ['-', '-', '-', '.'], $val);
                $patch[$f] = $val;
            }
        }
        if (! empty($patch)) {
            $r->merge($patch);
        }
    }

    /** Simpan foto bukti termometer/organoleptik ke disk publik (maks 2 MB; dinonaktifkan penyimpanan disk di mode demo). */
    private function simpanFoto(Request $r, string $field, string $prefix = 'suhu'): ?string
    {
        if (\App\Services\Demo::enabled()) {
            return null;
        }
        if (! $r->hasFile($field)) {
            return null;
        }
        $file = $r->file($field);
        if (! $file || ! $file->isValid()) {
            return null;
        }
        // Ambil ekstensi dari MIME asli berkas agar tidak terjadi ketidaksesuaian tipe file.
        $ext = strtolower((string) ($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg'));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }
        $name = $prefix.'_'.now()->format('Ymd_His').'_'.bin2hex(random_bytes(3)).'.'.$ext;

        return $file->storeAs('haccp-foto', $name, 'public');
    }

    /** Pastikan petugas dapur hanya dapat menghapus catatannya sendiri pada hari yang sama. */
    private function assertCanDelete(?object $row): void
    {
        abort_if(! $row, 404);
        $user = auth()->user();
        if ($user && in_array($user->peran, ['admin', 'gizi', 'pengawas'], true)) {
            return;
        }
        $isOwner = $user && isset($row->user_id) && (int) $row->user_id === (int) $user->id;
        $isToday = isset($row->tanggal) && (string) $row->tanggal === now()->toDateString();
        abort_unless($isOwner && $isToday, 403, 'Hanya Admin, Ahli Gizi, atau Pengawas HACCP yang dapat menghapus catatan ini.');
    }

    /** Halaman utama /haccp dengan 8 tab ringan (query hanya dijalankan untuk tab aktif). */
    public function index(Request $r)
    {
        $tabs = ['checklist', 'penerimaan', 'golden', 'suhu', 'ruang', 'kalibrasi', 'organoleptik', 'rencana'];
        $tab = in_array($r->tab, $tabs, true) ? $r->tab : 'checklist';
        $tanggal = SuhuHaccp::safeDate($r->input('tanggal'));
        $rentang = in_array($r->rentang, ['hari', '14', '30', 'semua'], true) ? $r->rentang : 'hari';
        $modeBaru = Regulasi::isBaru();
        $slhs = $modeBaru ? Regulasi::statusSlhs() : null;

        // Ringkasan KPI ringan lintas tab (selalu cepat)
        $deviasiTerbuka = DB::table('haccp_log')->where('status', 'deviasi')->count();
        $suhuMasakTerakhir = Schema::hasTable('suhu_makanan_log')
            ? DB::table('suhu_makanan_log')->where('tahap', 'masak')->orderByDesc('tanggal')->orderByDesc('id')->value('u1_rata')
            : null;
        $suhuMasak = $suhuMasakTerakhir !== null
            ? number_format((float) $suhuMasakTerakhir, 1, ',', '.').' °C'
            : (DB::table('haccp_log')->where('titik_kontrol', 'Suhu masak inti')->orderByDesc('id')->value('nilai') ?? '—');

        $data = [
            'tab' => $tab,
            'tanggal' => $tanggal,
            'rentang' => $rentang,
            'modeBaru' => $modeBaru,
            'slhs' => $slhs,
            'deviasi' => $deviasiTerbuka,
            'suhuMasak' => $suhuMasak,
            'siklus' => Siklus::aktif(),
        ];

        if ($tab === 'checklist') {
            $q = DB::table('haccp_log');
            if ($rentang === 'hari') {
                $q->whereDate('tanggal', now()->toDateString());
            } elseif ($rentang === '14') {
                $q->whereDate('tanggal', '>=', now()->subDays(13)->toDateString());
            } elseif ($rentang === '30') {
                $q->whereDate('tanggal', '>=', now()->subDays(29)->toDateString());
            }
            $data['logs'] = $q->orderByDesc('tanggal')->orderByDesc('id')->get();
            // Selalu muat seluruh deviasi yang masih terbuka lintas tanggal agar selaras dengan banner peringatan & bisa langsung ditutup.
            $data['openDeviasi'] = DB::table('haccp_log')
                ->where('status', 'deviasi')
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get();
            $data['autoChecklist'] = SuhuHaccp::checklistOtomatisHari($tanggal);
            $data['allTemplates'] = Schema::hasTable('haccp_checklist_template')
                ? DB::table('haccp_checklist_template')->orderBy('urutan')->orderBy('id')->get()
                : collect();
        } elseif ($tab === 'penerimaan') {
            $dari = SuhuHaccp::safeDate($r->input('dari'), now()->subDays(13)->toDateString());
            $sampai = SuhuHaccp::safeDate($r->input('sampai'), now()->toDateString());
            $kom = array_key_exists((string) $r->komoditas, SuhuHaccp::MODUL1_KOMODITAS) ? (string) $r->komoditas : null;
            $data['dari'] = $dari;
            $data['sampai'] = $sampai;
            $data['filterKomoditas'] = $kom;
            $data['modul1Komoditas'] = SuhuHaccp::MODUL1_KOMODITAS;
            $data['laporanPenerimaan'] = SuhuHaccp::dataLaporanPenerimaan($dari, $sampai, false, $kom);
            $data['fefo'] = SuhuHaccp::fefoAlerts(10);
            $data['poList'] = DB::table('po')->orderByDesc('id')->limit(15)->get(['id', 'nomor', 'tanggal', 'status']);
            $data['stokList'] = DB::table('stok_item')->orderBy('nama')->get(['id', 'nama', 'satuan', 'stok']);
        } elseif ($tab === 'golden') {
            $batchId = $r->filled('batch') ? (int) $r->batch : null;
            $data['batches'] = Schema::hasTable('golden_hour_batch')
                ? DB::table('golden_hour_batch')->orderByDesc('tanggal')->orderByDesc('id')->limit(15)->get()
                : collect();
            $data['aktif'] = GoldenHour::batchDetail($batchId, $batchId ? null : $tanggal)
                ?? GoldenHour::batchDetail();
            $lokasi = DB::table('lokasi')->where('aktif', true)->orderBy('nama')->get();
            $porsiPerLok = DB::table('penerima_kategori')
                ->whereNull('berlaku_sampai')
                ->selectRaw('lokasi_id, SUM(jumlah) as jml')
                ->groupBy('lokasi_id')
                ->pluck('jml', 'lokasi_id');
            $data['lokasiList'] = $lokasi->map(function ($l) use ($porsiPerLok) {
                $l->total_porsi = (int) ($porsiPerLok[$l->id] ?? 0);

                return $l;
            });
        } elseif ($tab === 'suhu') {
            $data['laporanHarian'] = SuhuHaccp::dataLaporanHarian($tanggal, false);
            $data['lokasiList'] = DB::table('lokasi')->where('aktif', true)->orderBy('nama')->get();
            $data['hariSiklus'] = max(1, min($data['siklus']->jumlah_hari, (int) ($r->hari ?: 1)));
        } elseif ($tab === 'ruang') {
            $jenis = array_key_exists((string) $r->jenis, SuhuHaccp::RUANG_RULES) ? (string) $r->jenis : 'freezer';
            $dari = SuhuHaccp::safeDate($r->input('dari'), now()->subDays(13)->toDateString());
            $sampai = SuhuHaccp::safeDate($r->input('sampai'), now()->toDateString());
            $data['jenisRuang'] = $jenis;
            $data['dari'] = $dari;
            $data['sampai'] = $sampai;
            $data['ruangRules'] = SuhuHaccp::RUANG_RULES;
            $data['laporanRuang'] = SuhuHaccp::dataLaporanRuang($jenis, $dari, $sampai, false);
        } elseif ($tab === 'kalibrasi') {
            $data['kalibrasi'] = Schema::hasTable('kalibrasi_alat_log')
                ? DB::table('kalibrasi_alat_log')->orderByDesc('tanggal')->orderByDesc('id')->limit(30)->get()
                : collect();
        } elseif ($tab === 'organoleptik') {
            $data['sampel'] = Schema::hasTable('bank_sampel_log')
                ? DB::table('bank_sampel_log')->orderByDesc('tanggal')->orderByDesc('id')->limit(30)->get()
                : collect();
            $data['organoleptik'] = Schema::hasTable('organoleptik_log')
                ? DB::table('organoleptik_log')->orderByDesc('tanggal')->orderByDesc('id')->limit(30)->get()
                : collect();
        } elseif ($tab === 'rencana') {
            $data['rencana'] = SuhuHaccp::dataRencanaHaccp(
                $data['siklus']->id,
                $r->filled('dari') ? SuhuHaccp::safeDate($r->input('dari')) : null,
                $r->filled('sampai') ? SuhuHaccp::safeDate($r->input('sampai')) : null
            );
        }

        return view('haccp', $data);
    }

    /** Simpan Log Penerimaan Bahan Baku (Modul 1 BGN: SOP.11–SOP.21, SOP.25 & Manual 1). */
    public function storePenerimaan(Request $r)
    {
        $this->normNumeric($r, ['qty', 'suhu_terima']);
        $komKeys = implode(',', array_keys(SuhuHaccp::MODUL1_KOMODITAS));

        $data = $r->validate([
            'tanggal' => 'required|date',
            'waktu' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'po_id' => 'nullable|integer|exists:po,id',
            'stok_item_id' => 'nullable|integer|exists:stok_item,id',
            'komoditas' => 'required|in:'.$komKeys,
            'nama_bahan' => 'required|string|max:140',
            'pemasok' => 'nullable|string|max:120',
            'qty' => 'nullable|numeric|min:0|max:100000',
            'satuan' => 'nullable|string|max:20',
            'sesuai_po' => 'nullable|boolean',
            'kondisi_suhu' => 'required|in:segar,beku,chiller,ruang',
            'suhu_terima' => 'nullable|numeric|min:-50|max:80',
            'organoleptik' => 'required|in:baik,kurang,tolak',
            'catatan_organoleptik' => 'nullable|string|max:240',
            'izin_edar' => 'nullable|string|max:80',
            'halal_ok' => 'nullable|boolean',
            'kemasan_utuh' => 'nullable|boolean',
            'bebas_bahaya_kimia' => 'nullable|boolean',
            'wadah_food_grade' => 'nullable|boolean',
            'tanggal_produksi' => 'nullable|date',
            'tanggal_kedaluwarsa' => 'nullable|date',
            'tanggal_buka' => 'nullable|date',
            'checklist' => 'nullable|array|max:15',
            'checklist.*' => 'nullable|string|max:60',
            'dilaporkan_pemasok' => 'nullable|boolean',
            'masuk_stok' => 'nullable|boolean',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'catatan' => 'nullable|string|max:600',
        ]);

        $flag = fn (string $k, bool $default = true): bool => array_key_exists($k, $data) && $data[$k] !== null
            ? (bool) $data[$k]
            : $default;

        $sesuaiPo = $flag('sesuai_po', true);
        $halalOk = $flag('halal_ok', true);
        $kemasanUtuh = $flag('kemasan_utuh', true);
        $bebasKimia = $flag('bebas_bahaya_kimia', true);
        $wadahFg = $flag('wadah_food_grade', true);
        $laporPemasok = $flag('dilaporkan_pemasok', false);
        $masukStok = $flag('masuk_stok', false);

        $suhu = isset($data['suhu_terima']) && $data['suhu_terima'] !== '' ? (float) $data['suhu_terima'] : null;
        $qty = isset($data['qty']) && $data['qty'] !== '' ? (float) $data['qty'] : null;

        $eval = SuhuHaccp::evaluasiPenerimaan([
            'tanggal' => $data['tanggal'],
            'komoditas' => $data['komoditas'],
            'kondisi_suhu' => $data['kondisi_suhu'],
            'suhu_terima' => $suhu,
            'organoleptik' => $data['organoleptik'],
            'izin_edar' => $data['izin_edar'] ?? null,
            'halal_ok' => $halalOk,
            'kemasan_utuh' => $kemasanUtuh,
            'bebas_bahaya_kimia' => $bebasKimia,
            'wadah_food_grade' => $wadahFg,
            'sesuai_po' => $sesuaiPo,
            'tanggal_kedaluwarsa' => $data['tanggal_kedaluwarsa'] ?? null,
        ]);

        $foto = $this->simpanFoto($r, 'foto', 'terima');
        $checks = array_values(array_filter(array_map('strval', $data['checklist'] ?? [])));

        DB::transaction(function () use (
            $data, $qty, $suhu, $sesuaiPo, $halalOk, $kemasanUtuh, $bebasKimia,
            $wadahFg, $laporPemasok, $masukStok, $eval, $foto, $checks
        ) {
            DB::table('penerimaan_bahan_log')->insert([
                'tanggal' => $data['tanggal'],
                'waktu' => ! empty($data['waktu']) ? $data['waktu'] : now()->format('H:i'),
                'po_id' => ! empty($data['po_id']) ? (int) $data['po_id'] : null,
                'stok_item_id' => ! empty($data['stok_item_id']) ? (int) $data['stok_item_id'] : null,
                'komoditas' => $data['komoditas'],
                'nama_bahan' => trim((string) $data['nama_bahan']),
                'pemasok' => ! empty($data['pemasok']) ? trim((string) $data['pemasok']) : null,
                'qty' => $qty,
                'satuan' => ! empty($data['satuan']) ? trim((string) $data['satuan']) : null,
                'sesuai_po' => $sesuaiPo,
                'kondisi_suhu' => $data['kondisi_suhu'],
                'suhu_terima' => $suhu,
                'organoleptik' => $data['organoleptik'],
                'catatan_organoleptik' => $data['catatan_organoleptik'] ?? null,
                'izin_edar' => ! empty($data['izin_edar']) ? trim((string) $data['izin_edar']) : null,
                'halal_ok' => $halalOk,
                'kemasan_utuh' => $kemasanUtuh,
                'bebas_bahaya_kimia' => $bebasKimia,
                'wadah_food_grade' => $wadahFg,
                'tanggal_produksi' => $data['tanggal_produksi'] ?? null,
                'tanggal_kedaluwarsa' => $data['tanggal_kedaluwarsa'] ?? null,
                'tanggal_buka' => $data['tanggal_buka'] ?? null,
                'checklist_json' => ! empty($checks) ? json_encode($checks, JSON_UNESCAPED_UNICODE) : null,
                'status' => $eval['status'],
                'dilaporkan_pemasok' => $laporPemasok,
                'foto' => $foto,
                'catatan' => ! empty($data['catatan']) ? trim((string) $data['catatan']) : $eval['pesan'],
                'petugas' => auth()->user()?->name,
                'user_id' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Jika bahan DITOLAK, catat otomatis ke haccp_log sebagai deviasi CCP 1 agar pengawas dapat menindaklanjuti.
            if ($eval['status'] === 'ditolak') {
                $sop = SuhuHaccp::MODUL1_KOMODITAS[$data['komoditas']]['sop'] ?? 'Modul 1 BGN';
                DB::table('haccp_log')->insert([
                    'tanggal' => $data['tanggal'],
                    'titik_kontrol' => '[CCP 1] Penerimaan ditolak · '.trim((string) $data['nama_bahan']),
                    'batas' => $sop.' ('.(SuhuHaccp::MODUL1_KOMODITAS[$data['komoditas']]['suhu_hint'] ?? 'Sesuai Modul 1').')',
                    'nilai' => $suhu !== null ? number_format($suhu, 1, ',', '.').' °C · DITOLAK' : 'DITOLAK',
                    'status' => 'deviasi',
                    'tindakan' => ! empty($data['catatan']) ? trim((string) $data['catatan']) : $eval['pesan'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Opsional: langsung tambah ke stok_mutasi & stok_item jika diterima & item stok dipilih
            if ($eval['status'] !== 'ditolak' && $masukStok && ! empty($data['stok_item_id']) && $qty !== null && $qty > 0) {
                $item = DB::table('stok_item')->lockForUpdate()->find((int) $data['stok_item_id']);
                if ($item) {
                    $mutasiRow = [
                        'stok_item_id' => $item->id,
                        'tanggal' => $data['tanggal'],
                        'jenis' => 'masuk',
                        'qty' => $qty,
                        'keterangan' => 'Penerimaan M1 · '.trim((string) $data['nama_bahan']),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if (Schema::hasColumn('stok_mutasi', 'pemasok')) {
                        $mutasiRow['pemasok'] = ! empty($data['pemasok']) ? trim((string) $data['pemasok']) : null;
                        $mutasiRow['tanggal_kedaluwarsa'] = $data['tanggal_kedaluwarsa'] ?? null;
                        $mutasiRow['tanggal_buka'] = $data['tanggal_buka'] ?? null;
                    }
                    DB::table('stok_mutasi')->insert($mutasiRow);
                    DB::table('stok_item')->where('id', $item->id)->update([
                        'stok' => (float) $item->stok + $qty,
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        if ($eval['status'] === 'ditolak') {
            $this->bumpCache();
        }

        $labelStatus = match ($eval['status']) {
            'ditolak' => 'DITOLAK (dicatat ke Deviasi CCP 1)',
            'peringatan' => 'DITERIMA DENGAN CATATAN',
            default => 'DITERIMA SESUAI MODUL 1',
        };

        return redirect('/haccp?tab=penerimaan')
            ->with($eval['status'] === 'ditolak' ? 'galat' : 'ok', 'Penerimaan '.$data['nama_bahan'].': '.$labelStatus.' — '.$eval['pesan']);
    }

    /** Hapus catatan penerimaan bahan baku. */
    public function deletePenerimaan(Request $r, int $id)
    {
        $row = DB::table('penerimaan_bahan_log')->find($id);
        $this->assertCanDelete($row);
        if (! empty($row->foto)) {
            Storage::disk('public')->delete($row->foto);
        }
        DB::table('penerimaan_bahan_log')->where('id', $id)->delete();

        return redirect('/haccp?tab=penerimaan')->with('ok', 'Catatan penerimaan bahan baku dihapus.');
    }

    /** Simpan jadwal Golden Hour & rute FIFO/LIFO. */
    public function storeGoldenHour(Request $r)
    {
        $data = $r->validate([
            'tanggal' => 'required|date',
            'nama_batch' => 'required|string|max:60',
            'hari_siklus' => 'nullable|integer|min:1|max:30',
            'toleransi_menit' => 'required|integer|min:0|max:120',
            'batas_jam_konsumsi' => 'required|integer|min:1|max:8',
            'catatan' => 'nullable|string|max:500',
            'rutes' => 'required|array|min:1|max:40',
            'rutes.*.nama_mobil' => 'required|string|max:40',
            'rutes.*.urutan_antar' => 'nullable|integer|min:1|max:50',
            'rutes.*.lokasi_id' => 'nullable|integer',
            'rutes.*.nama_kpm' => 'required|string|max:120',
            'rutes.*.jumlah_porsi' => 'nullable|integer|min:0|max:50000',
            'rutes.*.jam_konsumsi' => ['required', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
        ]);

        $calc = GoldenHour::hitung(
            $data['rutes'],
            (int) $data['toleransi_menit'],
            (int) $data['batas_jam_konsumsi']
        );
        if (! $calc['valid']) {
            return back()->with('galat', 'Minimal satu rute KPM dengan jam konsumsi valid (HH:MM) wajib diisi.');
        }

        $batchId = DB::transaction(function () use ($data, $calc) {
            $id = DB::table('golden_hour_batch')->insertGetId([
                'tanggal' => $data['tanggal'],
                'nama_batch' => $data['nama_batch'],
                'hari_siklus' => $data['hari_siklus'] ?? null,
                'toleransi_menit' => $calc['toleransi_menit'],
                'batas_jam_konsumsi' => $calc['batas_jam_konsumsi'],
                'jam_konsumsi_terakhir' => $calc['jam_konsumsi_terakhir'],
                'batas_konsumsi_akhir' => $calc['batas_konsumsi_akhir'],
                'jam_matang_pertama' => $calc['jam_matang_pertama'],
                'catatan' => $data['catatan'] ?? null,
                'user_id' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($calc['rutes'] as $rt) {
                DB::table('golden_hour_rute')->insert([
                    'batch_id' => $id,
                    'nama_mobil' => $rt['nama_mobil'],
                    'urutan_antar' => $rt['urutan_antar'],
                    'urutan_muat' => $rt['urutan_muat'],
                    'lokasi_id' => $rt['lokasi_id'],
                    'nama_kpm' => $rt['nama_kpm'],
                    'jumlah_porsi' => $rt['jumlah_porsi'],
                    'jam_konsumsi' => $rt['jam_konsumsi'],
                    'batas_konsumsi' => $rt['batas_konsumsi'],
                    'batas_angkut_ompreng' => $rt['batas_angkut_ompreng'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $id;
        });

        return redirect('/haccp?tab=golden&batch='.$batchId)
            ->with('ok', 'Jadwal Golden Hour disimpan. Makanan pertama wajib matang pukul '.$calc['jam_matang_pertama'].' (batas konsumsi akhir '.$calc['batas_konsumsi_akhir'].').');
    }

    /** Hapus jadwal Golden Hour. */
    public function deleteGoldenHour(int $id)
    {
        $row = DB::table('golden_hour_batch')->find($id);
        $this->assertCanDelete($row);
        DB::table('golden_hour_batch')->where('id', $id)->delete();

        return redirect('/haccp?tab=golden')->with('ok', 'Jadwal Golden Hour dihapus.');
    }

    /** Halaman cetak stiker / label segel ompreng (min 7x5 cm sesuai SOP #18). */
    public function labelOmpreng(Request $r)
    {
        $batchId = $r->filled('batch') ? (int) $r->batch : null;
        $detail = GoldenHour::batchDetail($batchId);
        abort_if(! $detail, 404, 'Belum ada jadwal Golden Hour untuk dicetak labelnya.');

        $siklus = Siklus::aktif();
        $hari = (int) ($detail['batch']->hari_siklus ?: 1);
        $menuNama = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', $hari)->value('nama') ?: 'Menu MBG Hari '.$hari;
        $sppgNama = Regulasi::setting('sppg_nama', 'SPPG');
        $sppgId = Regulasi::setting('sppg_id', '');

        return view('exports.label_ompreng', [
            'batch' => $detail['batch'],
            'calc' => $detail['calc'],
            'menuNama' => $menuNama,
            'sppgNama' => $sppgNama,
            'sppgId' => $sppgId,
        ]);
    }

    /** Simpan satu baris pemantauan suhu makanan (Masak / Pendinginan / Pemorsian) + 3 ulangan × 3 titik + foto. */
    public function storeSuhuMakanan(Request $r)
    {
        $this->normNumeric($r, ['suhu_ruang', 'u1_t1', 'u1_t2', 'u1_t3', 'u2_t1', 'u2_t2', 'u2_t3', 'u3_t1', 'u3_t2', 'u3_t3']);

        $data = $r->validate([
            'tanggal' => 'required|date',
            'kloter' => 'nullable|integer|min:1|max:10',
            'tahap' => 'required|in:masak,pendinginan,pemorsian',
            'kategori_menu' => 'required|string|max:40',
            'nama_menu' => 'required|string|max:140',
            'waktu_mulai' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'waktu_selesai' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'suhu_ruang' => 'nullable|numeric|min:-50|max:80',
            'u1_waktu' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'u1_t1' => 'nullable|numeric|min:-50|max:200',
            'u1_t2' => 'nullable|numeric|min:-50|max:200',
            'u1_t3' => 'nullable|numeric|min:-50|max:200',
            'u1_foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'u2_waktu' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'u2_t1' => 'nullable|numeric|min:-50|max:200',
            'u2_t2' => 'nullable|numeric|min:-50|max:200',
            'u2_t3' => 'nullable|numeric|min:-50|max:200',
            'u2_foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'u3_waktu' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'u3_t1' => 'nullable|numeric|min:-50|max:200',
            'u3_t2' => 'nullable|numeric|min:-50|max:200',
            'u3_t3' => 'nullable|numeric|min:-50|max:200',
            'u3_foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'catatan' => 'nullable|string|max:500',
        ]);

        $num = fn (string $k) => isset($data[$k]) && $data[$k] !== '' ? (float) $data[$k] : null;
        $u1Rata = SuhuHaccp::rataTitik($num('u1_t1'), $num('u1_t2'), $num('u1_t3'));
        $u2Rata = SuhuHaccp::rataTitik($num('u2_t1'), $num('u2_t2'), $num('u2_t3'));
        $u3Rata = SuhuHaccp::rataTitik($num('u3_t1'), $num('u3_t2'), $num('u3_t3'));
        $rataAkhir = $u3Rata ?? $u2Rata ?? $u1Rata;
        $durasi = GoldenHour::diffMinutes($data['waktu_mulai'] ?? null, $data['waktu_selesai'] ?? null);
        $eval = SuhuHaccp::evaluasiSuhuMakanan($data['tahap'], $data['kategori_menu'], $rataAkhir, $durasi, $num('suhu_ruang'));

        $foto1 = $this->simpanFoto($r, 'u1_foto', 'mkn_u1');
        $foto2 = $this->simpanFoto($r, 'u2_foto', 'mkn_u2');
        $foto3 = $this->simpanFoto($r, 'u3_foto', 'mkn_u3');

        DB::table('suhu_makanan_log')->insert([
            'tanggal' => $data['tanggal'],
            'kloter' => (int) ($data['kloter'] ?? 1),
            'tahap' => $data['tahap'],
            'kategori_menu' => $data['kategori_menu'],
            'nama_menu' => $data['nama_menu'],
            'waktu_mulai' => $data['waktu_mulai'] ?? null,
            'waktu_selesai' => $data['waktu_selesai'] ?? null,
            'durasi_menit' => $durasi,
            'suhu_ruang' => $num('suhu_ruang'),
            'u1_waktu' => $data['u1_waktu'] ?? null, 'u1_t1' => $num('u1_t1'), 'u1_t2' => $num('u1_t2'), 'u1_t3' => $num('u1_t3'), 'u1_rata' => $u1Rata, 'u1_foto' => $foto1,
            'u2_waktu' => $data['u2_waktu'] ?? null, 'u2_t1' => $num('u2_t1'), 'u2_t2' => $num('u2_t2'), 'u2_t3' => $num('u2_t3'), 'u2_rata' => $u2Rata, 'u2_foto' => $foto2,
            'u3_waktu' => $data['u3_waktu'] ?? null, 'u3_t1' => $num('u3_t1'), 'u3_t2' => $num('u3_t2'), 'u3_t3' => $num('u3_t3'), 'u3_rata' => $u3Rata, 'u3_foto' => $foto3,
            'status' => $eval['status'],
            'catatan' => ! empty($data['catatan']) ? $data['catatan'] : $eval['pesan'],
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Jika terdeteksi deviasi CCP, sinkronkan otomatis ke haccp_log agar muncul di notifikasi pengawas.
        if ($eval['status'] === 'deviasi') {
            DB::table('haccp_log')->insert([
                'tanggal' => $data['tanggal'],
                'titik_kontrol' => 'Suhu '.(SuhuHaccp::TAHAP_LABELS[$data['tahap']] ?? $data['tahap']).' · '.$data['nama_menu'],
                'batas' => $data['tahap'] === 'masak' ? '≥ 75 °C' : ($data['tahap'] === 'pendinginan' ? '≤ 60 mnt · > 60 °C' : '≥ 60 °C'),
                'nilai' => ($rataAkhir !== null ? number_format($rataAkhir, 1, ',', '.').' °C' : '—').($durasi !== null ? ' ('.$durasi.' mnt)' : ''),
                'status' => 'deviasi',
                'tindakan' => ! empty($data['catatan']) ? $data['catatan'] : $eval['pesan'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->bumpCache();
        }

        return redirect('/haccp?tab=suhu&tanggal='.$data['tanggal'])
            ->with($eval['status'] === 'deviasi' ? 'galat' : 'ok', 'Suhu '.$data['nama_menu'].' dicatat ('.$eval['pesan'].').');
    }

    /** Hapus baris suhu makanan (termasuk berkas fotonya jika ada). */
    public function deleteSuhuMakanan(Request $r, int $id)
    {
        $row = DB::table('suhu_makanan_log')->find($id);
        $this->assertCanDelete($row);
        foreach (['u1_foto', 'u2_foto', 'u3_foto'] as $f) {
            if (! empty($row->$f)) {
                Storage::disk('public')->delete($row->$f);
            }
        }
        DB::table('suhu_makanan_log')->where('id', $id)->delete();
        $tgl = SuhuHaccp::safeDate($r->input('tanggal'), (string) ($row->tanggal ?? now()->toDateString()));

        return redirect('/haccp?tab=suhu&tanggal='.$tgl)->with('ok', 'Catatan suhu makanan dihapus.');
    }

    /** Simpan catatan distribusi & suhu tiba di sekolah (Tabel I.d Pilot Project BGN). */
    public function storeDistribusi(Request $r)
    {
        $this->normNumeric($r, ['suhu_tiba']);

        $data = $r->validate([
            'tanggal' => 'required|date',
            'lokasi_id' => 'nullable|integer',
            'nama_sekolah' => 'required|string|max:140',
            'waktu_berangkat' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'waktu_tiba' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'suhu_tiba' => 'nullable|numeric|min:-50|max:150',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'catatan' => 'nullable|string|max:500',
        ]);

        $durasi = GoldenHour::diffMinutes($data['waktu_berangkat'] ?? null, $data['waktu_tiba'] ?? null);
        $suhu = isset($data['suhu_tiba']) && $data['suhu_tiba'] !== '' ? (float) $data['suhu_tiba'] : null;
        $status = 'aman';
        if ($durasi !== null && $durasi > 45) {
            $status = 'deviasi';
        } elseif (($durasi !== null && $durasi > 30) || ($suhu !== null && $suhu < 60.0)) {
            $status = 'peringatan';
        }

        $foto = $this->simpanFoto($r, 'foto', 'dist');

        DB::table('suhu_distribusi_log')->insert([
            'tanggal' => $data['tanggal'],
            'lokasi_id' => ! empty($data['lokasi_id']) ? (int) $data['lokasi_id'] : null,
            'nama_sekolah' => $data['nama_sekolah'],
            'waktu_berangkat' => $data['waktu_berangkat'] ?? null,
            'waktu_tiba' => $data['waktu_tiba'] ?? null,
            'durasi_menit' => $durasi,
            'suhu_tiba' => $suhu,
            'foto' => $foto,
            'status' => $status,
            'catatan' => $data['catatan'] ?? null,
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/haccp?tab=suhu&tanggal='.$data['tanggal'])->with('ok', 'Data keberangkatan & suhu tiba di '.$data['nama_sekolah'].' disimpan.');
    }

    /** Simpan Kendala & Catatan di Lapangan (Bagian II Pilot Project BGN). */
    public function storeCatatanHarian(Request $r)
    {
        $data = $r->validate([
            'tanggal' => 'required|date',
            'kendala' => 'nullable|string|max:2000',
        ]);

        DB::table('haccp_catatan_harian')->updateOrInsert(
            ['tanggal' => $data['tanggal']],
            ['kendala' => $data['kendala'] ?? '', 'user_id' => auth()->id(), 'updated_at' => now(), 'created_at' => now()]
        );

        return redirect('/haccp?tab=suhu&tanggal='.$data['tanggal'])->with('ok', 'Kendala & catatan lapangan harian disimpan.');
    }

    /** Simpan Log Suhu Ruang / Freezer / Chiller / Gudang Kering 2x sehari (Modul 1 & SOP #22/#38). */
    public function storeSuhuRuang(Request $r)
    {
        $this->normNumeric($r, ['suhu', 'kelembapan']);
        $jenisKeys = implode(',', array_keys(SuhuHaccp::RUANG_RULES));

        $data = $r->validate([
            'tanggal' => 'required|date',
            'periode' => 'nullable|string|max:40',
            'jenis_ruang' => 'required|in:'.$jenisKeys,
            'nama_unit' => 'required|string|max:80',
            'sesi' => 'required|in:1,2',
            'jam' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'suhu' => 'nullable|numeric|min:-50|max:80',
            'kelembapan' => 'nullable|numeric|min:0|max:100',
            'libur' => 'nullable|boolean',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'catatan' => 'nullable|string|max:400',
        ]);

        $libur = (bool) ($data['libur'] ?? false);
        $suhu = (! $libur && isset($data['suhu']) && $data['suhu'] !== '') ? (float) $data['suhu'] : null;
        $kelembapan = (! $libur && isset($data['kelembapan']) && $data['kelembapan'] !== '') ? (float) $data['kelembapan'] : null;
        if (! $libur && $suhu === null) {
            return back()->with('galat', 'Isi angka suhu (°C) atau centang hari LIBUR.');
        }

        $eval = SuhuHaccp::evaluasiSuhuRuang($data['jenis_ruang'], $suhu, $libur, $kelembapan);
        $foto = $libur ? null : $this->simpanFoto($r, 'foto', 'ruang');

        $rowInsert = [
            'tanggal' => $data['tanggal'],
            'periode' => ! empty($data['periode']) ? $data['periode'] : 'Periode 1',
            'jenis_ruang' => $data['jenis_ruang'],
            'nama_unit' => $data['nama_unit'],
            'sesi' => (int) $data['sesi'],
            'jam' => $libur ? null : (! empty($data['jam']) ? $data['jam'] : now()->format('H:i')),
            'suhu' => $suhu,
            'foto' => $foto,
            'libur' => $libur,
            'status' => $eval['status'],
            'catatan' => ! empty($data['catatan']) ? $data['catatan'] : ($libur ? 'LIBUR' : $eval['pesan']),
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('suhu_ruang_log', 'kelembapan')) {
            $rowInsert['kelembapan'] = $kelembapan;
        }
        DB::table('suhu_ruang_log')->insert($rowInsert);

        if ($eval['status'] === 'deviasi') {
            $nilaiTxt = number_format((float) $suhu, 1, ',', '.').' °C'.($kelembapan !== null ? ' · RH '.number_format($kelembapan, 0, ',', '.').'%' : '');
            DB::table('haccp_log')->insert([
                'tanggal' => $data['tanggal'],
                'titik_kontrol' => 'Suhu '.$data['nama_unit'],
                'batas' => SuhuHaccp::RUANG_RULES[$data['jenis_ruang']]['batas_label'] ?? 'Sesuai SOP',
                'nilai' => $nilaiTxt,
                'status' => 'deviasi',
                'tindakan' => ! empty($data['catatan']) ? $data['catatan'] : $eval['pesan'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->bumpCache();
        }

        return redirect('/haccp?tab=ruang&jenis='.$data['jenis_ruang'])
            ->with($eval['status'] === 'deviasi' ? 'galat' : 'ok', 'Log suhu '.$data['nama_unit'].' disimpan ('.$eval['pesan'].').');
    }

    /** Hapus log suhu ruang. */
    public function deleteSuhuRuang(Request $r, int $id)
    {
        $row = DB::table('suhu_ruang_log')->find($id);
        $this->assertCanDelete($row);
        if (! empty($row->foto)) {
            Storage::disk('public')->delete($row->foto);
        }
        DB::table('suhu_ruang_log')->where('id', $id)->delete();
        $jenis = array_key_exists((string) $r->jenis, SuhuHaccp::RUANG_RULES) ? (string) $r->jenis : 'freezer';

        return redirect('/haccp?tab=ruang&jenis='.$jenis)->with('ok', 'Log suhu ruang dihapus.');
    }

    /** Simpan kalibrasi alat ukur (Termometer Ice Point 0 °C & Timbangan, SOP #21). */
    public function storeKalibrasi(Request $r)
    {
        $this->normNumeric($r, ['nilai_acuan', 'nilai_ukur', 'batas_toleransi']);

        $data = $r->validate([
            'tanggal' => 'required|date',
            'waktu' => ['nullable', 'regex:/^([01]?\d|2[0-3]):[0-5]\d$/'],
            'jenis_alat' => 'required|in:termometer,timbangan_digital,timbangan_duduk',
            'nama_merek' => 'required|string|max:120',
            'kapasitas' => 'nullable|string|max:40',
            'nilai_acuan' => 'required|numeric|min:-50|max:50000',
            'nilai_ukur' => 'required|numeric|min:-50|max:50000',
            'batas_toleransi' => 'nullable|numeric|min:0.01|max:500',
            'tindakan' => 'nullable|string|max:400',
        ]);

        $tol = isset($data['batas_toleransi']) && $data['batas_toleransi'] !== '' ? (float) $data['batas_toleransi'] : null;
        $eval = SuhuHaccp::evaluasiKalibrasi($data['jenis_alat'], (float) $data['nilai_acuan'], (float) $data['nilai_ukur'], $tol);

        DB::table('kalibrasi_alat_log')->insert([
            'tanggal' => $data['tanggal'],
            'waktu' => ! empty($data['waktu']) ? $data['waktu'] : now()->format('H:i'),
            'jenis_alat' => $data['jenis_alat'],
            'nama_merek' => $data['nama_merek'],
            'kapasitas' => $data['kapasitas'] ?? null,
            'nilai_acuan' => (float) $data['nilai_acuan'],
            'nilai_ukur' => (float) $data['nilai_ukur'],
            'selisih' => $eval['selisih'],
            'batas_toleransi' => $eval['toleransi'],
            'hasil' => $eval['hasil'],
            'tindakan' => ! empty($data['tindakan']) ? $data['tindakan'] : ($eval['hasil'] === 'akurat' ? 'Lolos pemeriksaan alat ukur' : 'Tandai tidak akurat & dilarang dipakai sampai dikalibrasi ulang'),
            'petugas' => auth()->user()?->name,
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/haccp?tab=kalibrasi')
            ->with($eval['hasil'] === 'akurat' ? 'ok' : 'galat', 'Kalibrasi '.$data['nama_merek'].' dicatat: '.strtoupper(str_replace('_', ' ', $eval['hasil'])).' (selisih '.$eval['selisih'].').');
    }

    /** Simpan catatan Bank Sampel Makanan ≥ 100g, 2–8 °C selama 3 hari (SOP #23). */
    public function storeSampel(Request $r)
    {
        $this->normNumeric($r, ['suhu_simpan']);

        $data = $r->validate([
            'tanggal' => 'required|date',
            'pengantaran_ke' => 'required|integer|min:1|max:5',
            'nama_makanan' => 'required|string|max:140',
            'berat_gram' => 'required|integer|min:50|max:2000',
            'suhu_simpan' => 'required|numeric|min:-50|max:50',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'catatan' => 'nullable|string|max:400',
        ]);

        $foto = $this->simpanFoto($r, 'foto', 'sampel');
        $sampai = Carbon::parse($data['tanggal'])->addDays(3)->toDateString();

        DB::table('bank_sampel_log')->insert([
            'tanggal' => $data['tanggal'],
            'pengantaran_ke' => (int) $data['pengantaran_ke'],
            'nama_makanan' => $data['nama_makanan'],
            'berat_gram' => (int) $data['berat_gram'],
            'suhu_simpan' => (float) $data['suhu_simpan'],
            'disimpan_sampai' => $sampai,
            'status' => 'tersimpan',
            'foto' => $foto,
            'petugas' => auth()->user()?->name,
            'catatan' => $data['catatan'] ?? null,
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/haccp?tab=organoleptik')->with('ok', 'Bank sampel disimpan (disimpan 3 hari hingga '.$sampai.').');
    }

    /** Perbarui status bank sampel (tersimpan / dimusnahkan / diuji_lab). */
    public function updateStatusSampel(Request $r, int $id)
    {
        $data = $r->validate(['status' => 'required|in:tersimpan,dimusnahkan,diuji_lab']);
        DB::table('bank_sampel_log')->where('id', $id)->update(['status' => $data['status'], 'updated_at' => now()]);

        return redirect('/haccp?tab=organoleptik')->with('ok', 'Status bank sampel diperbarui.');
    }

    /** Simpan Uji Organoleptik (skor 1–5 Warna, Aroma, Rasa, Tekstur — Modul 1 & SOP #23). */
    public function storeOrganoleptik(Request $r)
    {
        $data = $r->validate([
            'tanggal' => 'required|date',
            'tahap' => 'required|in:saat_penerimaan,sebelum_antar,saat_tiba,sebelum_konsumsi',
            'lokasi_nama' => 'nullable|string|max:120',
            'nama_makanan' => 'required|string|max:140',
            'skor_warna' => 'required|integer|min:1|max:5',
            'skor_aroma' => 'required|integer|min:1|max:5',
            'skor_rasa' => 'required|integer|min:1|max:5',
            'skor_tekstur' => 'required|integer|min:1|max:5',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'keterangan' => 'nullable|string|max:400',
        ]);

        $minSkor = min((int) $data['skor_warna'], (int) $data['skor_aroma'], (int) $data['skor_rasa'], (int) $data['skor_tekstur']);
        $kesimpulan = $minSkor <= 2 ? 'tidak_aman' : 'aman';
        $foto = $this->simpanFoto($r, 'foto', 'org');

        DB::table('organoleptik_log')->insert([
            'tanggal' => $data['tanggal'],
            'tahap' => $data['tahap'],
            'lokasi_nama' => ! empty($data['lokasi_nama']) ? $data['lokasi_nama'] : 'Dapur SPPG',
            'nama_makanan' => $data['nama_makanan'],
            'skor_warna' => (int) $data['skor_warna'],
            'skor_aroma' => (int) $data['skor_aroma'],
            'skor_rasa' => (int) $data['skor_rasa'],
            'skor_tekstur' => (int) $data['skor_tekstur'],
            'kesimpulan' => $kesimpulan,
            'foto' => $foto,
            'petugas' => auth()->user()?->name,
            'keterangan' => $data['keterangan'] ?? null,
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/haccp?tab=organoleptik')
            ->with($kesimpulan === 'aman' ? 'ok' : 'galat', 'Uji organoleptik '.$data['nama_makanan'].' disimpan: '.($kesimpulan === 'aman' ? 'AMAN DIKONSUMSI' : 'TIDAK AMAN — JANGAN DISTRIBUSIKAN (SOP #27)').'.');
    }

    /** Simpan kelengkapan Rencana HACCP 12 Langkah (Tim, Konfirmasi Diagram, Validasi, Revisi). */
    public function updateRencanaMeta(Request $r)
    {
        $data = $r->validate([
            'periode_dari' => 'required|date',
            'periode_sampai' => 'required|date',
            'tim_nama' => 'nullable|array|max:20',
            'tim_nama.*' => 'nullable|string|max:120',
            'tim_jabatan' => 'nullable|array|max:20',
            'tim_jabatan.*' => 'nullable|string|max:120',
            'tim_tugas' => 'nullable|array|max:20',
            'tim_tugas.*' => 'nullable|string|max:200',
            'tim_pelatihan' => 'nullable|array|max:20',
            'tim_pelatihan.*' => 'nullable|string|max:160',
            'diagram_dikonfirmasi_tgl' => 'nullable|date',
            'diagram_dikonfirmasi_oleh' => 'nullable|string|max:100',
            'diagram_temuan' => 'nullable|string|max:500',
            'validasi_tgl' => 'nullable|date',
            'validasi_oleh' => 'nullable|string|max:100',
            'validasi_catatan' => 'nullable|string|max:500',
            'revisi_baru' => 'nullable|string|max:300',
        ]);

        $siklus = Siklus::aktif();
        $existing = DB::table('haccp_rencana_meta')->where('siklus_id', $siklus->id)->first();

        $tim = [];
        $names = $data['tim_nama'] ?? [];
        foreach ($names as $i => $nm) {
            if (trim((string) $nm) === '') {
                continue;
            }
            $tim[] = [
                'nama' => trim((string) $nm),
                'jabatan' => trim((string) ($data['tim_jabatan'][$i] ?? 'Anggota Tim HACCP')),
                'tugas' => trim((string) ($data['tim_tugas'][$i] ?? '')),
                'pelatihan' => trim((string) ($data['tim_pelatihan'][$i] ?? '')),
            ];
        }

        $riwayat = [];
        if ($existing && ! empty($existing->riwayat_revisi_json)) {
            $dec = json_decode((string) $existing->riwayat_revisi_json, true);
            if (is_array($dec)) {
                $riwayat = $dec;
            }
        }
        if (! empty($data['revisi_baru'])) {
            $riwayat[] = [
                'tanggal' => now()->toDateString(),
                'oleh' => auth()->user()?->name ?? 'Admin',
                'catatan' => trim((string) $data['revisi_baru']),
            ];
        }

        $payload = [
            'siklus_id' => $siklus->id,
            'periode_dari' => $data['periode_dari'],
            'periode_sampai' => $data['periode_sampai'],
            'tim_json' => ! empty($tim) ? json_encode($tim, JSON_UNESCAPED_UNICODE) : ($existing->tim_json ?? null),
            'diagram_dikonfirmasi_tgl' => $data['diagram_dikonfirmasi_tgl'] ?? null,
            'diagram_dikonfirmasi_oleh' => $data['diagram_dikonfirmasi_oleh'] ?? null,
            'diagram_temuan' => $data['diagram_temuan'] ?? null,
            'validasi_tgl' => $data['validasi_tgl'] ?? null,
            'validasi_oleh' => $data['validasi_oleh'] ?? null,
            'validasi_catatan' => $data['validasi_catatan'] ?? null,
            'riwayat_revisi_json' => ! empty($riwayat) ? json_encode($riwayat, JSON_UNESCAPED_UNICODE) : null,
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('haccp_rencana_meta')->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            DB::table('haccp_rencana_meta')->insert($payload);
        }

        return redirect('/haccp?tab=rencana')->with('ok', 'Data kelengkapan Rencana HACCP 12 Langkah diperbarui.');
    }

    /** Simpan checklist HACCP otomatis (12+ titik SOP BGN) sekaligus untuk satu tanggal (upsert). */
    public function storeChecklistBatch(Request $r)
    {
        $data = $r->validate([
            'tanggal' => 'required|date',
            'items' => 'required|array|min:1|max:40',
            'items.*.template_id' => 'required|integer|exists:haccp_checklist_template,id',
            'items.*.nilai' => 'nullable|string|max:160',
            'items.*.status' => 'required|in:aman,deviasi',
            'items.*.tindakan' => 'nullable|string|max:400',
        ]);

        $tanggal = $data['tanggal'];
        $tplMap = DB::table('haccp_checklist_template')
            ->whereIn('id', collect($data['items'])->pluck('template_id')->all())
            ->get()
            ->keyBy('id');

        $jumlah = 0;
        $deviasiCount = 0;

        DB::transaction(function () use ($data, $tanggal, $tplMap, &$jumlah, &$deviasiCount) {
            foreach ($data['items'] as $it) {
                $tpl = $tplMap->get((int) $it['template_id']);
                if (! $tpl) {
                    continue;
                }
                $status = $it['status'] === 'deviasi' ? 'deviasi' : 'aman';
                $nilai = trim((string) ($it['nilai'] ?? ''));
                if ($nilai === '') {
                    $nilai = $status === 'aman' ? 'Sesuai SOP' : 'Tidak sesuai batas';
                }
                $tindakan = trim((string) ($it['tindakan'] ?? ''));

                $existing = DB::table('haccp_log')
                    ->whereDate('tanggal', $tanggal)
                    ->where('template_id', $tpl->id)
                    ->first();

                $payload = [
                    'tanggal' => $tanggal,
                    'template_id' => $tpl->id,
                    'titik_kontrol' => '['.$tpl->kode.'] '.$tpl->titik_kontrol,
                    'batas' => $tpl->batas,
                    'nilai' => $nilai,
                    'status' => $status,
                    'tindakan' => $tindakan !== '' ? $tindakan : null,
                    'updated_at' => now(),
                ];

                if ($existing) {
                    DB::table('haccp_log')->where('id', $existing->id)->update($payload);
                } else {
                    $payload['created_at'] = now();
                    DB::table('haccp_log')->insert($payload);
                }

                $jumlah++;
                if ($status === 'deviasi') {
                    $deviasiCount++;
                }
            }
        });

        $this->bumpCache();

        return redirect('/haccp?tab=checklist&tanggal='.$tanggal)
            ->with(
                $deviasiCount > 0 ? 'galat' : 'ok',
                'Checklist HACCP harian tersimpan ('.$jumlah.' titik kontrol'.($deviasiCount > 0 ? ', '.$deviasiCount.' deviasi perlu tindakan korektif' : ', semua sesuai SOP').').'
            );
    }

    /** Tambah item template checklist HACCP custom SPPG. */
    public function storeTemplate(Request $r)
    {
        $data = $r->validate([
            'urutan' => 'nullable|integer|min:1|max:99',
            'kode' => 'required|string|max:20',
            'titik_kontrol' => 'required|string|max:140',
            'batas' => 'required|string|max:200',
            'sumber_auto' => 'nullable|in:penerimaan,suhu_ruang,suhu_masak,suhu_pendinginan,suhu_pemorsian,distribusi,kalibrasi,sampel_org',
        ]);

        $urutan = ! empty($data['urutan']) ? (int) $data['urutan'] : ((int) DB::table('haccp_checklist_template')->max('urutan') + 1);
        DB::table('haccp_checklist_template')->insert([
            'urutan' => $urutan,
            'kode' => trim($data['kode']),
            'titik_kontrol' => trim($data['titik_kontrol']),
            'batas' => trim($data['batas']),
            'sumber_auto' => ! empty($data['sumber_auto']) ? $data['sumber_auto'] : null,
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/haccp?tab=checklist#kelola-template')->with('ok', 'Item template checklist HACCP ditambahkan.');
    }

    /** Ubah nama, kode, batas, atau urutan template checklist HACCP. */
    public function updateTemplate(Request $r, int $id)
    {
        $data = $r->validate([
            'urutan' => 'required|integer|min:1|max:99',
            'kode' => 'required|string|max:20',
            'titik_kontrol' => 'required|string|max:140',
            'batas' => 'required|string|max:200',
        ]);

        DB::table('haccp_checklist_template')->where('id', $id)->update([
            'urutan' => (int) $data['urutan'],
            'kode' => trim($data['kode']),
            'titik_kontrol' => trim($data['titik_kontrol']),
            'batas' => trim($data['batas']),
            'updated_at' => now(),
        ]);

        return redirect('/haccp?tab=checklist#kelola-template')->with('ok', 'Template checklist diperbarui.');
    }

    /** Aktifkan / nonaktifkan item template checklist tanpa menghapus riwayat lama. */
    public function toggleTemplate(int $id)
    {
        $row = DB::table('haccp_checklist_template')->find($id);
        abort_if(! $row, 404);
        DB::table('haccp_checklist_template')->where('id', $id)->update([
            'aktif' => ! $row->aktif,
            'updated_at' => now(),
        ]);

        return redirect('/haccp?tab=checklist#kelola-template')->with('ok', 'Status template "'.$row->titik_kontrol.'" diperbarui.');
    }
}
