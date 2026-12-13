<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\M_Attandence;
use App\Services\AttendanceCheckInService;
use App\Services\MembershipService;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_Attandence extends Controller
{
	protected $user;
	protected M_Attandence $M_Attandence;
	protected AttendanceCheckInService $checkInService;
	protected MembershipService $membershipService;

	public function __construct(
		Request $request,
		M_Attandence $attendanceModel,
		AttendanceCheckInService $checkInService,
		MembershipService $membershipService
	) {
		$this->user = $request->user();
		$this->M_Attandence = $attendanceModel;
		$this->checkInService = $checkInService;
		$this->membershipService = $membershipService;
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('gym_attandence', 'a_read');

		$user = $this->user;

		$data['title'] = 'Attandence Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Attandence', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];
			$scopedGymIds = getUserScopedGymIds($request->user());
			$data = $this->M_Attandence->getAllData($scopedGymIds);

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pl_name', function ($row) {
					return $row->pl_name . ' (' . $row->pl_type . ')';
				})
				->addColumn('at_check_in', function ($row) {
					return Carbon::parse($row->at_check_in)->format('d M Y H:i');
				})
				->addColumn('at_check_out', function ($row) {
					return $row->at_check_out == null ? '-' : Carbon::parse($row->at_check_out)->format('d M Y H:i');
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

					if ($row->at_check_out == null) {
						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-edit" data-id="' . $encryptedId . '">
										<i class="fas fa-pencil-alt text-warning me-2"></i> Edit
									</a>
								</li>';

						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-checkout" data-id="' . $encryptedId . '">
										<i class="fas fa-check text-dark me-2"></i> Checkout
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
				->rawColumns(['action'])
				->make(true);
		}

		return view('pages.home.attandence.index', compact('user', 'data'));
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
	public function store(StoreAttendanceRequest $request)
	{
		checkAccess('gym_attandence', 'a_create');

		if (!isGymAllowedForUser((int) $request->gym_id, $request->user())) {
			return response()->json([
				'status' => false,
				'message' => 'Anda tidak memiliki akses untuk melakukan check-in pada cabang gym ini.'
			], 403);
		}

		try {
			$result = $this->checkInService->checkIn(
				(int) $request->membership_id,
				(int) $request->gym_id,
				(string) $request->at_check_in,
				(int) $request->user()->id,
				true
			);

			if (!$result['ok']) {
				return response()->json([
					'status'  => false,
					'message' => $result['message'],
				], $result['http']);
			}

			return response()->json([
				'status'  => true,
				'message' => 'Data has been saved successfully.',
			], 200);
		} catch (\Throwable $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Failed To Add Data',
				'error'   => safeExceptionMessage($e),
			]);
		}
	}

	/**
	 * Display the specified resource.
	 */
	public function show($idEncrypted)
	{
		checkAccess('gym_attandence', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_Attandence->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $this->user)) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.'
			], 403);
		}

		return response()->json([
			'status' => true,
			'message' => 'Data retrieved successfully.',
			'data' => $data
		]);
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit($idEncrypted)
	{
		checkAccess('gym_attandence', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_Attandence->getDetailDataById($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $this->user)) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.'
			], 403);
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
		checkAccess('gym_attandence', 'a_update');

		$data = M_Attandence::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $request->user()) || !isGymAllowedForUser((int) $request->gym_id, $request->user())) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		$validator = $this->validationData($request, $id);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			// ðŸ”¥ take data before updating
			$before = $data->toArray();

			$atCheckIn = Carbon::today()->setTimeFromTimeString($request->at_check_in);

			$data->update([
				'membership_id' => $request->membership_id,
				'gym_id' => $request->gym_id,
				'at_check_in' => $atCheckIn,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// ðŸ”¥ retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Attandence Data',
				"Update Attandence ID: {$id}\n" .
					"Before:\n" . json_encode($before, JSON_PRETTY_PRINT) . "\n\n" .
					"After:\n" . json_encode($after, JSON_PRETTY_PRINT)
			);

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
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	public function checkout(Request $request, $id)
	{
		checkAccess('gym_attandence', 'a_update');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_Attandence::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $request->user())) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		try {
			$result = $this->checkInService->checkout($data, (int) $request->user()->id, true);
			if (!$result['ok']) {
				return response()->json([
					'status'  => false,
					'message' => $result['message'],
				], $result['http']);
			}

			return response()->json([
				'status'  => true,
				'message' => 'Successfully Checkout!'
			], 200);
		} catch (\Throwable $e) {
			return response()->json([
				'status'  => false,
				'message' => 'Failed to update data!',
				'error'   => safeExceptionMessage($e)
			]);
		}
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(Request $request, $id)
	{
		checkAccess('gym_attandence', 'a_delete');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_Attandence::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		if (!isGymAllowedForUser((int) $data->gym_id, $request->user())) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk cabang gym ini.',
			], 403);
		}

		try {
			DB::beginTransaction();

			// save old data before deleting it
			$oldData = $data->toArray();

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'Attandence Data',
				"Delete Attandence:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
			);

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
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	/**
	 * Verify QR Code token and return member + eligible gyms for instant check-in.
	 */
	public function scanVerify(Request $request)
	{
		checkAccess('gym_attandence', 'a_create');

		$validator = Validator::make($request->all(), [
			'token' => 'required|string',
		], [
			'token.required' => 'QR Token wajib diisi.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status' => false,
				'errors' => $validator->errors(),
			], 422);
		}

		$result = $this->membershipService->verifyQrToken((string) $request->token, $request->user(), true);

		if (!$result['ok']) {
			return response()->json([
				'status'  => false,
				'message' => $result['message'],
			], $result['http']);
		}

		$membership = $result['data']['membership'];

		return response()->json([
			'status'  => true,
			'message' => 'QR Code valid! Silakan pilih gym untuk check-in.',
			'data'    => [
				'membership_id'    => $membership->id,
				'member_name'      => $membership->member_name,
				'member_email'     => $membership->member_email,
				'member_phone'     => $membership->member_phone,
				'plan_name'        => $membership->m_name ?: $membership->pl_name,
				'plan_type'        => $membership->m_type ?: $membership->pl_type,
				'start_date'       => $membership->m_start_date ? Carbon::parse($membership->m_start_date)->translatedFormat('d M Y') : '-',
				'valid_until'      => $membership->m_end_date ? Carbon::parse($membership->m_end_date)->translatedFormat('d M Y') : '-',
				'total_credit'     => (int) $membership->m_remaining_credit,
				'used_credit'      => $result['data']['used_credit'],
				'remaining_credit' => $result['data']['remaining_credit'],
				'gyms'             => $result['data']['gyms'],
			],
		], 200);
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
}
