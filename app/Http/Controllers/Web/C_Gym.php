<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Gym;
use App\Models\M_GymPhoto;
use App\Models\M_Membership;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class C_Gym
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

		$data['title'] = 'Area Data Gym';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Gym', 'link' => ''],
			['name' => 'Area', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = DB::table('tbl_gyms as g')
				->select('g.id', 'g.g_name', 'g.g_phone', 'g.g_address', 'g.g_is_active', 'g.g_photo')
				->orderBy('g.created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('g_photo', function ($row) {
					if ($row->g_photo && file_exists(public_path($row->g_photo))) {
						$photoUrl = asset($row->g_photo);
						return '<img src="' . $photoUrl . '" alt="Gym Photo" width="45" height="45" class="rounded-circle border" />';
					} else {
						return '<img src="' . asset('assets/img/default-user.png') . '" alt="No Photo" width="45" height="45" class="rounded-circle border" />';
					}
				})
				->addColumn('g_is_active', function ($row) {
					if ($row->g_is_active == '1') {
						return '<span class="badge bg-label-success">ACTIVE</span>';
					} else {
						return '<span class="badge bg-label-danger">NONACTIVE</span>';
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
				->rawColumns(['g_photo', 'g_is_active', 'action'])
				->make(true);
		}

		return view('pages.home.gym.index', compact('user', 'data'));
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
				'g_name' => 'required|unique:tbl_gyms,g_name',
				'g_phone' => 'required|unique:tbl_gyms,g_phone',
				'g_email' => 'required|unique:tbl_gyms,g_email|email',
				'g_website' => 'required|unique:tbl_gyms,g_website',
				'g_opening_time' => 'required',
				'g_closing_time' => 'required',
				'province_id' => 'required',
				'city_id' => 'required',
				'g_latitude' => 'required',
				'g_longitude' => 'required',
				'g_address' => 'required',
				'g_is_active'	=> 'required',
				'g_photo'   => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
			], [
				'g_name.required' => 'Must Be Filled.',
				'g_name.unique' => 'Gym Name Cannot Be Same.',
				'g_phone.required' => 'Must Be Filled.',
				'g_phone.unique' => 'Gym Phone Cannot Be Same.',
				'g_email.required' => 'Must Be Filled.',
				'g_email.unique' => 'Gym Email Cannot Be Same.',
				'g_website.required' => 'Must Be Filled.',
				'g_website.unique' => 'Gym Website Cannot Be Same.',
				'g_opening_time.required' => 'Must Be Filled.',
				'g_closing_time.required' => 'Must Be Filled.',
				'province_id.required' => 'Must Be Filled.',
				'city_id.required' => 'Must Be Filled.',
				'g_latitude.required' => 'Must Be Filled.',
				'g_longitude.required' => 'Must Be Filled.',
				'g_address.required' => 'Must Be Filled.',
				'g_is_active.required' => 'Must Be Filled.',
				'g_photo.image' => 'Invalid Format.',
				'g_photo.mimes' => 'Invalid Format.',
				'g_photo.max' => 'Maximum 2MB.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$photoPath = null;
			if ($request->hasFile('g_photo')) {
				$file = $request->file('g_photo');
				$filename = 'gym_' . time() . '.jpg';
				$path = public_path('uploads/gym/' . $filename);

				if (!file_exists(public_path('uploads/gym'))) {
					mkdir(public_path('uploads/gym'), 0755, true);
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

				$photoPath = 'uploads/gym/' . $filename;
			}

			$gym = M_Gym::create([
				'g_name' => $request->g_name,
				'g_phone' => $request->g_phone,
				'g_email' => $request->g_email,
				'g_website' => $request->g_website,
				'g_opening_time' => $request->g_opening_time,
				'g_closing_time' => $request->g_closing_time,
				'province_id' => $request->province_id,
				'city_id' => $request->city_id,
				'g_latitude' => $request->g_latitude,
				'g_longitude' => $request->g_longitude,
				'g_address' => $request->g_address,
				'g_is_active' => $request->g_is_active,
				'g_photo' => $photoPath,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			// Upload multiple slide photos
			if ($request->hasFile('slide_photos')) {
				// Hapus semua foto lama gym
				$oldPhotos = M_GymPhoto::where('gym_id', $gym->id)->get();
				foreach ($oldPhotos as $old) {
					if ($old->photo_path && file_exists(public_path($old->photo_path))) {
						@unlink(public_path($old->photo_path));
					}
				}

				M_GymPhoto::where('gym_id', $gym->id)->delete();

				// Upload baru
				foreach ($request->file('slide_photos') as $index => $slideFile) {
					if (!$slideFile->isValid()) continue;

					$slideName = 'gym_slide_' . time() . "_{$index}.jpg";
					$slidePath = public_path('uploads/gym/' . $slideName);

					if (!file_exists(public_path('uploads/gym'))) {
						mkdir(public_path('uploads/gym'), 0755, true);
					}

					$manager = new ImageManager(driver: new Driver());
					$manager->read($slideFile->getRealPath())
						->resize(1000, null, fn($c) => $c->aspectRatio())
						->toJpeg(80)
						->save($slidePath);

					M_GymPhoto::create([
						'gym_id' => $gym->id,
						'gp_photo' => 'uploads/gym/' . $slideName,
						'created_by' => $request->user()->id,
						'created_at' => Carbon::now(),
						'updated_at' => null,
					]);
				}
			}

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

		$data = DB::table('tbl_gyms as g')
			->select('g.id', 'g.g_name', 'g.g_phone', 'g.g_email', 'g.g_address', 'g.g_website', 'g.g_opening_time', 'g.g_closing_time', 'g.province_id', 'g.city_id', 'g.g_latitude', 'g.g_longitude', 'g.g_is_active', 'p.p_name', 'c.c_name', 'g.g_opening_time', 'g.g_closing_time', 'g.g_photo')
			->leftJoin('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'g.city_id', '=', 'c.id')
			->where('g.id', $id)
			->first();

		$detail = DB::table('tbl_gym_photos')->where('gym_id', $id)->get();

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
			'detail' => $detail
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

		$data = DB::table('tbl_gyms as g')
			->select('g.id', 'g.g_name', 'g.g_phone', 'g.g_email', 'g.g_address', 'g.g_website', 'g.g_opening_time', 'g.g_closing_time', 'g.province_id', 'g.city_id', 'g.g_latitude', 'g.g_longitude', 'g.g_is_active', 'p.p_name', 'c.c_name', 'g.g_opening_time', 'g.g_closing_time')
			->leftJoin('tbl_provincies as p', 'g.province_id', '=', 'p.id')
			->leftJoin('tbl_cities as c', 'g.city_id', '=', 'c.id')
			->where('g.id', $id)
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
		$data = M_Gym::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'g_name' => 'required|unique:tbl_gyms,g_name,' . $data->id,
				'g_phone' => 'required|unique:tbl_gyms,g_phone,' . $data->id,
				'g_email' => 'required|email|unique:tbl_gyms,g_email,' . $data->id,
				'g_website' => 'required|unique:tbl_gyms,g_website,' . $data->id,
				'g_opening_time' => 'required',
				'g_closing_time' => 'required',
				'province_id' => 'required',
				'city_id' => 'required',
				'g_latitude' => 'required',
				'g_longitude' => 'required',
				'g_address' => 'required',
				'g_is_active' => 'required',
				'g_photo'   => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
			], [
				'g_name.required' => 'Must Be Filled.',
				'g_name.unique' => 'Gym Name Cannot Be Same.',
				'g_phone.required' => 'Must Be Filled.',
				'g_phone.unique' => 'Gym Phone Cannot Be Same.',
				'g_email.required' => 'Must Be Filled.',
				'g_email.unique' => 'Gym Email Cannot Be Same.',
				'g_website.required' => 'Must Be Filled.',
				'g_website.unique' => 'Gym Website Cannot Be Same.',
				'g_opening_time.required' => 'Must Be Filled.',
				'g_closing_time.required' => 'Must Be Filled.',
				'province_id.required' => 'Must Be Filled.',
				'city_id.required' => 'Must Be Filled.',
				'g_latitude.required' => 'Must Be Filled.',
				'g_longitude.required' => 'Must Be Filled.',
				'g_address.required' => 'Must Be Filled.',
				'g_is_active.required' => 'Must Be Filled.',
				'g_photo.image' => 'Invalid Format.',
				'g_photo.mimes' => 'Invalid Format.',
				'g_photo.max' => 'Maximum 2MB.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			// 🖼️ Handle Foto Baru
			$photoPath = $data->photo; // default tetap pakai foto lama
			if ($request->hasFile('g_photo')) {

				// Hapus foto lama jika ada
				if ($data->photo && file_exists(public_path($data->photo))) {
					@unlink(public_path($data->photo));
				}

				$file = $request->file('g_photo');
				$filename = 'gym_' . time() . '.jpg';
				$path = public_path('uploads/gym/' . $filename);

				if (!file_exists(public_path('uploads/gym'))) {
					mkdir(public_path('uploads/gym'), 0755, true);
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

				$photoPath = 'uploads/gym/' . $filename;
			}

			$updateData = [
				'g_name' => $request->g_name,
				'g_phone' => $request->g_phone,
				'g_email' => $request->g_email,
				'g_website' => $request->g_website,
				'g_opening_time' => $request->g_opening_time,
				'g_closing_time' => $request->g_closing_time,
				'province_id' => $request->province_id,
				'city_id' => $request->city_id,
				'g_latitude' => $request->g_latitude,
				'g_longitude' => $request->g_longitude,
				'g_address' => $request->g_address,
				'g_is_active' => $request->g_is_active,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			];

			if ($request->hasFile('g_photo')) {
				$updateData['g_photo'] = $photoPath;
			}

			$data->update($updateData);

			if ($request->hasFile('slide_photos')) {
				// Hapus semua foto lama gym
				$oldPhotos = M_GymPhoto::where('gym_id', $data->id)->get();
				foreach ($oldPhotos as $old) {
					if ($old->photo_path && file_exists(public_path($old->photo_path))) {
						@unlink(public_path($old->photo_path));
					}
				}

				M_GymPhoto::where('gym_id', $data->id)->delete();

				// Upload baru
				foreach ($request->file('slide_photos') as $index => $slideFile) {
					if (!$slideFile->isValid()) continue;

					$slideName = 'gym_slide_' . time() . "_{$index}.jpg";
					$slidePath = public_path('uploads/gym/' . $slideName);

					if (!file_exists(public_path('uploads/gym'))) {
						mkdir(public_path('uploads/gym'), 0755, true);
					}

					$manager = new ImageManager(driver: new Driver());
					$manager->read($slideFile->getRealPath())
						->resize(1000, null, fn($c) => $c->aspectRatio())
						->toJpeg(80)
						->save($slidePath);

					M_GymPhoto::create([
						'gym_id' => $data->id,
						'gp_photo' => 'uploads/gym/' . $slideName,
						'created_by' => $request->user()->id,
						'created_at' => Carbon::now(),
						'updated_at' => null,
					]);
				}
			}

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

		$data = DB::table('tbl_gyms')->where('id', $id)->first();
		$photos = DB::table('tbl_gym_photos')->where('gym_review_id', $id)->get();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();


			if ($data->g_photo && Storage::exists('public/' . $photos->g_photo)) {
				Storage::delete('public/' . $data->g_photo);
			}

			// Hapus file foto dan row dari tabel
			foreach ($photos as $photo) {

				if ($photo->gp_photo && Storage::exists('public/' . $photo->gp_photo)) {
					Storage::delete('public/' . $photo->gp_photo);
				}
			}

			// Hapus row foto via query builder
			DB::table('tbl_gym_photos')->where('gym_review_id', $id)->delete();

			// Hapus data review
			DB::table('tbl_gyms')->where('id', $id)->delete();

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

	// =======================================
	// SELECT GYM TANPA FILTER (default)
	// =======================================
	public function select(Request $request)
	{
		$search = $request->get('search', '');

		$data = M_Gym::when($search, function ($q) use ($search) {
			$q->where('g_name', 'like', "%{$search}%");
		})
			->limit(20)
			->get();

		$results = $data->map(function ($gym) {
			return [
				'id'   => $gym->id,
				'text' => $gym->g_name,
				'type' => $gym->g_type
			];
		});

		return response()->json(['results' => $results]);
	}

	// ====================================================
	// SELECT GYM BY MEMBERSHIP (Tanpa parameter)
	// ====================================================
	public function selectGymByMembership(Request $request)
	{
		$search = $request->get('term', '');

		$data = M_Gym::when($search, function ($q) use ($search) {
			$q->where('g_name', 'like', "%{$search}%");
		})
			->limit(20)
			->get();

		return response()->json([
			'results' => $data->map(function ($gym) {
				return [
					'id'   => $gym->id,
					'text' => $gym->g_name,
					'type' => $gym->g_type
				];
			})
		]);
	}

	// ====================================================
	// SELECT GYM BY MEMBERSHIP ID (Dipanggil Alpine)
	// ====================================================
	public function selectGymByMembershipById($membership_id)
	{
		// Gym yang memiliki membership (misal pivot: tbl_memberships)
		$data = DB::table('tbl_memberships')
			->join('tbl_plans', 'tbl_plans.id', '=', 'tbl_memberships.plan_id')
			->join('tbl_plan_gyms', 'tbl_plan_gyms.plan_id', '=', 'tbl_plans.id')
			->join('tbl_gyms', 'tbl_gyms.id', '=', 'tbl_plan_gyms.gym_id')
			->where('tbl_memberships.id', $membership_id)
			->select('tbl_gyms.id', 'tbl_gyms.g_name', 'tbl_plans.pl_type')
			->get();

		return response()->json([
			'results' => $data->map(function ($gym) {
				return [
					'id'   => $gym->id,
					'text' => $gym->g_name,
					'type' => $gym->pl_type
				];
			})
		]);
	}
}
