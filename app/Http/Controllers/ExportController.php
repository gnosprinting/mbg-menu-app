<?php

namespace App\Http\Controllers;

use App\Services\Belanja;
use App\Services\Nutrition;
use App\Services\Regulasi;
use App\Services\Siklus;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * ExportController — ekspor laporan ke PDF dan Excel.
 *
 * Data diambil dari service yang sama dengan halaman web agar angka laporan
 * konsisten. PDF dirender dari Blade oleh Dompdf; Excel memakai PhpSpreadsheet
 * lalu file sementara dihapus setelah dikirim. Setiap unduhan dicatat ke
 * riwayat_unduhan agar tampil di halaman Laporan.
 */
class ExportController extends Controller
{
    /** Normalisasi parameter kategori/hari/porsi dari request secara aman. */
    private function ctx(Request $r): array
    {
        $kat = $r->kategori ? DB::table('kategori')->find((int) $r->kategori) : null;
        if (! $kat) {
            $kat = DB::table('kategori')->where('kode', 'SD13')->first()
                ?? DB::table('kategori')->orderBy('urutan')->first();
        }
        abort_if(! $kat, 404, 'Kategori tidak ditemukan.');

        $maks = max(1, Siklus::panjang());
        $hari = (int) ($r->hari ?: 1);
        if ($hari < 1 || $hari > $maks) {
            $hari = 1;
        }
        $porsi = max(1, min(100000, (int) ($r->porsi ?: 100)));

        return [$kat, $hari, $porsi];
    }

    /** Ambil identitas kop surat, ambang perhitungan, dan konfigurasi regulasi BGN. */
    private function kop(): array
    {
        $s = DB::table('pengaturan')->pluck('nilai', 'kunci')->all();
        $reg = Regulasi::config();

        return [
            'nama' => $s['sppg_nama'] ?? 'SPPG',
            'sppg_id' => $reg['sppg_id'],
            'yayasan' => $s['sppg_yayasan'] ?? '',
            'alamat' => $s['sppg_alamat'] ?? '',
            'telepon' => $s['sppg_telepon'] ?? '',
            'email' => $s['sppg_email'] ?? '',
            'logo_b64' => \App\Services\SuhuHaccp::fotoBase64($s['logo'] ?? null),
            'target_persen' => (int) ($s['target_persen'] ?? 30),
            'buffer_belanja' => (int) ($s['buffer_belanja'] ?? 10),
            'mode_baru' => $reg['mode_regulasi'] === Regulasi::MODE_BARU,
            'jadwal_3b' => $reg['jadwal_3b'],
            'kepala_sppg_nama' => $reg['kepala_sppg_nama'],
            'ahli_gizi_nama' => $reg['ahli_gizi_nama'],
            'akuntan_nama' => $reg['akuntan_nama'],
            'slhs' => Regulasi::statusSlhs(),
        ];
    }

    /** Catat riwayat unduhan laporan ke database. */
    private function catatUnduhan(string $berkas, string $jenis, string $periode, int $ukuran): void
    {
        if (! Schema::hasTable('riwayat_unduhan')) {
            return;
        }
        $u = auth()->user();
        DB::table('riwayat_unduhan')->insert([
            'berkas' => $berkas,
            'jenis' => $jenis,
            'periode' => $periode,
            'ukuran' => $ukuran,
            'user_id' => $u?->id,
            'user_nama' => $u?->name ?? 'Sistem',
            'created_at' => now(),
        ]);
    }

    /** Render view menjadi PDF A4 dan kirim sebagai attachment. */
    /** Sanitasi nama berkas ekspor untuk mencegah injeksi header Content-Disposition. */
    private function safeFilename(string $filename): string
    {
        return preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'laporan.bin';
    }

    /** Render view PDF dengan Dompdf (akses file lokal saja, tanpa skrip/remote). */
    private function pdf(string $view, array $data, string $filename, string $periode, string $orientasi = 'landscape')
    {
        $filename = $this->safeFilename($filename);
        $data['kop'] = $this->kop();
        $html = view($view, $data)->render();
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', $orientasi);
        $pdf->render();
        $out = $pdf->output();
        $this->catatUnduhan($filename, 'PDF', $periode, strlen($out));

        return response($out, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** Netralkan potensi Excel Formula Injection lalu kirim XLSX dari memori tanpa meninggalkan berkas temp. */
    private function xlsx(Spreadsheet $s, string $filename, string $periode)
    {
        $filename = $this->safeFilename($filename);

        foreach ($s->getAllSheets() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(true);
                foreach ($cellIterator as $cell) {
                    $val = $cell->getValue();
                    if (is_string($val) && preg_match('/^[\s]*[=+\-@\t\r]/', $val)) {
                        $cell->setValueExplicit("'".$val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    }
                }
            }
        }

        $stream = fopen('php://temp', 'r+b');
        (new Xlsx($s))->save($stream);
        rewind($stream);
        $bytes = (string) stream_get_contents($stream);
        fclose($stream);

        $this->catatUnduhan($filename, 'Excel', $periode, strlen($bytes));

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** Ekspor tabel komposisi gizi ke PDF. */
    public function komposisiPdf(Request $r)
    {
        [$kat, $hari] = $this->ctx($r);
        $data = Nutrition::komposisi($kat->id, $hari);
        $menu = DB::table('menu_hari')->where('siklus_id', Siklus::aktif()->id)->where('hari', $hari)->value('nama') ?? '—';

        return $this->pdf('exports.komposisi', compact('kat', 'hari', 'data', 'menu'),
            'Komposisi_'.$kat->kode.'_H'.$hari.'.pdf', $kat->kode.' · Hari '.$hari);
    }

    /** Ekspor capaian gizi semua kategori ke PDF (A4 portrait rapi 1 halaman). */
    public function capaianPdf(Request $r)
    {
        [$kat, $hari] = $this->ctx($r);
        $data = Nutrition::komposisi($kat->id, $hari);
        $menu = DB::table('menu_hari')->where('siklus_id', Siklus::aktif()->id)->where('hari', $hari)->value('nama') ?? '—';
        $semua = DB::table('kategori')->orderBy('urutan')->get()->map(function ($k) use ($hari) {
            $c = Nutrition::komposisi($k->id, $hari);
            $k->energi = $c['total']['energi'];
            $k->protein = $c['total']['protein'];
            $k->pct = $c['pct']['energi'];
            $k->status = Nutrition::status($c['pct']['energi']);

            return $k;
        });

        return $this->pdf('exports.capaian', compact('kat', 'hari', 'data', 'semua', 'menu'),
            'Capaian_'.$kat->kode.'_H'.$hari.'.pdf', $kat->kode.' · Hari '.$hari, 'portrait');
    }

    /** Ekspor capaian gizi ke Excel. */
    public function capaianXlsx(Request $r)
    {
        [$kat, $hari] = $this->ctx($r);
        $kop = $this->kop();
        $data = Nutrition::komposisi($kat->id, $hari);
        $semua = DB::table('kategori')->orderBy('urutan')->get()->map(function ($k) use ($hari) {
            $c = Nutrition::komposisi($k->id, $hari);
            $k->energi = $c['total']['energi'];
            $k->protein = $c['total']['protein'];
            $k->pct = $c['pct']['energi'];
            $k->status = Nutrition::status($c['pct']['energi']);

            return $k;
        });

        $s = new Spreadsheet();
        $sh = $s->getActiveSheet();
        $sh->setTitle('Capaian');
        $sh->fromArray(['Capaian Gizi — '.$kat->nama.' — Hari '.$hari.' — '.$kop['nama']], null, 'A1');
        $sh->mergeCells('A1:E1');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sh->fromArray(['Zat gizi', 'AKG/hari', 'Target '.$kop['target_persen'].'%', 'Hasil', 'Capaian %'], null, 'A3');
        $sh->getStyle('A3:E3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A3:E3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');

        $row = 4;
        foreach ([['Energi', 'energi', 'akg_energi', 0], ['Protein', 'protein', 'akg_protein', 1], ['Lemak', 'lemak', 'akg_lemak', 1], ['Karbohidrat', 'kh', 'akg_kh', 1]] as [$lbl, $k, $akg, $d]) {
            $sh->fromArray([$lbl, round($data['target'][$akg], $d), round($data['target'][$k], $d), round($data['total'][$k], $d), round($data['pct'][$k])], null, 'A'.$row);
            $row++;
        }

        $row += 1;
        $sh->fromArray(['Kategori', 'Energi (kkal)', 'Capaian %', 'Protein (g)', 'Status'], null, 'A'.$row);
        $sh->getStyle('A'.$row.':E'.$row)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A'.$row.':E'.$row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');
        $row++;
        foreach ($semua as $k) {
            $sh->fromArray([$k->nama, round($k->energi), round($k->pct), round($k->protein, 1), $k->status], null, 'A'.$row);
            $row++;
        }

        foreach (range('A', 'E') as $col) {
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('B4:E'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return $this->xlsx($s, 'Capaian_'.$kat->kode.'_H'.$hari.'.xlsx', $kat->kode.' · Hari '.$hari);
    }

    /** Ekspor kebutuhan bahan/belanja ke PDF. */
    public function kebutuhanPdf(Request $r)
    {
        [$kat, $hari, $porsi] = $this->ctx($r);
        $keb = Belanja::kebutuhan($kat->id, $hari, $porsi);
        $paguSatuan = Regulasi::paguBahanPerPorsi($kat);
        $pagu = $porsi * $paguSatuan;

        return $this->pdf('exports.kebutuhan', compact('kat', 'hari', 'porsi', 'keb', 'pagu', 'paguSatuan'),
            'Kebutuhan_'.$kat->kode.'_H'.$hari.'.pdf', $kat->kode.' · Hari '.$hari.' · '.$porsi.' porsi');
    }

    /** Ekspor komposisi gizi ke Excel dengan format tabel lengkap (kolom A–M). */
    public function komposisiXlsx(Request $r)
    {
        [$kat, $hari] = $this->ctx($r);
        $kop = $this->kop();
        $data = Nutrition::komposisi($kat->id, $hari);
        $menu = DB::table('menu_hari')->where('siklus_id', Siklus::aktif()->id)->where('hari', $hari)->value('nama') ?? '—';

        $s = new Spreadsheet();
        $sh = $s->getActiveSheet();
        $sh->setTitle('Komposisi');
        $sh->fromArray(['Komposisi & Gizi — '.$kat->nama.' — Hari '.$hari.' ('.$menu.') — '.$kop['nama']], null, 'A1');
        $sh->mergeCells('A1:M1');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $head = ['Bahan', 'Peran / Kelompok', 'SP', 'URT', 'Berat (g)', 'Energi (kkal)', 'Protein (g)', 'Lemak (g)', 'KH (g)', 'Serat (g)', 'Vit A (µg)', 'Vit B (mg)', 'Natrium (mg)'];
        $sh->fromArray($head, null, 'A3');
        $sh->getStyle('A3:M3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A3:M3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');

        $row = 4;
        foreach ($data['rows'] as $b) {
            $nama = $b['nama'].(! empty($b['catatan']) ? ' ('.$b['catatan'].')' : '');
            $peran = $b['peran'] === 'tambahan' ? 'Tambahan 3B' : $b['kelompok'];
            $sh->fromArray([$nama, $peran, $b['sp'], $b['urt'], round($b['gram'], 1),
                round($b['energi'], 0), round($b['protein'], 1), round($b['lemak'], 1),
                round($b['kh'], 1), round($b['serat'] ?? 0, 1), round($b['vit_a'] ?? 0, 1),
                round($b['vit_b'] ?? 0, 2), round($b['natrium'], 0)], null, 'A'.$row);
            $row++;
        }
        $sh->fromArray(['Sub total', '', '', '', round($data['total']['gram'], 1), round($data['total']['energi'], 0),
            round($data['total']['protein'], 1), round($data['total']['lemak'], 1),
            round($data['total']['kh'], 1), round($data['total']['serat'] ?? 0, 1),
            round($data['total']['vit_a'] ?? 0, 1), round($data['total']['vit_b'] ?? 0, 2),
            round($data['total']['natrium'], 0)], null, 'A'.$row);
        $sh->getStyle('A'.$row.':M'.$row)->getFont()->setBold(true);
        $sh->getStyle('A'.$row.':M'.$row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1EBFF');

        $row += 2;
        $sh->fromArray(['Target '.$kop['target_persen'].'% AKG', 'Energi', 'Protein', 'Lemak', 'KH'], null, 'A'.$row);
        $sh->fromArray(['Target', round($data['target']['energi']), round($data['target']['protein'], 1),
            round($data['target']['lemak'], 1), round($data['target']['kh'], 1)], null, 'A'.($row + 1));
        $sh->fromArray(['Capaian %', round($data['pct']['energi']), round($data['pct']['protein']),
            round($data['pct']['lemak']), round($data['pct']['kh'])], null, 'A'.($row + 2));
        $sh->getStyle('A'.$row.':E'.$row)->getFont()->setBold(true);

        foreach (range('A', 'M') as $col) {
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('E4:M'.($row + 2))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return $this->xlsx($s, 'Komposisi_'.$kat->kode.'_H'.$hari.'.xlsx', $kat->kode.' · Hari '.$hari);
    }

    /** Ekspor kebutuhan bahan/belanja ke Excel. */
    public function kebutuhanXlsx(Request $r)
    {
        [$kat, $hari, $porsi] = $this->ctx($r);
        $kop = $this->kop();
        $keb = Belanja::kebutuhan($kat->id, $hari, $porsi);

        $s = new Spreadsheet();
        $sh = $s->getActiveSheet();
        $sh->setTitle('Belanja');
        $sh->fromArray(['Kebutuhan Bahan — '.$kat->nama.' — Hari '.$hari.' — '.$porsi.' porsi (buffer '.$kop['buffer_belanja'].'%)'], null, 'A1');
        $sh->mergeCells('A1:G1');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sh->fromArray(['Bahan', 'Gram/porsi', 'Kebutuhan', 'Satuan', 'Harga satuan', 'Harga/porsi', 'Subtotal'], null, 'A3');
        $sh->getStyle('A3:G3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A3:G3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');

        $row = 4;
        foreach ($keb['rows'] as $b) {
            $sh->fromArray([$b['nama'], round($b['gram_porsi'], 1), round($b['qty'], 2), $b['satuan'],
                $b['harga'], round($b['harga_porsi'], 0), round($b['subtotal'], 0)], null, 'A'.$row);
            $row++;
        }
        $sh->fromArray(['Total', '', '', '', '', '', round($keb['total'], 0)], null, 'A'.$row);
        $sh->getStyle('A'.$row.':G'.$row)->getFont()->setBold(true);
        $sh->getStyle('A'.$row.':G'.$row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1EBFF');
        $paguSatuan = Regulasi::paguBahanPerPorsi($kat);
        $sh->fromArray(['Pagu (Rp '.number_format($paguSatuan, 0, ',', '.').'/porsi)', $porsi * $paguSatuan], null, 'A'.($row + 2));

        foreach (range('A', 'G') as $col) {
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('B4:G'.($row + 2))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return $this->xlsx($s, 'Kebutuhan_'.$kat->kode.'_H'.$hari.'.xlsx', $kat->kode.' · Hari '.$hari.' · '.$porsi.' porsi');
    }

    /** Susun baris laporan alergi sesuai siklus aktif, tambahan 3B, dan menu pengganti. */
    private function alergiRows(int $hari): array
    {
        $siklus = Siklus::aktif();
        $menu = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', $hari)->first();
        $bahanIds = $menu ? DB::table('menu_bahan')->where('menu_hari_id', $menu->id)->pluck('bahan_id') : collect();
        $pengganti = Schema::hasTable('pengganti_alergi')
            ? DB::table('pengganti_alergi')->where('siklus_id', $siklus->id)->where('hari', $hari)->get()->keyBy('pm_alergi_id')
            : collect();

        $rows = [];
        $pmList = DB::table('pm_alergi as p')->leftJoin('kategori as k', 'k.id', '=', 'p.kategori_id')
            ->join('lokasi as l', 'l.id', '=', 'p.lokasi_id')->orderBy('p.nama')
            ->get(['p.*', 'k.nama as kategori', 'l.nama as lokasi']);

        $tambahanByKat = $menu
            ? DB::table('menu_tambahan')->where('menu_hari_id', $menu->id)->get(['kategori_id', 'bahan_id'])->groupBy('kategori_id')
            : collect();
        $allBahanIds = $bahanIds->merge($tambahanByKat->flatten()->pluck('bahan_id'))->unique()->values();
        $alergenByBahan = $allBahanIds->isNotEmpty()
            ? DB::table('alergen_bahan')->whereIn('bahan_id', $allBahanIds)
                ->join('alergen as a', 'a.id', '=', 'alergen_bahan.alergen_id')
                ->join('bahan as b', 'b.id', '=', 'alergen_bahan.bahan_id')
                ->get(['alergen_bahan.bahan_id', 'a.id as alergen_id', 'a.nama as alergen', 'b.nama as bahan'])
                ->groupBy('bahan_id')
            : collect();
        $alergenPmByPm = $pmList->isNotEmpty()
            ? DB::table('alergen_pm as ap')
                ->join('alergen as a', 'a.id', '=', 'ap.alergen_id')
                ->whereIn('ap.pm_alergi_id', $pmList->pluck('id'))
                ->get(['ap.pm_alergi_id', 'ap.alergen_id', 'a.nama'])
                ->groupBy('pm_alergi_id')
            : collect();

        foreach ($pmList as $pm) {
            $bahanPm = $menu
                ? $bahanIds->merge(($tambahanByKat->get($pm->kategori_id) ?? collect())->pluck('bahan_id'))->unique()
                : collect();
            $alergenBahan = $bahanPm->flatMap(fn ($bid) => $alergenByBahan->get($bid, collect()));
            $pmAlergens = $alergenPmByPm->get($pm->id, collect());
            $ids = $pmAlergens->pluck('alergen_id');
            $bentrok = $alergenBahan->whereIn('alergen_id', $ids);
            $pg = $pengganti->get($pm->id);
            $rows[] = [
                'nama' => $pm->nama, 'kelas' => $pm->kelas, 'kategori' => $pm->kategori,
                'lokasi' => $pm->lokasi,
                'alergen' => $pmAlergens->pluck('nama')->implode(', '),
                'bahan' => $bentrok->pluck('bahan')->unique()->implode(', '),
                'status' => $bentrok->isNotEmpty() ? 'TERPICU' : 'AMAN',
                'pengganti' => $bentrok->isNotEmpty() ? ($pg->menu_pengganti ?? 'belum diisi') : '—',
            ];
        }

        return $rows;
    }

    /** Ekspor laporan alergi ke PDF. */
    public function alergiPdf(Request $r)
    {
        $maks = max(1, Siklus::panjang());
        $hari = (int) ($r->hari ?: min(3, $maks));
        if ($hari < 1 || $hari > $maks) {
            $hari = 1;
        }
        $rows = $this->alergiRows($hari);
        $menu = DB::table('menu_hari')->where('siklus_id', Siklus::aktif()->id)->where('hari', $hari)->value('nama') ?? '—';

        return $this->pdf('exports.alergi', compact('rows', 'hari', 'menu'), 'Laporan_Alergi_H'.$hari.'.pdf', 'Hari '.$hari);
    }

    /** Ekspor laporan alergi ke Excel. */
    public function alergiXlsx(Request $r)
    {
        $maks = max(1, Siklus::panjang());
        $hari = (int) ($r->hari ?: min(3, $maks));
        if ($hari < 1 || $hari > $maks) {
            $hari = 1;
        }
        $rows = $this->alergiRows($hari);
        $menu = DB::table('menu_hari')->where('siklus_id', Siklus::aktif()->id)->where('hari', $hari)->value('nama') ?? '—';

        $s = new Spreadsheet();
        $sh = $s->getActiveSheet();
        $sh->setTitle('Alergi');
        $sh->fromArray(['Laporan Deteksi Alergi — Hari '.$hari.' — '.$menu], null, 'A1');
        $sh->mergeCells('A1:H1');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sh->fromArray(['Nama', 'Kelas', 'Kategori PM', 'Lokasi', 'Alergen', 'Bahan terpicu', 'Status', 'Menu pengganti'], null, 'A3');
        $sh->getStyle('A3:H3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A3:H3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');

        $row = 4;
        foreach ($rows as $x) {
            $sh->fromArray([$x['nama'], $x['kelas'], $x['kategori'], $x['lokasi'], $x['alergen'], $x['bahan'], $x['status'], $x['pengganti']], null, 'A'.$row);
            $row++;
        }
        foreach (range('A', 'H') as $col) {
            $sh->getColumnDimension($col)->setAutoSize(true);
        }

        return $this->xlsx($s, 'Laporan_Alergi_H'.$hari.'.xlsx', 'Hari '.$hari);
    }

    /** Surat Purchase Order (PO) resmi ber-KOP SPPG (PDF A4 Portrait) untuk dikirim ke pemasok. */
    public function poPdf(int $id)
    {
        $po = DB::table('po')->find($id);
        abort_if(! $po, 404, 'Purchase order tidak ditemukan.');
        $items = DB::table('po_item')->where('po_id', $id)->orderBy('id')->get();
        $users = DB::table('users')->pluck('name', 'id');

        return $this->pdf(
            'exports.po_surat',
            compact('po', 'items', 'users'),
            'Surat_PO_'.$po->nomor.'.pdf',
            'Surat PO · '.$po->nomor,
            'portrait'
        );
    }

    /** Ekspor laporan Stok & PO ke PDF. */
    public function stokPdf()
    {
        $items = DB::table('stok_item')->orderByRaw('stok / NULLIF(minimum,0) ASC')->get();
        $po = DB::table('po')->orderByDesc('id')->limit(20)->get();

        return $this->pdf('exports.stok', compact('items', 'po'), 'Stok_PO_'.now()->format('Ymd').'.pdf', now()->translatedFormat('j F Y'));
    }

    /** Ekspor laporan Stok & PO ke Excel. */
    public function stokXlsx()
    {
        $items = DB::table('stok_item')->orderByRaw('stok / NULLIF(minimum,0) ASC')->get();
        $s = new Spreadsheet();
        $sh = $s->getActiveSheet();
        $sh->setTitle('Stok');
        $sh->fromArray(['Laporan Stok & PO — '.$this->kop()['nama'].' — '.now()->translatedFormat('j F Y')], null, 'A1');
        $sh->mergeCells('A1:G1');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sh->fromArray(['Item', 'Jenis', 'Satuan', 'Stok', 'Minimum', 'Status', 'Harga satuan'], null, 'A3');
        $sh->getStyle('A3:G3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A3:G3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');

        $row = 4;
        foreach ($items as $i) {
            $st = $i->stok <= 0 ? 'Habis' : ($i->stok < $i->minimum ? 'Menipis' : 'Aman');
            $sh->fromArray([$i->nama, $i->jenis, $i->satuan, (float) $i->stok, (float) $i->minimum, $st, (int) $i->harga], null, 'A'.$row);
            $row++;
        }
        foreach (range('A', 'G') as $col) {
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('D4:G'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return $this->xlsx($s, 'Stok_PO_'.now()->format('Ymd').'.xlsx', now()->translatedFormat('j F Y'));
    }

    /** Filter tanggal bersama untuk HACCP & Sisa Makanan. */
    private function applyRentang($query, ?string $rentang): string
    {
        $rentang = in_array($rentang, ['hari', '14', '30', 'semua'], true) ? $rentang : '30';
        if ($rentang === 'hari') {
            $query->whereDate('tanggal', now()->toDateString());

            return 'Hari ini ('.now()->translatedFormat('j F Y').')';
        }
        if ($rentang === '14') {
            $query->whereDate('tanggal', '>=', now()->subDays(13)->toDateString());

            return '14 hari terakhir';
        }
        if ($rentang === '30') {
            $query->whereDate('tanggal', '>=', now()->subDays(29)->toDateString());

            return '30 hari terakhir';
        }

        return 'Semua riwayat';
    }

    /** Ekspor laporan HACCP ke PDF. */
    public function haccpPdf(Request $r)
    {
        $q = DB::table('haccp_log');
        $periode = $this->applyRentang($q, $r->rentang);
        $logs = $q->orderByDesc('tanggal')->orderByDesc('id')->get();

        return $this->pdf('exports.haccp', compact('logs', 'periode'), 'HACCP_'.now()->format('Ymd').'.pdf', $periode);
    }

    /** Ekspor laporan HACCP ke Excel. */
    public function haccpXlsx(Request $r)
    {
        $q = DB::table('haccp_log');
        $periode = $this->applyRentang($q, $r->rentang);
        $logs = $q->orderByDesc('tanggal')->orderByDesc('id')->get();

        $s = new Spreadsheet();
        $sh = $s->getActiveSheet();
        $sh->setTitle('HACCP');
        $sh->fromArray(['Laporan HACCP — '.$periode.' — '.$this->kop()['nama']], null, 'A1');
        $sh->mergeCells('A1:F1');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sh->fromArray(['Tanggal', 'Titik kontrol', 'Batas', 'Nilai', 'Status', 'Tindakan'], null, 'A3');
        $sh->getStyle('A3:F3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A3:F3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');

        $row = 4;
        foreach ($logs as $l) {
            $sh->fromArray([$l->tanggal, $l->titik_kontrol, $l->batas, $l->nilai, $l->status, $l->tindakan ?: '—'], null, 'A'.$row);
            $row++;
        }
        foreach (range('A', 'F') as $col) {
            $sh->getColumnDimension($col)->setAutoSize(true);
        }

        return $this->xlsx($s, 'HACCP_'.now()->format('Ymd').'.xlsx', $periode);
    }

    /** Ekspor laporan Sisa Makanan ke PDF. */
    public function sisaPdf(Request $r)
    {
        $q = DB::table('sisa_makanan');
        $periode = $this->applyRentang($q, $r->rentang);
        $rows = $q->selectRaw('kelompok, SUM(disajikan) as disajikan, SUM(sisa) as sisa')
            ->groupBy('kelompok')->get();
        $totalSaji = (float) $rows->sum('disajikan');
        $totalSisa = (float) $rows->sum('sisa');
        $pct = $totalSaji > 0 ? $totalSisa / $totalSaji * 100 : 0;

        return $this->pdf('exports.sisa', compact('rows', 'totalSaji', 'totalSisa', 'pct', 'periode'), 'Sisa_Makanan_'.now()->format('Ymd').'.pdf', $periode, 'portrait');
    }

    /** Ekspor laporan Sisa Makanan ke Excel. */
    public function sisaXlsx(Request $r)
    {
        $q = DB::table('sisa_makanan');
        $periode = $this->applyRentang($q, $r->rentang);
        $rows = $q->selectRaw('kelompok, SUM(disajikan) as disajikan, SUM(sisa) as sisa')
            ->groupBy('kelompok')->get();
        $totalSaji = (float) $rows->sum('disajikan');
        $totalSisa = (float) $rows->sum('sisa');
        $pct = $totalSaji > 0 ? $totalSisa / $totalSaji * 100 : 0;

        $s = new Spreadsheet();
        $sh = $s->getActiveSheet();
        $sh->setTitle('Sisa Makanan');
        $sh->fromArray(['Laporan Sisa Makanan — '.$periode.' — '.$this->kop()['nama']], null, 'A1');
        $sh->mergeCells('A1:D1');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sh->fromArray(['Kelompok pangan', 'Disajikan (kg)', 'Sisa (kg)', 'Persentase (%)'], null, 'A3');
        $sh->getStyle('A3:D3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A3:D3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');

        $row = 4;
        foreach ($rows as $x) {
            $p = $x->disajikan > 0 ? $x->sisa / $x->disajikan * 100 : 0;
            $sh->fromArray([$x->kelompok, round((float) $x->disajikan, 2), round((float) $x->sisa, 2), round($p, 1)], null, 'A'.$row);
            $row++;
        }
        $sh->fromArray(['Total', round($totalSaji, 2), round($totalSisa, 2), round($pct, 1)], null, 'A'.$row);
        $sh->getStyle('A'.$row.':D'.$row)->getFont()->setBold(true);
        $sh->getStyle('A'.$row.':D'.$row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1EBFF');

        foreach (range('A', 'D') as $col) {
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('B4:D'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return $this->xlsx($s, 'Sisa_Makanan_'.now()->format('Ymd').'.xlsx', $periode);
    }

    /** Ekspor Laporan Harian Operasional SPPG (Format Terbaru BGN). */
    public function harianSppgPdf(Request $r)
    {
        [$kat, $hari] = $this->ctx($r);
        $siklus = Siklus::aktif();
        $menuNama = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', $hari)->value('nama') ?? '—';
        $komposisi = Nutrition::komposisi($kat->id, $hari, $siklus->id);
        $ggl = Regulasi::cekGgl($komposisi, (bool) $kat->khusus);
        $anggaran = Regulasi::ringkasanAnggaran($hari, $siklus->id);
        $haccp = DB::table('haccp_log')->whereDate('tanggal', now()->toDateString())->orderBy('id')->get();

        return $this->pdf('exports.harian_sppg',
            compact('kat', 'hari', 'siklus', 'menuNama', 'komposisi', 'ggl', 'anggaran', 'haccp'),
            'Laporan_Harian_SPPG_H'.$hari.'_'.now()->format('Ymd').'.pdf',
            'Harian SPPG · Hari '.$hari, 'portrait');
    }

    /** Ekspor Berita Acara Serah Terima (BAST) MBG. */
    public function bastPdf(Request $r)
    {
        [, $hari] = $this->ctx($r);
        $siklus = Siklus::aktif();
        $menuNama = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', $hari)->value('nama') ?? '—';
        $lokasiTerpilih = $r->lokasi ? DB::table('lokasi')->find((int) $r->lokasi) : null;

        $qLok = DB::table('lokasi')->where('aktif', true)->orderBy('nama');
        if ($lokasiTerpilih) {
            $qLok->where('id', $lokasiTerpilih->id);
        }
        $lokasiRaw = $qLok->get();
        $barisByLok = $lokasiRaw->isNotEmpty()
            ? DB::table('penerima_kategori as pk')
                ->join('kategori as k', 'k.id', '=', 'pk.kategori_id')
                ->whereIn('pk.lokasi_id', $lokasiRaw->pluck('id'))
                ->whereNull('pk.berlaku_sampai')
                ->orderBy('k.urutan')
                ->get(['pk.lokasi_id', 'k.nama as kategori', 'pk.jumlah'])
                ->groupBy('lokasi_id')
            : collect();
        $lokasiList = $lokasiRaw->map(function ($l) use ($barisByLok) {
            $l->baris = $barisByLok->get($l->id, collect());

            return $l;
        });

        $tag = $lokasiTerpilih ? 'L'.$lokasiTerpilih->id : 'Semua';

        return $this->pdf('exports.bast',
            compact('hari', 'siklus', 'menuNama', 'lokasiTerpilih', 'lokasiList'),
            'BAST_MBG_'.$tag.'_H'.$hari.'_'.now()->format('Ymd').'.pdf',
            'BAST · Hari '.$hari, 'portrait');
    }

    /** Ekspor Laporan Realisasi / SPJ Keuangan Banper MBG (PDF). */
    public function spjKeuanganPdf(Request $r)
    {
        [, $hari] = $this->ctx($r);
        $siklus = Siklus::aktif();
        $menuNama = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', $hari)->value('nama') ?? '—';
        $anggaran = Regulasi::ringkasanAnggaran($hari, $siklus->id);
        $po = DB::table('po')->orderByDesc('id')->limit(15)->get();

        return $this->pdf('exports.spj_keuangan',
            compact('hari', 'siklus', 'menuNama', 'anggaran', 'po'),
            'SPJ_Banper_SPPG_H'.$hari.'_'.now()->format('Ymd').'.pdf',
            'SPJ Banper · Hari '.$hari, 'landscape');
    }

    /** Ekspor Laporan Realisasi / SPJ Keuangan Banper MBG (Excel). */
    public function spjKeuanganXlsx(Request $r)
    {
        [, $hari] = $this->ctx($r);
        $kop = $this->kop();
        $siklus = Siklus::aktif();
        $anggaran = Regulasi::ringkasanAnggaran($hari, $siklus->id);

        $s = new Spreadsheet();
        $sh = $s->getActiveSheet();
        $sh->setTitle('SPJ Banper 2026');
        $sh->fromArray(['LAPORAN SPJ KEUANGAN BANPER MBG — '.$kop['nama'].' — Hari '.$hari], null, 'A1');
        $sh->mergeCells('A1:H1');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sh->fromArray(['Komponen Anggaran', 'Basis Porsi', 'Plafon / Pagu (Rp)', 'Estimasi Realisasi (Rp)', 'Sisa (Rp)'], null, 'A3');
        $sh->getStyle('A3:E3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A3:E3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');
        $sh->fromArray(['1. Biaya Bahan Baku (2 tingkat)', $anggaran['porsi_kecil'].' kecil + '.$anggaran['porsi_besar'].' besar', $anggaran['pagu_bahan'], round($anggaran['realisasi_bahan']), round($anggaran['sisa_bahan'])], null, 'A4');
        $sh->fromArray(['2. Plafon Biaya Operasional Dapur', $anggaran['total_porsi'].' porsi × Rp '.$anggaran['cfg']['pagu_operasional'], $anggaran['operasional'], 0, $anggaran['operasional']], null, 'A5');
        $sh->fromArray(['3. Insentif Ketersediaan & Mutu Layanan', $anggaran['total_porsi'].' penerima × Rp '.$anggaran['cfg']['pagu_insentif'], $anggaran['insentif'], 0, $anggaran['insentif']], null, 'A6');
        $sh->fromArray(['TOTAL BANPER HARIAN', $anggaran['total_porsi'].' penerima', $anggaran['total_banper'], round($anggaran['realisasi_bahan']), round($anggaran['total_banper'] - $anggaran['realisasi_bahan'])], null, 'A7');
        $sh->getStyle('A7:E7')->getFont()->setBold(true);
        $sh->getStyle('A7:E7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1EBFF');

        $sh->fromArray(['Kode', 'Kategori', 'Tingkat Pagu', 'Porsi', 'Pagu/Porsi', 'Total Pagu', 'Estimasi Belanja', 'Selisih'], null, 'A9');
        $sh->getStyle('A9:H9')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A9:H9')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('5B2BE0');
        $row = 10;
        foreach ($anggaran['rows'] as $x) {
            $sh->fromArray([$x['kode'], $x['kategori'], $x['tier'], $x['porsi'], $x['pagu_satuan'], $x['pagu_total'], round($x['realisasi']), round($x['selisih'])], null, 'A'.$row);
            $row++;
        }
        foreach (range('A', 'H') as $col) {
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('C4:H'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        return $this->xlsx($s, 'SPJ_Banper_SPPG_H'.$hari.'_'.now()->format('Ymd').'.xlsx', 'SPJ Banper · Hari '.$hari);
    }

    /** Ekspor Laporan Pelaksanaan Kegiatan SPPG (Format Lampiran XVI SK 401.1/2025). */
    public function pelaksanaanSppgPdf()
    {
        $siklus = Siklus::aktif();
        $pola = Siklus::pola();
        $sd = DB::table('kategori')->where('kode', 'SD13')->first() ?? DB::table('kategori')->orderBy('urutan')->first();
        $lokasiRaw = DB::table('lokasi')->where('aktif', true)->orderBy('nama')->get();
        $barisByLok = $lokasiRaw->isNotEmpty()
            ? DB::table('penerima_kategori as pk')
                ->join('kategori as k', 'k.id', '=', 'pk.kategori_id')
                ->whereIn('pk.lokasi_id', $lokasiRaw->pluck('id'))
                ->whereNull('pk.berlaku_sampai')
                ->orderBy('k.urutan')
                ->get(['pk.lokasi_id', 'k.nama as kategori', 'pk.jumlah'])
                ->groupBy('lokasi_id')
            : collect();
        $lokasi = $lokasiRaw->map(function ($l) use ($barisByLok) {
            $l->baris = $barisByLok->get($l->id, collect());
            $l->total = (int) $l->baris->sum('jumlah');

            return $l;
        });
        $totalPenerima = (int) $lokasi->sum('total');
        $menus = DB::table('menu_hari')->where('siklus_id', $siklus->id)->where('hari', '<=', $siklus->jumlah_hari)
            ->orderBy('hari')->get()->map(function ($m) use ($sd, $siklus) {
                $c = Nutrition::komposisi($sd->id, $m->hari, $siklus->id);
                $g = Regulasi::cekGgl($c, false);
                $m->energi = $c['total']['energi'];
                $m->protein = $c['total']['protein'];
                $m->capaian = $c['pct']['energi'];
                $m->natrium = $c['total']['natrium'];
                $m->ggl_patuh = $g['patuh'];

                return $m;
            });
        $tim = DB::table('users')->orderBy('name')->get(['name', 'email', 'peran', 'aktif']);

        return $this->pdf('exports.pelaksanaan_sppg',
            compact('siklus', 'pola', 'sd', 'lokasi', 'totalPenerima', 'menus', 'tim'),
            'Laporan_Pelaksanaan_SPPG_LampiranXVI_'.now()->format('Ymd').'.pdf',
            'Lampiran XVI · '.now()->translatedFormat('F Y'), 'portrait');
    }
}
