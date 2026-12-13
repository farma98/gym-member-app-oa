<?php

namespace App\Http\Controllers\Api;

use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_PaymentMethod;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class C_MembershipPayment
{
	public function __construct()
	{
		$this->M_MembershipPayment = new M_MembershipPayment();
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
			$query = $this->M_MembershipPayment->getAllDataApi();
		} else {
			$query = $this->M_MembershipPayment->getDataByUserIdApi($this->currentUser()->id);
		}

		// ✅ Paginate
		$payments = $query->paginate($perPage, ['*'], 'page', $page);

		// ✅ Transform data
		$data = $payments->map(function ($row) {
			return [
				'id' => encrypt($row->id),
				'membership_id' => $row->membership_id,
				'member_name' => $row->name ?? null,

				'membership_name' => $row->mp_name . ' (' . strtoupper($row->m_type) . ')',

				'qrcode_url' => $row->m_qrcode_path &&
					Storage::disk('public')->exists($row->m_qrcode_path)
					? asset('storage/' . $row->m_qrcode_path)
					: null,
				'qrcode_base64' => $row->m_qrcode_base64 ?? null,

				'payment_method' => [
					'name' => $row->pm_name,
					'proof_image' => $row->mp_proof_image &&
						Storage::disk('public')->exists($row->mp_proof_image)
						? asset('storage/' . $row->mp_proof_image)
						: null,
				],

				'payment_date' => $row->mp_payment_date
					? Carbon::parse($row->mp_payment_date)->translatedFormat('d F Y')
					: null,

				'amount' => $row->mp_amount,
				'amount_format' => formatRupiah($row->mp_amount),

				'status' => [
					'key'   => $row->mp_status,
					'label' => match ($row->mp_status) {
						'pending'   => 'PENDING',
						'completed' => 'COMPLETE',
						'failed'    => 'FAILED',
						default     => 'PENDING',
					}
				],

				// ✅ Action flags (frontend logic)
				'can_payment' => in_array($row->mp_status, ['pending', 'failed']),
				'can_change_status' => $row->mp_payment_date !== null,
			];
		});

		return response()->json([
			'status' => true,
			'data'   => $data,
			'meta'   => [
				'current_page' => $payments->currentPage(),
				'per_page'     => $payments->perPage(),
				'total'        => $payments->total(),
				'last_page'    => $payments->lastPage(),
			]
		], 200);
	}

	public function show(Request $request, $idEncrypted)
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

		// ✅ Get data (query builder)
		$query = $this->M_MembershipPayment->getDetailDataByIdApi($id);

		$data = $query->first();

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.'
			], 404);
		}

		// Authorization: Admin bebas, Customer hanya data miliknya sendiri
		$ownerId = $data->user_id ?? $data->created_by;
		if (!isAdminRole($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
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

				'amount' => $data->mp_amount,
				'amount_format' => formatRupiah($data->mp_amount),

				'payment_date' => $data->mp_payment_date
					? Carbon::parse($data->mp_payment_date)->translatedFormat('d F Y')
					: null,

				'status' => [
					'key'   => $data->mp_status,
					'label' => strtoupper($data->mp_status),
				],

				'proof_image' => $data->mp_proof_image &&
					Storage::disk('public')->exists($data->mp_proof_image)
					? asset('storage/' . $data->mp_proof_image)
					: null,

				'qrcode_url' => $data->m_qrcode_path &&
					Storage::disk('public')->exists($data->m_qrcode_path)
					? asset('storage/' . $data->m_qrcode_path)
					: null,
				'qrcode_base64' => $data->m_qrcode_base64 ?? null,

				'created_at' => Carbon::parse($data->created_at)->translatedFormat('d F Y H:i'),
			]
		], 200);
	}

	public function edit(Request $request, $idEncrypted)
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

		// ✅ Get data (Query Builder)
		$query = $this->M_MembershipPayment->getDetailDataByIdApi($id);

		$data = $query->first();

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Data not found.'
			], 404);
		}

		// Authorization
		$ownerId = $data->user_id ?? $data->created_by;
		if (!isAdminRole($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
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

				'amount' => $data->mp_amount,
				'amount_format' => formatRupiah($data->mp_amount),

				'status' => $data->mp_status,

				'payment_date' => $data->mp_payment_date
					? Carbon::parse($data->mp_payment_date)->format('Y-m-d')
					: null,

				'proof_image' => $data->mp_proof_image &&
					Storage::disk('public')->exists($data->mp_proof_image)
					? asset('storage/' . $data->mp_proof_image)
					: null,
			]
		], 200);
	}

	public function update(Request $request, $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// Get data with membership owner
		$data = M_MembershipPayment::with('membership')->find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			], 404);
		}

		// Authorization
		$ownerId = $data->membership->user_id ?? $data->created_by;
		if (!isAdminRole($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		// ✅ Validation
		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
		}

		try {
			DB::beginTransaction();

			// ✅ Upload foto jika ada
			if ($request->hasFile('photo')) {
				$photoPath = uploadSinglePhoto(
					$request->file('photo'),
					$data->mp_proof_image,
					'uploads/payment',
					'payment_' . time() . '.jpg'
				);
			}

			// ✅ Data update
			$updateData = [
				'mp_payment_date' => $request->mp_payment_date,
				'mp_note'         => $request->mp_note,
				'updated_by'      => $this->currentUser()->id,
				'updated_at'      => now(),
			];

			if ($request->hasFile('photo')) {
				$updateData['mp_proof_image'] = $photoPath;
			}

			$data->update($updateData);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Payment data updated successfully.',
				'data'    => [
					'id'             => $idEncrypted,
					'payment_date'   => $data->mp_payment_date,
					'note'           => $data->mp_note,
					'proof_image'    => $data->mp_proof_image
						? asset('storage/' . $data->mp_proof_image)
						: null,
					'updated_at'     => $data->updated_at->toDateTimeString(),
				]
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update payment data.',
				'error'   => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	public function status(Request $request, $idEncrypted)
	{
		// ✅ Decrypt ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// Get data payment with owner
		$data = DB::table('tbl_membership_payments as mp')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->where('mp.id', $id)
			->select('mp.id', 'mp.mp_status', 'mp.created_by', 'm.user_id')
			->first();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			], 404);
		}

		// Authorization
		$ownerId = $data->user_id ?? $data->created_by;
		if (!isAdminRole($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Status retrieved successfully.',
			'data'    => [
				'id'        => $idEncrypted,
				'status'    => $data->mp_status
			]
		], 200);
	}

	public function confirm(Request $request, $idEncrypted)
	{
		// Hanya Admin/Owner yang boleh mengonfirmasi pembayaran
		if (!isAdminRole($this->currentUser())) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access. Admin privileges required.'
			], 403);
		}

		// Decrypt Payment ID
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		// Validation (API Style)
		$request->validate([
			'mp_status' => 'required|in:pending,failed,completed',
		]);

		try {
			DB::beginTransaction();

			// Membership Payment
			$membershipPayment = M_MembershipPayment::find($id);
			if (!$membershipPayment) {
				return response()->json([
					'status'  => false,
					'message' => 'Membership payment not found.'
				], 404);
			}

			// Membership
			$membership = M_Membership::with('plan')->find($membershipPayment->membership_id);
			if (!$membership) {
				return response()->json([
					'status'  => false,
					'message' => 'Membership not found.'
				], 404);
			}

			// Update payment status
			$membershipPayment->update([
				'mp_status'  => $request->mp_status,
				'updated_by' => $this->currentUser()->id,
				'updated_at' => now(),
			]);

			// Mapping status
			$m_status = match ($request->mp_status) {
				'pending'   => 'pending',
				'failed'    => 'failed',
				'completed' => 'completed',
				default     => 'pending',
			};

			$dataUpdate = [
				'm_status'   => $m_status,
				'updated_by' => $this->currentUser()->id,
				'updated_at' => now(),
			];

			// Completed → Generate token & QR
			if ($m_status === 'completed') {
				$token = $membership->m_token ?: Str::uuid()->toString();

				$startDate = now();
				if ($membership->m_type === 'duration') {
					$months = (int) ($membership->plan->pl_duration_month ?? 1);
					$endDate = $startDate->copy()->addMonths(max($months, 1));
				} else {
					$validDays = (int) ($membership->m_valid_day ?: ($membership->plan->pl_valid_day ?? 30));
					$endDate = $startDate->copy()->addDays(max($validDays, 1));
				}

				$options = new QROptions([
					'version'     => 5,
					'eccLevel'    => QRCode::ECC_H,
					'scale'       => 6,
					'outputType'  => QRCode::OUTPUT_IMAGE_PNG,
					'imageBase64' => false,
				]);

				$qrcode    = new QRCode($options);
				$imageData = $qrcode->render($token);

				Storage::disk('public')->makeDirectory('uploads/qrcode');
				$filename     = 'member_' . $membership->id . '_' . Str::random(8) . '.png';
				$relativePath = 'uploads/qrcode/' . $filename;
				Storage::disk('public')->put($relativePath, $imageData);

				if ($membership->m_qrcode_path && $membership->m_qrcode_path !== $relativePath) {
					deleteSinglePhoto($membership->m_qrcode_path);
				}

				$dataUpdate += [
					'm_start_date'    => $startDate,
					'm_end_date'      => $endDate,
					'm_qrcode_path'   => $relativePath,
					'm_qrcode_base64' => 'data:image/png;base64,' . base64_encode($imageData),
					'm_token'         => $token,
				];
			}

			// Pending / Failed → Reset dates
			if (in_array($m_status, ['pending', 'failed'])) {
				$dataUpdate['m_start_date'] = null;
				$dataUpdate['m_end_date']   = null;
			}

			// Update membership
			$previousStatus = $membership->m_status;
			$membership->update($dataUpdate);

			if ($m_status === 'completed') {
				recordProfitTransactionsForPayment($membershipPayment, $membership, (int) $this->currentUser()->id);
				if ($previousStatus !== 'completed') {
					sendUserNotification(
						(int) $membership->user_id,
						'Pembayaran Dikonfirmasi',
						"Membership {$membership->m_name} Anda telah aktif hingga " . ($endDate ? $endDate->format('d M Y') : '-') . '. QR Code siap digunakan.',
						'payment',
						(int) $this->currentUser()->id
					);
				}
			} elseif ($m_status === 'failed' && $previousStatus !== 'failed') {
				sendUserNotification(
					(int) $membership->user_id,
					'Pembayaran Ditolak',
					"Pembayaran untuk paket {$membership->m_name} berstatus gagal. Silakan periksa bukti pembayaran atau hubungi admin.",
					'payment',
					(int) $this->currentUser()->id
				);
			}

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Membership status updated successfully.',
				'data'    => [
					'membership_id' => encrypt($membership->id),
					'status'        => $membership->m_status,
					'start_date'    => $membership->m_start_date,
					'end_date'      => $membership->m_end_date,
					'qrcode'        => $membership->m_qrcode_path
						? asset('storage/' . $membership->m_qrcode_path)
						: null,
				]
			], 200);
		} catch (\Throwable $e) {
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

	public function paymentMethods()
	{
		$methods = M_PaymentMethod::where('pm_is_active', 1)
			->orderBy('pm_name')
			->get()
			->map(function ($pm) {
				return [
					'id'          => $pm->id,
					'name'        => $pm->pm_name,
					'type'        => $pm->pm_type,
					'description' => $pm->pm_description,
				];
			});

		return response()->json([
			'status'  => true,
			'message' => 'Payment methods retrieved successfully.',
			'data'    => $methods,
		], 200);
	}

	public function verify($token)
	{
		// ✅ Found Membership By Token
		$membership = M_Membership::with('user')->where('m_token', $token)->first();

		if (!$membership) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid QR Code / token not found.',
			], 404);
		}

		// ✅ Status Completed
		if ($membership->m_status !== 'completed') {
			return response()->json([
				'status'  => false,
				'message' => 'Membership is not active.',
				'status_membership' => $membership->m_status,
			], 403);
		}

		// ✅ Validation still active
		$now = now();

		if ($membership->m_end_date && $now->gt($membership->m_end_date)) {
			return response()->json([
				'status'  => false,
				'message' => 'Membership has expired.',
				'expired_at' => $membership->m_end_date,
			], 403);
		}

		// Daftar gym yang eligible untuk paket membership ini (di-scope jika staff cabang)
		$gymsQuery = DB::table('tbl_plan_gyms as pg')
			->join('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->where('pg.plan_id', $membership->plan_id)
			->where('pg.pg_is_active', 1)
			->where('g.g_is_active', 1)
			->select('g.id', 'g.g_name as name');

		$scopedGymIds = getUserScopedGymIds($this->currentUser());
		if (canAccessWebPanel($this->currentUser()) && $scopedGymIds !== null) {
			$gymsQuery->whereIn('g.id', empty($scopedGymIds) ? [-1] : $scopedGymIds);
		}

		$gyms = $gymsQuery->orderBy('g.g_name')->get();

		// ✅ Success
		return response()->json([
			'status'  => true,
			'message' => 'QR Code valid.',
			'data' => [
				'membership_id'      => $membership->id,
				'user_id'            => $membership->user_id,
				'user_name'          => $membership->user->name ?? null,
				'member_name'        => $membership->m_name,
				'plan_name'          => $membership->m_name,
				'type'               => $membership->m_type,
				'valid_until'        => $membership->m_end_date,
				'remaining_credit'   => $membership->m_remaining_credit,
				'remaining_duration' => $membership->m_remaining_duration,
				'gyms'               => $gyms,
			]
		], 200);
	}

	private function validationData(Request $request)
	{
		return Validator::make($request->all(), [
			'mp_payment_date' => 'required',
			'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
		], [
			'mp_payment_date.required' => 'Must Be Filled.',
		]);
	}
}
