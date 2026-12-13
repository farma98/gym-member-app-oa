<?php

namespace App\Http\Controllers\Web;

use App\Models\M_PlanGym;
use App\Models\M_ProfitGym;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_PlanGym
{
	protected $user;
	protected $M_PlanGym;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_PlanGym = new M_PlanGym();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('md_package_gym', 'a_read');

		$user = $this->user;

		$data['title'] = 'Gym Data Package';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Package', 'link' => ''],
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
			$data = $this->M_PlanGym->getAllData();

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pg_is_active', function ($row) {
					if ($row->pg_is_active == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">INACTIVE</span>';
					}
				})
				->addColumn('pl_type', function ($row) {
					if ($row->pl_type == 'credit') {
						return '<span class="badge bg-label-danger">CREDIT</span>';
					} else {
						return '<span class="badge bg-label-warning">DURATION</span>';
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
				->rawColumns(['pl_type', 'pg_is_active', 'action'])
				->make(true);
		}

		return view('pages.home.plan_gym.index', compact('user', 'data'));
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
		checkAccess('md_package_gym', 'a_create');

		$check = M_PlanGym::where('plan_id', $request->plan_id)->where('gym_id', $request->gym_id)->first();

		if ($check) {
			return response()->json([
				'status' => false,
				'message' => 'Data already exists.'
			]);
		}

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			$data = M_PlanGym::create([
				'plan_id' => $request->plan_id,
				'gym_id' => $request->gym_id,
				'pg_is_active' => $request->pg_is_active,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Plan Gym Data', "Add Plan Gym:\n" . json_encode($data, JSON_PRETTY_PRINT));

			$data = M_ProfitGym::create([
				'plan_gym_id' => $data->id,
				'ps_app_percentage' => $request->ps_app_percentage ?? 0,
				'ps_app_flat_fee' => $request->ps_app_flat_fee ?? 0,
				'ps_gym_percentage' => $request->ps_gym_percentage ?? 0,
				'ps_gym_flat_fee' => $request->ps_gym_flat_fee ?? 0,
				'ps_is_active' => 1,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Profit Gym Data', "Add Profit Gym:\n" . json_encode($data, JSON_PRETTY_PRINT));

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
		checkAccess('md_package_gym', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_PlanGym->getDetailDataById($id);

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
		checkAccess('md_package_gym', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_PlanGym->getDetailDataById($id);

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
		checkAccess('md_package_gym', 'a_update');

		$data = M_PlanGym::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		$exists = M_PlanGym::where('plan_id', $request->plan_id)
			->where('gym_id', $request->gym_id)
			->where('id', '!=', $id)
			->exists();

		if ($exists) {
			return response()->json([
				'status' => false,
				'message' => 'Data already exists.'
			]);
		}

		try {
			DB::beginTransaction();

			// ðŸ”¥ take data before updating
			$before = $data->toArray();

			$data->update([
				'plan_id' => $request->plan_id,
				'gym_id' => $request->gym_id,
				'pg_is_active' => $request->pg_is_active,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// ðŸ”¥ retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Plan Gym Data',
				"Update Plan Gym ID: {$id}\n" .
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
		checkAccess('md_package_gym', 'a_delete');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_PlanGym::find($id);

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
				'Plan Gym Data',
				"Delete Plan Gym:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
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
		return Validator::make($request->all(), [
			'plan_id'	=> 'required',
			'gym_id'	=> 'required',
			'pg_is_active'	=> 'required',
		], [
			'plan_id.required' => 'Plan Must Be Filled.',
			'gym_id.required' => 'Gym Must Be Filled.',
			'pg_is_active.required' => 'Status Must Be Filled.',
		]);
	}
}
