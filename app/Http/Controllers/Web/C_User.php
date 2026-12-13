<?php

namespace App\Http\Controllers\Web;

use App\Models\M_User;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_User
{
	protected $user;
	protected $M_User;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_User = new M_User();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('md_management_user', 'a_read');

		$user = $this->user;

		$data['title'] = 'User Data Management';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Management', 'link' => ''],
			['name' => 'User', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = $this->M_User->getAllData();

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
				->addColumn('status', function ($row) {
					if ($row->status == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">INACTIVE</span>';
					}
				})
				->addColumn('action', function ($row) {
					if ($row->id == 1) {
						return '';
					}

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

				->rawColumns(['photo', 'status', 'action'])
				->make(true);
		}

		return view('pages.home.user.index', compact('user', 'data'));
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
		checkAccess('md_management_user', 'a_create');

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			$photoPath = $request->hasFile('photo')
				? uploadSinglePhoto($request->photo, null, 'uploads/user', 'user_' . time() . '.jpg')
				: null;

			$data = M_User::create([
				'name' => $request->name,
				'username' => $request->username,
				'email' => $request->email,
				'phone' => $request->phone,
				'birth_date' => $request->birth_date,
				'gender' => $request->gender,
				'role_id' => $request->role_id,
				'province_id' => $request->province_id,
				'city_id' => $request->city_id,
				'address' => $request->address,
				'password' => Hash::make($request->password),
				'status' => $request->status,
				'photo' => $photoPath,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'User Data', "Add User:\n" . json_encode($data, JSON_PRETTY_PRINT));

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
		checkAccess('md_management_user', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_User->getDetailDataById($id);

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
		checkAccess('md_management_user', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_User->getDetailDataById($id);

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
		checkAccess('md_management_user', 'a_update');

		$data = M_User::find($id);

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

			if ($request->hasFile('photo')) {
				$photoPath =  uploadSinglePhoto($request->photo, $data->photo, 'uploads/user', 'user_' . time() . '.jpg');
			}

			// ðŸ”¥ take data before updating
			$before = $data->toArray();

			// ðŸ“ Update Data User
			$updateData = [
				'name' => $request->name,
				'username' => $request->username,
				'email' => $request->email,
				'phone' => $request->phone,
				'birth_date' => $request->birth_date,
				'gender' => $request->gender,
				'role_id' => $request->role_id,
				'province_id' => $request->province_id,
				'city_id' => $request->city_id,
				'address' => $request->address,
				'status' => $request->status,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			];

			if ($request->hasFile('photo')) {
				$updateData['photo'] = $photoPath;
			}

			if ($request->filled('password')) {
				$updateData['password'] = Hash::make($request->password);
			}

			$data->update($updateData);

			// ðŸ”¥ retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'User Data',
				"Update User ID: {$id}\n" .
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
		checkAccess('md_management_user', 'a_delete');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		if ((int) $id === 1 || (int) $id === (int) $request->user()->id) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, this account cannot be deleted!',
			], 403);
		}

		$data = M_User::find($id);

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
				'User Data',
				"Delete User:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
			);

			// Delete Photo if exists
			deleteSinglePhoto($data->photo);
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

	public function selectAll(Request $request)
	{
		return response()->json(['results' => $this->M_User->selectAll($request->term)]);
	}

	public function selectCustomer(Request $request)
	{
		return response()->json(['results' => $this->M_User->selectCustomer($request->term)]);
	}

	private function validationData(Request $request, $id = null)
	{
		$unique = $id ? ",$id" : '';

		return Validator::make($request->all(), [
			'name' => 'required',
			'username' => "required|unique:tbl_users,username$unique",
			'email' => "required|email|unique:tbl_users,email$unique",
			'phone' => "required|unique:tbl_users,phone$unique",
			'birth_date' => 'required',
			'gender' => 'required',
			'role_id' => 'required',
			'province_id' => 'required',
			'city_id' => 'required',
			'address' => 'required',
			'status' => 'required',
			'password' => $id ? [
				'nullable',
				'min:8',
				'regex:/[a-z]/',
				'regex:/[A-Z]/',
				'regex:/[0-9]/',
				'regex:/[\W_]/',
			] : [
				'required',
				'min:8',
				'regex:/[a-z]/',
				'regex:/[A-Z]/',
				'regex:/[0-9]/',
				'regex:/[\W_]/',
			],
			'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
		]);
	}
}
