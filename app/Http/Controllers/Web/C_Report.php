<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\M_Setting;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class C_Report extends Controller
{
	protected $user;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
	}

	/**
	 * Display unified Report page (Payment, Attendance, Profit Sharing).
	 */
	public function index(Request $request)
	{
		checkAccess('gym_report', 'a_read');

		$payload = $this->buildReportPayload($request);
		$user = $this->user;

		$data['title'] = 'Laporan Operasional & Keuangan';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Report', 'link' => ''],
		];

		return view('pages.home.report.index', array_merge(compact('user', 'data'), $payload));
	}

	/**
	 * Export filtered report as Excel-friendly CSV (UTF-8 BOM) menggunakan cursor streaming (O(1) RAM).
	 */
	public function export(Request $request)
	{
		checkAccess('gym_report', 'a_read');

		$filters = $this->resolveFilters($request);
		$tab = $filters['tab'];
		$query = $this->buildReportQuery($filters);
		$filename = "report_{$tab}_{$filters['startDate']}_to_{$filters['endDate']}.csv";

		return response()->streamDownload(function () use ($tab, $query) {
			$out = fopen('php://output', 'w');
			fwrite($out, "\xEF\xBB\xBF");

			$iterable = $query ? $query->cursor() : [];
			$idx = 0;

			if ($tab === 'attendance') {
				fputcsv($out, ['No', 'Member', 'Gym', 'Plan', 'Tipe', 'Check In', 'Check Out', 'Credit Terpakai']);
				foreach ($iterable as $r) {
					$idx++;
					fputcsv($out, [
						$idx,
						$r->member_name ?? '-',
						$r->g_name ?? '-',
						$r->pl_name ?? '-',
						$r->pl_type ?? '-',
						$r->at_check_in ? Carbon::parse($r->at_check_in)->format('Y-m-d H:i') : '-',
						$r->at_check_out ? Carbon::parse($r->at_check_out)->format('Y-m-d H:i') : '-',
						(int) ($r->at_credit_used ?? 0),
					]);
				}
			} elseif ($tab === 'profit') {
				fputcsv($out, ['No', 'Ref Payment', 'Tanggal', 'Member', 'Plan', 'Gym', 'App Share (Rp)', 'Gym Share (Rp)', 'Total (Rp)', 'Status', 'Remarks']);
				foreach ($iterable as $r) {
					$idx++;
					fputcsv($out, [
						$idx,
						$r->mp_transaction_reference ?? '-',
						$r->pt_transaction_date ? Carbon::parse($r->pt_transaction_date)->format('Y-m-d H:i') : '-',
						$r->member_name ?? '-',
						$r->pl_name ?? '-',
						$r->g_name ?? '-',
						(int) $r->pt_app_amount,
						(int) $r->pt_gym_amount,
						(int) $r->pt_total_amount,
						strtoupper($r->pt_status ?? 'pending'),
						$r->pt_remarks ?? '-',
					]);
				}
			} else {
				fputcsv($out, ['No', 'Ref Transaksi', 'Tanggal Bayar', 'Member', 'Paket', 'Metode Bayar', 'Nominal (Rp)', 'Status']);
				foreach ($iterable as $r) {
					$idx++;
					fputcsv($out, [
						$idx,
						$r->mp_transaction_reference ?? '-',
						$r->mp_payment_date ?: ($r->created_at ? Carbon::parse($r->created_at)->format('Y-m-d') : '-'),
						$r->member_name ?? '-',
						($r->mp_name ?? $r->pl_name ?? '-') . ($r->m_type ? " ({$r->m_type})" : ''),
						$r->pm_name ?? '-',
						(int) $r->mp_amount,
						strtoupper($r->mp_status ?? 'pending'),
					]);
				}
			}

			fclose($out);
		}, $filename, [
			'Content-Type' => 'text/csv; charset=UTF-8',
		]);
	}

	/**
	 * Render clean print-ready PDF report page.
	 */
	public function print(Request $request)
	{
		checkAccess('gym_report', 'a_read');

		$payload = $this->buildReportPayload($request);
		$setting = M_Setting::where('id', 1)->first();

		return view('pages.home.report.print', array_merge($payload, compact('setting')));
	}

	private function resolveFilters(Request $request): array
	{
		$tab = in_array($request->get('tab'), ['payment', 'attendance', 'profit'], true)
			? $request->get('tab')
			: 'payment';

		$startDate = $request->get('start_date') ?: Carbon::now()->startOfMonth()->format('Y-m-d');
		$endDate = $request->get('end_date') ?: Carbon::now()->format('Y-m-d');
		$gymId = $request->get('gym_id');
		$status = $request->get('status');

		$scopedGymIds = getUserScopedGymIds($request->user());

		$gymsQuery = DB::table('tbl_gyms')->select('id', 'g_name')->orderBy('g_name');
		if ($scopedGymIds !== null) {
			$gyms = empty($scopedGymIds)
				? collect()
				: $gymsQuery->whereIn('id', $scopedGymIds)->get();
			if (!empty($gymId) && !in_array((int) $gymId, $scopedGymIds, true)) {
				$gymId = null;
			}
		} else {
			$gyms = $gymsQuery->get();
		}

		return compact('tab', 'startDate', 'endDate', 'gymId', 'status', 'scopedGymIds', 'gyms');
	}

	/**
	 * Menyusun Query Builder dengan filter range sargable (index-friendly untuk MySQL & SQLite).
	 */
	private function buildReportQuery(array $filters): ?Builder
	{
		$tab = $filters['tab'];
		$startDate = $filters['startDate'];
		$endDate = $filters['endDate'];
		$gymId = $filters['gymId'];
		$status = $filters['status'];
		$scopedGymIds = $filters['scopedGymIds'];

		if ($scopedGymIds !== null && empty($scopedGymIds)) {
			return null;
		}

		$startAt = Carbon::parse($startDate)->startOfDay()->format('Y-m-d H:i:s');
		$endAt = Carbon::parse($endDate)->endOfDay()->format('Y-m-d H:i:s');

		if ($tab === 'attendance') {
			$query = DB::table('tbl_attandences as at')
				->leftJoin('tbl_gyms as g', 'at.gym_id', '=', 'g.id')
				->leftJoin('tbl_memberships as m', 'at.membership_id', '=', 'm.id')
				->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
				->leftJoin('tbl_plans as pl', 'm.plan_id', '=', 'pl.id')
				->select('at.*', 'g.g_name', 'u.name as member_name', 'pl.pl_name', 'pl.pl_type')
				->whereBetween('at.at_check_in', [$startAt, $endAt])
				->orderByDesc('at.at_check_in');

			if ($scopedGymIds !== null) {
				$query->whereIn('at.gym_id', $scopedGymIds);
			}
			if (!empty($gymId)) {
				$query->where('at.gym_id', $gymId);
			}

			return $query;
		}

		if ($tab === 'profit') {
			$query = DB::table('tbl_profit_transactions as pt')
				->leftJoin('tbl_gyms as g', 'pt.gym_id', '=', 'g.id')
				->leftJoin('tbl_membership_payments as mp', 'pt.membership_payment_id', '=', 'mp.id')
				->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
				->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
				->leftJoin('tbl_plans as pl', 'm.plan_id', '=', 'pl.id')
				->select('pt.*', 'g.g_name', 'mp.mp_transaction_reference', 'u.name as member_name', 'pl.pl_name', 'pl.pl_type')
				->whereBetween('pt.pt_transaction_date', [$startAt, $endAt])
				->orderByDesc('pt.id');

			if ($scopedGymIds !== null) {
				$query->whereIn('pt.gym_id', $scopedGymIds);
			}
			if (!empty($gymId)) {
				$query->where('pt.gym_id', $gymId);
			}
			if (!empty($status) && in_array($status, ['pending', 'completed', 'failed'], true)) {
				$query->where('pt.pt_status', $status);
			}

			return $query;
		}

		$query = DB::table('tbl_membership_payments as mp')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as pl', 'm.plan_id', '=', 'pl.id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->select('mp.*', 'u.name as member_name', 'm.m_type', 'pl.pl_name', 'pm.pm_name')
			->where(function ($q) use ($startDate, $endDate, $startAt, $endAt) {
				$q->where(function ($sub) use ($startDate, $endDate) {
					$sub->whereNotNull('mp.mp_payment_date')
						->where('mp.mp_payment_date', '>=', $startDate)
						->where('mp.mp_payment_date', '<=', $endDate . ' 23:59:59');
				})->orWhere(function ($sub) use ($startAt, $endAt) {
					$sub->whereNull('mp.mp_payment_date')
						->whereBetween('mp.created_at', [$startAt, $endAt]);
				});
			})
			->orderByDesc('mp.id');

		if ($scopedGymIds !== null) {
			$query->whereExists(function ($sub) use ($scopedGymIds) {
				$sub->select(DB::raw(1))
					->from('tbl_plan_gyms as pg')
					->whereColumn('pg.plan_id', 'm.plan_id')
					->whereIn('pg.gym_id', $scopedGymIds);
			});
		}
		if (!empty($gymId)) {
			$query->whereExists(function ($sub) use ($gymId) {
				$sub->select(DB::raw(1))
					->from('tbl_plan_gyms as pg')
					->whereColumn('pg.plan_id', 'm.plan_id')
					->where('pg.gym_id', $gymId);
			});
		}
		if (!empty($status) && in_array($status, ['pending', 'completed', 'failed'], true)) {
			$query->where('mp.mp_status', $status);
		}

		return $query;
	}

	private function buildReportPayload(Request $request): array
	{
		$filters = $this->resolveFilters($request);
		$tab = $filters['tab'];
		$query = $this->buildReportQuery($filters);
		$rows = $query ? $query->get() : collect();

		if ($tab === 'attendance') {
			$summary = [
				'total_rows'     => $rows->count(),
				'checked_out'    => $rows->whereNotNull('at_check_out')->count(),
				'total_credit'   => (int) $rows->sum('at_credit_used'),
				'unique_members' => $rows->pluck('membership_id')->unique()->count(),
			];
		} elseif ($tab === 'profit') {
			$summary = [
				'total_rows'       => $rows->count(),
				'total_app_amount' => (int) $rows->sum('pt_app_amount'),
				'total_gym_amount' => (int) $rows->sum('pt_gym_amount'),
				'total_amount'     => (int) $rows->sum('pt_total_amount'),
				'pending_count'    => $rows->where('pt_status', 'pending')->count(),
			];
		} else {
			$summary = [
				'total_rows'      => $rows->count(),
				'completed_total' => (int) $rows->where('mp_status', 'completed')->sum('mp_amount'),
				'pending_total'   => (int) $rows->where('mp_status', 'pending')->sum('mp_amount'),
				'failed_count'    => $rows->where('mp_status', 'failed')->count(),
			];
		}

		return [
			'tab'       => $filters['tab'],
			'startDate' => $filters['startDate'],
			'endDate'   => $filters['endDate'],
			'gymId'     => $filters['gymId'],
			'status'    => $filters['status'],
			'gyms'      => $filters['gyms'],
			'rows'      => $rows,
			'summary'   => $summary,
		];
	}
}
