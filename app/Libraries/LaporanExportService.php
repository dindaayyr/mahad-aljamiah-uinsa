<?php

namespace App\Libraries;

class LaporanExportService
{
    public static function xlsxTersedia(): bool
    {
        return class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class);
    }

    public static function pdfTersedia(): bool
    {
        return class_exists(\Dompdf\Dompdf::class);
    }

    /** File Excel (.xlsx) sungguhan; butuh: composer require phpoffice/phpspreadsheet */
    public function buatXlsxLaporan(string $judulPeriode, array $rows, array $ringkasan): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Laporan Penerimaan');

        $ws->setCellValue('A1', "LAPORAN PENERIMAAN MAHASANTRI - MA'HAD AL-JAMI'AH UINSA");
        $ws->setCellValue('A2', 'Periode');
        $ws->setCellValue('B2', $judulPeriode);
        $ws->setCellValue('A3', 'Dicetak Pada');
        $ws->setCellValue('B3', \App\Libraries\Waktu::sekarang()->format('d M Y H:i') . ' WIB');
        $ws->setCellValue('A4', 'Keterangan');
        $ws->setCellValue('B4', 'Dana yang masuk merupakan penerimaan UIN Sunan Ampel Surabaya');
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $header = ['Kategori', 'Kuota gabungan (termasuk simulasi)', 'Lunas (per periode terpilih)', 'Slot Tentatif (per periode terpilih)', 'Terisi', 'Sisa Kuota', 'Terisi (%)', 'Dana Masuk (per periode terpilih) (Rp)'];
        $ws->fromArray($header, null, 'A6');
        $ws->getStyle('A6:H6')->getFont()->setBold(true);
        $ws->getStyle('A6:H6')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('ECFDF5');
        $ws->getStyle('A6:H6')->getAlignment()->setWrapText(true);

        $baris = 7;
        foreach ($rows as $r) {
            $ws->fromArray([
                (string) $r['kategori_label'],
                (int) $r['jumlah_kuota'],
                (int) $r['jumlah_lunas'],
                (int) $r['jumlah_tentatif'],
                (int) $r['jumlah_terisi'],
                (int) $r['sisa_kuota'],
                (int) $r['persentase'] / 100,
                (float) $r['dana_masuk'],
            ], null, 'A' . $baris);
            $baris++;
        }

        $ws->fromArray([
            'Total',
            (int) ($ringkasan['total_kuota'] ?? 0),
            (int) ($ringkasan['total_lunas'] ?? 0),
            (int) ($ringkasan['total_tentatif'] ?? 0),
            (int) ($ringkasan['total_terisi'] ?? 0),
            (int) ($ringkasan['total_sisa_kuota'] ?? 0),
            (int) ($ringkasan['persentase_kuota'] ?? 0) / 100,
            (float) ($ringkasan['total_dana_masuk'] ?? 0),
        ], null, 'A' . $baris);
        $ws->getStyle('A' . $baris . ':H' . $baris)->getFont()->setBold(true);
        $ws->getStyle('G7:G' . $baris)->getNumberFormat()->setFormatCode('0%');
        $ws->getStyle('H7:H' . $baris)->getNumberFormat()->setFormatCode('#,##0');

        $baris += 2;
        $ringkas = [
            ['Total Status Lunas (Rp)', (float) ($ringkasan['dana_lunas'] ?? 0)],
            ['Penerimaan Slot Tentatif (Rp)', (float) ($ringkasan['dana_tentatif'] ?? 0)],
            ['Dana Pendaftar Dibatalkan, Non-Refundable (Rp)', (float) ($ringkasan['dana_lainnya'] ?? 0)],
            ['Estimasi Sisa Tagihan (Rp)', (float) ($ringkasan['sisa_tagihan'] ?? 0)],
        ];
        foreach ($ringkas as $item) {
            $ws->setCellValue('A' . $baris, $item[0]);
            $ws->setCellValue('B' . $baris, $item[1]);
            $ws->getStyle('B' . $baris)->getNumberFormat()->setFormatCode('#,##0');
            $baris++;
        }

        $ws->getColumnDimension('A')->setWidth(34);
        foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H'] as $kolom) {
            $ws->getColumnDimension($kolom)->setWidth(20);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    /** File PDF sungguhan; butuh: composer require dompdf/dompdf */
    public function buatPdfLaporan(string $judulPeriode, array $rows, array $ringkasan): string
    {
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($this->buatHtmlCetakPdf($judulPeriode, $rows, $ringkasan, false), 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function buatCsvLaporan(string $judulPeriode, array $rows, array $ringkasan): string
    {
        $lines = [];
        $lines[] = $this->csvRow(['LAPORAN PENERIMAAN MAHASANTRI - MA\'HAD AL-JAMI\'AH UINSA']);
        $lines[] = $this->csvRow(['Periode', $judulPeriode]);
        $lines[] = $this->csvRow(['Dicetak Pada', \App\Libraries\Waktu::sekarang()->format('d M Y H:i') . ' WIB']);
        $lines[] = $this->csvRow(['Keterangan', 'Dana yang masuk merupakan penerimaan UIN Sunan Ampel Surabaya']);
        $lines[] = '';
        $lines[] = $this->csvRow(['Kategori', 'Kuota gabungan (termasuk simulasi)', 'Lunas (per periode terpilih)', 'Slot Tentatif (per periode terpilih)', 'Terisi', 'Sisa Kuota', 'Persentase Terisi', 'Dana Masuk (per periode terpilih) (Rp)']);

        foreach ($rows as $r) {
            $lines[] = $this->csvRow([
                $r['kategori_label'],
                (int) $r['jumlah_kuota'],
                (int) $r['jumlah_lunas'],
                (int) $r['jumlah_tentatif'],
                (int) $r['jumlah_terisi'],
                (int) $r['sisa_kuota'],
                (int) $r['persentase'] . '%',
                number_format((float) $r['dana_masuk'], 0, ',', '.'),
            ]);
        }

        $lines[] = $this->csvRow([
            'Total',
            (int) ($ringkasan['total_kuota'] ?? 0),
            (int) ($ringkasan['total_lunas'] ?? 0),
            (int) ($ringkasan['total_tentatif'] ?? 0),
            (int) ($ringkasan['total_terisi'] ?? 0),
            (int) ($ringkasan['total_sisa_kuota'] ?? 0),
            (int) ($ringkasan['persentase_kuota'] ?? 0) . '%',
            number_format((float) ($ringkasan['total_dana_masuk'] ?? 0), 0, ',', '.'),
        ]);
        $lines[] = '';
        $lines[] = $this->csvRow(['Total Kuota', (int) ($ringkasan['total_kuota'] ?? 0)]);
        $lines[] = $this->csvRow(['Kuota Terisi', (int) ($ringkasan['total_terisi'] ?? 0)]);
        $lines[] = $this->csvRow(['Sisa Kuota', (int) ($ringkasan['total_sisa_kuota'] ?? 0)]);
        $lines[] = $this->csvRow(['Persentase Kuota Terisi', (int) ($ringkasan['persentase_kuota'] ?? 0) . '%']);
        $lines[] = '';
        $lines[] = $this->csvRow(['Total Status Lunas', 'Rp ' . number_format((float) ($ringkasan['dana_lunas'] ?? 0), 0, ',', '.')]);
        $lines[] = $this->csvRow(['Penerimaan Slot Tentatif', 'Rp ' . number_format((float) ($ringkasan['dana_tentatif'] ?? 0), 0, ',', '.')]);
        $lines[] = $this->csvRow(['Dana Pendaftar Dibatalkan (Non-Refundable)', 'Rp ' . number_format((float) ($ringkasan['dana_lainnya'] ?? 0), 0, ',', '.')]);
        $lines[] = $this->csvRow(['Estimasi Sisa Tagihan', 'Rp ' . number_format((float) ($ringkasan['sisa_tagihan'] ?? 0), 0, ',', '.')]);

        return "\xEF\xBB\xBF" . implode("\r\n", $lines);
    }

    public function buatHtmlCetakPdf(string $judulPeriode, array $rows, array $ringkasan, bool $denganTombolCetak = true): string
    {
        $tombolCetak = $denganTombolCetak
            ? '<div class="no-print" style="margin-bottom:14px;"><button onclick="window.print()" style="padding:8px 14px;background:#065f46;color:#fff;border:none;border-radius:6px;cursor:pointer;">Cetak / Simpan sebagai PDF</button></div>'
            : '';
        $htmlRows = '';
        foreach ($rows as $r) {
            $htmlRows .= '<tr>'
                . '<td style="padding:8px;border:1px solid #d1d5db;">' . htmlspecialchars($r['kategori_label'], ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td style="padding:8px;border:1px solid #d1d5db;text-align:right;">' . (int) $r['jumlah_kuota'] . '</td>'
                . '<td style="padding:8px;border:1px solid #d1d5db;text-align:right;">' . (int) $r['jumlah_lunas'] . '</td>'
                . '<td style="padding:8px;border:1px solid #d1d5db;text-align:right;">' . (int) $r['jumlah_tentatif'] . '</td>'
                . '<td style="padding:8px;border:1px solid #d1d5db;text-align:right;">' . (int) $r['jumlah_terisi'] . '</td>'
                . '<td style="padding:8px;border:1px solid #d1d5db;text-align:right;">' . (int) $r['sisa_kuota'] . '</td>'
                . '<td style="padding:8px;border:1px solid #d1d5db;text-align:right;">' . (int) $r['persentase'] . '%</td>'
                . '<td style="padding:8px;border:1px solid #d1d5db;text-align:right;">Rp ' . number_format((float) $r['dana_masuk'], 0, ',', '.') . '</td>'
                . '</tr>';
        }

        $totalLunas     = (int) ($ringkasan['total_lunas'] ?? 0);
        $totalTentatif  = (int) ($ringkasan['total_tentatif'] ?? 0);
        $totalTerisi    = (int) ($ringkasan['total_terisi'] ?? 0);
        $totalDanaMasuk = number_format((float) ($ringkasan['total_dana_masuk'] ?? 0), 0, ',', '.');
        $danaLunas      = number_format((float) ($ringkasan['dana_lunas'] ?? 0), 0, ',', '.');
        $danaTentatif   = number_format((float) ($ringkasan['dana_tentatif'] ?? 0), 0, ',', '.');
        $danaLainnya    = number_format((float) ($ringkasan['dana_lainnya'] ?? 0), 0, ',', '.');
        $sisaTagihan    = number_format((float) ($ringkasan['sisa_tagihan'] ?? 0), 0, ',', '.');
        $periodeEsc     = htmlspecialchars($judulPeriode, ENT_QUOTES, 'UTF-8');
        $waktuCetak     = \App\Libraries\Waktu::sekarang()->format('d M Y, H:i') . ' WIB';

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Penerimaan - {$periodeEsc}</title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 28px; font-size: 13px; }
  h1 { margin: 0 0 4px 0; font-size: 20px; color: #064e3b; }
  .meta { color: #4b5563; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; margin-top: 12px; }
  th { background: #ecfdf5; color: #064e3b; padding: 9px 8px; border: 1px solid #d1d5db; text-align: left; }
  th.num { text-align: right; }
  .summary { margin-top: 16px; }
  .box { display: inline-block; width: 22.5%; margin-right: 1%; vertical-align: top; border: 1px solid #d1d5db; padding: 10px; }
  .note { margin-top: 14px; font-size: 12px; color: #374151; }
  @media print { .no-print { display: none; } }
</style>
</head>
<body>
  {$tombolCetak}
  <h1>Laporan Penerimaan Mahasantri yang Tinggal di Ma'had</h1>
  <div class="meta">Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya • {$periodeEsc} • Dicetak: {$waktuCetak}</div>
  <table>
    <thead>
      <tr>
        <th>Kategori</th>
        <th class="num">Kuota gabungan (termasuk simulasi)</th>
        <th class="num">Lunas (per periode terpilih)</th>
        <th class="num">Slot Tentatif (per periode terpilih)</th>
        <th class="num">Terisi</th>
        <th class="num">Sisa Kuota</th>
        <th class="num">Terisi (%)</th>
        <th class="num">Dana Masuk (per periode terpilih)</th>
      </tr>
    </thead>
    <tbody>
      {$htmlRows}
      <tr style="font-weight:bold;background:#f9fafb;">
        <td style="padding:8px;border:1px solid #d1d5db;">Total</td>
        <td style="padding:8px;border:1px solid #d1d5db;text-align:right;">{$ringkasan['total_kuota']}</td>
        <td style="padding:8px;border:1px solid #d1d5db;text-align:right;">{$totalLunas}</td>
        <td style="padding:8px;border:1px solid #d1d5db;text-align:right;">{$totalTentatif}</td>
        <td style="padding:8px;border:1px solid #d1d5db;text-align:right;">{$totalTerisi}</td>
        <td style="padding:8px;border:1px solid #d1d5db;text-align:right;">{$ringkasan['total_sisa_kuota']}</td>
        <td style="padding:8px;border:1px solid #d1d5db;text-align:right;">{$ringkasan['persentase_kuota']}%</td>
        <td style="padding:8px;border:1px solid #d1d5db;text-align:right;">Rp {$totalDanaMasuk}</td>
      </tr>
    </tbody>
  </table>
  <div class="summary">
    <div class="box"><strong>Total Status Lunas</strong><br>Rp {$danaLunas}</div>
    <div class="box"><strong>Penerimaan Slot Tentatif</strong><br>Rp {$danaTentatif}</div>
    <div class="box"><strong>Dana Pendaftar Dibatalkan</strong><br>Rp {$danaLainnya}</div>
    <div class="box"><strong>Estimasi Sisa Tagihan</strong><br>Rp {$sisaTagihan}</div>
  </div>
  <p class="note"><strong>Catatan:</strong> Dana yang masuk merupakan penerimaan UIN Sunan Ampel Surabaya (untuk pelaporan ke Rektor, tembusan Pusat Bisnis).</p>
</body>
</html>
HTML;
    }

    protected function csvRow(array $fields): string
    {
        $escaped = array_map(static function ($val) {
            $str = str_replace('"', '""', (string) $val);
            return '"' . $str . '"';
        }, $fields);

        return implode(',', $escaped);
    }
}