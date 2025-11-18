<?php

namespace App\Http\Controllers\Web;

use App\Models\M_User;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class C_User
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

		$data['title'] = 'User Data Management';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Management', 'link' => ''],
			['name' => 'User', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = DB::table('tbl_users as u')
				->select('u.id', 'u.name', 'u.username', 'u.email', 'u.phone', 'u.status', 'r.r_name', 'u.photo')
				->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
				->where('u.id', '!=', 1)
				->orderBy('u.created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('photo', function ($row) {
					if ($row->photo && file_exists(public_path($row->photo))) {
						$photoUrl = asset($row->photo);
						return '<img src="' . $photoUrl . '" alt="User Photo" width="45" height="45" class="rounded-circle border" />';
					} else {
						return '<img src="' . asset('assets/img/default-user.png') . '" alt="No Photo" width="45" height="45" class="rounded-circle border" />';
					}
				})
				->addColumn('status', function ($row) {
					if ($row->status == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">INACTIVE</span>';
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

				->rawColumns(['photo', 'status', 'action'])
				->make(true);
		}

		return view('pages.home.user.index', compact('user', 'data'));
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
		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'name' => 'required',
				'username' => 'required|unique:tbl_users,username',
				'email' => 'required|unique:tbl_users,email|email',
				'phone' => 'required|unique:tbl_users,phone',
				'birth_date' => 'required',
				'gender' => 'required',
				'role_id' => 'required',
				'password' => [
					'string',
					'min:8',
					'regex:/[a-z]/', // Harus memiliki huruf kecil
					'regex:/[A-Z]/', // Harus memiliki huruf besar
					'regex:/[0-9]/', // Harus memiliki angka
					'regex:/[\W_]/', // Harus memiliki simbol
				],
				'province_id' => 'required',
				'city_id' => 'required',
				'address' => 'required',
				'status'  => 'required',
				'photo'   => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
			], [
				'name.required' => 'Must Be Filled.',
				'username.required' => 'Must Be Filled.',
				'username.unique' => 'Cannot Be The Same.',
				'email.required' => 'Must Be Filled.',
				'email.unique' => 'Cannot Be The Same.',
				'email.email' => 'Invalid Format.',
				'phone.required' => 'Must Be Filled.',
				'phone.unique' => 'Cannot Be The Same.',
				'birth_date.required' => 'Must Be Filled.',
				'gender.required' => 'Must Be Filled.',
				'role_id.required' => 'Must Be Filled.',
				'password.required' => 'Must Be Filled.',
				'password.string' => 'Invalid Format.',
				'password.min' => 'Minimum 8 Characters.',
				'password.regex' => 'Passwords must contain lowercase letters, uppercase letters, numbers, and symbols.',
				'province_id.required' => 'Must Be Filled.',
				'city_id.required' => 'Must Be Filled.',
				'address.required' => 'Must Be Filled.',
				'status.required' => 'Must Be Filled.',
				'photo.image' => 'Invalid Format.',
				'photo.mimes' => 'Invalid Format.',
				'photo.max' => 'Maximum 2MB.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$photoPath = null;
			if ($request->hasFile('photo')) {
				$file = $request->file('photo');
				$filename = 'user_' . time() . '.jpg';
				$path = public_path('uploads/user/' . $filename);

				if (!file_exists(public_path('uploads/user'))) {
					mkdir(public_path('uploads/user'), 0755, true);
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

				$photoPath = 'uploads/user/' . $filename;
			}

			M_User::create([
				'name' => $request->name,
				'username' => $request->username,
				'email' => $request->email,
				'phone' => $request->phone,
				'birth_date' => $request->birth_date,
				'gender' => $request->gender,
				'role_id' => $request->role_id,
				'province_id' => $request->province_id,
				'city_id' => $request->city_id,
				'address' => $request->address,
				'password' => Hash::make($request->password),
				'status' => $request->status,
				'photo' => $photoPath,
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

		$data = DB::table('tbl_users as u')
			->select('u.id', 'u.name', 'u.username', 'u.email', 'u.phone', 'u.status', 'r.r_name', 'p.p_name', 'c.c_name', 'u.birth_date', 'u.gender', 'u.address', 'u.province_id', 'u.city_id', 'u.role_id', 'u.photo')
			->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
			->leftJoin('tbl_provincies as p', 'u.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'u.city_id', '=', 'c.id')
			->where('u.id', $id)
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

		$data = DB::table('tbl_users as u')
			->select('u.id', 'u.name', 'u.username', 'u.email', 'u.phone', 'u.status', 'r.r_name', 'p.p_name', 'c.c_name', 'u.birth_date', 'u.gender', 'u.address', 'u.province_id', 'u.city_id', 'u.role_id')
			->leftJoin('tbl_roles as r', 'u.role_id', '=', 'r.id')
			->leftJoin('tbl_provincies as p', 'u.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'u.city_id', '=', 'c.id')
			->where('u.id', $id)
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
		$data = M_User::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'name' => 'required',
				'username' => 'required|unique:tbl_users,username,' . $data->id,
				'email'    => 'required|email|unique:tbl_users,email,' . $data->id,
				'phone'    => 'required|unique:tbl_users,phone,' . $data->id,
				'birth_date' => 'required',
				'gender' => 'required',
				'role_id' => 'required',
				'province_id' => 'required',
				'city_id' => 'required',
				'address' => 'required',
				'status' => 'required',
				'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // ✅ validasi foto
			], [
				'name.required' => 'Must Be Filled.',
				'username.required' => 'Must Be Filled.',
				'username.unique' => 'Cannot Be The Same.',
				'email.required' => 'Must Be Filled.',
				'email.unique' => 'Cannot Be The Same.',
				'email.email' => 'Invalid Format.',
				'phone.required' => 'Must Be Filled.',
				'phone.unique' => 'Cannot Be The Same.',
				'birth_date.required' => 'Must Be Filled.',
				'gender.required' => 'Must Be Filled.',
				'role_id.required' => 'Must Be Filled.',
				'province_id.required' => 'Must Be Filled.',
				'city_id.required' => 'Must Be Filled.',
				'address.required' => 'Must Be Filled.',
				'status.required' => 'Must Be Filled.',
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
				$filename = 'user_' . time() . '.jpg';
				$path = public_path('uploads/user/' . $filename);

				if (!file_exists(public_path('uploads/user'))) {
					mkdir(public_path('uploads/user'), 0755, true);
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

				$photoPath = 'uploads/user/' . $filename;
			}

			// 📝 Update Data User
			$updateData = [
				'name' => $request->name,
				'username' => $request->username,
				'email' => $request->email,
				'phone' => $request->phone,
				'birth_date' => $request->birth_date,
				'gender' => $request->gender,
				'role_id' => $request->role_id,
				'province_id' => $request->province_id,
				'city_id' => $request->city_id,
				'address' => $request->address,
				'status' => $request->status,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			];

			if ($request->hasFile('photo')) {
				$updateData['photo'] = $photoPath;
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
	public function destroy($id)
	{
		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = DB::table('tbl_users')->where('id', $id)->first();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			// Hapus file foto dan row dari tabel
			if ($data->photo && Storage::exists('public/' . $data->photo)) {
				Storage::delete('public/' . $data->photo);
			}

			// Hapus data review
			DB::table('tbl_users')->where('id', $id)->delete();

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

		$results = M_User::where('name', 'LIKE', '%' . $term . '%')
			->select('id', 'name as text') // ✅ ubah key jadi 'text'
			->orderBy('name')
			->where('role_id', '!=', 1)
			->where('status', 1)
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}

	public function selectCustomer(Request $request)
	{
		$term = $request->input('term', $request->input('name', ''));

		$results = M_User::where('name', 'LIKE', '%' . $term . '%')
			->leftJoin('tbl_roles', 'tbl_users.role_id', '=', 'tbl_roles.id')
			->select('tbl_users.id', 'tbl_users.name as text') // ✅ ubah key jadi 'text'
			->orderBy('name')
			->where('status', 1)
			->where('r_level', 4)
			->limit(20)
			->get();

		return response()->json(['results' => $results]);
	}
}
