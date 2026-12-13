@extends('layouts.home.index', ['title' => 'Laporan Operasional & Keuangan', 'submenu' => 'report', 'page' => 'report'])

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <x-header :breadcrumb1="$data['breadcrumb'][0]['name'] ?? ''" :link1="$data['breadcrumb'][0]['link'] ?? '#'" :breadcrumb2="$data['breadcrumb'][1]['name'] ?? ''" :link2="$data['breadcrumb'][1]['link'] ?? '#'" />

        {{-- Navigation Tabs --}}
        <ul class="nav nav-pills mb-4" role="tablist">
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'payment' ? 'active' : '' }}"
                    href="{{ route('report', ['tab' => 'payment', 'start_date' => $startDate, 'end_date' => $endDate]) }}">
                    <i class="bx bx-wallet me-1"></i> Laporan Pembayaran / Omzet
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'attendance' ? 'active' : '' }}"
                    href="{{ route('report', ['tab' => 'attendance', 'start_date' => $startDate, 'end_date' => $endDate]) }}">
                    <i class="bx bx-qr me-1"></i> Laporan Kunjungan (Attendance)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'profit' ? 'active' : '' }}"
                    href="{{ route('report', ['tab' => 'profit', 'start_date' => $startDate, 'end_date' => $endDate]) }}">
                    <i class="bx bx-line-chart me-1"></i> Laporan Bagi Hasil (Profit)
                </a>
            </li>
        </ul>

        {{-- Filter Card --}}
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('report') }}" class="row g-3 align-items-end">
                    <input type="hidden" name="tab" value="{{ $tab }}">

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Dari Tanggal</label>
                        <input type="date" name="start_date" class="form-control" value="{{ $startDate }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold">Sampai Tanggal</label>
                        <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                    </div>

                    @if (in_array($tab, ['attendance', 'profit']))
                        <div class="col-md-2">
                            <label class="form-label fw-bold">Filter Gym</label>
                            <select name="gym_id" class="form-select">
                                <option value="">Semua Gym</option>
                                @foreach ($gyms as $gym)
                                    <option value="{{ $gym->id }}" {{ (string) $gymId === (string) $gym->id ? 'selected' : '' }}>
                                        {{ $gym->g_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if (in_array($tab, ['payment', 'profit']))
                        <div class="col-md-2">
                            <label class="form-label fw-bold">Status</label>
                            <select name="status" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="completed" {{ $status === 'completed' ? 'selected' : '' }}>Completed</option>
                                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
                            </select>
                        </div>
                    @endif

                    <div class="col-md-auto d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bx bx-filter-alt me-1"></i> Terapkan
                        </button>
                        <a href="{{ route('report.export', request()->query()) }}" class="btn btn-success">
                            <i class="bx bx-spreadsheet me-1"></i> Export Excel
                        </a>
                        <a href="{{ route('report.print', request()->query()) }}" target="_blank" class="btn btn-outline-dark">
                            <i class="bx bx-printer me-1"></i> Cetak / PDF
                        </a>
                    </div>
                </form>
            </div>
        </div>

        {{-- Summary KPIs --}}
        <div class="row g-3 mb-4">
            @if ($tab === 'payment')
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Total Transaksi</small><h4 class="mb-0 fw-bold">{{ $summary['total_rows'] }}</h4></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Omzet Lunas (Completed)</small><h4 class="mb-0 fw-bold text-success">{{ formatRupiah($summary['completed_total']) }}</h4></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Nominal Pending</small><h4 class="mb-0 fw-bold text-warning">{{ formatRupiah($summary['pending_total']) }}</h4></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Transaksi Gagal</small><h4 class="mb-0 fw-bold text-danger">{{ $summary['failed_count'] }}</h4></div></div>
                </div>
            @elseif ($tab === 'attendance')
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Total Kunjungan</small><h4 class="mb-0 fw-bold">{{ $summary['total_rows'] }}</h4></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Sudah Check-out</small><h4 class="mb-0 fw-bold text-success">{{ $summary['checked_out'] }}</h4></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Member Unik</small><h4 class="mb-0 fw-bold text-primary">{{ $summary['unique_members'] }}</h4></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Total Credit Terpakai</small><h4 class="mb-0 fw-bold">{{ $summary['total_credit'] }} Point</h4></div></div>
                </div>
            @else
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Total Bagi Hasil</small><h4 class="mb-0 fw-bold">{{ $summary['total_rows'] }}</h4><small class="text-warning">{{ $summary['pending_count'] }} pending</small></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Share Aplikasi</small><h4 class="mb-0 fw-bold text-primary">{{ formatRupiah($summary['total_app_amount']) }}</h4></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Share Mitra Gym</small><h4 class="mb-0 fw-bold text-success">{{ formatRupiah($summary['total_gym_amount']) }}</h4></div></div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="card"><div class="card-body"><small class="text-muted">Total Nominal</small><h4 class="mb-0 fw-bold">{{ formatRupiah($summary['total_amount']) }}</h4></div></div>
                </div>
            @endif
        </div>

        {{-- Data Table --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Data Laporan ({{ $startDate }} s/d {{ $endDate }})</h5>
                <span class="badge bg-label-primary">{{ $rows->count() }} baris</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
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
                                <th class="text-end">App Share</th>
                                <th class="text-end">Gym Share</th>
                                <th class="text-end">Total</th>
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
                                <th class="text-end">Nominal</th>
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
                                    <td>{{ ($row->pl_name ?? '-') . ($row->pl_type ? " ({$row->pl_type})" : '') }}</td>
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
                                    <td class="text-end">{{ formatRupiah($row->pt_app_amount) }}</td>
                                    <td class="text-end">{{ formatRupiah($row->pt_gym_amount) }}</td>
                                    <td class="text-end fw-semibold">{{ formatRupiah($row->pt_total_amount) }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-label-{{ $row->pt_status === 'completed' ? 'success' : ($row->pt_status === 'failed' ? 'danger' : 'warning') }}">
                                            {{ strtoupper($row->pt_status) }}
                                        </span>
                                    </td>
                                </tr>
                            @else
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>{{ $row->mp_transaction_reference ?? '-' }}</td>
                                    <td>{{ $row->mp_payment_date ?: ($row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('Y-m-d') : '-') }}</td>
                                    <td>{{ $row->member_name ?? '-' }}</td>
                                    <td>{{ ($row->mp_name ?? $row->pl_name ?? '-') . ($row->m_type ? " ({$row->m_type})" : '') }}</td>
                                    <td>{{ $row->pm_name ?? '-' }}</td>
                                    <td class="text-end fw-semibold">{{ formatRupiah($row->mp_amount) }}</td>
                                    <td class="text-center">
                                        <span class="badge bg-label-{{ $row->mp_status === 'completed' ? 'success' : ($row->mp_status === 'failed' ? 'danger' : 'warning') }}">
                                            {{ strtoupper($row->mp_status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">Tidak ada data pada rentang filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
