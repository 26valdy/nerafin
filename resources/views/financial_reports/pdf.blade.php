{{-- Template PDF Laporan Keuangan (DomPDF A4): menggunakan layout tabel agar presisi di engine PDF --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan NERAFIN - {{ $startDate }} s.d. {{ $endDate }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 14mm 18mm 14mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 0;
            font-size: 9.5px;
            line-height: 1.4;
        }
        .header {
            border-bottom: 2px solid #0f9188;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            border: none;
            padding: 0;
            vertical-align: bottom;
        }
        .brand-title {
            font-size: 16px;
            font-weight: bold;
            color: #0b1f3a;
            margin: 0;
        }
        .doc-subtitle {
            font-size: 10px;
            font-weight: bold;
            color: #0f9188;
            margin: 2px 0 0;
            letter-spacing: 0.4px;
        }
        .meta-right {
            text-align: right;
            font-size: 8.5px;
            color: #475569;
        }
        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 16px -6px;
        }
        .summary-card {
            width: 25%;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 8px 10px;
            vertical-align: top;
        }
        .summary-label {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #64748b;
            margin: 0 0 4px 0;
            font-weight: bold;
        }
        .summary-value {
            font-size: 11px;
            font-weight: bold;
            color: #0b1f3a;
            margin: 0;
        }
        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            color: #0b1f3a;
            margin: 12px 0 6px 0;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
        }
        table.data-table th {
            background-color: #0b1f3a;
            color: #ffffff;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 7px;
            border: 1px solid #0b1f3a;
            text-align: left;
        }
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            vertical-align: top;
            font-size: 8.5px;
        }
        table.data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        table.data-table tfoot td {
            background-color: #e8f7f5;
            font-weight: bold;
            color: #0b1f3a;
            border-top: 1.5px solid #0f9188;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-bold { font-weight: bold; }
        .nowrap { white-space: nowrap; }
        .text-income { color: #159570; }
        .text-expense { color: #dd4545; }
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 24px;
            page-break-inside: avoid;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            border: none;
            padding: 4px 12px;
            vertical-align: top;
            font-size: 9px;
        }
        .signature-space {
            height: 52px;
        }
        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            font-size: 7.5px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand-title">NERAFIN</p>
                    <p class="doc-subtitle">LAPORAN KEUANGAN &amp; REALISASI ANGGARAN LSP</p>
                </td>
                <td class="meta-right">
                    <div><strong>Periode:</strong> {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s.d. {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</div>
                    <div><strong>Pos Dana:</strong> {{ $posDanaName ?? 'Semua Pos Dana' }}</div>
                    <div><strong>Dicetak:</strong> {{ now()->format('d/m/Y H:i') }} WIB</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Ringkasan Eksekutif --}}
    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <p class="summary-label">Total Penerimaan</p>
                <p class="summary-value text-income">Rp {{ number_format($totalIncome, 0, ',', '.') }}</p>
            </td>
            <td class="summary-card">
                <p class="summary-label">Total Pengeluaran</p>
                <p class="summary-value text-expense">Rp {{ number_format($totalExpense, 0, ',', '.') }}</p>
            </td>
            <td class="summary-card">
                <p class="summary-label">Surplus / (Defisit)</p>
                <p class="summary-value">Rp {{ number_format($surplus, 0, ',', '.') }}</p>
            </td>
            <td class="summary-card">
                <p class="summary-label">Saldo Akhir Kas</p>
                <p class="summary-value">{{ $endingBalance !== null ? 'Rp ' . number_format($endingBalance, 0, ',', '.') : 'Per Pos Dana' }}</p>
            </td>
        </tr>
    </table>

    {{-- Bagian I: Rekap per Kategori --}}
    <div class="section-title">I. Rekapitulasi per Kategori Transaksi</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 6%;">No</th>
                <th style="width: 34%;">Nama Kategori</th>
                <th class="text-center" style="width: 15%;">Jenis</th>
                <th class="text-center" style="width: 12%;">Transaksi</th>
                <th class="text-right" style="width: 22%;">Total Realisasi</th>
                <th class="text-right" style="width: 11%;">Porsi</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse($categoriesBreakdown as $cb)
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td class="font-bold">{{ $cb['name'] }}</td>
                    <td class="text-center">{{ $cb['type'] }}</td>
                    <td class="text-center">{{ $cb['count'] }}</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($cb['total'], 0, ',', '.') }}</td>
                    <td class="text-right nowrap">{{ $cb['portion'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="color: #64748b; padding: 10px;">Belum ada data transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Bagian II: Rincian Transaksi --}}
    <div class="section-title">II. Rincian Transaksi Terverifikasi (Approved)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 10%;">Tanggal</th>
                <th class="text-center" style="width: 14%;">Kode</th>
                <th class="text-center" style="width: 11%;">Jenis</th>
                <th style="width: 16%;">Kategori</th>
                <th style="width: 15%;">Pos Dana</th>
                <th style="width: 19%;">Keterangan</th>
                <th class="text-right" style="width: 15%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $t)
                <tr>
                    <td class="text-center nowrap">{{ $t->transaction_date->format('d/m/Y') }}</td>
                    <td class="text-center font-bold nowrap">{{ $t->transaction_code }}</td>
                    <td class="text-center nowrap">{{ $t->type }}</td>
                    <td>{{ $t->category?->name ?? '-' }}</td>
                    <td>{{ $t->fundAllocation?->name ?? '-' }}</td>
                    <td>{{ $t->description }}</td>
                    <td class="text-right font-bold nowrap">Rp {{ number_format($t->amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="color: #64748b; padding: 10px;">Belum ada transaksi terverifikasi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if($transactions->count() > 0)
            <tfoot>
                <tr>
                    <td colspan="6" class="text-right">SURPLUS / (DEFISIT) PERIODE</td>
                    <td class="text-right nowrap">Rp {{ number_format($surplus, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    {{-- Blok Tanda Tangan --}}
    <table class="signatures">
        <tr>
            <td>
                <div>Dibuat oleh,</div>
                <div><strong>Bendahara LSP</strong></div>
                <div class="signature-space"></div>
                <div><strong>( Dewi Sartika )</strong></div>
            </td>
            <td>
                <div>Mengetahui &amp; Menyetujui,</div>
                <div><strong>Ketua LSP</strong></div>
                <div class="signature-space"></div>
                <div><strong>( Ahmad Rizki )</strong></div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis oleh sistem NERAFIN.
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $pdf->page_text(505, 816, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, 7.5, [0.39, 0.45, 0.55]);
        }
    </script>
</body>
</html>
