<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_Plan;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class C_Membership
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

		$data['title'] = 'Membership Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Membership', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = DB::table('tbl_memberships as m')
				->select('m.id', 'm.m_start_date', 'm.m_end_date', 'm.m_remaining_credit', 'm.m_remaining_duration', 'm_status', 'u.name', 'p.pl_name', 'p.pl_type', 'mp.mp_payment_date')
				->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
				->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
				->leftJoin('tbl_membership_payments as mp', 'm.id', '=', 'mp.membership_id')
				->orderBy('m.created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pl_name', function ($row) {
					return $row->pl_name . ' (' . $row->pl_type . ')';
				})
				->addColumn('m_start_date', function ($row) {
					return $row->m_start_date ? Carbon::parse($row->m_start_date)->translatedFormat('d F Y') : '-';
				})
				->addColumn('m_end_date', function ($row) {
					return $row->m_end_date ? Carbon::parse($row->m_end_date)->translatedFormat('d F Y') : '-';
				})
				->addColumn('m_remaining_credit', function ($row) {
					return $row->m_remaining_credit == 0 ? '-' : $row->m_remaining_credit . ' Point';
				})
				->addColumn('m_remaining_duration', function ($row) {
					return $row->m_remaining_duration == 0 ? '-' : $row->m_remaining_duration . ' Month';
				})
				->addColumn('m_status', function ($row) {
					switch ($row->m_status) {
						case 'pending':
							return '<span class="badge bg-label-warning">PENDING</span>';
							break;
						case 'completed':
							return '<span class="badge bg-label-success">COMPLETE</span>';
							break;
						case 'failed':
							return '<span class="badge bg-label-danger">FAILED</span>';
							break;

						default:
							return '<span class="badge bg-label-warning">PENDING</span>';
							break;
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

					if ($row->mp_payment_date == null) {
						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-edit" data-id="' . $encryptedId . '">
										<i class="fas fa-pencil-alt text-warning me-2"></i> Edit
									</a>
								</li>';
					}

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
				->rawColumns(['m_status', 'action'])
				->make(true);
		}

		return view('pages.home.membership.index', compact('user', 'data'));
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
		// ✅ Cek apakah data sudah ada by status pending
		$existsPending = M_Membership::where('user_id', $request->user_id)
			->where('m_status', 'pending')
			->exists();

		if ($existsPending) {
			return response()->json([
				'status' => false,
				'message' => 'This user is already assigned to membership status pending.'
			]);
		}

		// ✅ Cek apakah data sudah ada by status completed
		$existsCompleted = M_Membership::where('user_id', $request->user_id)
			->where('m_status', 'completed')
			->where('m_end_date', '>=', Carbon::now()->format('Y-m-d'))
			->exists();

		if ($existsCompleted) {
			return response()->json([
				'status' => false,
				'message' => 'This user is already assigned to membership status still active.'
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'user_id'	=> 'required',
				'plan_id'	=> 'required',
				'payment_method_id'	=> 'required',
			], [
				'user_id.required' => 'User Must Be Filled.',
				'plan_id.required' => 'Plan Must Be Filled.',
				'payment_method_id.required' => 'Payment Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$plan = M_Plan::find($request->plan_id);

			$data = M_Membership::create([
				'user_id' => $request->user_id,
				'plan_id' => $request->plan_id,
				'm_remaining_credit' => $plan->pl_type === 'credit' ? $plan->pl_credit_amount : 0,
				'm_remaining_duration' => $plan->pl_type === 'duration' ? $plan->pl_duration_month : 0,
				'm_status' => 'pending',
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			M_MembershipPayment::create([
				'membership_id' => $data->id,
				'payment_method_id' => $request->payment_method_id,
				'mp_amount' => $plan->pl_price,
				'mp_status' => 'pending',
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

		$data = DB::table('tbl_memberships as m')
			->select('m.id', 'm.user_id', 'mp.payment_method_id', 'm.m_start_date', 'm.m_end_date', 'm.m_remaining_credit', 'm_status', 'u.name', 'pl.pl_name', 'pl.pl_type', 'pl.pl_credit_amount', 'pl.pl_duration_month', 'pl.pl_valid_day', 'pl.pl_price', 'pm.pm_name', 'm.plan_id', 'u.photo', 'u.username', 'u.email', 'u.phone', 'p.p_name', 'c.c_name', 'u.gender', 'u.address', 'u.birth_date')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_provincies as p', 'u.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'u.city_id', '=', 'c.id')
			->leftJoin('tbl_plans as pl', 'm.plan_id', '=', 'pl.id')
			->leftJoin('tbl_membership_payments as mp', 'm.id', '=', 'mp.membership_id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->where('m.id', $id)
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

		$data = DB::table('tbl_memberships as m')
			->select('m.id', 'm.user_id', 'mp.payment_method_id', 'm.m_start_date', 'm.m_end_date', 'm.m_remaining_credit', 'm_status', 'u.name', 'p.pl_name', 'pm.pm_name', 'm.plan_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->leftJoin('tbl_membership_payments as mp', 'm.id', '=', 'mp.membership_id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->where('m.id', $id)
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
		$data = M_Membership::find($id);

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
				'plan_id'	=> 'required',
				'payment_method_id'	=> 'required',
			], [
				'user_id.required' => 'User Must Be Filled.',
				'plan_id.required' => 'Plan Must Be Filled.',
				'payment_method_id.required' => 'Payment Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$plan = M_Plan::find($request->plan_id);

			$data->update([
				'user_id' => $request->user_id,
				'plan_id' => $request->plan_id,
				'm_remaining_credit' => $plan->pl_type === 'credit' ? $plan->pl_credit_amount : 0,
				'm_status' => 'pending',
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			$payment = M_MembershipPayment::find($data->id);

			$payment->update([
				'membership_id' => $data->id,
				'payment_method_id' => $request->payment_method_id,
				'mp_amount' => $plan->pl_price,
				'mp_status' => 'pending',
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

		$data = M_Membership::find($id);
		$photos = DB::table('tbl_membership_payments')->where('membership_id', $id)->first();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			if ($photos->mp_proof_image && Storage::exists('public/' . $photos->mp_proof_image)) {
				Storage::delete('public/' . $data->mp_proof_image);
			}

			DB::table('tbl_membership_payments')->where('membership_id', $id)->delete();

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

		$results = DB::table('tbl_memberships')
			->leftJoin('tbl_users', 'tbl_memberships.user_id', '=', 'tbl_users.id')
			->leftJoin('tbl_plans', 'tbl_memberships.plan_id', '=', 'tbl_plans.id')
			->select('tbl_users.id', 'tbl_users.name as text', 'tbl_plans.pl_name', 'tbl_plans.pl_type as type')
			->where('name', 'LIKE', '%' . $term . '%')
			->where('m_status', 'completed')
			->orderBy('name')
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}
}
