<?php

namespace App\Http\Controllers\Web;

use App\Models\M_AuditLog;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class C_AuditLog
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

		$data['title'] = 'Audit Log Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Audit Log', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = DB::table('tbl_audit_logs as al')
				->select(
					'al.id as log_id',
					'al.al_action',
					'al.al_description',
					'al.al_data',
					'al.created_at as al_date',
					'u.name as user_name'
				)
				->leftJoin('tbl_users as u', 'al.user_id', '=', 'u.id')
				->orderBy('al.id', 'desc')
				->get();

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('al_action', function ($row) {
					switch ($row->al_action) {
						case 'Add':
							return '<span class="badge bg-label-success">' . $row->al_action . '</span>';
							break;
						case 'Update':
							return '<span class="badge bg-label-warning">' . $row->al_action . '</span>';
							break;
						case 'Delete':
							return '<span class="badge bg-label-danger">' . $row->al_action . '</span>';
							break;
						default:
							return '<span class="badge bg-label-success">' . $row->al_action . '</span>';
							break;
					}
				})
				->addColumn('al_date', function ($row) {
					return date('d M Y', strtotime($row->al_date));
				})
				->addColumn('action', function ($row) {
					$actionBtnEdit = '<a href="javascript:void(0)" class="btn-detail btn btn-label-dark btn-sm p-2 mx-1" data-id="' . Crypt::encrypt($row->log_id)  . '"><i class="fas fa-eye"></i></a>';

					return $actionBtnEdit;
				})
				->rawColumns(['al_action', 'action'])
				->make(true);
		}

		return view('pages.home.audit_log.index', compact('user', 'data'));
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

		$data = DB::table('tbl_audit_logs as al')
			->select('al.id', 'al.al_description', 'al.al_data', 'u.name')
			->leftJoin('tbl_users as u', 'al.user_id', '=', 'u.id')
			->where('al.id', $id)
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
	public function edit(M_AuditLog $m_AuditLog)
	{
		//
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, M_AuditLog $m_AuditLog)
	{
		//
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(M_AuditLog $m_AuditLog)
	{
		//
	}
}
