<?php

namespace App\Http\Controllers\Web;

use App\Models\M_City;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_City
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

		$data['title'] = 'City Data Location';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Location', 'link' => ''],
			['name' => 'City', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = DB::table('tbl_cities as c')
				->leftJoin('tbl_provincies as p', 'c.province_id', '=', 'p.id')
				->select('c.id', 'c.c_name', 'p.p_name', 'c.created_at')
				->orderBy('c.created_at', 'desc')->get();

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('action', function ($row) {
					$actionBtnEdit = '<a href="javascript:void(0)" class="btn-edit btn btn-label-warning btn-sm p-2 mx-1" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-pencil-alt"></i></a>';
					$actionBtnDelete = '<a href="javascript:void(0)" class="btn-delete btn btn-label-danger btn-sm p-2" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-trash"></i></a>';

					return $actionBtnEdit . $actionBtnDelete;
				})
				->rawColumns(['action'])
				->make(true);
		}

		return view('pages.home.city.index', compact('user', 'data'));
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
				'c_name' => 'required|unique:tbl_cities,c_name|regex:/^[\w\s.,\-()]+$/u',
				'province_id' => 'required',
			], [
				'c_name.required' => 'Name Must Be Filled.',
				'c_name.unique' => 'Name Cannot Be The Same.',
				'c_name.regex' => 'Name Contains Invalid Characters.',
				'province_id.required' => 'Province Must Be Choose.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			M_City::create([
				'c_name' => $request->c_name,
				'province_id' => $request->province_id,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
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
	public function show(M_City $M_City)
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

		$data = DB::table('tbl_cities as c')
			->leftJoin('tbl_provincies as p', 'c.province_id', '=', 'p.id')
			->select('c.id', 'c.c_name', 'p.p_name', 'c.province_id')
			->where('c.id', $id)
			->first();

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
		$data = M_City::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'c_name' => 'required|regex:/^[\w\s.,\-()]+$/u|unique:tbl_cities,c_name,' . $data->id,
				'province_id' => 'required',
			], [
				'c_name.required' => 'Must Be Filled.',
				'c_name.unique' => 'Cannot Be The Same.',
				'c_name.regex' => 'Contains Invalid Characters.',
				'province_id.required' => 'Province Must Be Choose.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
				'c_name'       => $request->c_name,
				'province_id' => $request->province_id,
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

		$data = M_City::find($id);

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

		$results = M_City::where('c_name', 'LIKE', '%' . $term . '%')
			->select('id', 'c_name as text') // ✅ ubah key jadi 'text'
			->orderBy('c_name')
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}
}
