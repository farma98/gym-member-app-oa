<?php

namespace App\Http\Controllers\Api;

use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_PaymentMethod;
use App\Models\M_Plan;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class C_Membership
{
	public function __construct()
	{
		$this->M_Membership = new M_Membership();
	}

	private function currentUser()
	{
		return request()->user();
	}

	public function index(Request $request)
	{
		// ✅ Pagination
		$perPage = $request->get('per_page', 10);
		$page    = $request->get('page', 1);

		// Query base
		if (isAdminRole($this->currentUser())) {
			// Admin → all data
			$query = $this->M_Membership->getAllDataApi();
		} else {
			// Customer → self data
			$query = $this->M_Membership->getDataByUserIdApi($this->currentUser()->id);
		}

		// ✅ Paginate
		$memberships = $query->paginate($perPage, ['*'], 'page', $page);

		// ✅ Transform data
		$data = $memberships->map(function ($row) {
			return [
				'id' => encrypt($row->id),
				'raw_id' => $row->id,
				'payment_id' => $row->payment_id ? encrypt($row->payment_id) : null,
				'member_name' => $row->name ?? null,

				'name' => $row->m_name . ' (' . $row->m_type . ')',
				'plan_name' => $row->m_name,
				'type' => $row->m_type,

				'start_date' => $row->m_start_date
					? Carbon::parse($row->m_start_date)->translatedFormat('d F Y')
					: null,

				'end_date' => $row->m_end_date
					? Carbon::parse($row->m_end_date)->translatedFormat('d F Y')
					: null,

				'remaining_credit' => $row->m_remaining_credit > 0
					? $row->m_remaining_credit
					: 0,

				'remaining_duration' => $row->m_remaining_duration > 0
					? $row->m_remaining_duration
					: 0,

				'qrcode_url' => $row->m_qrcode_path &&
					Storage::disk('public')->exists($row->m_qrcode_path)
					? asset('storage/' . $row->m_qrcode_path)
					: null,
				'qrcode_base64' => $row->m_qrcode_base64 ?? null,
				'token' => $row->m_token ?? null,

				'status' => [
					'key'   => $row->m_status,
					'label' => match ($row->m_status) {
						'pending'   => 'WAITING',
						'completed' => 'ACTIVE',
						'failed'    => 'NON-ACTIVE',
						default     => 'WAITING',
					}
				],

				'can_edit'   => $row->mp_payment_date === null,
				'can_update_status' => in_array($row->m_status, ['completed', 'failed']),
				'can_delete' => true,
			];
		});

		return response()->json([
			'status' => true,
			'data'   => $data,
			'meta'   => [
				'current_page' => $memberships->currentPage(),
				'per_page'     => $memberships->perPage(),
				'total'        => $memberships->total(),
				'last_page'    => $memberships->lastPage(),
			]
		]);
	}

	public function store(Request $request)
	{
		// Non-admin selalu terikat pada user_id sendiri (mencegah IDOR)
		$targetUserId = isAdminRole($this->currentUser())
			? ($request->user_id ?? $this->currentUser()->id)
			: $this->currentUser()->id;

		$request->merge(['user_id' => $targetUserId]);

		// Validation
		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
		}

		// Check pending membership
		$existsPending = M_Membership::where('user_id', $targetUserId)
			->where('m_status', 'pending')
			->exists();

		if ($existsPending) {
			return response()->json([
				'status' => false,
				'message' => 'User already has a pending membership.'
			], 409);
		}

		// Check active membership
		$existsCompleted = M_Membership::where('user_id', $targetUserId)
			->where('m_status', 'completed')
			->whereDate('m_end_date', '>=', now())
			->exists();

		if ($existsCompleted) {
			return response()->json([
				'status' => false,
				'message' => 'User already has an active membership.'
			], 409);
		}

		try {
			DB::beginTransaction();

			$plan = M_Plan::findOrFail($request->plan_id);
			$paymentMethod = M_PaymentMethod::findOrFail($request->payment_method_id);

			// Create Membership
			$membership = M_Membership::create([
				'user_id' => $targetUserId,
				'plan_id' => $plan->id,
				'm_name'  => $plan->pl_name,
				'm_type'  => $plan->pl_type,

				'm_remaining_credit' => $plan->pl_type === 'credit'
					? ($plan->pl_credit_amount ?? 0)
					: 0,

				'm_remaining_duration' => $plan->pl_type === 'duration'
					? (($plan->pl_duration_month ?? 1) * 30)
					: 0,

				'm_valid_day' => $plan->pl_valid_day ?? 0,
				'm_status'    => 'pending',

				'created_by' => $this->currentUser()->id,
				'created_at' => now(),
			]);

			// Create Payment
			M_MembershipPayment::create([
				'membership_id'            => $membership->id,
				'payment_method_id'        => $paymentMethod->id,
				'mp_amount'                => $plan->pl_price,
				'mp_status'                => 'pending',
				'mp_name'                  => $plan->pl_name,
				'mp_transaction_reference' => 'TRX-' . strtoupper(uniqid()),
				'created_by'               => $this->currentUser()->id,
				'created_at'               => now(),
			]);

			DB::commit();

			return response()->json([
				'status' => true,
				'message' => 'Membership created successfully.',
				'data' => [
					'membership_id' => $membership->id,
					'status' => $membership->m_status
				]
			], 201);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status' => false,
				'message' => 'Failed to create membership.',
				'error' => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	public function show(Request $request, string $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// ✅ Get Data Membership
		$data = $this->M_Membership->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.'
			], 404);
		}

		// ✅ Authorization: Admin bebas, Customer hanya data miliknya sendiri
		if (!isAdminRole($this->currentUser()) && (int) $data->user_id !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Data retrieved successfully.',
			'data'    => [
				'id' => encrypt($data->id),
				'user_id' => $data->user_id,

				'membership' => [
					'name' => $data->m_name,
					'type' => $data->m_type,
					'status' => [
						'key'   => $data->m_status,
						'label' => match ($data->m_status) {
							'pending'   => 'WAITING',
							'completed' => 'ACTIVE',
							'failed'    => 'NON-ACTIVE',
							default     => 'WAITING'
						}
					]
				],

				'start_date' => $data->m_start_date,
				'end_date'   => $data->m_end_date,

				'remaining_credit'   => (int) $data->m_remaining_credit,
				'remaining_duration' => (int) $data->m_remaining_duration,

				'payment' => [
					'method' => $data->mp_name ?? null,
					'amount' => $data->mp_amount ?? 0,
					'status' => $data->mp_status ?? null,
				],

				'created_at' => $data->created_at,
			]
		]);
	}

	public function edit(Request $request, string $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// ✅ Get membership detail
		$data = $this->M_Membership->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.'
			], 404);
		}

		// ✅ Authorization: Admin bebas, Customer hanya data miliknya sendiri
		if (!isAdminRole($this->currentUser()) && (int) $data->user_id !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		// ✅ Return data for edit form
		return response()->json([
			'status'  => true,
			'message' => 'Data retrieved successfully.',
			'data'    => [
				'id'        => encrypt($data->id),
				'user_id'  => $data->user_id,

				'membership' => [
					'name' => $data->m_name,
					'type' => $data->m_type,
					'status' => $data->m_status,
				],

				'plan' => [
					'id'   => $data->plan_id,
					'name' => $data->pl_name ?? null,
					'type' => $data->pl_type ?? null,
					'price' => $data->pl_price ?? 0,
				],

				'remaining_credit'   => (int) $data->m_remaining_credit,
				'remaining_duration' => (int) $data->m_remaining_duration,

				'payment' => [
					'method_id' => $data->payment_method_id ?? null,
					'status'    => $data->mp_status ?? null,
				],
			]
		]);
	}

	public function update(Request $request, string $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		$data = M_Membership::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.'
			], 404);
		}

		// Authorization
		if (!isAdminRole($this->currentUser()) && $data->user_id !== $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		// Non-admin tidak boleh mengubah user_id dan hanya boleh edit saat pending
		$targetUserId = isAdminRole($this->currentUser())
			? ($request->user_id ?? $data->user_id)
			: $this->currentUser()->id;
		$request->merge(['user_id' => $targetUserId]);

		if (!isAdminRole($this->currentUser()) && $data->m_status !== 'pending') {
			return response()->json([
				'status'  => false,
				'message' => 'Only pending membership can be edited.'
			], 422);
		}

		// Validation
		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
		}

		try {
			DB::beginTransaction();

			$plan = M_Plan::findOrFail($request->plan_id);
			$paymentMethod = M_PaymentMethod::findOrFail($request->payment_method_id);

			$data->update([
				'user_id' => $targetUserId,
				'plan_id' => $plan->id,
				'm_name'  => $plan->pl_name,
				'm_type'  => $plan->pl_type,

				'm_remaining_credit' => $plan->pl_type === 'credit'
					? ($plan->pl_credit_amount ?? 0)
					: 0,

				'm_remaining_duration' => $plan->pl_type === 'duration'
					? (($plan->pl_duration_month ?? 1) * 30)
					: 0,

				'm_valid_day' => $plan->pl_valid_day ?? 0,
				'm_status'    => 'pending',
				'updated_by'  => $this->currentUser()->id,
				'updated_at'  => now(),
			]);

			// Update payment
			$payment = M_MembershipPayment::where('membership_id', $data->id)->first();

			if ($payment) {
				$payment->update([
					'payment_method_id' => $paymentMethod->id,
					'mp_amount'         => $plan->pl_price,
					'mp_status'         => 'pending',
					'mp_name'           => $plan->pl_name,
					'updated_by'        => $this->currentUser()->id,
					'updated_at'        => now(),
				]);
			}

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Membership updated successfully.'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update membership.',
				'error'   => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	public function status(Request $request, string $idEncrypted)
	{
		// Hanya Admin/Owner yang boleh mengubah status aktif/non-aktif membership
		if (!isAdminRole($this->currentUser())) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access. Admin privileges required.'
			], 403);
		}

		// Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		$data = M_Membership::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.'
			], 404);
		}

		try {
			DB::beginTransaction();

			// ✅ Toggle status
			$newStatus = $data->m_status === 'completed'
				? 'failed'
				: 'completed';

			$data->update([
				'm_status'   => $newStatus,
				'updated_by' => $this->currentUser()->id,
				'updated_at' => now(),
			]);

			DB::commit();

			return response()->json([
				'status' => true,
				'message' => 'Membership status updated successfully.',
				'data' => [
					'id'     => $idEncrypted,
					'status' => $newStatus
				]
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update membership status.',
				'error'   => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	public function destroy(Request $request, string $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		$data = M_Membership::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.'
			], 404);
		}

		// Authorization
		if (!isAdminRole($this->currentUser()) && $data->user_id !== $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		try {
			DB::beginTransaction();

			// Get Data Payments (Eloquent models, bukan stdClass)
			$membershipPayments = M_MembershipPayment::where('membership_id', $id)->get();

			// Remove QR & proof images if exist
			deleteSinglePhoto($data->m_qrcode_path);
			foreach ($membershipPayments as $payment) {
				deleteSinglePhoto($payment->mp_proof_image);
				$payment->delete();
			}

			// Delete membership
			$data->delete();

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Membership deleted successfully.'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to delete membership.',
				'error'   => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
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
