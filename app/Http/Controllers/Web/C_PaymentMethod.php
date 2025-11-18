<?php

namespace App\Http\Controllers\Web;

use App\Models\M_PaymentMethod;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_PaymentMethod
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

		$data['title'] = 'Payment Method Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Payment Method', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = M_PaymentMethod::orderBy('created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pm_type', function ($row) {
					if ($row->pm_type == 'manual') {
						return '<span class="badge bg-label-danger">MANUAL</span>';
					} else {
						return '<span class="badge bg-label-success">OTOMATIS</span>';
					}
				})
				->addColumn('pm_is_active', function ($row) {
					if ($row->pm_is_active == '1') {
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
				->rawColumns(['pm_type', 'pm_is_active', 'action'])
				->make(true);
		}

		return view('pages.home.payment_method.index', compact('user', 'data'));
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
				'pm_name' => 'required|unique:tbl_payment_methods,pm_name',
				'pm_type' => 'required',
				'pm_description' => 'required',
				'pm_is_active'	=> 'required',
			], [
				'pm_name.required' => 'Must Be Filled.',
				'pm_name.unique' => 'Name Cannot Be Same.',
				'pm_type.required' => 'Must Be Filled.',
				'pm_description.required' => 'Must Be Filled.',
				'pm_is_active.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data = M_PaymentMethod::create([
				'pm_name' => $request->pm_name,
				'pm_type' => $request->pm_type,
				'pm_description' => $request->pm_description,
				'pm_is_active' => $request->pm_is_active,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Payment Method Data', "Add Payment Method:\n" . json_encode($data, JSON_PRETTY_PRINT));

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
	public function show(M_PaymentMethod $M_PaymentMethod)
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

		$data = M_PaymentMethod::find($id);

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
		$data = M_PaymentMethod::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'pm_name' => 'required|unique:tbl_payment_methods,pm_name,' . $data->id,
				'pm_type' => 'required',
				'pm_description' => 'required',
				'pm_is_active' => 'required',
			], [
				'pm_name.required' => 'Must Be Filled.',
				'pm_name.unique' => 'Name Cannot Be Same.',
				'pm_type.required' => 'Must Be Filled.',
				'pm_description.required' => 'Must Be Filled.',
				'pm_is_active.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			// 🔥 ambil data sebelum update
			$before = $data->toArray();

			$data->update([
				'pm_name' => $request->pm_name,
				'pm_description' => $request->pm_description,
				'pm_is_active' => $request->pm_is_active,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// 🔥 ambil data setelah update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Payment Method Data',
				"Update Payment Method ID: {$id}\n" .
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

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(Request $request, $id)
	{
		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_PaymentMethod::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			// simpan data lama sebelum dihapus
			$oldData = $data->toArray();

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'Payment Method Data',
				"Delete Payment Method:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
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

	public function select(Request $request)
	{
		$term = $request->input('term', $request->input('name', ''));

		$results = M_PaymentMethod::where('pm_name', 'LIKE', '%' . $term . '%')
			->select('id', 'pm_name as text') // ✅ ubah key jadi 'text'
			->orderBy('pm_name')
			->where('pm_is_active', 1)
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}
}
