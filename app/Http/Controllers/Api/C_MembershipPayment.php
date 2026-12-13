<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmPaymentRequest;
use App\Http\Resources\MembershipPaymentResource;
use App\Http\Resources\PaymentMethodResource;
use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_PaymentMethod;
use App\Services\ImageUploadService;
use App\Services\MembershipService;
use App\Services\PaymentConfirmationService;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class C_MembershipPayment extends Controller
{
	protected M_MembershipPayment $M_MembershipPayment;
	protected PaymentConfirmationService $paymentConfirmation;
	protected MembershipService $membershipService;
	protected ImageUploadService $imageUpload;

	public function __construct(
		M_MembershipPayment $membershipPaymentModel,
		PaymentConfirmationService $paymentConfirmation,
		MembershipService $membershipService,
		ImageUploadService $imageUpload
	) {
		$this->M_MembershipPayment = $membershipPaymentModel;
		$this->paymentConfirmation = $paymentConfirmation;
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
			$scopedGymIds = getUserScopedGymIds($this->currentUser());
			$query = $this->M_MembershipPayment->getAllDataApi($scopedGymIds);
		} else {
			$query = $this->M_MembershipPayment->getDataByUserIdApi($this->currentUser()->id);
		}

		$payments = $query->paginate($perPage, ['*'], 'page', $page);

		return response()->json([
			'status' => true,
			'data'   => MembershipPaymentResource::collection($payments->getCollection())->resolve($request),
			'meta'   => [
				'current_page' => $payments->currentPage(),
				'per_page'     => $payments->perPage(),
				'total'        => $payments->total(),
				'last_page'    => $payments->lastPage(),
			],
		], 200);
	}

	public function show(Request $request, $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = $this->M_MembershipPayment->getDetailDataByIdApi($id)->first();
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		$ownerId = $data->user_id ?? $data->created_by;
		if (isAdminRole($this->currentUser())) {
			if (!isPlanAllowedForUser((int) ($data->plan_id ?? 0), $this->currentUser())) {
				return response()->json([
					'status'  => false,
					'message' => 'Forbidden access for this gym branch.',
				], 403);
			}
		} elseif ((int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Data retrieved successfully.',
			'data'    => [
				'id' => $idEncrypted,
				'membership' => [
					'name' => $data->mp_name,
					'type' => strtoupper($data->m_type),
				],
				'payment_method' => [
					'name' => $data->pm_name,
				],
				'amount'        => $data->mp_amount,
				'amount_format' => formatRupiah($data->mp_amount),
				'payment_date'  => $data->mp_payment_date
					? Carbon::parse($data->mp_payment_date)->translatedFormat('d F Y')
					: null,
				'status' => [
					'key'   => $data->mp_status,
					'label' => strtoupper($data->mp_status),
				],
				'proof_image' => $data->mp_proof_image && Storage::disk('public')->exists($data->mp_proof_image)
					? asset('storage/' . $data->mp_proof_image)
					: null,
				'qrcode_url' => $data->m_qrcode_path && Storage::disk('public')->exists($data->m_qrcode_path)
					? asset('storage/' . $data->m_qrcode_path)
					: null,
				'qrcode_base64' => $data->m_qrcode_base64 ?? null,
				'created_at'    => Carbon::parse($data->created_at)->translatedFormat('d F Y H:i'),
			],
		], 200);
	}

	public function edit(Request $request, $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = $this->M_MembershipPayment->getDetailDataByIdApi($id)->first();
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		$ownerId = $data->user_id ?? $data->created_by;
		if (isAdminRole($this->currentUser())) {
			if (!isPlanAllowedForUser((int) ($data->plan_id ?? 0), $this->currentUser())) {
				return response()->json([
					'status'  => false,
					'message' => 'Forbidden access for this gym branch.',
				], 403);
			}
		} elseif ((int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Edit data retrieved successfully.',
			'data'    => [
				'id' => $idEncrypted,
				'membership' => [
					'name' => $data->mp_name,
					'type' => strtoupper($data->m_type),
				],
				'payment_method' => [
					'id'   => $data->payment_method_id,
					'name' => $data->pm_name,
				],
				'amount'        => $data->mp_amount,
				'amount_format' => formatRupiah($data->mp_amount),
				'status'        => $data->mp_status,
				'payment_date'  => $data->mp_payment_date
					? Carbon::parse($data->mp_payment_date)->format('Y-m-d')
					: null,
				'proof_image' => $data->mp_proof_image && Storage::disk('public')->exists($data->mp_proof_image)
					? asset('storage/' . $data->mp_proof_image)
					: null,
			],
		], 200);
	}

	public function update(Request $request, $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_MembershipPayment::with('membership')->find($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		$ownerId = $data->membership->user_id ?? $data->created_by;
		if (isAdminRole($this->currentUser())) {
			if (!isPlanAllowedForUser((int) ($data->membership->plan_id ?? 0), $this->currentUser())) {
				return response()->json([
					'status'  => false,
					'message' => 'Forbidden access for this gym branch.',
				], 403);
			}
		} elseif ((int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		$validator = $this->validationData($request);
		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
		}

		try {
			DB::beginTransaction();

			$photoPath = null;
			if ($request->hasFile('photo')) {
				$photoPath = $this->imageUpload->uploadSingle(
					$request->file('photo'),
					$data->mp_proof_image,
					'uploads/payment',
					'payment_' . time() . '.jpg'
				);
			}

			$updateData = [
				'mp_payment_date' => $request->mp_payment_date,
				'mp_note'         => $request->mp_note,
				'updated_by'      => $this->currentUser()->id,
				'updated_at'      => now(),
			];

			if ($photoPath !== null) {
				$updateData['mp_proof_image'] = $photoPath;
			}

			$data->update($updateData);
			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Payment data updated successfully.',
				'data'    => [
					'id'           => $idEncrypted,
					'payment_date' => $data->mp_payment_date,
					'note'         => $data->mp_note,
					'proof_image'  => $data->mp_proof_image ? asset('storage/' . $data->mp_proof_image) : null,
					'updated_at'   => $data->updated_at->toDateTimeString(),
				],
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update payment data.',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	public function status(Request $request, $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = DB::table('tbl_membership_payments as mp')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->where('mp.id', $id)
			->select('mp.id', 'mp.mp_status', 'mp.created_by', 'm.user_id', 'm.plan_id')
			->first();

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.',
			], 404);
		}

		$ownerId = $data->user_id ?? $data->created_by;
		if (isAdminRole($this->currentUser())) {
			if (!isPlanAllowedForUser((int) ($data->plan_id ?? 0), $this->currentUser())) {
				return response()->json([
					'status'  => false,
					'message' => 'Forbidden access for this gym branch.',
				], 403);
			}
		} elseif ((int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Status retrieved successfully.',
			'data'    => [
				'id'     => $idEncrypted,
				'status' => $data->mp_status,
			],
		], 200);
	}

	public function confirm(ConfirmPaymentRequest $request, $idEncrypted)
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

		try {
			$membershipPayment = M_MembershipPayment::find($id);
			if (!$membershipPayment) {
				return response()->json([
					'status'  => false,
					'message' => 'Membership payment not found.',
				], 404);
			}

			$membership = M_Membership::with('plan')->find($membershipPayment->membership_id);
			if (!$membership) {
				return response()->json([
					'status'  => false,
					'message' => 'Membership not found.',
				], 404);
			}

			if (!isPlanAllowedForUser((int) ($membership->plan_id ?? 0), $this->currentUser())) {
				return response()->json([
					'status'  => false,
					'message' => 'Forbidden access for this gym branch.',
				], 403);
			}

			$result = $this->paymentConfirmation->confirm(
				$membershipPayment,
				$membership,
				$request->validated('mp_status'),
				(int) $this->currentUser()->id,
				false
			);
			$updatedMembership = $result['membership'];

			return response()->json([
				'status'  => true,
				'message' => 'Membership status updated successfully.',
				'data'    => [
					'membership_id' => encrypt($updatedMembership->id),
					'status'        => $updatedMembership->m_status,
					'start_date'    => $updatedMembership->m_start_date,
					'end_date'      => $updatedMembership->m_end_date,
					'qrcode'        => $updatedMembership->m_qrcode_path
						? asset('storage/' . $updatedMembership->m_qrcode_path)
						: null,
				],
			], 200);
		} catch (\Throwable $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Failed to update membership status.',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	public function paymentMethods(Request $request)
	{
		$methods = M_PaymentMethod::where('pm_is_active', 1)
			->orderBy('pm_name')
			->get();

		return response()->json([
			'status'  => true,
			'message' => 'Payment methods retrieved successfully.',
			'data'    => PaymentMethodResource::collection($methods)->resolve($request),
		], 200);
	}

	public function verify($token)
	{
		$result = $this->membershipService->verifyQrToken((string) $token, $this->currentUser(), false);

		if (!$result['ok']) {
			return response()->json(array_merge([
				'status'  => false,
				'message' => $result['message'],
			], $result['extra'] ?? []), $result['http']);
		}

		$membership = $result['data']['membership'];
		$gyms = $result['data']['gyms']->map(fn($g) => [
			'id'   => $g->id,
			'name' => $g->name,
		])->values();

		return response()->json([
			'status'  => true,
			'message' => 'QR Code valid.',
			'data'    => [
				'membership_id'      => $membership->id,
				'user_id'            => $membership->user_id,
				'user_name'          => $membership->member_name ?? null,
				'member_name'        => $membership->m_name,
				'plan_name'          => $membership->m_name,
				'type'               => $membership->m_type,
				'valid_until'        => $membership->m_end_date,
				'remaining_credit'   => $membership->m_remaining_credit,
				'remaining_duration' => $membership->m_remaining_duration,
				'gyms'               => $gyms,
			],
		], 200);
	}

	private function validationData(Request $request)
	{
		return Validator::make($request->all(), [
			'mp_payment_date' => 'required',
			'photo'           => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
		], [
			'mp_payment_date.required' => 'Must Be Filled.',
		]);
	}
}
