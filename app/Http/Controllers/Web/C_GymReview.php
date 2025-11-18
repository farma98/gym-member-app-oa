<?php

namespace App\Http\Controllers\Web;

use App\Models\M_GymReview;
use App\Models\M_GymReviewPhoto;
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

class C_GymReview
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

		$data['title'] = 'Gym Review Data';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Gym Review', 'link' => ''],
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];
			$data = DB::table('tbl_gym_reviews as gr')
				->select(
					'gr.id',
					'u.name',
					'p.pl_name',
					'p.pl_type',
					'g.g_name',
					'gr.gr_rating',
					'gr.created_at as date_review'
				)
				->leftJoin('tbl_gyms as g', 'g.id', '=', 'gr.gym_id')
				->leftJoin('tbl_memberships as m', 'm.id', '=', 'gr.membership_id')
				->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
				->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
				->orderBy('gr.id', 'desc') // recommended
				->get();

			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('pl_name', function ($row) {
					return $row->pl_name . ' (' . $row->pl_type . ')';
				})
				->addColumn('rating', function ($row) {
					$rating = (int)$row->gr_rating;
					$stars = '';

					for ($i = 1; $i <= 5; $i++) {
						$stars .= $i <= $rating
							? '<span style="color:#ffc107; font-size:24px;">★</span>'
							: '<span style="color:#e4e5e9; font-size:24px;">★</span>';
					}

					return $stars;
				})
				->addColumn('date_review', function ($row) {
					return Carbon::parse($row->date_review)->format('d M Y H:i');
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
				->rawColumns(['rating', 'action'])
				->make(true);
		}

		return view('pages.home.gym_review.index', compact('user', 'data'));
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
				'membership_id'	=> 'required',
				'gym_id'	=> 'required',
				'gr_review'	=> 'required',
				'gr_rating'	=> 'required',
				'gr_is_approved'	=> 'required',
			], [
				'membership_id.required' => 'Must Be Filled.',
				'gym_id.required' => 'Must Be Filled.',
				'gr_review.required' => 'Must Be Filled.',
				'gr_rating.required' => 'Must Be Filled.',
				'gr_is_approved.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$review = M_GymReview::create([
				'membership_id' => $request->membership_id,
				'gym_id' => $request->gym_id,
				'gr_review' => $request->gr_review,
				'gr_rating' => $request->gr_rating,
				'gr_is_approved' => $request->gr_is_approved,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			// Upload multiple slide photos
			if ($request->hasFile('slide_photos')) {
				// Hapus semua foto lama gym
				$oldPhotos = M_GymReviewPhoto::where('gym_review_id', $review->id)->get();
				foreach ($oldPhotos as $old) {
					if ($old->photo_path && file_exists(public_path($old->photo_path))) {
						@unlink(public_path($old->photo_path));
					}
				}

				M_GymReviewPhoto::where('gym_review_id', $review->id)->delete();

				// Upload baru
				foreach ($request->file('slide_photos') as $index => $slideFile) {
					if (!$slideFile->isValid()) continue;

					$slideName = 'gym_review_' . time() . "_{$index}.jpg";
					$slidePath = public_path('uploads/review/' . $slideName);

					if (!file_exists(public_path('uploads/review'))) {
						mkdir(public_path('uploads/review'), 0755, true);
					}

					$manager = new ImageManager(driver: new Driver());
					$manager->read($slideFile->getRealPath())
						->resize(1000, null, fn($c) => $c->aspectRatio())
						->toJpeg(80)
						->save($slidePath);

					M_GymReviewPhoto::create([
						'gym_review_id' => $review->id,
						'grp_photo' => 'uploads/review/' . $slideName,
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

		$data = DB::table('tbl_gym_reviews as gr')
			->select(
				'gr.id',
				'g.id as gym_id',
				'u.id as membership_id',
				'p.id as plan_id',
				'u.name',
				'u.address',
				'u.phone',
				'u.email',
				'p.pl_name',
				'p.pl_type',
				'gr.gr_rating',
				'gr.gr_review',
				'gr.gr_is_approved',
				'gr.created_at',
				'g.g_name'
			)
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'gr.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'gr.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->where('gr.id', $id)
			->first();

		$detail = DB::table('tbl_gym_review_photos')->where('gym_review_id', $id)->get();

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

		$data = DB::table('tbl_gym_reviews as gr')
			->select(
				'gr.id',
				'g.id as gym_id',
				'u.id as membership_id',
				'p.id as plan_id',
				'u.name',
				'p.pl_name',
				'p.pl_type',
				'gr.gr_rating',
				'gr.gr_review',
				'gr.gr_is_approved',
				'gr.created_at',
				'g.g_name'
			)
			->leftJoin('tbl_gyms as g', 'g.id', '=', 'gr.gym_id')
			->leftJoin('tbl_memberships as m', 'm.id', '=', 'gr.membership_id')
			->leftJoin('tbl_users as u', 'm.user_id', '=', 'u.id')
			->leftJoin('tbl_plans as p', 'm.plan_id', '=', 'p.id')
			->where('gr.id', $id)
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
		$data = M_GymReview::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'membership_id'	=> 'required',
				'gym_id'	=> 'required',
				'gr_review'	=> 'required',
				'gr_rating'	=> 'required',
				'gr_is_approved'	=> 'required',
			], [
				'membership_id.required' => 'Must Be Filled.',
				'gym_id.required' => 'Must Be Filled.',
				'gr_review.required' => 'Must Be Filled.',
				'gr_rating.required' => 'Must Be Filled.',
				'gr_is_approved.required' => 'Must Be Filled.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
				'membership_id' => $request->membership_id,
				'gym_id' => $request->gym_id,
				'gr_review' => $request->gr_review,
				'gr_rating' => $request->gr_rating,
				'gr_is_approved' => $request->gr_is_approved,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			if ($request->hasFile('slide_photos')) {
				// Hapus semua foto lama gym
				$oldPhotos = M_GymReviewPhoto::where('gym_review_id', $data->id)->get();
				foreach ($oldPhotos as $old) {
					if ($old->photo_path && file_exists(public_path($old->photo_path))) {
						@unlink(public_path($old->photo_path));
					}
				}

				M_GymReviewPhoto::where('gym_review_id', $data->id)->delete();

				// Upload baru
				foreach ($request->file('slide_photos') as $index => $slideFile) {
					if (!$slideFile->isValid()) continue;

					$slideName = 'gym_review_' . time() . "_{$index}.jpg";
					$slidePath = public_path('uploads/review/' . $slideName);

					if (!file_exists(public_path('uploads/review'))) {
						mkdir(public_path('uploads/review'), 0755, true);
					}

					$manager = new ImageManager(driver: new Driver());
					$manager->read($slideFile->getRealPath())
						->resize(1000, null, fn($c) => $c->aspectRatio())
						->toJpeg(80)
						->save($slidePath);

					M_GymReviewPhoto::create([
						'gym_review_id' => $data->id,
						'gp_photo' => 'uploads/review/' . $slideName,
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

		$data = DB::table('tbl_gym_reviews')->where('id', $id)->first();
		$photos = DB::table('tbl_gym_review_photos')->where('gym_review_id', $id)->get();

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			// Hapus file foto dan row dari tabel
			foreach ($photos as $photo) {

				if ($photo->grp_photo && Storage::exists('public/' . $photo->grp_photo)) {
					Storage::delete('public/' . $photo->grp_photo);
				}
			}

			// Hapus row foto via query builder
			DB::table('tbl_gym_review_photos')->where('gym_review_id', $id)->delete();

			// Hapus data review
			DB::table('tbl_gym_reviews')->where('id', $id)->delete();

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
}
