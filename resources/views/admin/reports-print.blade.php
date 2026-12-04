<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $reportTitle }} - RecycleHub</title>
    <style>
        :root { color: #052e16; font-family: Arial, sans-serif; }
        body { margin: 24px; }
        h1, h2, p { margin: 0 0 10px; }
        h1 { color: #064e3b; font-size: 24px; }
        h2 { font-size: 19px; }
        .meta { color: #365b46; font-size: 13px; }
        .summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 22px 0; }
        .summary article { border: 1px solid #b7dfce; border-radius: 8px; padding: 12px; }
        .summary span, .summary strong { display: block; }
        .summary span { color: #365b46; font-size: 12px; }
        .summary strong { margin-top: 5px; color: #064e3b; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { padding: 7px 6px; border: 1px solid #b7dfce; text-align: left; vertical-align: top; }
        th { color: #fff; background: #064e3b; }
        .print-actions { margin: 0 0 18px; }
        .print-actions button { padding: 9px 14px; border: 0; border-radius: 6px; color: #fff; background: #047857; cursor: pointer; }
        @media (max-width: 700px) {
            body { margin: 12px; }
            .summary { grid-template-columns: repeat(2, 1fr); }
            .table-wrap { overflow-x: auto; }
            table { min-width: 900px; }
        }
        @media print {
            body { margin: 0; }
            .print-actions { display: none; }
            .summary article, th, td { break-inside: avoid; }
            th { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="print-actions">
        <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    </div>
    <header>
        <h1>RecycleHub</h1>
        <h2>{{ $reportTitle }}</h2>
        <p class="meta">Periode: {{ $period }} | Dibuat pada: {{ $generatedAt->format('d/m/Y H:i') }}</p>
    </header>

    <section class="summary" aria-label="Ringkasan laporan">
        <article><span>Total Setoran Berhasil</span><strong>Rp {{ number_format($summary['deposit'], 0, ',', '.') }}</strong></article>
        <article><span>Total Penarikan Berhasil</span><strong>Rp {{ number_format($summary['withdrawal'], 0, ',', '.') }}</strong></article>
        <article><span>Total Berat Setoran</span><strong>{{ number_format($summary['weight'], 2, ',', '.') }} kg</strong></article>
        <article><span>Jumlah Transaksi Berhasil</span><strong>{{ number_format($summary['count'], 0, ',', '.') }}</strong></article>
    </section>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Tanggal</th>
                    <th>Kode Transaksi</th>
                    <th>Jenis Transaksi</th>
                    <th>Nama Nasabah</th>
                    <th>Jenis Sampah</th>
                    <th>Berat Aktual</th>
                    <th>Total Transaksi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    @php
                        $statusLabel = match ($row->status) {
                            'menunggu' => 'Menunggu',
                            'diproses' => 'Diproses',
                            'berhasil' => 'Berhasil',
                            'ditolak' => 'Ditolak',
                            'dibatalkan' => 'Dibatalkan',
                            default => ucfirst($row->status),
                        };
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ \Carbon\Carbon::parse($row->report_date)->format('d/m/Y') }}</td>
                        <td>{{ $row->transaction_code }}</td>
                        <td>{{ $row->transaction_type }}</td>
                        <td>{{ $row->customer_name }}</td>
                        <td>{{ $row->waste_type_name ?? '-' }}</td>
                        <td>{{ $row->weight === null ? '-' : number_format((float) $row->weight, 2, ',', '.').' kg' }}</td>
                        <td>{{ $row->amount === null ? '-' : 'Rp '.number_format((float) $row->amount, 0, ',', '.') }}</td>
                        <td>{{ $statusLabel }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9">Tidak ada transaksi pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <script>
        window.addEventListener('load', () => window.print());
    </script>
</body>
</html>
