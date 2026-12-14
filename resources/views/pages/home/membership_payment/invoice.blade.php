<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoiceNumber }} — {{ $setting->st_name ?? 'Gym Member App' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon/favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.ico') }}">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1e293b;
            background: #f1f5f9;
            margin: 0;
            padding: 24px;
            font-size: 13px;
            line-height: 1.5;
        }

        .invoice-box {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 36px 40px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
        }

        .toolbar {
            max-width: 820px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            border-radius: 6px;
            border: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #ffffff;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #059669;
            padding-bottom: 20px;
            margin-bottom: 24px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand img {
            max-height: 52px;
            max-width: 150px;
            object-fit: contain;
        }

        .brand h1 {
            margin: 0 0 4px;
            font-size: 20px;
            color: #0f172a;
        }

        .brand p {
            margin: 0;
            color: #64748b;
            font-size: 12px;
        }

        .inv-meta {
            text-align: right;
        }

        .inv-title {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 1px;
            color: #0f172a;
            margin: 0 0 6px;
        }

        .badge-paid {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #dcfce7;
            color: #166534;
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 0.6px;
            border: 1px solid #86efac;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }

        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 16px;
        }

        .info-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .info-value {
            font-size: 14px;
            font-weight: 700;
            color: #0f172a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        th {
            background: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 11px 14px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .text-right {
            text-align: right;
        }

        .totals {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
        }

        .qr-box {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 12px 14px;
            max-width: 340px;
        }

        .qr-box img {
            width: 68px;
            height: 68px;
            object-fit: contain;
            background: #ffffff;
            padding: 4px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }

        .summary-table {
            width: 300px;
            margin-bottom: 0;
        }

        .summary-table td {
            padding: 7px 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-table tr.grand-total td {
            border-top: 2px solid #0f172a;
            border-bottom: none;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            padding-top: 10px;
        }

        .footer {
            margin-top: 32px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            color: #64748b;
            font-size: 11px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .toolbar {
                display: none !important;
            }

            .invoice-box {
                box-shadow: none;
                border: none;
                padding: 10px 14px;
                max-width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <a href="{{ route('membership_payment') }}" class="btn btn-secondary">Kembali</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="invoice-box">
        <div class="header">
            <div class="brand">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Brand Logo">
                @endif
                <div>
                    <h1>{{ $setting->st_name ?? 'Gym Member App (GMA)' }}</h1>
                    <p>{{ $setting->st_address ?? 'Indonesia' }}</p>
                    <p>Telp: {{ $setting->st_phone ?? '-' }} | Email: {{ $setting->st_email ?? '-' }}</p>
                </div>
            </div>
            <div class="inv-meta">
                <div class="inv-title">INVOICE</div>
                <div style="font-weight: 700; margin-bottom: 6px;">{{ $invoiceNumber }}</div>
                <span class="badge-paid">LUNAS / COMPLETED</span>
            </div>
        </div>

        <div class="grid-2">
            <div class="info-card">
                <div class="info-label">Ditagihkan Kepada (Member)</div>
                <div class="info-value">{{ $invoice->member_name ?? '-' }}</div>
                <div>{{ $invoice->member_email ?? '-' }}</div>
                <div>{{ $invoice->member_phone ?: '-' }}</div>
                @if (!empty($invoice->member_address))
                    <div style="color:#64748b; font-size:12px; margin-top:2px;">{{ $invoice->member_address }}</div>
                @endif
            </div>
            <div class="info-card">
                <div class="info-label">Detail Pembayaran</div>
                <div><strong>Tanggal Bayar:</strong>
                    {{ $paidDate ? \Carbon\Carbon::parse($paidDate)->translatedFormat('d F Y') : '-' }}
                </div>
                <div><strong>Metode Bayar:</strong> {{ $invoice->pm_name ?? '-' }}</div>
                <div><strong>Referensi:</strong> {{ $invoice->mp_transaction_reference ?: '-' }}</div>
                <div><strong>Masa Aktif:</strong>
                    {{ $invoice->m_start_date ? \Carbon\Carbon::parse($invoice->m_start_date)->format('d M Y') : '-' }}
                    s/d
                    {{ $invoice->m_end_date ? \Carbon\Carbon::parse($invoice->m_end_date)->format('d M Y') : '-' }}
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 55%;">Deskripsi Paket Membership</th>
                    <th style="width: 20%;">Tipe</th>
                    <th class="text-right" style="width: 25%;">Nominal</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="font-weight: 700; font-size: 14px;">
                            {{ $invoice->mp_name ?: ($invoice->m_name ?: ($invoice->pl_name ?: 'Paket Membership')) }}
                        </div>
                        @if (($invoice->m_type ?? $invoice->pl_type) === 'credit')
                            <div style="color:#64748b; font-size:12px;">
                                Kuota Kredit: {{ (int) $invoice->m_remaining_credit }} Poin
                            </div>
                        @else
                            <div style="color:#64748b; font-size:12px;">
                                Durasi Paket: {{ (int) ($invoice->pl_duration_month ?? 1) }} Bulan
                            </div>
                        @endif
                        @if (!empty($eligibleGyms))
                            <div style="color:#475569; font-size:12px; margin-top:4px;">
                                <strong>Akses Gym:</strong> {{ implode(', ', $eligibleGyms) }}
                            </div>
                        @endif
                    </td>
                    <td style="text-transform: uppercase; font-weight: 600;">
                        {{ $invoice->m_type ?? ($invoice->pl_type ?? '-') }}
                    </td>
                    <td class="text-right" style="font-weight: 700;">
                        {{ formatRupiah($invoice->mp_amount) }}
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="totals">
            <div>
                @if ($qrUrl)
                    <div class="qr-box">
                        <img src="{{ $qrUrl }}" alt="QR Membership">
                        <div>
                            <div style="font-weight: 700; font-size: 12px;">QR Code Membership</div>
                            <div style="font-size: 11px; color: #64748b;">
                                Tunjukkan QR Code ini di meja resepsionis gym rekanan untuk check-in.
                            </div>
                        </div>
                    </div>
                @elseif (!empty($invoice->mp_note))
                    <div class="info-card" style="max-width:340px;">
                        <div class="info-label">Catatan</div>
                        <div>{{ $invoice->mp_note }}</div>
                    </div>
                @endif
            </div>

            <table class="summary-table">
                <tr>
                    <td>Subtotal</td>
                    <td class="text-right">{{ formatRupiah($invoice->mp_amount) }}</td>
                </tr>
                <tr>
                    <td>Status</td>
                    <td class="text-right" style="color:#166534; font-weight:700;">LUNAS</td>
                </tr>
                <tr class="grand-total">
                    <td>Total Dibayar</td>
                    <td class="text-right">{{ formatRupiah($invoice->mp_amount) }}</td>
                </tr>
            </table>
        </div>

        <div class="footer">
            <div>Dokumen ini diterbitkan secara elektronik oleh {{ $setting->st_name ?? 'GMA' }} dan sah tanpa tanda tangan basah.</div>
            <div>Dicetak: {{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </div>
</body>

</html>
