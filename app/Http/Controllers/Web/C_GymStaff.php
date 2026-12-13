<?php

namespace App\Http\Controllers\Web;

use App\Models\M_GymStaff;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_GymStaff
{
	protected $user;
	protected $M_GymStaff;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_GymStaff = new M_GymStaff();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('md_gym_staff', 'a_read');

		$user = $this->user;

		$data['title'] = 'Staff Data Gym';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Gym', 'link' => ''],
			['name' => 'Staff', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];
			$data = DB::table('tbl_gym_staffs as gs')
				->leftJoin('tbl_gyms as g', 'gs.gym_id', '=', 'g.id')
				->leftJoin('tbl_users as u', 'gs.user_id', '=', 'u.id')
				->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
				->select('gs.*', 'g.g_name', 'u.name', 'r.r_name', 'u.photo')
				->orderBy('gs.created_at', 'desc')
				->get();

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('photo', function ($row) {
					if ($row->photo && Storage::disk('public')->exists($row->photo)) {
						$photoUrl = asset('storage/' . $row->photo);
						return '<img src="' . $photoUrl . '" alt="User Photo" width="45" height="45" class="rounded-circle border" />';
					} else {
						return '<img src="' . asset('assets/img/default-user.png') . '" alt="No Photo" width="45" height="45" class="rounded-circle border" />';
					}
				})
				->addColumn('gs_is_active', function ($row) {
					if ($row->gs_is_active == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">INACTIVE</span>';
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

					$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-edit" data-id="' . $encryptedId . '">
										<i class="fas fa-pencil-alt text-warning me-2"></i> Edit
									</a>
								</li>';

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
				->rawColumns(['photo', 'gs_is_active', 'action'])
				->make(true);
		}

		return view('pages.home.gym_staff.index', compact('user', 'data'));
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
		checkAccess('md_gym_staff', 'a_create');

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		// âœ… Check Data Exist By user_id and gym_id
		$exists = M_GymStaff::where('user_id', $request->user_id)
			->where('gym_id', $request->gym_id)
			->exists();

		if ($exists) {
			return response()->json([
				'status' => false,
				'message' => 'This user is already assigned to this gym.'
			]);
		}

		try {
			DB::beginTransaction();

			$data = M_GymStaff::create([
				'user_id' => $request->user_id,
				'gym_id' => $request->gym_id,
				'gs_is_active' => $request->gs_is_active,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Gym Staff Data', "Add Gym Staff:\n" . json_encode($data, JSON_PRETTY_PRINT));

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
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	/**
	 * Display the specified resource.
	 */
	public function show($idEncrypted)
	{
		checkAccess('md_gym_staff', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_GymStaff->getDetailDataById($id);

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
	 * Show the form for editing the specified resource.
	 */
	public function edit($idEncrypted)
	{
		checkAccess('md_gym_staff', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_GymStaff->getDetailDataById($id);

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
		checkAccess('md_gym_staff', 'a_update');

		$data = M_GymStaff::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		// âœ… Check Data Exist By user_id and gym_id (exclude current record)
		$exists = M_GymStaff::where('user_id', $request->user_id)
			->where('gym_id', $request->gym_id)
			->where('id', '!=', $id)
			->exists();

		if ($exists) {
			return response()->json([
				'status' => false,
				'message' => 'This user is already assigned to this gym.'
			]);
		}

		$validator = $this->validationData($request, $id);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			// ðŸ”¥ take data before updating
			$before = $data->toArray();

			$data->update([
				'user_id' => $request->user_id,
				'gym_id' => $request->gym_id,
				'gs_is_active' => $request->gs_is_active,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// ðŸ”¥ retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Gym Staff Data',
				"Update Gym Staff ID: {$id}\n" .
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

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(Request $request, $id)
	{
		checkAccess('md_gym_staff', 'a_delete');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_GymStaff::find($id);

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
				'Gym Staff Data',
				"Delete Gym Staff:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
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

	private function validationData(Request $request)
	{
		return  Validator::make($request->all(), [
			'user_id'	=> 'required',
			'gym_id'	=> 'required',
			'gs_is_active'	=> 'required',
		], [
			'user_id.required' => 'Name Must Be Filled.',
			'gym_id.required' => 'Gym Must Be Filled.',
			'gs_is_active.required' => 'Status Must Be Filled.',
		]);
	}
}
