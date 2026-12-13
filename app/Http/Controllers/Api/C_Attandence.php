<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\M_Attandence;
use App\Services\AttendanceCheckInService;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class C_Attandence extends Controller
{
	protected M_Attandence $M_Attandence;
	protected AttendanceCheckInService $checkInService;

	public function __construct(
		M_Attandence $attendanceModel,
		AttendanceCheckInService $checkInService
	) {
		$this->M_Attandence = $attendanceModel;
		$this->checkInService = $checkInService;
	}

	private function currentUser()
	{
		return request()->user();
	}

	private function canAccessAttendanceRecord(object $record): bool
	{
		$ownerId = $record->user_id ?? ($record->membership->user_id ?? $record->created_by ?? null);

		if (canAccessWebPanel($this->currentUser())) {
			return isGymAllowedForUser((int) ($record->gym_id ?? 0), $this->currentUser());
		}

		return (int) $ownerId === (int) $this->currentUser()->id;
	}

	public function index(Request $request)
	{
		$perPage = $request->get('per_page', 10);
		$page = $request->get('page', 1);

		if (canAccessWebPanel($this->currentUser())) {
			$scopedGymIds = getUserScopedGymIds($this->currentUser());
			$query = $this->M_Attandence->getAllDataApi($scopedGymIds);
		} else {
			$query = $this->M_Attandence->getDataByUserIdApi($this->currentUser()->id);
		}

		$attandences = $query->paginate($perPage, ['*'], 'page', $page);

		return response()->json([
			'status'  => true,
			'message' => 'Attendance data retrieved successfully.',
			'data'    => AttendanceResource::collection($attandences->getCollection())->resolve($request),
			'meta'    => [
				'current_page' => $attandences->currentPage(),
				'per_page'     => $attandences->perPage(),
				'total'        => $attandences->total(),
				'last_page'    => $attandences->lastPage(),
			],
		]);
	}

	public function store(StoreAttendanceRequest $request)
	{
		$isPanelUser = canAccessWebPanel($this->currentUser());

		if ($isPanelUser && !isGymAllowedForUser((int) $request->gym_id, $this->currentUser())) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access for this gym branch.',
			], 403);
		}

		try {
			$result = $this->checkInService->checkIn(
				(int) $request->membership_id,
				(int) $request->gym_id,
				(string) $request->at_check_in,
				(int) $this->currentUser()->id,
				false,
				$isPanelUser ? null : (int) $this->currentUser()->id
			);

			if (!$result['ok']) {
				return response()->json([
					'status'  => false,
					'message' => $result['message'],
				], $result['http']);
			}

			$attendance = $result['attendance'];

			return response()->json([
				'status'  => true,
				'message' => 'Check-in successful',
				'data'    => [
					'attendance_id' => encrypt($attendance->id),
					'check_in'      => $attendance->at_check_in,
					'credit_used'   => $attendance->at_credit_used,
				],
			], 201);
		} catch (\Throwable $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Failed to check-in',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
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

		$data = $this->M_Attandence->getDetailDataById($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found',
			], 404);
		}

		if (!$this->canAccessAttendanceRecord($data)) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Attendance retrieved successfully',
			'data'    => [
				'id'              => $idEncrypted,
				'member_name'     => $data->member_name ?? null,
				'gym_name'        => $data->gym_name ?? null,
				'check_in'        => $data->at_check_in,
				'check_out'       => $data->at_check_out,
				'credit_used'     => $data->at_credit_used ?? 0,
				'membership_type' => $data->m_type ?? null,
				'created_at'      => $data->created_at ?? null,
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
				'message' => 'Invalid or corrupted ID',
			], 400);
		}

		$data = $this->M_Attandence->getDetailDataById($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found',
			], 404);
		}

		if (!$this->canAccessAttendanceRecord($data)) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		return response()->json([
			'status'  => true,
			'message' => 'Attendance data ready for edit',
			'data'    => [
				'id'            => $idEncrypted,
				'membership_id' => $data->membership_id,
				'gym_id'        => $data->gym_id,
				'at_check_in'   => $data->at_check_in,
				'at_check_out'  => $data->at_check_out,
				'credit_used'   => $data->at_credit_used ?? 0,
			],
		], 200);
	}

	public function update(StoreAttendanceRequest $request, $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_Attandence::with('membership')->find($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found',
			], 404);
		}

		if (!$this->canAccessAttendanceRecord($data)) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		if (canAccessWebPanel($this->currentUser()) && !isGymAllowedForUser((int) $request->gym_id, $this->currentUser())) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access for this gym branch.',
			], 403);
		}

		try {
			DB::beginTransaction();

			$atCheckIn = Carbon::today()->setTimeFromTimeString($request->at_check_in);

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
				'data'    => $data->fresh(),
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update attendance',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	public function checkout(Request $request, $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_Attandence::with('membership')->find($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found',
			], 404);
		}

		if (!$this->canAccessAttendanceRecord($data)) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		try {
			$result = $this->checkInService->checkout($data, (int) $this->currentUser()->id, false);
			if (!$result['ok']) {
				return response()->json([
					'status'  => false,
					'message' => $result['message'],
				], $result['http']);
			}

			return response()->json([
				'status'  => true,
				'message' => 'Checkout successful',
				'data'    => $result['attendance'],
			], 200);
		} catch (\Throwable $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Failed to checkout attendance',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	public function destroy(Request $request, $idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Invalid or corrupted ID.',
			], 400);
		}

		$data = M_Attandence::with('membership')->find($id);
		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance data not found',
			], 404);
		}

		if (!$this->canAccessAttendanceRecord($data)) {
			return response()->json([
				'status'  => false,
				'message' => 'Forbidden access.',
			], 403);
		}

		try {
			DB::beginTransaction();
			$data->delete();
			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Attendance deleted successfully',
			], 200);
		} catch (\Throwable $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to delete attendance',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	public function getAttandence(Request $request)
	{
		$search = $request->query('search');
		$searchStartDate = $request->query('start_date');
		$searchEndDate = $request->query('end_date');

		$isPanelUser = canAccessWebPanel($this->currentUser());
		$userId = $isPanelUser ? null : $this->currentUser()->id;
		$scopedGymIds = $isPanelUser ? getUserScopedGymIds($this->currentUser()) : null;
		$data = $this->M_Attandence->getAttandence($search, $searchStartDate, $searchEndDate, $userId, $scopedGymIds);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Attendance not found.',
			], 404);
		}

		$formattedData = $data->map(function ($attandence) {
			return [
				'id'             => $attandence->id,
				'encrypted_id'   => encrypt($attandence->id),
				'name'           => $attandence->name,
				'gym'            => $attandence->g_name,
				'at_check_in'    => Carbon::parse($attandence->at_check_in)->format('d-m-Y H:i'),
				'at_check_out'   => $attandence->at_check_out === null ? 'Check Out Not Yet!' : Carbon::parse($attandence->at_check_out)->format('d-m-Y H:i'),
				'is_checked_out' => $attandence->at_check_out !== null,
				'image_url'      => $attandence->photo,
			];
		});

		return response()->json([
			'status'  => true,
			'message' => 'Attendance retrieved successfully.',
			'data'    => $formattedData,
		], 200);
	}
}
