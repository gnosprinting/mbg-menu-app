<?php

namespace App\Http\Controllers;

use App\Services\Regulasi;
use App\Services\SuhuHaccp;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HaccpExportController — generator 3 dokumen PDF resmi HACCP & Suhu SPPG:
 * 1. Laporan Pemantauan Suhu Harian (KOP SPPG, format 6 bagian Pilot Project BGN + foto opsional)
 * 2. Laporan Suhu Ruang / Freezer / Chiller Periodik (TTD Pengawas Gizi & KA SPPG)
 * 3. Rencana HACCP 12 Langkah Otomatis (Codex 2022 + Perban BGN 4/2026)
 */
class HaccpExportController extends Controller
{
    /** Identitas KOP SPPG + logo base64 (kompatibel DomPDF isRemoteEnabled=false). */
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
            'logo_b64' => SuhuHaccp::fotoBase64($s['logo'] ?? null),
            'kepala_sppg_nama' => $reg['kepala_sppg_nama'],
            'ahli_gizi_nama' => $reg['ahli_gizi_nama'],
            'slhs' => Regulasi::statusSlhs(),
        ];
    }

    private function renderPdf(string $view, array $data, string $filename, string $periode, string $orientasi = 'landscape')
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'laporan_haccp.pdf';
        $data['kop'] = $this->kop();
        $html = view($view, $data)->render();
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', $orientasi);
        $pdf->render();
        $out = $pdf->output();

        if (Schema::hasTable('riwayat_unduhan')) {
            $u = auth()->user();
            DB::table('riwayat_unduhan')->insert([
                'berkas' => $filename,
                'jenis' => 'PDF',
                'periode' => $periode,
                'ukuran' => strlen($out),
                'user_id' => $u?->id,
                'user_nama' => $u?->name ?? 'Sistem',
                'created_at' => now(),
            ]);
        }

        return response($out, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /** PDF A — Laporan Pemantauan Suhu Harian (KOP SPPG, 6 bagian Pilot Project BGN + foto opsional). */
    public function suhuHarianPdf(Request $r)
    {
        $tanggal = SuhuHaccp::safeDate($r->input('tanggal'));
        $includeFoto = $r->input('foto', '1') !== '0';
        $laporan = SuhuHaccp::dataLaporanHarian($tanggal, $includeFoto);

        return $this->renderPdf(
            'exports.suhu_harian',
            ['laporan' => $laporan, 'includeFoto' => $includeFoto],
            'Laporan_Suhu_Harian_SPPG_'.$tanggal.'.pdf',
            'Suhu Harian · '.$tanggal,
            'landscape'
        );
    }

    /** PDF B — Laporan Suhu Ruang / Freezer / Chiller Periodik. */
    public function suhuRuangPdf(Request $r)
    {
        $jenis = array_key_exists((string) $r->jenis, SuhuHaccp::RUANG_RULES) ? (string) $r->jenis : 'freezer';
        $dari = SuhuHaccp::safeDate($r->input('dari'), now()->subDays(13)->toDateString());
        $sampai = SuhuHaccp::safeDate($r->input('sampai'), now()->toDateString());
        $includeFoto = $r->input('foto', '1') !== '0';
        $laporan = SuhuHaccp::dataLaporanRuang($jenis, $dari, $sampai, $includeFoto);

        return $this->renderPdf(
            'exports.suhu_ruang',
            ['laporan' => $laporan, 'includeFoto' => $includeFoto],
            'Laporan_Suhu_'.ucfirst($jenis).'_'.$dari.'_sd_'.$sampai.'.pdf',
            ($laporan['rule']['label'] ?? $jenis).' · '.$dari.' s/d '.$sampai,
            'portrait'
        );
    }

    /** PDF C — Laporan Penerimaan & Kepatuhan Bahan Baku (Modul 1 BGN: SOP.11–SOP.21 & Manual 1). */
    public function penerimaanBahanPdf(Request $r)
    {
        $dari = SuhuHaccp::safeDate($r->input('dari'), now()->subDays(13)->toDateString());
        $sampai = SuhuHaccp::safeDate($r->input('sampai'), now()->toDateString());
        $kom = array_key_exists((string) $r->komoditas, SuhuHaccp::MODUL1_KOMODITAS) ? (string) $r->komoditas : null;
        $includeFoto = $r->input('foto', '1') !== '0';
        $laporan = SuhuHaccp::dataLaporanPenerimaan($dari, $sampai, $includeFoto, $kom);

        return $this->renderPdf(
            'exports.penerimaan_bahan',
            ['laporan' => $laporan, 'includeFoto' => $includeFoto],
            'Laporan_Penerimaan_Bahan_Modul1_'.$dari.'_sd_'.$sampai.'.pdf',
            'Penerimaan Bahan M1 · '.$dari.' s/d '.$sampai,
            'landscape'
        );
    }

    /** PDF D — Dokumen Induk Rencana HACCP 12 Langkah Otomatis (Codex 2022 + Perban BGN 4/2026). */
    public function rencanaHaccpPdf(Request $r)
    {
        $siklusId = $r->filled('siklus_id') ? (int) $r->siklus_id : null;
        $dari = $r->filled('dari') ? SuhuHaccp::safeDate($r->input('dari')) : null;
        $sampai = $r->filled('sampai') ? SuhuHaccp::safeDate($r->input('sampai')) : null;
        $rencana = SuhuHaccp::dataRencanaHaccp($siklusId, $dari, $sampai);

        return $this->renderPdf(
            'exports.rencana_haccp',
            ['rencana' => $rencana],
            'Rencana_HACCP_12_Langkah_SPPG_'.$rencana['dari'].'.pdf',
            'Rencana HACCP · '.$rencana['dari'].' s/d '.$rencana['sampai'],
            'portrait'
        );
    }
}
