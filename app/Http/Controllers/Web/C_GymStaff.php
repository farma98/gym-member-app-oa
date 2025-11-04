<?php

namespace App\Http\Controllers\Web;

use App\Models\M_GymStaff;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_GymStaff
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
				->select('gs.*', 'g.g_name', 'u.name', 'r.r_name')
				->orderBy('gs.created_at', 'desc')
				->get();

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('gs_is_active', function ($row) {
					if ($row->gs_is_active == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">INACTIVE</span>';
					}
				})
				->addColumn('action', function ($row) {
					$actionBtnEdit = '<a href="javascript:void(0)" class="btn-edit btn btn-label-warning btn-sm p-2 mx-1" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-pencil-alt"></i></a>';
					$actionBtnDelete = '<a href="javascript:void(0)" class="btn-delete btn btn-label-danger btn-sm p-2" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-trash"></i></a>';

					return $actionBtnEdit . $actionBtnDelete;
				})
				->rawColumns(['gs_is_active', 'action'])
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
		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'user_id'	=> 'required',
				'gym_id'	=> 'required',
				'gs_is_active'	=> 'required',
			], [
				'user_id.required' => 'Name Must Be Filled.',
				'gym_id.required' => 'Gym Must Be Filled.',
				'gs_is_active.required' => 'Status Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			M_GymStaff::create([
				'user_id' => $request->user_id,
				'gym_id' => $request->gym_id,
				'gs_is_active' => $request->gs_is_active,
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
	public function show(M_GymStaff $m_GymStaff)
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

		$data = DB::table('tbl_gym_staffs as gs')
			->leftJoin('tbl_gyms as g', 'gs.gym_id', '=', 'g.id')
			->leftJoin('tbl_users as u', 'gs.user_id', '=', 'u.id')
			->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
			->select('gs.*', 'g.g_name', 'u.name', 'r.r_name')
			->where('gs.id', $id)->first();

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
		$data = M_GymStaff::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'user_id'	=> 'required',
				'gym_id'	=> 'required',
				'gs_is_active'	=> 'required',
			], [
				'user_id.required' => 'Name Must Be Filled.',
				'gym_id.required' => 'Gym Must Be Filled.',
				'gs_is_active.required' => 'Status Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
				'user_id' => $request->user_id,
				'province_id' => $request->province_id,
				'gs_is_active' => $request->gs_is_active,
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

		$data = M_GymStaff::find($id);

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
}
