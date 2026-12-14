<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan {{ strtoupper($tab) }} — {{ $setting->st_name ?? 'Gym Member OA' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon/favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}">
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            margin: 24px;
            font-size: 13px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #059669;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header h2 {
            margin: 0 0 4px;
        }
        .meta {
            color: #4b5563;
            font-size: 12px;
        }
        .summary-bar {
            display: flex;
            gap: 20px;
            margin-bottom: 18px;
            padding: 12px;
            background: #f3f4f6;
            border-radius: 6px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 7px 9px;
            text-align: left;
        }
        th {
            background: #f9fafb;
            font-weight: bold;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .no-print {
            margin-bottom: 16px;
        }
        @media print {
            .no-print { display: none; }
            body { margin: 10px; }
        }
    </style>
</head>

<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px; background:linear-gradient(135deg,#059669,#10b981); color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">
            Cetak / Simpan sebagai PDF
        </button>
    </div>

    <div class="header">
        <div>
            <h2>{{ $setting->st_name ?? 'Gym Member OA' }}</h2>
            <div class="meta">{{ $setting->st_address ?? '' }} • {{ $setting->st_phone ?? '' }} • {{ $setting->st_email ?? '' }}</div>
        </div>
        <div class="text-right">
            <strong>LAPORAN {{ strtoupper($tab) }}</strong>
            <div class="meta">Periode: {{ $startDate }} s/d {{ $endDate }}</div>
            <div class="meta">Dicetak: {{ now()->format('d M Y H:i') }}</div>
        </div>
    </div>

    <div class="summary-bar">
        @if ($tab === 'payment')
            <div><strong>Total Transaksi:</strong> {{ $summary['total_rows'] }}</div>
            <div><strong>Omzet Completed:</strong> {{ formatRupiah($summary['completed_total']) }}</div>
            <div><strong>Nominal Pending:</strong> {{ formatRupiah($summary['pending_total']) }}</div>
        @elseif ($tab === 'attendance')
            <div><strong>Total Kunjungan:</strong> {{ $summary['total_rows'] }}</div>
            <div><strong>Sudah Check-out:</strong> {{ $summary['checked_out'] }}</div>
            <div><strong>Total Credit:</strong> {{ $summary['total_credit'] }} Point</div>
        @else
            <div><strong>Total Bagi Hasil:</strong> {{ $summary['total_rows'] }}</div>
            <div><strong>Share Aplikasi:</strong> {{ formatRupiah($summary['total_app_amount']) }}</div>
            <div><strong>Share Gym:</strong> {{ formatRupiah($summary['total_gym_amount']) }}</div>
            <div><strong>Total Nominal:</strong> {{ formatRupiah($summary['total_amount']) }}</div>
        @endif
    </div>

    <table>
        <thead>
            @if ($tab === 'attendance')
                <tr>
                    <th>No</th>
                    <th>Member</th>
                    <th>Gym</th>
                    <th>Plan</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th class="text-center">Credit</th>
                </tr>
            @elseif ($tab === 'profit')
                <tr>
                    <th>No</th>
                    <th>Ref Payment</th>
                    <th>Tanggal</th>
                    <th>Member</th>
                    <th>Gym</th>
                    <th class="text-right">App Share</th>
                    <th class="text-right">Gym Share</th>
                    <th class="text-right">Total</th>
                    <th class="text-center">Status</th>
                </tr>
            @else
                <tr>
                    <th>No</th>
                    <th>Ref Transaksi</th>
                    <th>Tanggal</th>
                    <th>Member</th>
                    <th>Paket</th>
                    <th>Metode</th>
                    <th class="text-right">Nominal</th>
                    <th class="text-center">Status</th>
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                @if ($tab === 'attendance')
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $row->member_name ?? '-' }}</td>
                        <td>{{ $row->g_name ?? '-' }}</td>
                        <td>{{ $row->pl_name ?? '-' }}</td>
                        <td>{{ $row->at_check_in ? \Carbon\Carbon::parse($row->at_check_in)->format('d M Y H:i') : '-' }}</td>
                        <td>{{ $row->at_check_out ? \Carbon\Carbon::parse($row->at_check_out)->format('d M Y H:i') : '-' }}</td>
                        <td class="text-center">{{ (int) ($row->at_credit_used ?? 0) }}</td>
                    </tr>
                @elseif ($tab === 'profit')
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $row->mp_transaction_reference ?? '-' }}</td>
                        <td>{{ $row->pt_transaction_date ? \Carbon\Carbon::parse($row->pt_transaction_date)->format('d M Y H:i') : '-' }}</td>
                        <td>{{ $row->member_name ?? '-' }}</td>
                        <td>{{ $row->g_name ?? '-' }}</td>
                        <td class="text-right">{{ formatRupiah($row->pt_app_amount) }}</td>
                        <td class="text-right">{{ formatRupiah($row->pt_gym_amount) }}</td>
                        <td class="text-right">{{ formatRupiah($row->pt_total_amount) }}</td>
                        <td class="text-center">{{ strtoupper($row->pt_status) }}</td>
                    </tr>
                @else
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $row->mp_transaction_reference ?? '-' }}</td>
                        <td>{{ $row->mp_payment_date ?: ($row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('Y-m-d') : '-') }}</td>
                        <td>{{ $row->member_name ?? '-' }}</td>
                        <td>{{ $row->mp_name ?? $row->pl_name ?? '-' }}</td>
                        <td>{{ $row->pm_name ?? '-' }}</td>
                        <td class="text-right">{{ formatRupiah($row->mp_amount) }}</td>
                        <td class="text-center">{{ strtoupper($row->mp_status) }}</td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="9" class="text-center">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>

</html>
