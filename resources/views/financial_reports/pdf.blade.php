{{-- Template cetak / PDF Laporan Keuangan: ringkasan eksekutif, rekap per kategori, dan daftar transaksi approved --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan NERAFIN - {{ $startDate }} s.d. {{ $endDate }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #1a202c;
            margin: 0;
            padding: 30px;
            font-size: 12px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f9188;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            color: #0b1f3a;
        }
        .header p {
            margin: 4px 0 0;
            color: #4a5568;
            font-size: 12px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 25px;
        }
        .summary-card {
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            padding: 10px;
            background: #f7fafc;
        }
        .summary-card p { margin: 0; color: #718096; font-size: 10px; }
        .summary-card h3 { margin: 5px 0 0; font-size: 14px; color: #1a202c; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        th, td {
            border: 1px solid #e2e8f0;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background-color: #f1f5f9;
            font-size: 10px;
            text-transform: uppercase;
            color: #475569;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .signatures {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            text-align: center;
            width: 200px;
        }
        .signature-space {
            height: 70px;
        }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #0f9188; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer;">
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="header">
        <h1>NERAFIN</h1>
        <p>LAPORAN KEUANGAN & REALISASI ANGGARAN</p>
        <p>Periode: {{ \Carbon\Carbon::parse($startDate)->format('d F Y') }} s.d. {{ \Carbon\Carbon::parse($endDate)->format('d F Y') }}</p>
    </div>

    <!-- Summary Metrics -->
    <div class="summary-grid">
        <div class="summary-card">
            <p>TOTAL PENERIMAAN</p>
            <h3>Rp {{ number_format($totalIncome, 0, ',', '.') }}</h3>
        </div>
        <div class="summary-card">
            <p>TOTAL PENGELUARAN</p>
            <h3>Rp {{ number_format($totalExpense, 0, ',', '.') }}</h3>
        </div>
        <div class="summary-card">
            <p>SURPLUS / (DEFISIT)</p>
            <h3>Rp {{ number_format($surplus, 0, ',', '.') }}</h3>
        </div>
        <div class="summary-card">
            <p>SALDO AKHIR</p>
            <h3>{{ $endingBalance !== null ? 'Rp ' . number_format($endingBalance, 0, ',', '.') : 'Tidak tersedia per pos dana' }}</h3>
        </div>
    </div>

    <!-- Rekap per Kategori -->
    <h3 style="margin-bottom: 8px; color: #0b1f3a;">I. Rekap per Kategori Transaksi</h3>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Kategori</th>
                <th>Jenis</th>
                <th class="text-center">Jml Transaksi</th>
                <th class="text-right">Total Realisasi</th>
                <th class="text-right">Porsi</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($categoriesBreakdown as $cb)
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td class="font-bold">{{ $cb['name'] }}</td>
                    <td>{{ $cb['type'] }}</td>
                    <td class="text-center">{{ $cb['count'] }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($cb['total'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ $cb['portion'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Rincian Mutasi Transaksi Approved -->
    <h3 style="margin-bottom: 8px; color: #0b1f3a;">II. Rincian Transaksi Terverifikasi (Approved)</h3>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kode</th>
                <th>Jenis</th>
                <th>Kategori</th>
                <th>Pos Dana</th>
                <th>Keterangan</th>
                <th class="text-right">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $t)
                <tr>
                    <td>{{ $t->transaction_date->format('d/m/Y') }}</td>
                    <td class="font-bold">{{ $t->transaction_code }}</td>
                    <td>{{ $t->type }}</td>
                    <td>{{ $t->category?->name ?? '-' }}</td>
                    <td>{{ $t->fundAllocation?->name ?? '-' }}</td>
                    <td>{{ $t->description }}</td>
                    <td class="text-right font-bold">Rp {{ number_format($t->amount, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Tanda Tangan Audit -->
    <div class="signatures">
        <div class="signature-box">
            <p>Dibuat oleh,</p>
            <p><strong>Bendahara LSP</strong></p>
            <div class="signature-space"></div>
            <p><strong>( Dewi Sartika )</strong></p>
        </div>
        <div class="signature-box">
            <p>Mengetahui & Menyetujui,</p>
            <p><strong>Ketua LSP</strong></p>
            <div class="signature-space"></div>
            <p><strong>( Ahmad Rizki )</strong></p>
        </div>
    </div>
</body>
</html>
