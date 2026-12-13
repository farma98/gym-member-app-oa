<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmPaymentRequest;
use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_Setting;
use App\Services\ImageUploadService;
use App\Services\PaymentConfirmationService;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class C_MembershipPayment extends Controller
{
	protected $user;
	protected M_MembershipPayment $M_MembershipPayment;
	protected PaymentConfirmationService $paymentConfirmation;
	protected ImageUploadService $imageUpload;

	public function __construct(
		Request $request,
		M_MembershipPayment $membershipPaymentModel,
		PaymentConfirmationService $paymentConfirmation,
		ImageUploadService $imageUpload
	) {
		$this->user = $request->user();
		$this->M_MembershipPayment = $membershipPaymentModel;
		$this->paymentConfirmation = $paymentConfirmation;
		$this->imageUpload = $imageUpload;
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('gym_transaction', 'a_read');

		$user = $this->user;

		$data['title'] = 'Membership Payment Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Membership Payment', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$scopedGymIds = getUserScopedGymIds($request->user());
			$data = $this->M_MembershipPayment->getAllData($scopedGymIds);
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('mp_name', function ($row) {
					return $row->mp_name . ' (' . $row->m_type . ')';
				})
				->addColumn('m_qrcode_path', function ($row) {
					if ($row->m_qrcode_path && Storage::disk('public')->exists($row->m_qrcode_path)) {
						$photoUrl = asset('storage/' . $row->m_qrcode_path);
						return '<img src="' . $photoUrl . '" alt="Lihat QR Code" width="45" height="45" class="rounded-circle border" />';
					} elseif ($row->m_qrcode_path && file_exists(public_path($row->m_qrcode_path))) {
						$photoUrl = asset($row->m_qrcode_path);
						return '<img src="' . $photoUrl . '" alt="Lihat QR Code" width="45" height="45" class="rounded-circle border" />';
					} else {
						return '-';
					}
				})
				->addColumn('pm_name', function ($row) {
					if ($row->mp_proof_image && Storage::disk('public')->exists($row->mp_proof_image)) {
						$photoUrl = asset('storage/' . $row->mp_proof_image);
						return e($row->pm_name) . '<a href="' . e($photoUrl) . '" target="_blank" rel="noopener" title="Lihat Bukti Pembayaran">'
							. ' (Lihat)'
							. '</a>';
					} else {
						return e($row->pm_name ?: '-');
					}
				})
				->addColumn('mp_payment_date', function ($row) {
					return $row->mp_payment_date ? Carbon::parse($row->mp_payment_date)->translatedFormat('d F Y') : '-';
				})
				->addColumn('mp_amount', function ($row) {
					return formatRupiah($row->mp_amount);
				})
				->addColumn('mp_status', function ($row) {
					switch ($row->mp_status) {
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

					if ($row->mp_status === 'completed') {
						$invoiceUrl = route('membership_payment.invoice', $encryptedId);
						$dropdown .= '<li>
									<a href="' . $invoiceUrl . '" target="_blank" class="dropdown-item text-primary">
										<i class="fas fa-file-invoice me-2"></i> Cetak Invoice
									</a>
								</li>';
					}

					if (in_array($row->mp_status, ['pending', 'failed'])) {
						$dropdown .= '<li>
									<a href="javascript:void(0)" class="dropdown-item btn-payment" data-id="' . $encryptedId . '">
										<i class="fas fa-upload text-warning me-2"></i> Payment
									</a>
								</li>';

						if ($row->mp_payment_date) {
							$dropdown .= '<li><hr class="dropdown-divider"></li>
								<li>
									<a href="javascript:void(0)" class="dropdown-item text-danger btn-status" data-id="' . $encryptedId . '">
										<i class="fas fa-toggle-on me-2"></i> Status
									</a>
								</li>';
						}
					}

					$dropdown .= '</ul>
						</div>
					';
					return $dropdown;
				})
				->rawColumns(['m_name', 'm_qrcode_path', 'pm_name', 'mp_status', 'action'])
				->make(true);
		}

		return view('pages.home.membership_payment.index', compact('user', 'data'));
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
		checkAccess('gym_transaction', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_MembershipPayment->getDetailDataByid($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		if (!isPlanAllowedForUser((int) ($data->plan_id ?? 0), $this->user)) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk transaksi cabang gym ini.'
			], 403);
		}

		return response()->json([
			'status' => true,
			'message' => 'Data retrieved successfully.',
			'data' => $data,
			'id' => $idEncrypted
		]);
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit($idEncrypted)
	{
		checkAccess('gym_transaction', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = $this->M_MembershipPayment->getDetailDataByid($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		if (!isPlanAllowedForUser((int) ($data->plan_id ?? 0), $this->user)) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk transaksi cabang gym ini.'
			], 403);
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
		checkAccess('gym_transaction', 'a_update');

		$data = M_MembershipPayment::with('membership')->find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		if (!isPlanAllowedForUser((int) ($data->membership->plan_id ?? 0), $request->user())) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk transaksi cabang gym ini.',
			], 403);
		}

		$validator = $this->validationData($request, $id);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			// ðŸ”¥ take data before updating
			$before = $data->toArray();

			if ($request->hasFile('photo')) {
				$photoPath = $this->imageUpload->uploadSingle($request->photo, $data->mp_proof_image, 'uploads/payment', 'payment_' . time() . '.jpg');
			}

			$updateData = [
				'mp_payment_date' => $request->mp_payment_date,
				'mp_note' => $request->mp_note,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			];

			if ($request->hasFile('photo')) {
				$updateData['mp_proof_image'] = $photoPath;
			}

			$data->update($updateData);

			// ðŸ”¥ retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Membership Payment Data',
				"Update Membership Payment ID: {$id}\n" .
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
	public function destroy(M_MembershipPayment $m_MembershipPayment)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function status($idEncrypted)
	{
		checkAccess('gym_transaction', 'a_update');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = DB::table('tbl_membership_payments as mp')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->where('mp.id', $id)
			->select('mp.id', 'mp.mp_status', 'm.plan_id')
			->first();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		if (!isPlanAllowedForUser((int) ($data->plan_id ?? 0), $this->user)) {
			return response()->json([
				'status' => false,
				'message' => 'Akses ditolak untuk transaksi cabang gym ini.'
			], 403);
		}

		return response()->json([
			'status' => true,
			'message' => 'Data retrieved successfully.',
			'data' => $data,
			'id' => $idEncrypted
		]);
	}

	/**
	 * confirm the specified resource in storage.
	 */
	public function confirm(ConfirmPaymentRequest $request, $id)
	{
		checkAccess('gym_transaction', 'a_update');

		try {
			$membershipPayment = M_MembershipPayment::findOrFail($id);
			$membership = M_Membership::with('plan')->findOrFail($membershipPayment->membership_id);

			if (!isPlanAllowedForUser((int) ($membership->plan_id ?? 0), $request->user())) {
				return response()->json([
					'status'  => false,
					'message' => 'Akses ditolak untuk mengonfirmasi transaksi cabang gym ini.',
				], 403);
			}

			$result = $this->paymentConfirmation->confirm(
				$membershipPayment,
				$membership,
				$request->validated('mp_status'),
				(int) $request->user()->id,
				true
			);

			return response()->json([
				'status'  => true,
				'message' => 'Membership status updated successfully.',
				'data'    => $result['membership'],
			]);
		} catch (\Throwable $e) {
			return response()->json([
				'status' => false,
				'message' => "Failed to update data",
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	public function invoice(Request $request, $idEncrypted)
	{
		checkAccess('gym_transaction', 'a_read');

		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			abort(404, 'ID invoice tidak valid.');
		}

		$invoice = DB::table('tbl_membership_payments as mp')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as pl', 'm.plan_id', '=', 'pl.id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->select(
				'mp.*',
				'm.plan_id',
				'm.m_name',
				'm.m_type',
				'm.m_start_date',
				'm.m_end_date',
				'm.m_remaining_credit',
				'm.m_remaining_duration',
				'm.m_qrcode_path',
				'm.m_token',
				'u.name as member_name',
				'u.email as member_email',
				'u.phone as member_phone',
				'u.address as member_address',
				'pl.pl_name',
				'pl.pl_type',
				'pl.pl_price',
				'pl.pl_duration_month',
				'pm.pm_name'
			)
			->where('mp.id', $id)
			->first();

		if (!$invoice) {
			abort(404, 'Data pembayaran tidak ditemukan.');
		}

		if ($invoice->mp_status !== 'completed') {
			abort(422, 'Invoice resmi hanya tersedia untuk pembayaran yang sudah selesai (COMPLETED).');
		}

		// Validasi scoping gym untuk Mitra / Staff
		$scopedGymIds = getUserScopedGymIds($request->user());
		if ($scopedGymIds !== null) {
			$hasAccess = !empty($scopedGymIds) && DB::table('tbl_plan_gyms')
				->where('plan_id', $invoice->plan_id)
				->whereIn('gym_id', $scopedGymIds)
				->exists();

			if (!$hasAccess) {
				abort(403, 'Anda tidak memiliki akses untuk melihat invoice transaksi ini.');
			}
		}

		$eligibleGyms = DB::table('tbl_plan_gyms as pg')
			->join('tbl_gyms as g', 'pg.gym_id', '=', 'g.id')
			->where('pg.plan_id', $invoice->plan_id)
			->where('pg.pg_is_active', 1)
			->pluck('g.g_name')
			->all();

		$setting = M_Setting::where('id', 1)->first();
		$paidDate = $invoice->mp_payment_date ?: $invoice->updated_at ?: $invoice->created_at;
		$invoiceNumber = $invoice->mp_transaction_reference
			?: ('INV-GMA-' . Carbon::parse($paidDate)->format('Ym') . '-' . str_pad((string) $invoice->id, 5, '0', STR_PAD_LEFT));

		$qrUrl = (!empty($invoice->m_qrcode_path) && Storage::disk('public')->exists($invoice->m_qrcode_path))
			? asset('storage/' . $invoice->m_qrcode_path)
			: null;

		$logoUrl = (!empty($setting?->st_logo) && Storage::disk('public')->exists($setting->st_logo))
			? asset('storage/' . $setting->st_logo)
			: null;

		return view('pages.home.membership_payment.invoice', compact(
			'invoice',
			'invoiceNumber',
			'eligibleGyms',
			'setting',
			'paidDate',
			'qrUrl',
			'logoUrl'
		));
	}

	public function verify($token)
	{
		$membership = M_Membership::where('m_token', $token)->firstOrFail();

		return response()->json([
			'status' => true,
			'message' => 'QR Code valid.',
			'member' => $membership,
		]);
	}

	private function validationData(Request $request)
	{
		return Validator::make($request->all(), [
			'mp_payment_date' => 'required',
			'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
		], [
			'mp_payment_date.required' => 'Must Be Filled.',
		]);
	}
}
