<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_PaymentMethod;
use App\Models\M_Plan;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class C_Membership
{
	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_Membership = new M_Membership();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('gym_membership', 'a_read');

		$user = $this->user;

		$data['title'] = 'Membership Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Membership', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = $this->M_Membership->getAllData();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('m_name', function ($row) {
					return $row->m_name . ' (' . $row->m_type . ')';
				})
				->addColumn('m_start_date', function ($row) {
					return $row->m_start_date ? Carbon::parse($row->m_start_date)->translatedFormat('d F Y') : '-';
				})
				->addColumn('m_end_date', function ($row) {
					return $row->m_end_date ? Carbon::parse($row->m_end_date)->translatedFormat('d F Y') : '-';
				})
				->addColumn('m_remaining_credit', function ($row) {
					return $row->m_remaining_credit == 0 ? '-' : $row->m_remaining_credit . ' Point';
				})
				->addColumn('m_remaining_duration', function ($row) {
					return $row->m_remaining_duration == 0 ? '-' : $row->m_remaining_duration . ' Day';
				})
				->addColumn('m_status', function ($row) {
					switch ($row->m_status) {
						case 'pending':
							return '<span class="badge bg-label-warning">WAITING</span>';
							break;
						case 'completed':
							return '<span class="badge bg-label-success">ACTIVE</span>';
							break;
						case 'failed':
							return '<span class="badge bg-label-danger">NON-ACTIVE</span>';
							break;

						default:
							return '<span class="badge bg-label-warning">WAITING</span>';
							break;
					}
				})
				->addColumn('action', function ($row) {
					$encryptedId = Crypt::encrypt($row->id);

					$dropdown = '
						<div class="dropdown d-inline">
							<button class="btn btn-sm btn-label-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
								<i class="fas fa-ellipsis-v"></i>
							</button>
							<ul class="dropdown-menu dropdown-menu-end shadow-sm">';

					$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-detail" data-id="' . $encryptedId . '">
										<i class="fas fa-eye text-info me-2"></i> Detail
									</a>
								</li>';

					if ($row->mp_payment_date == null) {
						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-edit" data-id="' . $encryptedId . '">
										<i class="fas fa-pencil-alt text-warning me-2"></i> Edit
									</a>
								</li>';
					}

					if ($row->m_status == 'completed' || $row->m_status == 'failed') {
						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-status" data-id="' . $encryptedId . '">
										<i class="fas fa-check text-dark me-2"></i> Status
									</a>
								</li>';
					}

					$dropdown .= '<li><hr class="dropdown-divider"></li>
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
				->rawColumns(['m_status', 'action'])
				->make(true);
		}

		return view('pages.home.membership.index', compact('user', 'data'));
	}

	/**
	 * Show the form for creating a new resource.
	 */
	public function create()
	{
		//
	}

	/**
	 * Store a newly created resource in storage.
	 */
	public function store(Request $request)
	{
		checkAccess('gym_membership', 'a_create');

		// ✅ Check Data Exist by status pending
		$existsPending = M_Membership::where('user_id', $request->user_id)
			->where('m_status', 'pending')
			->exists();

		if ($existsPending) {
			return response()->json([
				'status' => false,
				'message' => 'This user is already assigned to membership status pending.'
			]);
		}

		// ✅ Check Data Exist by status completed
		$existsCompleted = M_Membership::where('user_id', $request->user_id)
			->where('m_status', 'completed')
			->where('m_end_date', '>=', Carbon::now()->format('Y-m-d'))
			->exists();

		if ($existsCompleted) {
			return response()->json([
				'status' => false,
				'message' => 'This user is already assigned to membership status still active.'
			]);
		}

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			$plan = M_Plan::find($request->plan_id);
			$paymentMethod = M_PaymentMethod::find($request->payment_method_id);

			$data = M_Membership::create([
				'user_id' => $request->user_id,
				'plan_id' => $request->plan_id,
				'm_name' => $plan->pl_name,
				'm_type' => $plan->pl_type,
				'm_remaining_credit' => $plan->pl_type === 'credit' ? ($plan->pl_credit_amount ?? 0) : 0,
				'm_remaining_duration' => $plan->pl_type === 'duration' ? (($plan->pl_duration_month ?? 1) * 30) : 0,
				'm_valid_day' => $plan->pl_valid_day ?? 0,
				'm_status' => 'pending',
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Membership Data', "Add Membership:\n" . json_encode($data, JSON_PRETTY_PRINT));

			$payment = M_MembershipPayment::create([
				'membership_id' => $data->id,
				'payment_method_id' => $request->payment_method_id,
				'mp_amount' => $plan->pl_price,
				'mp_status' => 'pending',
				'mp_name' => $plan->pl_name,
				'mp_transaction_reference' => 'TRX-' . strtoupper(uniqid()),
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Membership Payment Data', "Add Membership Payment:\n" . json_encode($payment, JSON_PRETTY_PRINT));

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => "Data has been saved successfully."
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => 'Failed To Add Data',
				'error' => $e->getMessage()
			]);
		}
	}

	/**
	 * Display the specified resource.
	 */
	public function show($idEncrypted)
	{
		checkAccess('gym_membership', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_Membership->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		return response()->json([
			'status' => true,
			'message' => 'Data retrieved successfully.',
			'data' => $data,
		]);
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit($idEncrypted)
	{
		checkAccess('gym_membership', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_Membership->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		return response()->json([
			'status' => true,
			'message' => 'Data retrieved successfully.',
			'data' => $data,
			'id' => $idEncrypted
		]);
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, $id)
	{
		checkAccess('gym_membership', 'a_update');

		$data = M_Membership::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		$validator = $this->validationData($request, $id);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			$plan = M_Plan::find($request->plan_id);
			$paymentMethod = M_PaymentMethod::find($request->payment_method_id);

			// 🔥 take data before updating
			$before = $data->toArray();

			$data->update([
				'user_id' => $request->user_id,
				'plan_id' => $request->plan_id,
				'm_name' => $plan->pl_name,
				'm_type' => $plan->pl_type,
				'm_remaining_credit' => $plan->pl_type === 'credit' ? $plan->pl_credit_amount : 0,
				'm_remaining_duration' => $plan->pl_type === 'duration' ? $plan->pl_duration_month * 30 : 0,
				'm_valid_day' => $plan->pl_valid_day,
				'm_status' => 'pending',
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// 🔥 retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Membership Data',
				"Update Membership ID: {$id}\n" .
					"Before:\n" . json_encode($before, JSON_PRETTY_PRINT) . "\n\n" .
					"After:\n" . json_encode($after, JSON_PRETTY_PRINT)
			);

			$payment = M_MembershipPayment::where('membership_id', $data->id)->first();

			if ($payment) {
				$paymentBefore = $payment->toArray();

				$payment->update([
					'membership_id' => $data->id,
					'payment_method_id' => $request->payment_method_id,
					'mp_amount' => $plan->pl_price,
					'mp_status' => 'pending',
					'mp_name' => $plan->pl_name,
					'updated_by' => $request->user()->id,
					'updated_at' => Carbon::now(),
				]);

				$paymentAfter = $payment->fresh()->toArray();

				saveLogActivity(
					$request->user()->id,
					'Update',
					'Membership Payment Data',
					"Update Membership Payment ID: {$payment->id}\n" .
						"Before:\n" . json_encode($paymentBefore, JSON_PRETTY_PRINT) . "\n\n" .
						"After:\n" . json_encode($paymentAfter, JSON_PRETTY_PRINT)
				);
			}

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => "Data has been updated successfully."
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => "Failed to update data",
				'error' => $e->getMessage()
			]);
		}
	}

	public function status(Request $request, $id)
	{
		checkAccess('gym_membership', 'a_update');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_Membership::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			// save old data before deleting it
			$before = $data->toArray();

			$data->update([
				'm_status' => $data->m_status === 'completed'
					? 'failed'
					: 'completed',
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// 🔥 retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Membership Data',
				"Update Membership ID: {$id}\n" .
					"Before:\n" . json_encode($before, JSON_PRETTY_PRINT) . "\n\n" .
					"After:\n" . json_encode($after, JSON_PRETTY_PRINT)
			);

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => 'Successfully Status!'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => 'Failed to update data!',
				'error' => $e->getMessage()
			]);
		}
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(Request $request, $id)
	{
		checkAccess('gym_membership', 'a_delete');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_Membership::find($id);
		$membershipPayments = M_MembershipPayment::where('membership_id', $id)->get();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			// save old data before deleting it
			$oldData = $data->toArray();

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'Membership Data',
				"Delete Membership:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
			);

			// Delete QR Code & payment proof photos if exist
			deleteSinglePhoto($data->m_qrcode_path);
			foreach ($membershipPayments as $payment) {
				deleteSinglePhoto($payment->mp_proof_image);
				$payment->delete();
			}

			$data->delete();

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => 'Successfully deleted data!'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => 'Failed to delete data!',
				'error' => $e->getMessage()
			]);
		}
	}

	public function selectAll(Request $request)
	{
		return response()->json(['results' => $this->M_Membership->selectAll($request->term)]);
	}

	private function validationData(Request $request)
	{
		return Validator::make($request->all(), [
			'user_id'            => 'required|exists:tbl_users,id',
			'plan_id'            => 'required|exists:tbl_plans,id',
			'payment_method_id'  => 'required|exists:tbl_payment_methods,id',
		], [
			'user_id.required' => 'User Must Be Filled.',
			'plan_id.required' => 'Plan Must Be Filled.',
			'payment_method_id.required' => 'Payment Must Be Filled.',
		]);
	}
}
