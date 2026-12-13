<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_Setting;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Yajra\DataTables\DataTables;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;

class C_MembershipPayment
{
	protected $user;
	protected $M_MembershipPayment;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_MembershipPayment = new M_MembershipPayment();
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
						return $row->pm_name . '<a href="' . $photoUrl . '" target="_blank" title="Lihat Bukti Pembayaran">'
							. ' (Lihat)'
							. '</a>';
					} else {
						return '-';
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

		$data = M_MembershipPayment::find($id);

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

			// 🔥 take data before updating
			$before = $data->toArray();

			if ($request->hasFile('photo')) {
				$photoPath =  uploadSinglePhoto($request->photo, $data->mp_proof_image, 'uploads/payment', 'payment_' . time() . '.jpg');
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

			// 🔥 retrieve data after update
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
				'error' => $e->getMessage()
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

		$data = DB::table('tbl_membership_payments')->where('id', $id)->select('id', 'mp_status')->first();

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
	 * confirm the specified resource in storage.
	 */
	public function confirm(Request $request, $id)
	{
		checkAccess('gym_transaction', 'a_update');

		try {
			DB::beginTransaction();

			$request->validate([
				'mp_status' => 'required|in:pending,failed,completed',
			]);

			$membershipPayment = M_MembershipPayment::findOrFail($id);
			$membership = M_Membership::with('plan')->findOrFail($membershipPayment->membership_id);

			$membershipPayment->update([
				'mp_status'  => $request->mp_status,
				'updated_by' => $request->user()->id,
				'updated_at' => now(),
			]);

			$m_status = match ($request->mp_status) {
				'pending'   => 'pending',
				'failed'    => 'failed',
				'completed' => 'completed',
				default     => 'pending',
			};

			$startDate = null;
			$endDate   = null;

			if ($m_status === 'completed') {
				$startDate = now();
				if ($membership->m_type === 'duration') {
					$months = (int) ($membership->plan->pl_duration_month ?? 1);
					$endDate = $startDate->copy()->addMonths(max($months, 1));
				} else {
					$validDays = (int) ($membership->m_valid_day ?: ($membership->plan->pl_valid_day ?? 30));
					$endDate = $startDate->copy()->addDays(max($validDays, 1));
				}
			}

			$dataUpdate = [
				'm_status'     => $m_status,
				'm_start_date' => $startDate,
				'm_end_date'   => $endDate,
				'updated_by'   => $request->user()->id,
				'updated_at'   => now(),
			];

			if ($m_status === 'completed') {
				$token = $membership->m_token ?: Str::uuid()->toString();
				$membership->m_token = $token;

				// Set opsi QR Code
				$options = new QROptions([
					'version'     => 5,
					'eccLevel'    => QRCode::ECC_H,
					'scale'       => 6,
					'outputType'  => QRCode::OUTPUT_IMAGE_PNG,
					'imageBase64' => false,
				]);

				// Generate QR Code
				$qrcode = new QRCode($options);
				$imageData = $qrcode->render($token);

				// Simpan konsisten di public disk (storage/app/public/uploads/qrcode)
				Storage::disk('public')->makeDirectory('uploads/qrcode');
				$filename = 'member_' . $membership->id . '_' . Str::random(8) . '.png';
				$relativePath = 'uploads/qrcode/' . $filename;
				Storage::disk('public')->put($relativePath, $imageData);

				// Hapus QR lama jika ada
				if ($membership->m_qrcode_path && $membership->m_qrcode_path !== $relativePath) {
					deleteSinglePhoto($membership->m_qrcode_path);
				}

				$base64 = 'data:image/png;base64,' . base64_encode($imageData);

				$dataUpdate['m_qrcode_path']   = $relativePath;
				$dataUpdate['m_qrcode_base64'] = $base64;
				$dataUpdate['m_token']         = $token;
			}

			if (in_array($m_status, ['failed', 'pending'])) {
				$dataUpdate['m_start_date'] = null;
				$dataUpdate['m_end_date']   = null;
			}

			$previousStatus = $membership->m_status;
			$membership->update($dataUpdate);

			if ($m_status === 'completed') {
				recordProfitTransactionsForPayment($membershipPayment, $membership, (int) $request->user()->id);
				if ($previousStatus !== 'completed') {
					sendUserNotification(
						(int) $membership->user_id,
						'Pembayaran Dikonfirmasi',
						"Membership {$membership->m_name} Anda telah aktif hingga " . ($endDate ? $endDate->format('d M Y') : '-') . '. QR Code siap digunakan.',
						'payment',
						(int) $request->user()->id
					);
				}
			} elseif ($m_status === 'failed' && $previousStatus !== 'failed') {
				sendUserNotification(
					(int) $membership->user_id,
					'Pembayaran Ditolak',
					"Pembayaran untuk paket {$membership->m_name} berstatus gagal. Silakan periksa bukti pembayaran atau hubungi admin.",
					'payment',
					(int) $request->user()->id
				);
			}

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Membership Payment Confirm',
				"Confirm Payment ID: {$membershipPayment->id} -> {$m_status}"
			);

			DB::commit();
			return response()->json([
				'status'  => true,
				'message' => 'Membership status updated successfully.',
				'data'    => $membership->fresh(),
			]);
		} catch (\Throwable $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => "Failed to update data",
				'error' => $e->getMessage()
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
