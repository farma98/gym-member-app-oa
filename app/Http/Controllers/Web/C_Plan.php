<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Plan;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_Plan
{
	/**
	 * Display a listing of the resource.
	 */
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

		$data['title'] = 'Plan Data Package';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Package', 'link' => ''],
			['name' => 'Plan', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = M_Plan::orderBy('created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pl_credit_amount', function ($row) {
					if ($row->pl_type == 'credit') {
						return $row->pl_credit_amount . ' ' . 'Credit';
					} else {
						return '-';
					}
				})
				->addColumn('pl_duration_month', function ($row) {
					if ($row->pl_type == 'duration') {
						return $row->pl_duration_month . ' ' . 'Month';
					} else {
						return '-';
					}
				})
				->addColumn('pl_valid_day', function ($row) {
					if ($row->pl_type == 'credit') {
						return $row->pl_valid_day . ' ' . 'Day';
					} else {
						return '-';
					}
				})
				->addColumn('pl_type', function ($row) {
					if ($row->pl_type == 'credit') {
						return '<span class="badge bg-label-danger">CREDIT</span>';
					} else {
						return '<span class="badge bg-label-warning">DURATION</span>';
					}
				})
				->addColumn('pl_price', function ($row) {
					return formatRupiah($row->pl_price);
				})
				->addColumn('pl_is_active', function ($row) {
					if ($row->pl_is_active == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">NONACTIVE</span>';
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
				->rawColumns(['pl_credit_amount', 'pl_duration_month', 'pl_valid_day', 'pl_type', 'pl_is_active', 'action'])
				->make(true);
		}

		return view('pages.home.plan.index', compact('user', 'data'));
	}

	/**
	 * Store a newly created resource in storage.
	 */
	public function store(Request $request)
	{
		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'pl_name' => 'required|unique:tbl_plans,pl_name',
				'pl_type' => 'required',
				'pl_description' => 'required',
				'pl_price' => 'required',
				'pl_is_active' => 'required',
			], [
				'pl_name.required' => 'Must Be Filled.',
				'pl_name.unique' => 'Plan Name Cannot Be Same.',
				'pl_type.required' => 'Must Be Filled.',
				'pl_description.required' => 'Must Be Filled.',
				'pl_is_active.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			M_Plan::create([
				'pl_name' => $request->pl_name,
				'pl_type' => $request->pl_type,
				'pl_credit_amount' => $request->pl_type == 'credit' ? $request->pl_credit_amount : null,
				'pl_valid_day' => $request->pl_type == 'credit' ? $request->pl_valid_day : null,
				'pl_duration_month' => $request->pl_type == 'duration' ? $request->pl_duration_month : null,
				'pl_price' => $request->pl_price,
				'pl_description' => $request->pl_description,
				'pl_is_active' => $request->pl_is_active,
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
	public function show($idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = M_Plan::find($id);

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
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = M_Plan::find($id);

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
		$data = M_Plan::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'pl_name' => 'required|unique:tbl_plans,pl_name,' . $data->id,
				'pl_type' => 'required',
				'pl_description' => 'required',
				'pl_price' => 'required',
				'pl_is_active' => 'required',
			], [
				'pl_name.required' => 'Must Be Filled.',
				'pl_name.unique' => 'Plan Name Cannot Be Same.',
				'pl_type.required' => 'Must Be Filled.',
				'pl_description.required' => 'Must Be Filled.',
				'pl_is_active.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
				'pl_name' => $request->pl_name,
				'pl_type' => $request->pl_type,
				'pl_credit_amount' => $request->pl_type == 'credit' ? $request->pl_credit_amount : null,
				'pl_valid_day' => $request->pl_type == 'credit' ? $request->pl_valid_day : null,
				'pl_duration_month' => $request->pl_type == 'duration' ? $request->pl_duration_month : null,
				'pl_price' => $request->pl_price,
				'pl_description' => $request->pl_description,
				'pl_is_active' => $request->pl_is_active,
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

		$data = M_Plan::find($id);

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

		$results = M_Plan::where('pl_name', 'LIKE', '%' . $term . '%')
			->select('id', 'pl_name as text', 'pl_type as type') // ✅ ubah key jadi 'text'
			->orderBy('pl_name')
			->where('pl_is_active', 1)
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}
}
