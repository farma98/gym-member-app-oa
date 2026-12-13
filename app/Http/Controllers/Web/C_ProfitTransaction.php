<?php

namespace App\Http\Controllers\Web;

use App\Models\M_ProfitTransaction;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_ProfitTransaction
{
	protected $user;
	protected $M_ProfitTransaction;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_ProfitTransaction = new M_ProfitTransaction();
	}

	/**
	 * Display a listing of profit sharing transactions.
	 */
	public function index(Request $request)
	{
		checkAccess('md_profit_transaction', 'a_read');

		$user = $this->user;
		$scopedGymIds = getUserScopedGymIds($request->user());

		$data['title'] = 'Profit Transaction Data';
		$data['summary'] = $this->M_ProfitTransaction->getSummaryStats($scopedGymIds);
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Package', 'link' => ''],
			['name' => 'Profit Transaction', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination;
			}

			$rows = $this->M_ProfitTransaction->getAllData($request->get('status'), $scopedGymIds);

			return DataTables::of($rows)
				->addIndexColumn()
				->addColumn('pl_name', function ($row) {
					return ($row->pl_name ?? '-') . ($row->pl_type ? ' (' . $row->pl_type . ')' : '');
				})
				->addColumn('pt_app_amount', fn($row) => formatRupiah($row->pt_app_amount))
				->addColumn('pt_gym_amount', fn($row) => formatRupiah($row->pt_gym_amount))
				->addColumn('pt_total_amount', fn($row) => formatRupiah($row->pt_total_amount))
				->addColumn('pt_transaction_date', function ($row) {
					return $row->pt_transaction_date
						? Carbon::parse($row->pt_transaction_date)->translatedFormat('d M Y H:i')
						: '-';
				})
				->addColumn('pt_status', function ($row) {
					return match ($row->pt_status) {
						'completed' => '<span class="badge bg-label-success">COMPLETED</span>',
						'failed'    => '<span class="badge bg-label-danger">FAILED</span>',
						default     => '<span class="badge bg-label-warning">PENDING</span>',
					};
				})
				->addColumn('action', function ($row) {
					$encryptedId = Crypt::encrypt($row->id);

					$dropdown = '
						<div class="dropdown d-inline">
							<button class="btn btn-sm btn-label-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
								<i class="fas fa-ellipsis-v"></i>
							</button>
							<ul class="dropdown-menu dropdown-menu-end shadow-sm">
								<li>
									<a href="javascript:void(0)" class="dropdown-item btn-detail" data-id="' . $encryptedId . '">
										<i class="fas fa-eye text-info me-2"></i> Detail
									</a>
								</li>
								<li>
									<a href="javascript:void(0)" class="dropdown-item btn-status" data-id="' . $encryptedId . '">
										<i class="fas fa-toggle-on text-warning me-2"></i> Update Status
									</a>
								</li>
								<li><hr class="dropdown-divider"></li>
								<li>
									<a href="javascript:void(0)" class="dropdown-item text-danger btn-delete" data-id="' . $encryptedId . '">
										<i class="fas fa-trash-alt me-2"></i> Hapus
									</a>
								</li>
							</ul>
						</div>
					';

					return $dropdown;
				})
				->rawColumns(['pt_status', 'action'])
				->make(true);
		}

		return view('pages.home.profit_transaction.index', compact('user', 'data'));
	}

	/**
	 * Display detail of a profit transaction.
	 */
	public function show($idEncrypted)
	{
		checkAccess('md_profit_transaction', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = $this->M_ProfitTransaction->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $this->user)) {
			return response()->json([
				'status'  => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Data retrieved successfully.',
			'data'    => $data,
		]);
	}

	/**
	 * Retrieve current status & remarks for settlement update modal.
	 */
	public function status($idEncrypted)
	{
		checkAccess('md_profit_transaction', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_ProfitTransaction::select('id', 'gym_id', 'pt_status', 'pt_remarks')->find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $this->user)) {
			return response()->json([
				'status'  => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Data retrieved successfully.',
			'data'    => $data,
			'id'      => $idEncrypted,
		]);
	}

	/**
	 * Update settlement status and remarks.
	 */
	public function confirm(Request $request, $id)
	{
		checkAccess('md_profit_transaction', 'a_update');

		$data = M_ProfitTransaction::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden, Data not found!',
			], 404);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $request->user())) {
			return response()->json([
				'status'  => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		$validator = Validator::make($request->all(), [
			'pt_status'  => 'required|in:pending,completed,failed',
			'pt_remarks' => 'nullable|string|max:1000',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'errors' => $validator->errors(),
			], 422);
		}

		try {
			DB::beginTransaction();

			$before = $data->toArray();

			$data->update([
				'pt_status'  => $request->pt_status,
				'pt_remarks' => $request->pt_remarks ?? $data->pt_remarks,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Profit Transaction Data',
				"Update Profit Transaction ID: {$id}\n" .
					"Before:\n" . json_encode($before, JSON_PRETTY_PRINT) . "\n\n" .
					"After:\n" . json_encode($after, JSON_PRETTY_PRINT)
			);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Profit transaction status updated successfully.',
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update data.',
				'error'   => app()->environment('local') ? $e->getMessage() : null,
			], 500);
		}
	}

	/**
	 * Remove a profit transaction.
	 */
	public function destroy(Request $request, $idEncrypted)
	{
		checkAccess('md_profit_transaction', 'a_delete');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_ProfitTransaction::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden, Data not found!',
			], 404);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $request->user())) {
			return response()->json([
				'status'  => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		try {
			DB::beginTransaction();

			$oldData = $data->toArray();

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'Profit Transaction Data',
				"Delete Profit Transaction:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
			);

			$data->delete();

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Successfully deleted data!',
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to delete data!',
				'error'   => app()->environment('local') ? $e->getMessage() : null,
			], 500);
		}
	}
}
