<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Membership;
use App\Models\M_User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class C_Profile
{
	protected $user;
	protected $M_Membership;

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
	 * Update profil milik user yang sedang login (nama, username, email, phone, address, foto).
	 */
	public function updateProfile(Request $request)
	{
		checkAccess('profile', 'a_read');

		$authUser = $request->user();
		$userModel = M_User::with('role')->find($authUser->id);

		if (!$userModel) {
			return response()->json([
				'status'  => false,
				'message' => 'Data pengguna tidak ditemukan.',
			], 404);
		}

		$validator = Validator::make($request->all(), [
			'name'     => 'required|string|max:100',
			'username' => ['required', 'string', 'max:50', Rule::unique('tbl_users', 'username')->ignore($userModel->id)],
			'email'    => ['required', 'email', 'max:100', Rule::unique('tbl_users', 'email')->ignore($userModel->id)],
			'phone'    => 'nullable|string|max:20',
			'address'  => 'nullable|string|max:255',
			'photo'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
		], [
			'name.required'     => 'Nama lengkap wajib diisi.',
			'username.required' => 'Username wajib diisi.',
			'username.unique'   => 'Username sudah digunakan pengguna lain.',
			'email.required'    => 'Email wajib diisi.',
			'email.email'       => 'Format email tidak valid.',
			'email.unique'      => 'Email sudah digunakan pengguna lain.',
			'photo.image'       => 'File foto harus berupa gambar.',
			'photo.max'         => 'Ukuran foto maksimal 2MB.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status'  => false,
				'message' => 'Validasi gagal. Mohon periksa kembali input Anda.',
				'errors'  => $validator->errors(),
			], 422);
		}

		try {
			DB::beginTransaction();

			$before = [
				'name'     => $userModel->name,
				'username' => $userModel->username,
				'email'    => $userModel->email,
				'phone'    => $userModel->phone,
				'address'  => $userModel->address,
				'photo'    => $userModel->photo,
			];
			$oldEmail = $userModel->email;

			$photoPath = $userModel->photo;
			if ($request->hasFile('photo')) {
				$filename = 'user_' . $userModel->id . '_' . time() . '.jpg';
				$photoPath = uploadSinglePhoto($request->file('photo'), $userModel->photo, 'profile', $filename);
			}

			$userModel->update([
				'name'       => trim($request->name),
				'username'   => trim($request->username),
				'email'      => trim($request->email),
				'phone'      => $request->phone ? trim($request->phone) : null,
				'address'    => $request->address ? trim($request->address) : null,
				'photo'      => $photoPath,
				'updated_by' => $userModel->id,
				'updated_at' => Carbon::now(),
			]);

			// Sinkronkan email pada tabel single-device login session jika email berubah
			if ($oldEmail !== $userModel->email) {
				DB::table('tbl_login_sessions')
					->where('email', $oldEmail)
					->update(['email' => $userModel->email]);
			}

			// Refresh session('user') agar nama & foto di navbar langsung terupdate
			$freshSessionUser = DB::table('tbl_users as u')
				->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
				->select('u.*', 'r.r_name as role_name')
				->where('u.id', $userModel->id)
				->first();

			if ($freshSessionUser) {
				Session::put('user', $freshSessionUser);
			}

			$after = [
				'name'     => $userModel->name,
				'username' => $userModel->username,
				'email'    => $userModel->email,
				'phone'    => $userModel->phone,
				'address'  => $userModel->address,
				'photo'    => $userModel->photo,
			];

			saveLogActivity(
				$userModel->id,
				'Update',
				'Update Profile',
				"Update Profile User ID: {$userModel->id}\n" .
					"Before:\n" . json_encode($before, JSON_PRETTY_PRINT) . "\n\n" .
					"After:\n" . json_encode($after, JSON_PRETTY_PRINT)
			);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Profil berhasil diperbarui.',
				'data'    => [
					'name'      => $userModel->name,
					'username'  => $userModel->username,
					'email'     => $userModel->email,
					'phone'     => $userModel->phone,
					'address'   => $userModel->address,
					'photo'     => $userModel->photo,
					'photo_url' => $userModel->photo
						? asset('storage/' . $userModel->photo)
						: asset('assets/img/default-user.png'),
				],
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Gagal memperbarui profil.',
				'error'   => $e->getMessage(),
			], 500);
		}
	}

	/**
	 * Ganti password milik user yang sedang login dengan verifikasi password lama.
	 */
	public function changePassword(Request $request)
	{
		checkAccess('profile', 'a_read');

		$authUser = $request->user();
		$userModel = M_User::find($authUser->id);

		if (!$userModel) {
			return response()->json([
				'status'  => false,
				'message' => 'Data pengguna tidak ditemukan.',
			], 404);
		}

		$validator = Validator::make($request->all(), [
			'current_password' => 'required|string',
			'new_password'     => 'required|string|min:8|confirmed|different:current_password',
		], [
			'current_password.required' => 'Password saat ini wajib diisi.',
			'new_password.required'     => 'Password baru wajib diisi.',
			'new_password.min'          => 'Password baru minimal 8 karakter.',
			'new_password.confirmed'    => 'Konfirmasi password baru tidak cocok.',
			'new_password.different'    => 'Password baru harus berbeda dari password saat ini.',
		]);

		if ($validator->fails()) {
			return response()->json([
				'status'  => false,
				'message' => $validator->errors()->first(),
				'errors'  => $validator->errors(),
			], 422);
		}

		if (!Hash::check($request->current_password, $userModel->password)) {
			return response()->json([
				'status'  => false,
				'message' => 'Password saat ini tidak sesuai.',
				'errors'  => ['current_password' => ['Password saat ini tidak sesuai.']],
			], 422);
		}

		try {
			DB::beginTransaction();

			$userModel->update([
				'password'   => Hash::make($request->new_password),
				'updated_by' => $userModel->id,
				'updated_at' => Carbon::now(),
			]);

			saveLogActivity(
				$userModel->id,
				'Update',
				'Change Password',
				"User ID: {$userModel->id} ({$userModel->email}) mengubah password akun."
			);

			DB::commit();

			return response()->json([
				'status'  => true,
				'message' => 'Password berhasil diperbarui.',
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Gagal mengubah password.',
				'error'   => $e->getMessage(),
			], 500);
		}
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
