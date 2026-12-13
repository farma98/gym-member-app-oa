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
	protected $user;
	protected $M_City;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_City = new M_City();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('md_city', 'a_read');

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
		checkAccess('md_city', 'a_create');

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			$data = M_City::create([
				'c_name' => $request->c_name,
				'province_id' => $request->province_id,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'City Data', "Add City:\n" . json_encode($data, JSON_PRETTY_PRINT));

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
	public function show(M_City $M_City)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit($idEncrypted)
	{
		checkAccess('md_city', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_City->getDetailDataById($id);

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
		checkAccess('md_city', 'a_update');

		$data = M_City::find($id);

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

			// ðŸ”¥ take data before updating
			$before = $data->toArray();

			$data->update([
				'c_name'       => $request->c_name,
				'province_id' => $request->province_id,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// ðŸ”¥ retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'City Data',
				"Update City ID: {$id}\n" .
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
		checkAccess('md_city', 'a_delete');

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

			// save old data before deleting it
			$oldData = $data->toArray();

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'City Data',
				"Delete City:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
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

	public function selectAll(Request $request)
	{
		return response()->json(['results' => $this->M_City->selectAll($request->term)]);
	}

	private function validationData(Request $request, $id = null)
	{
		$unique = $id ? ",$id" : '';

		return  Validator::make($request->all(), [
			'c_name' => "required|regex:/^[\w\s.,\-()]+$/u|unique:tbl_cities,c_name$unique",
			'province_id' => 'required',
		], [
			'c_name.required' => 'Name Must Be Filled.',
			'c_name.unique' => 'Name Cannot Be The Same.',
			'c_name.regex' => 'Name Contains Invalid Characters.',
			'province_id.required' => 'Province Must Be Choose.',
		]);
	}
}
