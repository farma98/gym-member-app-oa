<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Dashboard;
use App\Models\M_Attandence;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Crypt;
use Yajra\DataTables\Facades\DataTables;

class C_Dashboard extends Controller
{
	protected $M_Dashboard;
	protected $M_Attandence;

	public function __construct()
	{
		$this->M_Dashboard = new M_Dashboard();
		$this->M_Attandence = new M_Attandence();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index()
	{
		$data['mostChoosePlan'] = $this->M_Dashboard->getMostChoosePlan();
		$data['countSubscribe'] = $this->M_Dashboard->getCountSubscribe();
		$data['countUnsubscribe'] = $this->M_Dashboard->getCountUnsubscribe();
		$data['countGym'] = $this->M_Dashboard->getCountGym();
		$data['countCustomer'] = $this->M_Dashboard->getCountCustomer();
		$data['revenueThisMonth'] = $this->M_Dashboard->getRevenueThisMonth();
		$data['totalRevenue'] = $this->M_Dashboard->getTotalRevenue();
		$data['profitSummary'] = $this->M_Dashboard->getProfitSummary();
		$data['pendingCounts'] = $this->M_Dashboard->getPendingCounts();
		$data['title'] = "";

		return view('pages.home.dashboard.index', compact('data'));
	}

	public function chartByPlan()
	{
		$data = $this->M_Dashboard->getChartByPlan();

		return response()->json($data);
	}

	public function chartByOrder()
	{
		$data = $this->M_Dashboard->getChartByOrder();

		return response()->json($data);
	}

	public function listPayment()
	{
		$data = $this->M_Dashboard->getListPayment();

		return response()->json($data);
	}

	public function listDemography()
	{
		$data = $this->M_Dashboard->getListDemography();

		return response()->json($data);
	}

	public function listAttandence(Request $request)
	{
		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];
			$scopedGymIds = getUserScopedGymIds($request->user());
			$data = $this->M_Attandence->getAllData($scopedGymIds);

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pl_name', function ($row) {
					return $row->pl_name . ' (' . $row->pl_type . ')';
				})
				->addColumn('at_check_in', function ($row) {
					return Carbon::parse($row->at_check_in)->format('d M Y H:i');
				})
				->addColumn('at_check_out', function ($row) {
					return $row->at_check_out == null ? '-' : Carbon::parse($row->at_check_out)->format('d M Y H:i');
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

					if ($row->at_check_out == null) {
						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-edit" data-id="' . $encryptedId . '">
										<i class="fas fa-pencil-alt text-warning me-2"></i> Edit
									</a>
								</li>';

						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-checkout" data-id="' . $encryptedId . '">
										<i class="fas fa-check text-dark me-2"></i> Checkout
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
				->rawColumns(['action'])
				->make(true);
		}
	}
}
