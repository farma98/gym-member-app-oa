<?php

namespace App\Http\Controllers\Api;

use App\Models\M_Attandence;
use App\Models\M_Membership;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class C_Attandence
{
	public function __construct()
	{
		$this->M_Attandence = new M_Attandence();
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

		// Query base (Admin/Owner/Staff melihat semua, Customer melihat miliknya sendiri)
		if (canAccessWebPanel($this->currentUser())) {
			$query = $this->M_Attandence->getAllDataApi();
		} else {
			$query = $this->M_Attandence->getDataByUserIdApi($this->currentUser()->id);
		}

		// ✅ Paginate
		$attandences = $query->paginate($perPage, ['*'], 'page', $page);

		// ✅ Transform data
		$data = $attandences->map(function ($row) {
			return [
				'id' => encrypt($row->id),
				'gym_name' => $row->g_name ?? null,

				'member' => [
					'id'   => encrypt($row->user_id),
					'name' => $row->user_name ?? null,
				],

				'plan' => [
					'name'  => $row->pl_name,
					'type'  => $row->pl_type,
					'label' => $row->pl_name . ' (' . $row->pl_type . ')',
				],

				'check_in' => [
					'raw'       => $row->at_check_in,
					'formatted' => Carbon::parse($row->at_check_in)->format('d M Y H:i'),
				],

				'check_out' => $row->at_check_out
					? [
						'raw'       => $row->at_check_out,
						'formatted' => Carbon::parse($row->at_check_out)->format('d M Y H:i'),
					]
					: null,

				'can_edit'     => $row->at_check_out === null,
				'can_checkout' => $row->at_check_out === null,
				'can_delete'   => true,
			];
		});

		return response()->json([
			'status' => true,
			'message' => 'Attendance data retrieved successfully.',
			'data' => $data,
			'meta' => [
				'current_page' => $attandences->currentPage(),
				'per_page'     => $attandences->perPage(),
				'total'        => $attandences->total(),
				'last_page'    => $attandences->lastPage(),
			]
		]);
	}

	public function store(Request $request)
	{
		// ✅ Validation
		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
		}

		// ✅ Get Data
		$data = M_Membership::find($request->membership_id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Membership not found'
			], 404);
		}

		// Authorization: Admin/Owner/Staff bebas, Customer hanya membership miliknya sendiri
		if (!canAccessWebPanel($this->currentUser()) && (int) $data->user_id !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		if ($data->m_status !== 'completed') {
			return response()->json([
				'status'  => false,
				'message' => 'Membership is not active.'
			], 422);
		}

		$gym = $this->M_Attandence->getDataByPlanId($data->plan_id, $request->gym_id);

		if (!$gym) {
			return response()->json([
				'status' => false,
				'message' => 'Gym or plan configuration not found'
			], 404);
		}

		// Membership Date Validation
		$checkIn = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', trim((string) $request->at_check_in))
			? Carbon::today()->setTimeFromTimeString($request->at_check_in)
			: Carbon::parse($request->at_check_in);

		$start   = Carbon::parse($data->m_start_date)->startOfDay();
		$end     = Carbon::parse($data->m_end_date)->endOfDay();

		if ($checkIn->lt($start) || $checkIn->gt($end)) {
			return response()->json([
				'status' => false,
				'message' => 'Check-in must be within membership period'
			], 422);
		}

		// Daily Limit
		$dailyCount = M_Attandence::where('membership_id', $data->id)
			->where('gym_id', $request->gym_id)
			->whereDate('at_check_in', $checkIn->toDateString())
			->count();

		if ($gym->ps_daily_limit > 0 && $dailyCount >= $gym->ps_daily_limit) {
			return response()->json([
				'status' => false,
				'message' => 'Daily gym limit reached'
			], 422);
		}

		// Weekly Limit (based on membership start)
		$startDate = Carbon::parse($data->m_start_date)->startOfDay();
		$checkInDay = $checkIn->copy()->startOfDay();
		$weekIndex = (int) floor($startDate->diffInDays($checkInDay) / 7);

		$weekStart = $startDate->copy()->addDays($weekIndex * 7);
		$weekEnd   = $weekStart->copy()->addDays(6)->endOfDay();

		$weeklyCount = M_Attandence::where('membership_id', $data->id)
			->where('gym_id', $request->gym_id)
			->whereBetween('at_check_in', [$weekStart, $weekEnd])
			->count();

		if ($gym->ps_weekly_limit > 0 && $weeklyCount >= $gym->ps_weekly_limit) {
			return response()->json([
				'status' => false,
				'message' => 'Weekly gym limit reached (' . $gym->ps_weekly_limit . ')'
			], 422);
		}

		// Credit Limit
		$creditCost = (int) ($gym->ps_credit_limit ?? 0);
		if ($data->m_type === 'credit') {
			$usedCredit = (int) M_Attandence::where('membership_id', $data->id)
				->sum('at_credit_used');

			if (($usedCredit + $creditCost) > (int) $data->m_remaining_credit) {
				return response()->json([
					'status' => false,
					'message' => 'Credit limit exceeded'
				], 422);
			}
		}

		try {
			DB::beginTransaction();

			$attendance = M_Attandence::create([
				'membership_id'  => $data->id,
				'gym_id'         => $request->gym_id,
				'at_check_in'    => $checkIn,
				'at_credit_used' => $data->m_type === 'credit' ? $creditCost : 0,
				'created_by'     => $this->currentUser()->id,
				'created_at'     => now(),
			]);

			sendUserNotification(
				(int) $data->user_id,
				'Check-in Berhasil',
				'Anda berhasil check-in pada ' . $checkIn->format('d M Y H:i') . '. Selamat berlatih!',
				'attendance',
				(int) $this->currentUser()->id
			);

			DB::commit();

			return response()->json([
				'status' => true,
				'message' => 'Check-in successful',
				'data' => [
					'attendance_id' => encrypt($attendance->id),
					'check_in' => $attendance->at_check_in,
					'credit_used' => $attendance->at_credit_used,
				]
			], 201);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status' => false,
				'message' => 'Failed to check-in',
				'error' => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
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

		// ✅ Get Data
		$data = $this->M_Attandence->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Attendance data not found'
			], 404);
		}

		// Authorization: Admin/Owner/Staff bebas, Customer hanya data miliknya sendiri
		$ownerId = $data->user_id ?? ($data->membership->user_id ?? $data->created_by ?? null);
		if (!canAccessWebPanel($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		return response()->json([
			'status' => true,
			'message' => 'Attendance retrieved successfully',
			'data' => [
				'id'             => $idEncrypted,
				'member_name'    => $data->member_name ?? null,
				'gym_name'       => $data->gym_name ?? null,
				'check_in'       => $data->at_check_in,
				'check_out'      => $data->at_check_out,
				'credit_used'    => $data->at_credit_used,
				'membership_type' => $data->m_type ?? null,
				'created_at'     => $data->created_at,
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
				'message' => 'Invalid or corrupted ID'
			], 400);
		}

		$data = $this->M_Attandence->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found'
			], 404);
		}

		// Authorization: Admin/Owner/Staff bebas, Customer hanya data miliknya sendiri
		$ownerId = $data->user_id ?? ($data->membership->user_id ?? $data->created_by ?? null);
		if (!canAccessWebPanel($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Attendance data ready for edit',
			'data' => [
				'id'              => $idEncrypted,
				'membership_id'   => $data->membership_id,
				'gym_id'          => $data->gym_id,
				'at_check_in'     => $data->at_check_in,
				'at_check_out'    => $data->at_check_out,
				'credit_used'     => $data->at_credit_used,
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
				'status'  => false,
				'message' => 'Invalid or corrupted ID.'
			], 400);
		}

		$data = M_Attandence::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found'
			], 404);
		}

		// Authorization: Admin/Owner/Staff bebas, Customer hanya data miliknya sendiri
		$ownerId = $data->user_id ?? ($data->membership->user_id ?? $data->created_by ?? null);
		if (!canAccessWebPanel($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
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

			$atCheckIn = Carbon::today()
				->setTimeFromTimeString($request->at_check_in);

			$data->update([
				'membership_id' => $request->membership_id,
				'gym_id'        => $request->gym_id,
				'at_check_in'   => $atCheckIn,
				'updated_by'    => $this->currentUser()->id,
				'updated_at'    => now(),
			]);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Attendance updated successfully',
				'data'    => $data->fresh()
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update attendance',
				'error'   => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	public function checkout(Request $request, $idEncrypted)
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

		$data = M_Attandence::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found'
			], 404);
		}

		// Authorization: Admin/Owner/Staff bebas, Customer hanya data miliknya sendiri
		$ownerId = $data->user_id ?? ($data->membership->user_id ?? $data->created_by ?? null);
		if (!canAccessWebPanel($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		/**
		 * ✅ Tidak boleh checkout 2x
		 */
		if ($data->at_check_out !== null) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance already checked out'
			], 422);
		}

		try {
			DB::beginTransaction();

			$data->update([
				'at_check_out' => now(),
				'updated_by'   => $this->currentUser()->id,
				'updated_at'   => now(),
			]);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Checkout successful',
				'data'    => $data->fresh()
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to checkout attendance',
				'error'   => app()->environment('local')
					? $e->getMessage()
					: null
			], 500);
		}
	}

	public function destroy(Request $request, $idEncrypted)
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

		$data = M_Attandence::find($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found'
			], 404);
		}

		// Authorization: Admin/Owner/Staff bebas, Customer hanya data miliknya sendiri
		$ownerId = $data->user_id ?? ($data->membership->user_id ?? $data->created_by ?? null);
		if (!canAccessWebPanel($this->currentUser()) && (int) $ownerId !== (int) $this->currentUser()->id) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.'
			], 403);
		}

		try {
			DB::beginTransaction();

			$data->delete();

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Attendance deleted successfully'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to delete attendance',
				'error'   => $e->getMessage()
			], 500);
		}
	}

	private function validationData(Request $request)
	{
		return Validator::make($request->all(), [
			'membership_id'	=> 'required',
			'gym_id'	=> 'required',
			'at_check_in'	=> 'required',
		], [
			'membership_id.required' => 'Must Be Filled.',
			'gym_id.required' => 'Must Be Filled.',
			'at_check_in.required' => 'Must Be Filled.',
		]);
	}

	public function getAttandence(Request $request)
	{
		// Get the search name from query parameter
		$search = $request->query('search');
		$searchStartDate = $request->query('start_date');
		$searchEndDate = $request->query('end_date');

		$userId = canAccessWebPanel($this->currentUser()) ? null : $this->currentUser()->id;
		$data = $this->M_Attandence->getAttandence($search, $searchStartDate, $searchEndDate, $userId);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance not found.'
			], 404);
		}

		// Format data sesuai kebutuhan Flutter
		$formattedData = $data->map(function ($attandence) {
			return [
				'id'             => $attandence->id,
				'encrypted_id'   => encrypt($attandence->id),
				'name'           => $attandence->name,
				'gym'            => $attandence->g_name,
				'at_check_in'    => Carbon::parse($attandence->at_check_in)->format('d-m-Y H:i'),
				'at_check_out'   => $attandence->at_check_out === null ? 'Check Out Not Yet!' : Carbon::parse($attandence->at_check_out)->format('d-m-Y H:i'),
				'is_checked_out' => $attandence->at_check_out !== null,
				'image_url'      => $attandence->photo
			];
		});

		return response()->json([
			'status'  => true,
			'message' => 'Attendance retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}
}
