<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Gym;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_Gym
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

		$data['title'] = 'Area Data Gym';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Area', 'link' => ''],
			['name' => 'Gym', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = DB::table('tbl_gyms as g')
				->select('g.id', 'g.g_name', 'g.g_phone', 'g.g_address', 'g.g_is_active')
				->orderBy('g.created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('g_is_active', function ($row) {
					if ($row->g_is_active == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">NONACTIVE</span>';
					}
				})
				->addColumn('action', function ($row) {
					$actionBtnEdit = '';
					$actionBtnDelete = '';
					$actionBtnEdit = '<a href="javascript:void(0)" class="btn-edit btn btn-label-warning btn-sm p-2 mx-1" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-pencil-alt"></i></a>';
					$actionBtnDelete = '<a href="javascript:void(0)" class="btn-delete btn btn-label-danger btn-sm p-2" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-trash"></i></a>';

					return $actionBtnEdit . $actionBtnDelete;
				})
				->rawColumns(['g_is_active', 'action'])
				->make(true);
		}

		return view('pages.home.gym.index', compact('user', 'data'));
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
				'g_name' => 'required|unique:tbl_gyms,g_name',
				'g_phone' => 'required|unique:tbl_gyms,g_phone',
				'g_email' => 'required|unique:tbl_gyms,g_email|email',
				'g_website' => 'required|unique:tbl_gyms,g_website',
				'g_opening_time' => 'required',
				'g_closing_time' => 'required',
				'province_id' => 'required',
				'city_id' => 'required',
				'g_latitude' => 'required',
				'g_longitude' => 'required',
				'g_address' => 'required',
				'g_is_active'	=> 'required',
			], [
				'g_name.required' => 'Must Be Filled.',
				'g_name.unique' => 'Gym Name Cannot Be Same.',
				'g_phone.required' => 'Must Be Filled.',
				'g_phone.unique' => 'Gym Phone Cannot Be Same.',
				'g_email.required' => 'Must Be Filled.',
				'g_email.unique' => 'Gym Email Cannot Be Same.',
				'g_website.required' => 'Must Be Filled.',
				'g_website.unique' => 'Gym Website Cannot Be Same.',
				'g_opening_time.required' => 'Must Be Filled.',
				'g_closing_time.required' => 'Must Be Filled.',
				'province_id.required' => 'Must Be Filled.',
				'city_id.required' => 'Must Be Filled.',
				'g_latitude.required' => 'Must Be Filled.',
				'g_longitude.required' => 'Must Be Filled.',
				'g_address.required' => 'Must Be Filled.',
				'g_is_active.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			M_Gym::create([
				'g_name' => $request->g_name,
				'g_phone' => $request->g_phone,
				'g_email' => $request->g_email,
				'g_website' => $request->g_website,
				'g_opening_time' => $request->g_opening_time,
				'g_closing_time' => $request->g_closing_time,
				'province_id' => $request->province_id,
				'city_id' => $request->city_id,
				'g_latitude' => $request->g_latitude,
				'g_longitude' => $request->g_longitude,
				'g_address' => $request->g_address,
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
	public function show(M_Gym $m_Gym)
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

		$data = DB::table('tbl_gyms as g')
			->select('g.id', 'g.g_name', 'g.g_phone', 'g.g_email', 'g.g_address', 'g.g_website', 'g.g_opening_time', 'g.g_closing_time', 'g.province_id', 'g.city_id', 'g.g_latitude', 'g.g_longitude', 'g.g_is_active', 'p.p_name', 'c.c_name', 'g.g_opening_time', 'g.g_closing_time')
			->leftJoin('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'g.city_id', '=', 'c.id')
			->where('g.id', $id)
			->orderBy('g.created_at', 'desc')->first();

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
		$data = M_Gym::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'g_name' => 'required|unique:tbl_gyms,g_name,' . $data->id,
				'g_phone' => 'required|unique:tbl_gyms,g_phone,' . $data->id,
				'g_email' => 'required|email|unique:tbl_gyms,g_email,' . $data->id,
				'g_website' => 'required|unique:tbl_gyms,g_website,' . $data->id,
				'g_opening_time' => 'required',
				'g_closing_time' => 'required',
				'province_id' => 'required',
				'city_id' => 'required',
				'g_latitude' => 'required',
				'g_longitude' => 'required',
				'g_address' => 'required',
				'g_is_active' => 'required',
			], [
				'g_name.required' => 'Must Be Filled.',
				'g_name.unique' => 'Gym Name Cannot Be Same.',
				'g_phone.required' => 'Must Be Filled.',
				'g_phone.unique' => 'Gym Phone Cannot Be Same.',
				'g_email.required' => 'Must Be Filled.',
				'g_email.unique' => 'Gym Email Cannot Be Same.',
				'g_website.required' => 'Must Be Filled.',
				'g_website.unique' => 'Gym Website Cannot Be Same.',
				'g_opening_time.required' => 'Must Be Filled.',
				'g_closing_time.required' => 'Must Be Filled.',
				'province_id.required' => 'Must Be Filled.',
				'city_id.required' => 'Must Be Filled.',
				'g_latitude.required' => 'Must Be Filled.',
				'g_longitude.required' => 'Must Be Filled.',
				'g_address.required' => 'Must Be Filled.',
				'g_is_active.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
				'g_name' => $request->g_name,
				'g_phone' => $request->g_phone,
				'g_email' => $request->g_email,
				'g_website' => $request->g_website,
				'g_opening_time' => $request->g_opening_time,
				'g_closing_time' => $request->g_closing_time,
				'province_id' => $request->province_id,
				'city_id' => $request->city_id,
				'g_latitude' => $request->g_latitude,
				'g_longitude' => $request->g_longitude,
				'g_address' => $request->g_address,
				'g_is_active' => $request->g_is_active,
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

		$data = M_Gym::find($id);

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

		$results = M_Gym::where('g_name', 'LIKE', '%' . $term . '%')
			->select('id', 'g_name as text') // ✅ ubah key jadi 'text'
			->orderBy('g_name')
			->where('g_is_active', 1)
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}
}
