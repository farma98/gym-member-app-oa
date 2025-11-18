<?php

namespace App\Http\Controllers\Web;

use App\Models\M_ProfitSharing;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_ProfitSharing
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

		$data['title'] = 'Profit Data Package';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Package', 'link' => ''],
			['name' => 'Profit', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];
			$data = DB::table('tbl_profit_sharings as ps')
				->leftJoin('tbl_plan_gyms as pg', 'ps.plan_gym_id', '=', 'pg.id')
				->leftJoin('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
				->leftJoin('tbl_plans as p', 'pg.plan_id', '=', 'p.id')
				->select('ps.*', 'g.g_name', 'p.pl_name', 'pg.pg_is_active')
				->orderBy('pg.created_at', 'desc')
				->get();

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('ps_app_flat_fee', function ($row) {
					return formatRupiah($row->ps_app_flat_fee);
				})
				->addColumn('ps_gym_flat_fee', function ($row) {
					return formatRupiah($row->ps_gym_flat_fee);
				})
				->addColumn('ps_daily_limit', function ($row) {
					return $row->ps_daily_limit . ' x';
				})
				->addColumn('ps_weekly_limit', function ($row) {
					return $row->ps_weekly_limit . ' x';
				})
				->addColumn('pg_is_active', function ($row) {
					if ($row->pg_is_active == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">INACTIVE</span>';
					}
				})
				->addColumn('action', function ($row) {
					$actionBtnEdit = '<a href="javascript:void(0)" class="btn-edit btn btn-label-warning btn-sm p-2 mx-1" data-id="' . Crypt::encrypt($row->plan_gym_id) . '"><i class="fas fa-pencil-alt"></i></a>';

					return $actionBtnEdit;
				})
				->rawColumns(['ps_app_flat_fee', 'ps_gym_flat_fee', 'pg_is_active', 'action'])
				->make(true);
		}

		return view('pages.home.profit_gym.index', compact('user', 'data'));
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
		//
	}

	/**
	 * Display the specified resource.
	 */
	public function show(M_ProfitSharing $m_ProfitSharing)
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

		$data = DB::table('tbl_profit_sharings as ps')
			->leftJoin('tbl_plan_gyms as pg', 'ps.plan_gym_id', '=', 'pg.id')
			->leftJoin('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->leftJoin('tbl_plans as pl', 'pg.plan_id', '=', 'pl.id')
			->select('ps.*', 'g.g_name', 'pl.pl_name')
			->where('ps.plan_gym_id', $id)->first();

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
		$data = M_ProfitSharing::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'ps_app_percentage' => 'required',
				'ps_app_flat_fee' => 'required|numeric',
				'ps_gym_percentage' => 'required',
				'ps_gym_flat_fee' => 'required|numeric',
				'ps_daily_limit' => 'required|numeric|gt:0',
				'ps_weekly_limit' => 'required|numeric|gt:0',
			], [
				'ps_app_percentage.required' => 'Must Be Filled.',
				'ps_app_flat_fee.required' => 'Must Be Filled.',
				'ps_gym_percentage.required' => 'Must Be Filled.',
				'ps_gym_flat_fee.required' => 'Must Be Filled.',
				'ps_daily_limit.required' => 'Must Be Filled.',
				'ps_weekly_limit.required' => 'Must Be Filled.',
				'ps_daily_limit.gt' => 'Value cannot be 0.',
				'ps_weekly_limit.gt' => 'Value cannot be 0.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
				'ps_app_percentage'       => $request->ps_app_percentage,
				'ps_app_flat_fee'       => $request->ps_app_flat_fee,
				'ps_gym_percentage'       => $request->ps_gym_percentage,
				'ps_gym_flat_fee'       => $request->ps_gym_flat_fee,
				'ps_daily_limit'       => $request->ps_daily_limit,
				'ps_weekly_limit'       => $request->ps_weekly_limit,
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
	public function destroy(M_ProfitSharing $m_ProfitSharing)
	{
		//
	}
}
