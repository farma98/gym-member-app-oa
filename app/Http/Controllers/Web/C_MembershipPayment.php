<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Yajra\DataTables\DataTables;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class C_MembershipPayment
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

			$data = DB::table('tbl_membership_payments as mp')
				->select('mp.id', 'mp.mp_payment_date', 'mp.mp_amount', 'mp.mp_status', 'u.name', 'p.pl_name', 'p.pl_type', 'pm.pm_name', 'mp.mp_proof_image', 'm.m_qrcode_path')
				->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
				->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
				->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
				->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
				->orderBy('mp.created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pl_name', function ($row) {
					return $row->pl_name . ' (' . $row->pl_type . ')';
				})
				->addColumn('m_qrcode_path', function ($row) {
					if ($row->m_qrcode_path && file_exists(public_path($row->m_qrcode_path))) {
						$photoUrl = asset($row->m_qrcode_path);
						return '<a href="' . $photoUrl . '" target="_blank" title="Lihat QR Code"><img src="' . $photoUrl . '" alt="Qrcode Photo" width="45" height="45" class="rounded-circle border" /></a>';
					} else {
						return '-';
					}
				})
				->addColumn('pm_name', function ($row) {
					if ($row->mp_proof_image && file_exists(public_path($row->mp_proof_image))) {
						$photoUrl = asset($row->mp_proof_image);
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
				->rawColumns(['pl_name', 'm_qrcode_path', 'pm_name', 'mp_status', 'action'])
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
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = DB::table('tbl_membership_payments as mp')
			->select('mp.id', 'mp.mp_payment_date', 'mp.mp_amount', 'mp.mp_status', 'u.name', 'p.pl_name', 'p.pl_type', 'pm.pm_name')
			->leftJoin('tbl_memberships as m', 'mp.membership_id', '=', 'm.id')
			->leftJoin('tbl_payment_methods as pm', 'mp.payment_method_id', '=', 'pm.id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->where('mp.id', $id)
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
		$data = M_MembershipPayment::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'mp_payment_date' => 'required',
				'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // ✅ validasi foto
			], [
				'mp_payment_date.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			// 🖼️ Handle Foto Baru
			$photoPath = $data->photo; // default tetap pakai foto lama
			if ($request->hasFile('photo')) {

				// Hapus foto lama jika ada
				if ($data->photo && file_exists(public_path($data->photo))) {
					@unlink(public_path($data->photo));
				}

				$file = $request->file('photo');
				$filename = 'payment_' . time() . '.jpg';
				$path = public_path('uploads/payment/' . $filename);

				if (!file_exists(public_path('uploads/payment'))) {
					mkdir(public_path('uploads/payment'), 0755, true);
				}

				// Inisialisasi ImageManager (gunakan GD driver)
				$manager = new ImageManager(
					driver: new Driver()
				);

				// Kompres dan resize gambar
				$image = $manager->read($file->getRealPath())
					->resize(800, null, function ($constraint) {
						$constraint->aspectRatio();
					})
					->toJpeg(75)
					->save($path);

				$photoPath = 'uploads/payment/' . $filename;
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
		try {
			DB::beginTransaction();

			$request->validate([
				'mp_status' => 'required|in:pending,failed,completed',
			]);

			$membership = M_Membership::findOrFail($id);
			$membershipPayment = M_MembershipPayment::where('membership_id', $id)->first();

			$membershipPayment->update([
				'mp_status'  => $request->mp_status,
				'updated_by' => $request->user()->id,
				'updated_at' => now(),
			]);

			$m_status = match ($request->mp_status) {
				'pending' => 'pending',
				'failed' => 'failed',
				'completed' => 'completed',
				default => 'pending',
			};

			$startDate = $m_status === 'completed' ? now() : null;
			$endDate   = $m_status === 'completed' ? now()->addMonth() : null;

			$dataUpdate = [
				'm_status'      => $m_status,
				'm_start_date'  => $startDate,
				'm_end_date'    => $endDate,
				'updated_by'    => $request->user()->id,
				'updated_at'    => now(),
			];

			if ($m_status === 'completed') {
				$token = $membership->m_token ?: Str::uuid()->toString();
				$membership->m_token = $token;

				$qrFolder = public_path('uploads/qrcode');
				if (!file_exists($qrFolder)) {
					mkdir($qrFolder, 0755, true);
				}

				$filename = 'member_' . $membership->id . '_' . Str::random(8) . '.png';
				$fullPath = $qrFolder . '/' . $filename;
				$relativePath = 'uploads/qrcode/' . $filename;

				// ✅ Set opsi QR dengan benar
				$options = new QROptions([
					'version'      => 5,
					'eccLevel'     => QRCode::ECC_H,
					'scale'        => 6,
					'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
					'imageBase64'  => false, // penting agar hasilnya binary, bukan base64 string
				]);

				// ✅ Generate QR code berisi token (contoh: UUID)
				$qrcode = new QRCode($options);
				$imageData = $qrcode->render($token);

				// ✅ Simpan ke file (binary)
				file_put_contents($fullPath, $imageData);

				// ✅ Simpan versi base64 untuk preview di web
				$base64 = 'data:image/png;base64,' . base64_encode($imageData);

				$dataUpdate['m_qrcode_path']   = $relativePath;
				$dataUpdate['m_qrcode_base64'] = $base64;
				$dataUpdate['m_token']         = $token;
			}

			if (in_array($m_status, ['failed', 'pending'])) {
				$dataUpdate['m_start_date'] = null;
				$dataUpdate['m_end_date']   = null;
			}

			$membership->update($dataUpdate);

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

	public function verify($token)
	{
		$membership = M_Membership::where('m_token', $token)->firstOrFail();

		return response()->json([
			'status' => true,
			'message' => 'QR Code valid.',
			'member' => $membership,
		]);
	}
}
