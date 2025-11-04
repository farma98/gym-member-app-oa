<?php

namespace App\Http\Controllers\Web;

use App\Models\M_User;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_User
{
	public function __construct(Request $request)
	{
		$this->user = $request->user();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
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

			$data = DB::table('tbl_users as u')
				->select('u.id', 'u.name', 'u.username', 'u.email', 'u.phone', 'u.status', 'r.r_name')
				->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
				->where('u.id', '!=', 1)
				->orderBy('u.created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('status', function ($row) {
					if ($row->status == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">INACTIVE</span>';
					}
				})
				->addColumn('action', function ($row) {
					$actionBtnEdit = '';
					$actionBtnDelete = '';

					if ($row->id != 1) {
						$actionBtnEdit = '<a href="javascript:void(0)" class="btn-edit btn btn-label-warning btn-sm p-2 mx-1" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-pencil-alt"></i></a>';
						$actionBtnDelete = '<a href="javascript:void(0)" class="btn-delete btn btn-label-danger btn-sm p-2" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-trash"></i></a>';
					}

					return $actionBtnEdit . $actionBtnDelete;
				})
				->rawColumns(['status', 'action'])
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
		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'name' => 'required',
				'username' => 'required|unique:tbl_users,username',
				'email' => 'required|unique:tbl_users,email|email',
				'phone' => 'required|unique:tbl_users,phone',
				'birth_date' => 'required',
				'gender' => 'required',
				'role_id' => 'required',
				'password' => [
					'string',
					'min:8',
					'regex:/[a-z]/', // Harus memiliki huruf kecil
					'regex:/[A-Z]/', // Harus memiliki huruf besar
					'regex:/[0-9]/', // Harus memiliki angka
					'regex:/[\W_]/', // Harus memiliki simbol
				],
				'province_id' => 'required',
				'city_id' => 'required',
				'address' => 'required',
				'status'  => 'required',
			], [
				'name.required' => 'Must Be Filled.',
				'username.required' => 'Must Be Filled.',
				'username.unique' => 'Cannot Be The Same.',
				'email.required' => 'Must Be Filled.',
				'email.unique' => 'Cannot Be The Same.',
				'email.email' => 'Invalid Format.',
				'phone.required' => 'Must Be Filled.',
				'phone.unique' => 'Cannot Be The Same.',
				'birth_date.required' => 'Must Be Filled.',
				'gender.required' => 'Must Be Filled.',
				'role_id.required' => 'Must Be Filled.',
				'password.required' => 'Must Be Filled.',
				'password.string' => 'Invalid Format.',
				'password.min' => 'Minimum 8 Characters.',
				'password.regex' => 'Invalid Format.',
				'province_id.required' => 'Must Be Filled.',
				'city_id.required' => 'Must Be Filled.',
				'address.required' => 'Must Be Filled.',
				'status.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			M_User::create([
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
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now()
			]);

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
	public function show(M_User $m_User)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit($idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = DB::table('tbl_users as u')
			->select('u.id', 'u.name', 'u.username', 'u.email', 'u.phone', 'u.status', 'r.r_name', 'p.p_name', 'c.c_name', 'u.birth_date', 'u.gender', 'u.address', 'u.province_id', 'u.city_id', 'u.role_id')
			->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
			->leftJoin('tbl_provincies as p', 'u.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'u.city_id', '=', 'c.id')
			->where('u.id', $id)
			->orderBy('u.created_at', 'desc')->first();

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
		$data = M_User::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'name' => 'required',
				'username' => 'required|unique:tbl_users,username,' . $data->id,
				'email'    => 'required|email|unique:tbl_users,email,' . $data->id,
				'phone'    => 'required|unique:tbl_users,phone,' . $data->id,
				'birth_date' => 'required',
				'gender' => 'required',
				'role_id' => 'required',
				'province_id' => 'required',
				'city_id' => 'required',
				'address' => 'required',
				'status' => 'required',
			], [
				'name.required' => 'Must Be Filled.',
				'username.required' => 'Must Be Filled.',
				'username.unique' => 'Cannot Be The Same.',
				'email.required' => 'Must Be Filled.',
				'email.unique' => 'Cannot Be The Same.',
				'email.email' => 'Invalid Format.',
				'phone.required' => 'Must Be Filled.',
				'phone.unique' => 'Cannot Be The Same.',
				'birth_date.required' => 'Must Be Filled.',
				'gender.required' => 'Must Be Filled.',
				'role_id.required' => 'Must Be Filled.',
				'province_id.required' => 'Must Be Filled.',
				'city_id.required' => 'Must Be Filled.',
				'address.required' => 'Must Be Filled.',
				'status.required' => 'Must Be Filled.',
			]);


			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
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
			]);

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

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy($id)
	{
		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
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

	public function select(Request $request)
	{
		$term = $request->input('term', $request->input('name', ''));

		$results = M_User::where('name', 'LIKE', '%' . $term . '%')
			->select('id', 'name as text') // ✅ ubah key jadi 'text'
			->orderBy('name')
			->where('status', 1)
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}
}
