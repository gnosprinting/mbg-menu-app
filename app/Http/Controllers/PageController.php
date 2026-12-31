<?php

namespace App\Http\Controllers;

use App\Services\Belanja;
use App\Services\Nutrition;
use App\Services\Regulasi;
use App\Services\Siklus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

/**
 * PageController — semua endpoint baca (GET).
 *
 * Controller ini tidak mengubah data. Tugasnya mengambil data dari database,
 * memakai Nutrition/Belanja/Siklus untuk perhitungan, lalu mengirim hasilnya
 * ke Blade. Query yang berat (Beranda, komposisi) memakai cache.
 */
class PageController extends Controller
{
    /** Ambil siklus yang sedang dipakai sesuai pengaturan. */
    private function siklusAktif()
    {
        return Siklus::aktif();
    }

    /** Daftar kategori penerima manfaat, diurutkan sesuai tampilan. */
    private function kategoriList()
    {
        return Nutrition::allKategori();
    }

    /** Nama menu untuk satu hari pada siklus tertentu. */
    private function menuNama(int $hari, ?int $siklusId = null): string
    {
        return DB::table('menu_hari')->where('siklus_id', $siklusId ?? $this->siklusAktif()->id)
            ->where('hari', $hari)->value('nama') ?? '—';
    }

    /** Profil gram per kategori, dipakai untuk gramasi otomatis di form menu. */
    private function profiles(): array
    {
        return Nutrition::allProfiles();
    }

    /** Resolve kategori dari request dengan fallback aman ke SD13 / baris pertama. */
    private function resolveKategori($id = null)
    {
        $all = Nutrition::allKategori();
        $kat = $id ? $all->firstWhere('id', (int) $id) : null;
        if (! $kat) {
            $kat = $all->firstWhere('kode', 'SD13') ?? $all->first();
        }
        abort_if(! $kat, 404, 'Master kategori belum tersedia.');

        return $kat;
    }

    /** Ringkasan dashboard: menu, gizi, belanja, stok kritis, dan penerima; di-cache 10 menit. */
    public function beranda(Request $r)
    {
        $siklus = $this->siklusAktif();
        $panjang = max(1, (int) $siklus->jumlah_hari);
        $hari = (int) ($r->hari ?: min(3, $panjang));
        if ($hari < 1 || $hari > $panjang) {
            $hari = min(3, $panjang);
        }
        $v = (int) Cache::get('mbg.cache_version', 1);
        $modeReg = Regulasi::mode();
        $key = "beranda:v{$v}:m{$modeReg}:s{$siklus->id}:h{$hari}";

        // Simpan sebagai JSON, bukan serialisasi objek: aman dari incomplete class
        // saat cache dibaca oleh proses lain.
        $raw = Cache::get($key);
        $data = is_string($raw) ? (json_decode($raw, true) ?: []) : [];

        if (empty($data['menu']) || ! isset($data['chart'])) {
            $data = (function () use ($siklus, $hari, $panjang) {
            $penerima = Belanja::totalPenerima();
            $pagu = (int) DB::table('lokasi')->where('aktif', true)->sum('pagu_harian');
            $belanja = Belanja::perKategoriHariIni($hari, $siklus->id);
            $sd = $this->resolveKategori();

            $menuRows = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', '<=', $panjang)
                ->orderBy('hari')->get();
            $mbCounts = $menuRows->isEmpty() ? collect() : DB::table('menu_bahan')
                ->whereIn('menu_hari_id', $menuRows->pluck('id')->all())
                ->selectRaw('menu_hari_id, COUNT(*) as n')->groupBy('menu_hari_id')
                ->pluck('n', 'menu_hari_id');

            $menu = $menuRows->map(function ($m) use ($sd, $siklus, $mbCounts) {
                $k = Nutrition::komposisi($sd->id, $m->hari, $siklus->id);
                $m->energi = $k['total']['energi'];
                $m->capaian = $k['pct']['energi'];
                $m->capaian_kh = $k['pct']['kh'];
                $m->jumlah_bahan = (int) ($mbCounts[$m->id] ?? 0);

                return $m;
            });

            $chart = [];
            for ($h = 1; $h <= $panjang; $h++) {
                $k = Nutrition::komposisi($sd->id, $h, $siklus->id);
                $chart[] = [
                    'hari' => $h,
                    'energi' => round((float) ($k['pct']['energi'] ?? 0), 1),
                    'kh' => round((float) ($k['pct']['kh'] ?? 0), 1),
                ];
            }

            $stokKritis = DB::table('stok_item')->whereColumn('stok', '<', 'minimum')->orderBy('stok')->limit(4)->get();
            $pmTerpicu = $this->deteksiAlergi($hari);
            $penggantiTerisi = 0;
            if (! empty($pmTerpicu) && \Illuminate\Support\Facades\Schema::hasTable('pengganti_alergi')) {
                $ids = collect($pmTerpicu)->pluck('id')->all();
                $penggantiTerisi = DB::table('pengganti_alergi')
                    ->where('siklus_id', $siklus->id)->where('hari', $hari)
                    ->whereIn('pm_alergi_id', $ids)->count();
            }
            $avg = collect($belanja['rows'])->avg('capaian') ?? 0;

            $c3 = Nutrition::komposisi($sd->id, $hari, $siklus->id);
            $e3 = max($c3['total']['energi'], 1);
            $dist = [
                'protein' => $c3['total']['protein'] * 4 / $e3 * 100,
                'lemak' => $c3['total']['lemak'] * 9 / $e3 * 100,
                'kh' => $c3['total']['kh'] * 4 / $e3 * 100,
            ];

            return [
                'siklus' => (array) $siklus,
                'hari' => $hari,
                'penerima' => $penerima,
                'pagu' => $pagu,
                'belanja' => $belanja,
                'menu' => $menu->map(fn ($m) => (array) $m)->all(),
                'chart' => $chart,
                'stokKritis' => $stokKritis->map(fn ($s) => (array) $s)->all(),
                'pmTerpicu' => is_iterable($pmTerpicu) ? collect($pmTerpicu)->map(fn ($p) => (array) $p)->all() : $pmTerpicu,
                'penggantiTerisi' => $penggantiTerisi,
                'avg' => $avg,
                'sd' => (array) $sd,
                'dist' => $dist,
                'c3' => $c3,
                'anggaranBgn' => Regulasi::isBaru() ? Regulasi::ringkasanAnggaran($hari, $siklus->id) : null,
            ];
            })();

            // Normalisasi: Collection/objek menjadi array murni sebelum JSON.
            $data = json_decode(json_encode($data), true);
            Cache::put($key, json_encode($data), 600);
        }

        // Hidrasi ulang menjadi objek agar view tidak berubah.
        $data['siklus'] = (object) $data['siklus'];
        $data['sd'] = (object) $data['sd'];
        $data['menu'] = collect($data['menu'])->map(fn ($m) => (object) $m);
        $data['penerima']['per_kategori'] = collect($data['penerima']['per_kategori'] ?? []);
        $data['stokKritis'] = collect($data['stokKritis'])->map(fn ($s) => (object) $s);
        if (is_array($data['pmTerpicu'])) {
            $data['pmTerpicu'] = collect($data['pmTerpicu'])->map(fn ($p) => (object) $p);
        }

        $data['modeBaru'] = Regulasi::isBaru();
        $data['regulasi'] = Regulasi::config();
        $data['anggaranBgn'] = $data['anggaranBgn'] ?? ($data['modeBaru'] ? Regulasi::ringkasanAnggaran($hari, $siklus->id) : null);
        $data['slhs'] = $data['modeBaru'] ? Regulasi::statusSlhs() : null;

        return view('beranda', $data);
    }

    /** Halaman siklus menu: daftar hari, bahan, filter tanggal, dan tambahan 3B. */
    public function siklus(Request $r)
    {
        $siklus = $this->siklusAktif();
        $opsi = Siklus::opsi();
        $pola = Siklus::pola();
        $jumlah = Siklus::panjang();
        $sd = DB::table('kategori')->where('kode', 'SD13')->first();

        // Batasi hari sesuai panjang siklus aktif; filter tanggal opsional.
        $q = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', '<=', $jumlah);
        if ($r->dari) {
            $q->whereDate('tanggal', '>=', $r->dari);
        }
        if ($r->sampai) {
            $q->whereDate('tanggal', '<=', $r->sampai);
        }
        $menuRows = $q->orderBy('hari')->get();
        $mbGrouped = $menuRows->isEmpty() ? collect() : DB::table('menu_bahan as mb')
            ->join('bahan as b', 'b.id', '=', 'mb.bahan_id')
            ->whereIn('mb.menu_hari_id', $menuRows->pluck('id')->all())
            ->orderBy('mb.id')
            ->get(['mb.id', 'mb.menu_hari_id', 'mb.gram', 'mb.peran', 'b.nama'])
            ->groupBy('menu_hari_id');
        $menu = $menuRows->map(function ($m) use ($sd, $siklus, $mbGrouped) {
            $m->items = $mbGrouped->get($m->id, collect());
            $m->energi = Nutrition::komposisi($sd->id, $m->hari, $siklus->id)['total']['energi'];

            return $m;
        });

        // Hanya bahan mentah + bumbu wajib; nama olahan disaring lewat kata kunci.
        // Tujuannya agar dropdown berisi bahan yang benar-benar dibeli dapur.
        $bumbuWajib = ['Garam beryodium', 'Kecap manis', 'Minyak kelapa sawit', 'Gula putih'];
        $olahan = ['goreng', 'rebus', 'kukus', 'bakar', 'panggang', 'tumis', 'keripik', 'kerupuk',
            'biskuit', 'kue', 'roti', 'sambal', 'masakan', 'kaleng', 'asin', 'manisan', 'selai',
            'sirup', 'dodol', 'bubur', 'instan', 'kemasan'];
        $bahan = DB::table('bahan')
            ->where(function ($q) use ($olahan, $bumbuWajib) {
                $q->where(function ($w) use ($olahan) {
                    $w->where('mentah', 1);
                    foreach ($olahan as $k) {
                        $w->where('nama', 'not like', '%'.$k.'%');
                    }
                })->orWhereIn('nama', $bumbuWajib);
            })
            ->orderBy('nama')->get(['id', 'nama', 'kelompok', 'mentah']);
        $profiles = $this->profiles();
        $kategori = $this->kategoriList();
        $base = $this->profiles()[$sd->id];
        $kategori3b = DB::table('kategori')->whereIn('kode', ['HAMIL', 'MENYUSUI', 'PRE'])
            ->orderBy('urutan')->get();
        // Tambahan 3B diambil per menu/kategori agar bisa tampil sebagai chip.
        $tambahan = DB::table('menu_tambahan as mt')
            ->join('menu_hari as mh', 'mh.id', '=', 'mt.menu_hari_id')
            ->join('kategori as k', 'k.id', '=', 'mt.kategori_id')
            ->join('bahan as b', 'b.id', '=', 'mt.bahan_id')
            ->where('mh.siklus_id', $siklus->id)
            ->where('mh.hari', '<=', $jumlah)
            ->whereIn('mt.kategori_id', $kategori3b->pluck('id')->all())
            ->orderBy('mh.hari')->orderBy('k.urutan')->orderBy('b.nama')
            ->get(['mt.id', 'mt.menu_hari_id', 'mh.hari', 'mt.gram', 'mt.metode', 'mt.catatan',
                'k.id as kategori_id', 'k.kode', 'k.nama as kategori',
                'b.id as bahan_id', 'b.nama as bahan', 'b.satuan']);

        return view('siklus_menu', compact('siklus', 'menu', 'bahan', 'jumlah', 'opsi', 'pola', 'profiles', 'kategori', 'base', 'kategori3b', 'tambahan'));
    }

    /** Detail satu hari menu beserta bahan dan komposisi gizinya. */
    public function siklusDetail(int $id)
    {
        $m = DB::table('menu_hari')->find($id);
        abort_if(! $m, 404);
        $items = DB::table('menu_bahan as mb')->join('bahan as b', 'b.id', '=', 'mb.bahan_id')
            ->where('mb.menu_hari_id', $id)->orderBy('mb.id')
            ->get(['mb.id', 'mb.gram', 'mb.peran', 'b.nama', 'b.kelompok', 'b.energi', 'b.protein']);
        $sd = DB::table('kategori')->where('kode', 'SD13')->first();
        $komp = Nutrition::komposisi($sd->id, $m->hari, $m->siklus_id);
        $tambahan = DB::table('menu_tambahan as mt')
            ->join('kategori as k', 'k.id', '=', 'mt.kategori_id')
            ->join('bahan as b', 'b.id', '=', 'mt.bahan_id')
            ->where('mt.menu_hari_id', $id)
            ->orderBy('k.urutan')->orderBy('b.nama')
            ->get(['mt.id', 'mt.gram', 'mt.metode', 'mt.catatan', 'k.nama as kategori', 'b.nama as bahan', 'b.satuan']);

        return view('siklus_detail', compact('m', 'items', 'komp', 'sd', 'tambahan'));
    }

    /** Tabel komposisi gizi satu kategori pada satu hari. */
    public function komposisi(Request $r)
    {
        $kategori = $this->kategoriList();
        $kat = $this->resolveKategori($r->kategori);
        $siklus = $this->siklusAktif();
        // Hari di luar siklus aktif dikembalikan ke hari 1 agar URL tidak error.
        $hari = (int) ($r->hari ?: 1);
        if ($hari < 1 || $hari > $siklus->jumlah_hari) {
            $hari = 1;
        }
        $data = Nutrition::komposisi($kat->id, $hari, $siklus->id);
        $menuNama = $this->menuNama($hari, $siklus->id);
        $modeBaru = Regulasi::isBaru();
        $ggl = $modeBaru ? Regulasi::cekGgl($data, (bool) $kat->khusus) : null;

        return view('komposisi', compact('kategori', 'kat', 'hari', 'data', 'menuNama', 'modeBaru', 'ggl') + ['jumlah' => $siklus->jumlah_hari]);
    }

    /** Capaian gizi seluruh kategori pada satu hari. */
    public function capaian(Request $r)
    {
        $kategori = $this->kategoriList();
        $kat = $this->resolveKategori($r->kategori);
        $siklus = $this->siklusAktif();
        $hari = (int) ($r->hari ?: 1);
        if ($hari < 1 || $hari > $siklus->jumlah_hari) {
            $hari = 1;
        }
        $data = Nutrition::komposisi($kat->id, $hari, $siklus->id);
        $targetPersen = (int) (DB::table('pengaturan')->where('kunci', 'target_persen')->value('nilai') ?? 30);

        $semua = $kategori->map(function ($k) use ($hari, $siklus) {
            $c = Nutrition::komposisi($k->id, $hari, $siklus->id);
            $k->energi = $c['total']['energi'];
            $k->protein = $c['total']['protein'];
            $k->pct = $c['pct']['energi'];
            $k->status = Nutrition::status($c['pct']['energi']);

            return $k;
        });

        return view('capaian', compact('kategori', 'kat', 'hari', 'data', 'semua', 'targetPersen') + ['jumlah' => $siklus->jumlah_hari]);
    }

    /** Kebutuhan bahan dan biaya untuk satu kategori/hari/sejumlah porsi. */
    public function kebutuhan(Request $r)
    {
        $kategori = $this->kategoriList();
        $kat = $this->resolveKategori($r->kategori);
        $siklus = $this->siklusAktif();
        $hari = (int) ($r->hari ?: 1);
        if ($hari < 1 || $hari > $siklus->jumlah_hari) {
            $hari = 1;
        }
        $porsi = max(1, min(100000, (int) ($r->porsi ?: 100)));
        $keb = Belanja::kebutuhan($kat->id, $hari, $porsi, $siklus->id);
        $modeBaru = Regulasi::isBaru();
        $paguSatuan = Regulasi::paguBahanPerPorsi($kat);
        $pagu = (int) round($porsi * $paguSatuan);
        $paguSemua = (int) DB::table('lokasi')->where('aktif', true)->sum('pagu_harian');
        $penerima = Belanja::totalPenerima();
        $semua = Belanja::perKategoriHariIni($hari, $siklus->id);
        $anggaranBgn = $modeBaru ? Regulasi::ringkasanAnggaran($hari, $siklus->id) : null;

        return view('kebutuhan', compact('kategori', 'kat', 'hari', 'porsi', 'keb', 'pagu', 'paguSatuan', 'paguSemua', 'penerima', 'semua', 'modeBaru', 'anggaranBgn') + ['jumlah' => $siklus->jumlah_hari]);
    }

    /** Halaman gabungan pemeriksaan alergi dan aturan/varian. */
    public function alergi(Request $r)
    {
        $siklus = $this->siklusAktif();
        $jumlah = $siklus->jumlah_hari;
        $hari = (int) ($r->hari ?: 3);
        if ($hari < 1 || $hari > $jumlah) {
            $hari = 1;
        }
        $tab = in_array($r->tab, ['periksa', 'aturan'], true) ? $r->tab : 'periksa';
        $pm = DB::table('pm_alergi as p')
            ->leftJoin('kategori as k', 'k.id', '=', 'p.kategori_id')
            ->join('lokasi as l', 'l.id', '=', 'p.lokasi_id')
            ->orderBy('p.nama')->get(['p.*', 'l.nama as lokasi', 'k.nama as kategori']);
        $alergenPmMap = $pm->isEmpty() ? collect() : DB::table('alergen_pm as ap')
            ->join('alergen as a', 'a.id', '=', 'ap.alergen_id')
            ->whereIn('ap.pm_alergi_id', $pm->pluck('id')->all())
            ->get(['ap.pm_alergi_id', 'a.nama'])
            ->groupBy('pm_alergi_id');
        $pm = $pm->map(function ($p) use ($alergenPmMap) {
            $p->alergen = $alergenPmMap->get($p->id, collect())->pluck('nama')->all();

            return $p;
        });
        // Hasil pemeriksaan: hanya PM yang alergennya benar-benar ada di menu hari itu.
        $terpicu = $tab === 'periksa' ? $this->deteksiAlergi($hari) : [];
        $lokasi = DB::table('lokasi')->orderBy('nama')->get();
        $alergen = DB::table('alergen')->orderBy('nama')->get();
        $kategori = $this->kategoriList();
        $menu = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', $hari)->first();
        $pengganti = ($tab === 'periksa' && \Illuminate\Support\Facades\Schema::hasTable('pengganti_alergi'))
            ? DB::table('pengganti_alergi')->where('siklus_id', $siklus->id)->where('hari', $hari)->get()->keyBy('pm_alergi_id')
            : collect();
        $v = $tab === 'aturan' ? $this->varianData() : ['aturan' => collect(), 'pre' => null, 'menuPre' => [], 'natriumMax' => 600];
        $modeBaru = Regulasi::isBaru();
        $regulasi = Regulasi::config();
        $porsi3b = $tab === 'aturan' ? DB::table('penerima_kategori as pk')->join('kategori as k', 'k.id', '=', 'pk.kategori_id')
            ->whereNull('pk.berlaku_sampai')->whereIn('k.kode', Regulasi::KODE_3B)->sum('pk.jumlah') : 0;

        return view('alergi', array_merge(
            compact('pm', 'terpicu', 'lokasi', 'alergen', 'hari', 'menu', 'kategori', 'tab', 'pengganti', 'modeBaru', 'regulasi', 'porsi3b') + ['jumlah' => $jumlah],
            $v
        ));
    }

    /** Cocokkan alergen penerima dengan bahan menu (termasuk tambahan 3B) dalam query batch. */
    private function deteksiAlergi(int $hari): array
    {
        $mh = DB::table('menu_hari')->where('siklus_id', $this->siklusAktif()->id)->where('hari', $hari)->first();
        if (! $mh) {
            return [];
        }
        $pmList = DB::table('pm_alergi')->get();
        if ($pmList->isEmpty()) {
            return [];
        }

        $bahanMenuIds = DB::table('menu_bahan')->where('menu_hari_id', $mh->id)->pluck('bahan_id');
        $tambahanByKat = DB::table('menu_tambahan')->where('menu_hari_id', $mh->id)
            ->get(['kategori_id', 'bahan_id'])->groupBy('kategori_id');
        $semuaBahanIds = $bahanMenuIds->merge($tambahanByKat->flatten()->pluck('bahan_id'))->unique()->values();

        if ($semuaBahanIds->isEmpty()) {
            return [];
        }

        $alergenByBahan = DB::table('alergen_bahan as ab')
            ->join('alergen as a', 'a.id', '=', 'ab.alergen_id')
            ->join('bahan as b', 'b.id', '=', 'ab.bahan_id')
            ->whereIn('ab.bahan_id', $semuaBahanIds)
            ->get(['ab.bahan_id', 'a.id as alergen_id', 'a.nama as alergen', 'b.nama as bahan'])
            ->groupBy('bahan_id');

        $alergenByPm = DB::table('alergen_pm')
            ->whereIn('pm_alergi_id', $pmList->pluck('id')->all())
            ->get(['pm_alergi_id', 'alergen_id'])
            ->groupBy('pm_alergi_id');

        $hasil = [];
        foreach ($pmList as $p) {
            $pmAlergenIds = $alergenByPm->get($p->id, collect())->pluck('alergen_id')->all();
            if (empty($pmAlergenIds)) {
                continue;
            }
            $bahanPm = $bahanMenuIds->merge(
                $tambahanByKat->get($p->kategori_id, collect())->pluck('bahan_id')
            )->unique();

            $bentrokBahan = [];
            $bentrokAlergen = [];
            foreach ($bahanPm as $bid) {
                foreach ($alergenByBahan->get($bid, collect()) as $ab) {
                    if (in_array($ab->alergen_id, $pmAlergenIds, true)) {
                        $bentrokBahan[$ab->bahan] = true;
                        $bentrokAlergen[$ab->alergen] = true;
                    }
                }
            }
            if (! empty($bentrokBahan)) {
                $p->bahan = array_keys($bentrokBahan);
                $p->alergen = array_keys($bentrokAlergen);
                $hasil[] = $p;
            }
        }

        return $hasil;
    }

    /** Stok bahan, perkiraan pemakaian lintas kategori, mutasi terakhir, dan PO. */
    public function stok(Request $r)
    {
        $siklus = $this->siklusAktif();
        $jumlah = max(1, (int) $siklus->jumlah_hari);
        $hari = (int) ($r->hari ?: min(3, $jumlah));
        if ($hari < 1 || $hari > $jumlah) {
            $hari = min(3, $jumlah);
        }

        // Urutkan dari rasio stok/minimum terkecil: barang paling kritis di atas.
        $items = DB::table('stok_item')->orderByRaw('stok / NULLIF(minimum,0) ASC')->get();
        $penerima = Belanja::totalPenerima();
        $pakai = Belanja::kebutuhanSemuaHari($hari, $siklus->id);
        $alias = ['beras' => 'beras putih'];

        $items = $items->map(function ($i) use ($pakai, $alias) {
            $kunci = mb_strtolower(trim($i->nama));
            $alt = $alias[$kunci] ?? null;
            $i->terpakai = (float) ($pakai[$kunci] ?? ($alt !== null ? ($pakai[$alt] ?? 0) : 0));
            $i->sisa = (float) $i->stok - $i->terpakai;

            return $i;
        });

        $mutasi = DB::table('stok_mutasi as m')->join('stok_item as i', 'i.id', '=', 'm.stok_item_id')
            ->orderByDesc('m.tanggal')->orderByDesc('m.id')->limit(8)
            ->get(['m.*', 'i.nama', 'i.satuan']);

        $po = DB::table('po')->orderByDesc('id')->limit(8)->get();
        $poIds = $po->pluck('id')->all();
        $poItems = empty($poIds) ? collect() : DB::table('po_item')->whereIn('po_id', $poIds)->get()->groupBy('po_id');
        $poUsers = DB::table('users')->pluck('name', 'id');
        $fefo = \App\Services\SuhuHaccp::fefoAlerts(12);

        return view('stok', compact('items', 'mutasi', 'penerima', 'po', 'poItems', 'poUsers', 'hari', 'jumlah', 'fefo'));
    }

    /** Catatan sisa makanan per kelompok pangan dengan filter rentang tanggal. */
    public function sisa(Request $r)
    {
        $rentang = in_array($r->rentang, ['hari', '14', '30', 'semua'], true) ? $r->rentang : 'hari';
        $q = DB::table('sisa_makanan');
        if ($rentang === 'hari') {
            $q->whereDate('tanggal', now()->toDateString());
        } elseif ($rentang === '14') {
            $q->whereDate('tanggal', '>=', now()->subDays(13)->toDateString());
        } elseif ($rentang === '30') {
            $q->whereDate('tanggal', '>=', now()->subDays(29)->toDateString());
        }

        $rows = $q->selectRaw('kelompok, SUM(disajikan) as disajikan, SUM(sisa) as sisa')
            ->groupBy('kelompok')
            ->orderByRaw("CASE kelompok WHEN 'Karbohidrat' THEN 1 WHEN 'Protein hewani' THEN 2 WHEN 'Protein nabati' THEN 3 WHEN 'Sayur' THEN 4 WHEN 'Buah' THEN 5 ELSE 6 END")
            ->get();
        $totalSaji = (float) $rows->sum('disajikan');
        $totalSisa = (float) $rows->sum('sisa');
        $pct = $totalSaji > 0 ? $totalSisa / $totalSaji * 100 : 0;

        return view('sisa', compact('rows', 'totalSaji', 'totalSisa', 'pct', 'rentang'));
    }

    /** Master lokasi/penerima dengan periode aktif dan jumlah PM alergi per kategori (batch). */
    public function masterPenerima()
    {
        $alergiPerKat = DB::table('pm_alergi')
            ->selectRaw('lokasi_id, kategori_id, COUNT(*) as n')
            ->groupBy('lokasi_id', 'kategori_id')->get()
            ->mapWithKeys(fn ($r) => [$r->lokasi_id.':'.$r->kategori_id => (int) $r->n]);

        $alergiPerLok = DB::table('pm_alergi')
            ->selectRaw('lokasi_id, COUNT(*) as n')->groupBy('lokasi_id')->pluck('n', 'lokasi_id');

        $barisPerLok = DB::table('penerima_kategori as pk')
            ->join('kategori as k', 'k.id', '=', 'pk.kategori_id')
            ->whereNull('pk.berlaku_sampai')
            ->orderBy('k.urutan')
            ->get(['pk.id', 'pk.lokasi_id', 'pk.jumlah', 'pk.berlaku_dari', 'k.nama as kategori', 'k.id as kategori_id'])
            ->groupBy('lokasi_id');

        $lokasi = DB::table('lokasi')->orderBy('nama')->get()->map(function ($l) use ($barisPerLok, $alergiPerKat, $alergiPerLok) {
            $l->baris = $barisPerLok->get($l->id, collect())->map(function ($b) use ($l, $alergiPerKat) {
                $b->alergi = $alergiPerKat[$l->id.':'.$b->kategori_id] ?? 0;

                return $b;
            });
            $l->total = $l->baris->sum('jumlah');
            $l->alergi = (int) ($alergiPerLok[$l->id] ?? 0);

            return $l;
        });
        $total = Belanja::totalPenerima();
        $kategori = $this->kategoriList();

        return view('master_penerima', compact('lokasi', 'total', 'kategori'));
    }

    /** Detail satu baris penerima dan riwayat periodenya. */
    public function penerimaDetail(int $id)
    {
        $row = DB::table('penerima_kategori as pk')->join('kategori as k', 'k.id', '=', 'pk.kategori_id')
            ->join('lokasi as l', 'l.id', '=', 'pk.lokasi_id')
            ->where('pk.id', $id)->first(['pk.*', 'k.nama as kategori', 'l.nama as lokasi']);
        abort_if(! $row, 404);
        $kategori = $this->kategoriList();
        $pmTerkait = DB::table('pm_alergi')->where('lokasi_id', $row->lokasi_id)->where('kategori_id', $row->kategori_id)->count();
        $riwayat = DB::table('penerima_kategori')->where('lokasi_id', $row->lokasi_id)
            ->where('kategori_id', $row->kategori_id)->orderByDesc('berlaku_dari')->orderByDesc('id')->get();

        return view('penerima_detail', compact('row', 'kategori', 'pmTerkait', 'riwayat'));
    }

    /** Master bahan dengan pencarian, filter kelompok, dan pagination. */
    public function masterBahan(Request $r)
    {
        $q = DB::table('bahan');
        if ($r->q) {
            $q->where('nama', 'like', '%'.$r->q.'%');
        }
        if ($r->kelompok) {
            $q->where('kelompok', $r->kelompok);
        }
        $bahan = $q->orderBy('nama')->paginate(25)->withQueryString();
        $pageIds = $bahan->getCollection()->pluck('id')->all();
        $mbCounts = empty($pageIds) ? collect() : DB::table('menu_bahan')->whereIn('bahan_id', $pageIds)
            ->selectRaw('bahan_id, COUNT(*) as n')->groupBy('bahan_id')->pluck('n', 'bahan_id');
        $mtCounts = empty($pageIds) ? collect() : DB::table('menu_tambahan')->whereIn('bahan_id', $pageIds)
            ->selectRaw('bahan_id, COUNT(*) as n')->groupBy('bahan_id')->pluck('n', 'bahan_id');
        $alCounts = empty($pageIds) ? collect() : DB::table('alergen_bahan')->whereIn('bahan_id', $pageIds)
            ->selectRaw('bahan_id, COUNT(*) as n')->groupBy('bahan_id')->pluck('n', 'bahan_id');

        $bahan->getCollection()->transform(function ($b) use ($mbCounts, $mtCounts, $alCounts) {
            $b->dipakai = (int) ($mbCounts[$b->id] ?? 0) + (int) ($mtCounts[$b->id] ?? 0);
            $b->alergen_n = (int) ($alCounts[$b->id] ?? 0);
            $b->terkunci = $b->dipakai > 0 || $b->alergen_n > 0 || $b->nama === 'Beras putih';

            return $b;
        });
        $kelompokList = DB::table('bahan')->select('kelompok')->distinct()->orderBy('kelompok')->pluck('kelompok');
        $total = DB::table('bahan')->count();

        return view('master_bahan', compact('bahan', 'kelompokList', 'total'));
    }

    /** Detail bahan, riwayat versi, alergen, dan pemakaian di menu. */
    public function bahanDetail(int $id)
    {
        $b = DB::table('bahan')->find($id);
        abort_if(! $b, 404);
        $dipakai = DB::table('menu_bahan')->where('bahan_id', $id)->count();
        $dipakaiTambahan = DB::table('menu_tambahan')->where('bahan_id', $id)->count();
        $terpakaiMenu = DB::table('menu_bahan as mb')->join('menu_hari as m', 'm.id', '=', 'mb.menu_hari_id')
            ->where('mb.bahan_id', $id)->orderBy('m.hari')
            ->get(['m.hari', 'm.nama as menu', 'mb.gram', 'mb.peran']);
        $riwayat = DB::table('bahan_versi')->where('bahan_id', $id)
            ->orderByDesc('berlaku_dari')->orderByDesc('id')->get();
        $alergen = DB::table('alergen_bahan as ab')->join('alergen as a', 'a.id', '=', 'ab.alergen_id')
            ->where('ab.bahan_id', $id)->pluck('a.nama');

        return view('bahan_detail', compact('b', 'dipakai', 'dipakaiTambahan', 'riwayat', 'alergen', 'terpakaiMenu'));
    }

    /** Daftar kategori, jumlah penerima aktif, dan profil porsi (batch). */
    public function masterKategori()
    {
        $penerimaMap = Belanja::penerimaAktifMap();
        $profilMap = DB::table('profil_porsi')->get()->keyBy('kategori_id');
        $kategori = $this->kategoriList()->map(function ($k) use ($penerimaMap, $profilMap) {
            $k->penerima = (int) ($penerimaMap[$k->id] ?? 0);
            $k->profil = $profilMap->get($k->id);

            return $k;
        });

        return view('master_kategori', compact('kategori'));
    }

    /** Daftar alergen dan jumlah relasinya ke PM/bahan (batch). */
    public function masterAlergen()
    {
        $pmCounts = DB::table('alergen_pm')->selectRaw('alergen_id, COUNT(*) as n')->groupBy('alergen_id')->pluck('n', 'alergen_id');
        $bahanCounts = DB::table('alergen_bahan')->selectRaw('alergen_id, COUNT(*) as n')->groupBy('alergen_id')->pluck('n', 'alergen_id');
        $alergen = DB::table('alergen')->orderBy('nama')->get()->map(function ($a) use ($pmCounts, $bahanCounts) {
            $a->dipakai = (int) ($pmCounts[$a->id] ?? 0);
            $a->bahan = (int) ($bahanCounts[$a->id] ?? 0);

            return $a;
        });

        return view('master_alergen', compact('alergen'));
    }

    /** Audit log dengan filter kata/peran dan ringkasan. */
    public function audit(Request $r)
    {
        $cari = trim((string) $r->q);
        $peran = trim((string) $r->peran);
        $q = DB::table('audit_log');

        if ($peran !== '') {
            $q->where('peran', $peran);
        }

        // Cari di semua kolom teks; setiap kata harus cocok (AND),
        // wildcard % dan _ di-escape agar tidak mengubah pola.
        if ($cari !== '') {
            foreach (preg_split('/\s+/', $cari) as $kata) {
                $w = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $kata).'%';
                $q->where(function ($sub) use ($w) {
                    $sub->where('user_nama', 'like', $w)
                        ->orWhere('peran', 'like', $w)
                        ->orWhere('modul', 'like', $w)
                        ->orWhere('target', 'like', $w)
                        ->orWhere('detail', 'like', $w)
                        ->orWhere('ip', 'like', $w);
                });
            }
        }

        $log = $q->orderByDesc('id')->paginate(40)->withQueryString();
        $filter = $cari !== '' || $peran !== '';
        $ringkas = [
            'total' => $filter ? $log->total() : DB::table('audit_log')->count(),
            'semua' => DB::table('audit_log')->count(),
            'hari' => DB::table('audit_log')->whereDate('created_at', now()->toDateString())->count(),
            'user' => DB::table('audit_log')->distinct('user_nama')->count('user_nama'),
        ];

        return view('audit', compact('log', 'ringkas', 'filter', 'cari'));
    }

    /** Halaman sumber data TKPI, DBMP, dan harga acuan. */
    public function sumber()
    {
        $sumber = DB::table('sumber_data')->orderBy('kode')->get();
        $perKelompok = DB::table('bahan')->selectRaw('kelompok, COUNT(*) as n')->groupBy('kelompok')->orderByDesc('n')->get();
        $totalBahan = DB::table('bahan')->count();
        $dbmpBahan = DB::table('dbmp')->orderBy('golongan')->orderBy('nama')->get();
        $golongan = DB::table('dbmp')->selectRaw('golongan, COUNT(*) as n')->groupBy('golongan')->orderBy('golongan')->get();
        $hargaAcuan = DB::table('harga_acuan')->orderBy('kategori')->orderBy('komoditas')->get();
        $bahanTanpaHarga = DB::table('bahan')->where('harga', '<=', 0)->count();

        return view('sumber', compact('sumber', 'perKelompok', 'totalBahan', 'dbmpBahan', 'golongan', 'hargaAcuan', 'bahanTanpaHarga'));
    }

    /** Halaman pusat laporan/ekspor dengan parameter dinamis dan riwayat unduhan asli. */
    public function laporan(Request $r)
    {
        $kategori = $this->kategoriList();
        $kat = $this->resolveKategori($r->kategori);
        $siklus = $this->siklusAktif();
        $jumlah = max(1, (int) $siklus->jumlah_hari);
        $hari = (int) ($r->hari ?: 1);
        if ($hari < 1 || $hari > $jumlah) {
            $hari = 1;
        }
        $porsi = max(1, min(100000, (int) ($r->porsi ?: 100)));
        $rentang = in_array($r->rentang, ['hari', '14', '30', 'semua'], true) ? $r->rentang : '30';
        $riwayat = \Illuminate\Support\Facades\Schema::hasTable('riwayat_unduhan')
            ? DB::table('riwayat_unduhan')->orderByDesc('id')->limit(30)->get()
            : collect();
        $modeBaru = Regulasi::isBaru();
        $lokasi = DB::table('lokasi')->where('aktif', true)->orderBy('nama')->get();

        return view('laporan', compact('kategori', 'kat', 'hari', 'jumlah', 'porsi', 'rentang', 'riwayat', 'modeBaru', 'lokasi'));
    }

    /** Pencarian global cepat (JSON) untuk bilah pencarian header ⌘K. */
    public function cari(Request $r)
    {
        $q = trim((string) $r->q);
        $hasil = [];
        $halaman = [
            ['judul' => 'Beranda', 'sub' => 'Ringkasan harian SPPG', 'url' => '/', 'jenis' => 'Halaman'],
            ['judul' => 'Siklus Menu', 'sub' => 'Daftar hari & resep siklus', 'url' => '/siklus', 'jenis' => 'Halaman'],
            ['judul' => 'Kebutuhan Bahan', 'sub' => 'Belanja, BDD, buffer & pagu', 'url' => '/kebutuhan', 'jenis' => 'Halaman'],
            ['judul' => 'Alergi & Varian', 'sub' => 'Deteksi PM alergi & preeklampsia', 'url' => '/alergi', 'jenis' => 'Halaman'],
            ['judul' => 'Stok & PO', 'sub' => 'Stok bahan, mutasi & purchase order', 'url' => '/stok', 'jenis' => 'Halaman'],
            ['judul' => 'HACCP', 'sub' => 'Checklist titik kendali, suhu & deviasi', 'url' => '/haccp', 'jenis' => 'Halaman'],
            ['judul' => 'Penerimaan Bahan (Modul 1)', 'sub' => 'SOP BGN penerimaan 9 komoditas, BPOM/Halal & FEFO', 'url' => '/haccp?tab=penerimaan', 'jenis' => 'Halaman'],
            ['judul' => 'Sisa Makanan', 'sub' => 'Pemantauan sisa per kelompok pangan', 'url' => '/sisa', 'jenis' => 'Halaman'],
            ['judul' => 'Laporan', 'sub' => 'Ekspor PDF & Excel', 'url' => '/laporan', 'jenis' => 'Halaman'],
        ];
        if (\App\Services\Akses::boleh('gizi.lihat')) {
            $halaman[] = ['judul' => 'Komposisi & Gizi', 'sub' => 'Tabel komposisi TKPI per kategori', 'url' => '/komposisi', 'jenis' => 'Halaman'];
            $halaman[] = ['judul' => 'Capaian Gizi', 'sub' => 'Target AKG & status semua kategori', 'url' => '/capaian', 'jenis' => 'Halaman'];
        }
        if (\App\Services\Akses::boleh('master.lihat')) {
            $halaman[] = ['judul' => 'Master Penerima', 'sub' => 'Lokasi & jumlah penerima', 'url' => '/master-penerima', 'jenis' => 'Master'];
        }
        if (\App\Services\Akses::boleh('gizi.tulis')) {
            $halaman[] = ['judul' => 'Master Bahan', 'sub' => 'Daftar bahan TKPI & harga', 'url' => '/master-bahan', 'jenis' => 'Master'];
            $halaman[] = ['judul' => 'Master Kategori', 'sub' => 'AKG & profil gramasi', 'url' => '/master-kategori', 'jenis' => 'Master'];
            $halaman[] = ['judul' => 'Master Alergen', 'sub' => 'Pemetaan alergen', 'url' => '/master-alergen', 'jenis' => 'Master'];
        }
        if (\App\Services\Akses::boleh('sumber.lihat')) {
            $halaman[] = ['judul' => 'Data Sumber', 'sub' => 'TKPI, DBMP & harga acuan pasar', 'url' => '/sumber', 'jenis' => 'Data'];
        }
        if (\App\Services\Akses::boleh('pengaturan.lihat')) {
            $halaman[] = ['judul' => 'Pengaturan', 'sub' => 'Identitas SPPG, logo, pola siklus', 'url' => '/pengaturan', 'jenis' => 'Sistem'];
        }

        if ($q === '') {
            return response()->json(array_slice($halaman, 0, 8));
        }

        $ql = mb_strtolower($q);
        foreach ($halaman as $h) {
            if (str_contains(mb_strtolower($h['judul'].' '.$h['sub']), $ql)) {
                $hasil[] = $h;
            }
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $siklus = $this->siklusAktif();
        foreach (DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('nama', 'like', $like)->orderBy('hari')->limit(5)->get() as $m) {
            $hasil[] = ['judul' => 'Hari '.$m->hari.' · '.$m->nama, 'sub' => 'Menu siklus aktif', 'url' => '/siklus/'.$m->id, 'jenis' => 'Menu'];
        }
        if (\App\Services\Akses::boleh('gizi.tulis')) {
            foreach (DB::table('bahan')->where('nama', 'like', $like)->orderBy('nama')->limit(6)->get() as $b) {
                $hasil[] = ['judul' => $b->nama, 'sub' => $b->kelompok.' · Rp '.number_format((int) $b->harga, 0, ',', '.').'/'.$b->satuan, 'url' => '/master-bahan/'.$b->id, 'jenis' => 'Bahan'];
            }
        }

        return response()->json(array_slice($hasil, 0, 12));
    }

    /** Daftar pengguna dan lokasi tugasnya. */
    public function pengguna()
    {
        $users = DB::table('users as u')->leftJoin('lokasi as l', 'l.id', '=', 'u.lokasi_id')
            ->orderBy('u.name')->get(['u.*', 'l.nama as lokasi']);
        $lokasiList = DB::table('lokasi')->orderBy('nama')->get();

        return view('pengguna', compact('users', 'lokasiList'));
    }

    /** Data pengguna untuk halaman ubah. */
    public function penggunaDetail(int $id)
    {
        $u = DB::table('users')->find($id);
        abort_if(! $u, 404);
        $lokasi = DB::table('lokasi')->orderBy('nama')->get();

        return view('pengguna_detail', compact('u', 'lokasi'));
    }

    /** Alias lama: arahkan ke tab aturan alergi. */
    public function varian()
    {
        return redirect('/alergi?tab=aturan');
    }

    /** Data aturan alergi per kategori + varian preeklampsia (dipakai halaman gabungan). */
    private function varianData(): array
    {
        // Aturan alergi per kategori diturunkan dari PM alergi + master alergen (bukan data statis).
        $aturan = DB::table('pm_alergi as p')
            ->join('kategori as k', 'k.id', '=', 'p.kategori_id')
            ->join('alergen_pm as ap', 'ap.pm_alergi_id', '=', 'p.id')
            ->join('alergen as a', 'a.id', '=', 'ap.alergen_id')
            ->selectRaw('k.id as kategori_id, k.nama as kategori, a.id as alergen_id, a.nama as alergen, COUNT(DISTINCT p.id) as pm')
            ->groupBy('k.id', 'k.nama', 'a.id', 'a.nama')->orderBy('k.nama')->get();

        $alergenIds = $aturan->pluck('alergen_id')->unique()->all();
        $bahanByAlergen = empty($alergenIds) ? collect() : DB::table('alergen_bahan as ab')
            ->join('bahan as b', 'b.id', '=', 'ab.bahan_id')
            ->whereIn('ab.alergen_id', $alergenIds)
            ->orderBy('b.nama')
            ->get(['ab.alergen_id', 'b.nama'])
            ->groupBy('alergen_id');
        $pmByKat = DB::table('pm_alergi')->selectRaw('kategori_id, COUNT(*) as n')
            ->groupBy('kategori_id')->pluck('n', 'kategori_id');

        foreach ($aturan as $a) {
            $a->bahan = $bahanByAlergen->get($a->alergen_id, collect())->pluck('nama')->take(6)->all();
            $a->lokasi = (int) ($pmByKat[$a->kategori_id] ?? 0);
        }

        // Varian preeklampsia memakai kategori khusus dan batas natrium dari pengaturan.
        $pre = Nutrition::allKategori()->firstWhere('khusus', 1);
        $natriumMax = (float) Regulasi::setting('natrium_max', 600);
        $menuPre = [];
        if ($pre) {
            $siklus = $this->siklusAktif();
            $namaByHari = DB::table('menu_hari')->where('siklus_id', $siklus->id)->pluck('nama', 'hari');
            for ($h = 1; $h <= Siklus::panjang(); $h++) {
                $k = Nutrition::komposisi($pre->id, $h, $siklus->id);
                if (($k['total']['energi'] ?? 0) <= 0) {
                    continue;
                }
                $menuPre[] = [
                    'hari' => $h,
                    'menu' => $namaByHari[$h] ?? '—',
                    'energi' => $k['total']['energi'],
                    'natrium' => $k['total']['natrium'],
                    'aman' => $k['total']['natrium'] <= $natriumMax,
                ];
            }
        }

        return compact('aturan', 'pre', 'menuPre', 'natriumMax');
    }

    /** Halaman profil & ganti kata sandi mandiri untuk seluruh peran. */
    public function profil()
    {
        $user = auth()->user();
        $lokasiNama = $user && $user->lokasi_id
            ? (DB::table('lokasi')->where('id', $user->lokasi_id)->value('nama') ?: 'Semua lokasi')
            : 'Semua lokasi';

        return view('profil', compact('user', 'lokasiNama'));
    }

    /** Halaman pengaturan umum dan pola siklus. */
    public function pengaturan()
    {
        $settings = DB::table('pengaturan')->pluck('nilai', 'kunci')->all();
        $kategori = $this->kategoriList();
        $lokasi = DB::table('lokasi')->orderBy('nama')->get();
        $pola = Siklus::pola();
        $panjang = Siklus::panjang();
        $opsi = Siklus::opsi();
        $siklusAktif = Siklus::aktif();
        $regulasi = Regulasi::config();
        $slhs = Regulasi::statusSlhs();
        $backups = (auth()->user()?->peran === 'admin' && ! \App\Services\Demo::enabled())
            ? \App\Console\Commands\BackupDatabase::listBackups()
            : [];

        return view('pengaturan', compact('settings', 'kategori', 'lokasi', 'pola', 'panjang', 'opsi', 'siklusAktif', 'regulasi', 'slhs', 'backups'));
    }
}
