<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMembershipRequest;
use App\Http\Resources\MembershipResource;
use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_PaymentMethod;
use App\Models\M_Plan;
use App\Services\ImageUploadService;
use App\Services\MembershipService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class C_Membership extends Controller
{
	protected M_Membership $M_Membership;
	protected MembershipService $membershipService;
	protected ImageUploadService $imageUpload;

	public function __construct(
		M_Membership $membershipModel,
		MembershipService $membershipService,
		ImageUploadService $imageUpload
	) {
		$this->M_Membership = $membershipModel;
		$this->membershipService = $membershipService;
		$this->imageUpload = $imageUpload;
	}

	private function currentUser()
	{
		return request()->user();
	}

	public function index(Request $request)
	{
		$perPage = $request->get('per_page', 10);
		$page = $request->get('page', 1);

		if (isAdminRole($this->currentUser())) {
			$query = $this->M_Membership->getAllDataApi();
		} else {
			$query = $this->M_Membership->getDataByUserIdApi($this->currentUser()->id);
		}

		$memberships = $query->paginate($perPage, ['*'], 'page', $page);

		return response()->json([
			'status' => true,
			'data'   => MembershipResource::collection($memberships->getCollection())->resolve($request),
			'meta'   => [
				'current_page' => $memberships->currentPage(),
				'per_page'     => $memberships->perPage(),
				'total'        => $memberships->total(),
				'last_page'    => $memberships->lastPage(),
			],
		]);
	}

	public function store(StoreMembershipRequest $request)
	{
		// Non-admin selalu terikat pada user_id sendiri (mencegah IDOR)
		$targetUserId = isAdminRole($this->currentUser())
			? (int) ($request->user_id ?? $this->currentUser()->id)
			: (int) $this->currentUser()->id;

		try {
			$result = $this->membershipService->createWithPendingPayment(
				$targetUserId,
				(int) $request->plan_id,
				(int) $request->payment_method_id,
				(int) $this->currentUser()->id,
				false
			);

			if (!$result['ok']) {
				return response()->json([
					'status'  => false,
					'message' => $result['message'],
				], $result['http']);
			}

			$membership = $result['membership'];

			return response()->json([
				'status'  => true,
				'message' => 'Membership created successfully.',
				'data'    => [
					'membership_id' => $membership->id,
					'status'        => $membership->m_status,
				],
			], 201);
		} catch (\Throwable $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Failed to create membership.',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	public function show(Request $request, string $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = $this->M_Membership->getDetailDataById($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		if (!isAdminRole($this->currentUser()) && (int) $data->user_id !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Data retrieved successfully.',
			'data'    => [
				'id'      => encrypt($data->id),
				'user_id' => $data->user_id,
				'membership' => [
					'name'   => $data->m_name,
					'type'   => $data->m_type,
					'status' => [
						'key'   => $data->m_status,
						'label' => match ($data->m_status) {
							'pending'   => 'WAITING',
							'completed' => 'ACTIVE',
							'failed'    => 'NON-ACTIVE',
							default     => 'WAITING',
						},
					],
				],
				'start_date'         => $data->m_start_date,
				'end_date'           => $data->m_end_date,
				'remaining_credit'   => (int) $data->m_remaining_credit,
				'remaining_duration' => (int) $data->m_remaining_duration,
				'payment' => [
					'method' => $data->mp_name ?? null,
					'amount' => $data->mp_amount ?? 0,
					'status' => $data->mp_status ?? null,
				],
				'created_at' => $data->created_at,
			],
		]);
	}

	public function edit(Request $request, string $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = $this->M_Membership->getDetailDataById($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		if (!isAdminRole($this->currentUser()) && (int) $data->user_id !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Data retrieved successfully.',
			'data'    => [
				'id'      => encrypt($data->id),
				'user_id' => $data->user_id,
				'membership' => [
					'name'   => $data->m_name,
					'type'   => $data->m_type,
					'status' => $data->m_status,
				],
				'plan' => [
					'id'    => $data->plan_id,
					'name'  => $data->pl_name ?? null,
					'type'  => $data->pl_type ?? null,
					'price' => $data->pl_price ?? 0,
				],
				'remaining_credit'   => (int) $data->m_remaining_credit,
				'remaining_duration' => (int) $data->m_remaining_duration,
				'payment' => [
					'method_id' => $data->payment_method_id ?? null,
					'status'    => $data->mp_status ?? null,
				],
			],
		]);
	}

	public function update(Request $request, string $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_Membership::find($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		if (!isAdminRole($this->currentUser()) && (int) $data->user_id !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		$targetUserId = isAdminRole($this->currentUser())
			? ($request->user_id ?? $data->user_id)
			: $this->currentUser()->id;
		$request->merge(['user_id' => $targetUserId]);

		if (!isAdminRole($this->currentUser()) && $data->m_status !== 'pending') {
			return response()->json([
				'status'  => false,
				'message' => 'Only pending membership can be edited.',
			], 422);
		}

		$validator = $this->validationData($request);
		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
		}

		try {
			DB::beginTransaction();

			$plan = M_Plan::findOrFail($request->plan_id);
			$paymentMethod = M_PaymentMethod::findOrFail($request->payment_method_id);

			$data->update([
				'user_id'              => $targetUserId,
				'plan_id'              => $plan->id,
				'm_name'               => $plan->pl_name,
				'm_type'               => $plan->pl_type,
				'm_remaining_credit'   => $plan->pl_type === 'credit' ? ($plan->pl_credit_amount ?? 0) : 0,
				'm_remaining_duration' => $plan->pl_type === 'duration' ? (($plan->pl_duration_month ?? 1) * 30) : 0,
				'm_valid_day'          => $plan->pl_valid_day ?? 0,
				'm_status'             => 'pending',
				'updated_by'           => $this->currentUser()->id,
				'updated_at'           => now(),
			]);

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
				'message' => 'Membership updated successfully.',
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update membership.',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	public function status(Request $request, string $idEncrypted)
	{
		if (!isAdminRole($this->currentUser())) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access. Admin privileges required.',
			], 403);
		}

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_Membership::find($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		try {
			DB::beginTransaction();

			$newStatus = $data->m_status === 'completed' ? 'failed' : 'completed';
			$data->update([
				'm_status'   => $newStatus,
				'updated_by' => $this->currentUser()->id,
				'updated_at' => now(),
			]);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Membership status updated successfully.',
				'data'    => [
					'id'     => $idEncrypted,
					'status' => $newStatus,
				],
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update membership status.',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	public function destroy(Request $request, string $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_Membership::find($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		if (!isAdminRole($this->currentUser()) && (int) $data->user_id !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		try {
			DB::beginTransaction();

			$membershipPayments = M_MembershipPayment::where('membership_id', $id)->get();
			$this->imageUpload->deleteSingle($data->m_qrcode_path);
			foreach ($membershipPayments as $payment) {
				$this->imageUpload->deleteSingle($payment->mp_proof_image);
				$payment->delete();
			}

			$data->delete();
			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Membership deleted successfully.',
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to delete membership.',
				'error'   => safeExceptionMessage($e),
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
			'user_id'           => 'required|exists:tbl_users,id',
			'plan_id'           => 'required|exists:tbl_plans,id',
			'payment_method_id' => 'required|exists:tbl_payment_methods,id',
		], [
			'user_id.required'           => 'User Must Be Filled.',
			'plan_id.required'           => 'Plan Must Be Filled.',
			'payment_method_id.required' => 'Payment Must Be Filled.',
		]);
	}
}
