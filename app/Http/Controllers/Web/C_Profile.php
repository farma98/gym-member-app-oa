<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Access;
use App\Models\M_Membership;
use App\Models\M_User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Yajra\DataTables\Facades\DataTables;

class C_Profile
{
	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_Membership = new M_Membership();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index()
	{
		checkAccess('profile', 'a_read');

		$user = $this->user;

		$data['title'] = 'History Membership Data';
		$data['data'] = M_User::with('role')->where('id', $user->id)->first();
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Profile', 'link' => ''],
			['name' => '', 'link' => '']
		];

		return view('pages.home.profile.index', compact('user', 'data'));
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
	public function show(M_Access $m_Access)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit(M_Access $m_Access)
	{
		//
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, M_Access $m_Access)
	{
		//
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(M_Access $m_Access)
	{
		//
	}

	public function historyMembership(Request $request)
	{
		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = $this->M_Membership->getDataByUserId($request->user()->id);
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('m_name', function ($row) {
					return $row->m_name . ' (' . $row->m_type . ')';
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
					return $row->m_remaining_duration == 0 ? '-' : $row->m_remaining_duration . ' Day';
				})
				->addColumn('m_status', function ($row) {
					switch ($row->m_status) {
						case 'pending':
							return '<span class="badge bg-label-warning">WAITING</span>';
							break;
						case 'completed':
							return '<span class="badge bg-label-success">ACTIVE</span>';
							break;
						case 'failed':
							return '<span class="badge bg-label-danger">NON-ACTIVE</span>';
							break;

						default:
							return '<span class="badge bg-label-warning">WAITING</span>';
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

					if ($row->m_status == 'completed' || $row->m_status == 'failed') {
						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-status" data-id="' . $encryptedId . '">
										<i class="fas fa-check text-dark me-2"></i> Status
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
	}
}
