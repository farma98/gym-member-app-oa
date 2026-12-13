<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Attandence;
use App\Models\M_Membership;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_Attandence
{
	protected $user;
	protected $M_Attandence;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_Attandence = new M_Attandence();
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
	public function store(Request $request)
	{
		checkAccess('gym_attandence', 'a_create');

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		if (!isGymAllowedForUser((int) $request->gym_id, $request->user())) {
			return response()->json([
				'status' => false,
				'message' => 'Anda tidak memiliki akses untuk melakukan check-in pada cabang gym ini.'
			], 403);
		}

		$membership = M_Membership::find($request->membership_id);

		if (!$membership) {
			return response()->json([
				'status' => false,
				'message' => 'Membership not found.'
			], 404);
		}

		if ($membership->m_status !== 'completed') {
			return response()->json([
				'status' => false,
				'message' => 'Membership is not active.'
			], 422);
		}

		$gym = $this->M_Attandence->getDataByPlanId($membership->plan_id, $request->gym_id);

		if (!$gym) {
			return response()->json([
				'status' => false,
				'message' => 'Gym or plan configuration not found.'
			], 404);
		}

		// ✅ Check Data Must Range Start and End Membership
		$atCheckIn = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', trim((string) $request->at_check_in))
			? Carbon::today()->setTimeFromTimeString($request->at_check_in)
			: Carbon::parse($request->at_check_in);

		$start   = Carbon::parse($membership->m_start_date)->startOfDay();
		$end     = Carbon::parse($membership->m_end_date)->endOfDay();

		if ($atCheckIn->lt($start) || $atCheckIn->gt($end)) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, data must be within membership period'
			], 422);
		}

		// ✅ Check Data Exist By Day Max Per Gym
		$existsDay = M_Attandence::where('membership_id', $request->membership_id)
			->where('gym_id', $request->gym_id)
			->whereDate('at_check_in', $atCheckIn->toDateString())
			->count();

		if ($gym->ps_daily_limit > 0 && $existsDay >= $gym->ps_daily_limit) {
			return response()->json([
				'status' => false,
				'message' => 'Daily gym limit reached (' . $gym->ps_daily_limit . ' max times per day).'
			], 422);
		}

		// ✅ Check Data Exist By Week Max Per Gym
		$startDate = Carbon::parse($membership->m_start_date)->startOfDay();
		$checkInDay = $atCheckIn->copy()->startOfDay();

		// count difference from start to check-in date
		$daysDiff = $startDate->diffInDays($checkInDay);

		// count week index from start
		$weekIndex = (int) floor($daysDiff / 7);

		// range date week active
		$weekStart = $startDate->copy()->addDays($weekIndex * 7);
		$weekEnd   = $weekStart->copy()->addDays(6)->endOfDay();

		$weeklyCount = M_Attandence::where('membership_id', $request->membership_id)
			->where('gym_id', $request->gym_id)
			->whereBetween('at_check_in', [$weekStart, $weekEnd])
			->count();

		if ($gym->ps_weekly_limit > 0 && $weeklyCount >= $gym->ps_weekly_limit) {
			return response()->json([
				'status' => false,
				'message' => 'Weekly gym limit reached (' . $gym->ps_weekly_limit . ' max times per week).'
			], 422);
		}

		// ✅ Check Credit Limit (total across all gyms for this membership)
		$creditCost = (int) ($gym->ps_credit_limit ?? 0);
		if ($membership->m_type === 'credit') {
			$sumCredit = (int) M_Attandence::where('membership_id', $request->membership_id)
				->sum('at_credit_used');

			if (($sumCredit + $creditCost) > (int) $membership->m_remaining_credit) {
				return response()->json([
					'status' => false,
					'message' => 'Credit limit reached (' . $membership->m_remaining_credit . ' max credits).'
				], 422);
			}
		}

		try {
			DB::beginTransaction();

			$data = M_Attandence::create([
				'membership_id' => $request->membership_id,
				'gym_id' => $request->gym_id,
				'at_check_in' => $atCheckIn,
				'at_credit_used' => $membership->m_type === 'credit' ? $creditCost : 0,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Attandence Data', "Add Attandence:\n" . json_encode($data, JSON_PRETTY_PRINT));

			sendUserNotification(
				(int) $membership->user_id,
				'Check-in Berhasil',
				'Anda berhasil check-in pada ' . $atCheckIn->format('d M Y H:i') . '. Selamat berlatih!',
				'attendance',
				(int) $request->user()->id
			);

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

			// 🔥 take data before updating
			$before = $data->toArray();

			$atCheckIn = Carbon::today()->setTimeFromTimeString($request->at_check_in);

			$data->update([
				'membership_id' => $request->membership_id,
				'gym_id' => $request->gym_id,
				'at_check_in' => $atCheckIn,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// 🔥 retrieve data after update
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
				'error' => $e->getMessage()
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

		if ($data->at_check_out !== null) {
			return response()->json([
				'status' => false,
				'message' => 'Attendance already checked out.',
			], 422);
		}

		try {
			DB::beginTransaction();

			// 🔥 take data before updating
			$before = $data->toArray();

			$data->update([
				'at_check_out' => Carbon::now(),
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// 🔥 retrieve data after update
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
				'message' => 'Successfully Checkout!'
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
				'error' => $e->getMessage()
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

		$token = trim((string) $request->token);

		$membership = DB::table('tbl_memberships as m')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->select(
				'm.id',
				'm.user_id',
				'm.plan_id',
				'm.m_name',
				'm.m_type',
				'm.m_start_date',
				'm.m_end_date',
				'm.m_remaining_credit',
				'm.m_remaining_duration',
				'm.m_status',
				'u.name as member_name',
				'u.email as member_email',
				'u.phone as member_phone',
				'p.pl_name',
				'p.pl_type'
			)
			->where('m.m_token', $token)
			->first();

		if (!$membership) {
			return response()->json([
				'status'  => false,
				'message' => 'QR Code tidak valid atau token tidak ditemukan.',
			], 404);
		}

		if ($membership->m_status !== 'completed') {
			return response()->json([
				'status'  => false,
				'message' => 'Membership belum aktif (status: ' . strtoupper($membership->m_status) . ').',
			], 422);
		}

		if ($membership->m_end_date && Carbon::now()->startOfDay()->gt(Carbon::parse($membership->m_end_date)->endOfDay())) {
			return response()->json([
				'status'  => false,
				'message' => 'Membership sudah kedaluwarsa pada ' . Carbon::parse($membership->m_end_date)->translatedFormat('d F Y') . '.',
			], 422);
		}

		$usedCredit = (int) M_Attandence::where('membership_id', $membership->id)->sum('at_credit_used');
		$remainingCredit = max(((int) $membership->m_remaining_credit) - $usedCredit, 0);

		$scopedGymIds = getUserScopedGymIds($request->user());

		$gymQuery = DB::table('tbl_plan_gyms as pg')
			->join('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->leftJoin('tbl_profit_gyms as ps', 'pg.id', '=', 'ps.plan_gym_id')
			->where('pg.plan_id', $membership->plan_id)
			->where('pg.pg_is_active', 1)
			->where('g.g_is_active', 1)
			->select(
				'g.id',
				'g.g_name',
				'ps.ps_daily_limit',
				'ps.ps_weekly_limit',
				'ps.ps_credit_limit'
			)
			->orderBy('g.g_name');

		if ($scopedGymIds !== null) {
			if (empty($scopedGymIds)) {
				$gyms = collect();
			} else {
				$gyms = $gymQuery->whereIn('g.id', $scopedGymIds)->get();
			}
		} else {
			$gyms = $gymQuery->get();
		}

		if ($scopedGymIds !== null && $gyms->isEmpty()) {
			return response()->json([
				'status'  => false,
				'message' => 'Paket member ini tidak mencakup cabang gym tempat Anda bertugas.',
			], 422);
		}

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
				'used_credit'      => $usedCredit,
				'remaining_credit' => $remainingCredit,
				'gyms'             => $gyms,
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
