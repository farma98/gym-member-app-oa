<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Province;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_Province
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

		$data['title'] = 'Province Data Location';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Location', 'link' => ''],
			['name' => 'Province', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = M_Province::orderBy('created_at', 'desc')->get();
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

		return view('pages.home.province.index', compact('user', 'data'));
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
				'p_name' => 'required|unique:tbl_provincies,p_name|regex:/^[\w\s.,\-()]+$/u',
			], [
				'p_name.required' => 'Name Must Be Filled.',
				'p_name.unique' => 'Name Cannot Be The Same.',
				'p_name.regex' => 'Name Contains Invalid Characters.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			M_Province::create([
				'p_name' => $request->p_name,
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
	public function show(M_Province $m_Province)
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

		$data = M_Province::find($id);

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
		$data = M_Province::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'p_name' => 'required|regex:/^[\w\s.,\-()]+$/u|unique:tbl_provincies,p_name,' . $data->id,
			], [
				'p_name.required' => 'Must Be Filled.',
				'p_name.unique' => 'Cannot Be The Same.',
				'p_name.regex' => 'Contains Invalid Characters.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
				'p_name'       => $request->name,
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

		$data = M_Province::find($id);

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

		$results = M_Province::where('p_name', 'LIKE', '%' . $term . '%')
			->select('id', 'p_name as text') // ✅ ubah key jadi 'text'
			->orderBy('p_name')
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}

	public function selectByProvinceById($province_id)
	{
		$data = DB::table('tbl_cities')
			->where('tbl_cities.province_id', $province_id)
			->select('tbl_cities.id', 'tbl_cities.c_name')
			->get();

		return response()->json([
			'results' => $data->map(function ($city) {
				return [
					'id'   => $city->id,
					'text' => $city->c_name,
				];
			})
		]);
	}
}
